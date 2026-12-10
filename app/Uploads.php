<?php
declare(strict_types=1);
/**
 * Blueprint uploads. An upload is a normal review-queue project (so assignment, status, stats and feedback
 * keep working) whose content is the owner's files instead of a studio design, plus a two-way comment thread.
 * Every read and write goes through AdminService::project(), which allows the owner, any Admin and the
 * assigned Sub-admin only.
 *
 * Originals live in $root/<upload>/<file>.<ext> and are never modified. PNG and JPEG files also get a watermarked
 * copy at the same relative path under $markRoot; project_files.mark_status records it: 'ready', 'failed',
 * 'none' (PDF, not watermarked) or NULL (not made yet: older uploads, or the copy was removed). The owner is
 * served the original; reviewers and admins the watermarked copy, made on first use if it is missing.
 */
final class Uploads {
    public const MAX_FILES = 10;
    public const MAX_BYTES = 20 * 1024 * 1024;
    public const QUOTA = 200 * 1024 * 1024;
    public const EXT = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'application/pdf' => 'pdf'];
    // Empty design shape so code written for studio snapshots (previews, downloads) still reads it safely.
    private const SNAPSHOT = '{"application":"ARCHIspace","version":"3.0","kind":"upload","state":{"rooms":[],"site":{},"blueprints":[]}}';

    private const MARKABLE = ['image/png' => true, 'image/jpeg' => true];
    private string $markRoot;

    public function __construct(private PDO $db, private AdminService $service, private string $root, ?string $markRoot = null)
    {
        $this->markRoot = $markRoot ?? $root . '-watermarked';
    }

    public static function isUpload(array $project): bool
    {
        $data = json_decode((string)($project['state_json'] ?? ''), true);
        return is_array($data) && ($data['kind'] ?? '') === 'upload';
    }

    /** File type from its first bytes; the name and the browser's claimed type are never trusted. */
    public static function sniff(string $path): ?string
    {
        $head = (string)file_get_contents($path, false, null, 0, 8);
        if (str_starts_with($head, "\x89PNG\r\n\x1a\n")) $mime = 'image/png';
        elseif (str_starts_with($head, "\xFF\xD8\xFF")) $mime = 'image/jpeg';
        elseif (str_starts_with($head, '%PDF-')) return 'application/pdf';
        else return null;
        $info = @getimagesize($path);
        return $info && $info['mime'] === $mime && $info[0] <= 12000 && $info[1] <= 12000 ? $mime : null;
    }

    /** Turns PHP's $_FILES['name'][] layout into a list of single files. */
    public static function normalise(mixed $files): array
    {
        if (!is_array($files) || !isset($files['name'])) return [];
        if (!is_array($files['name'])) return [$files];
        $list = [];
        foreach (array_keys($files['name']) as $i) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $list[] = ['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        }
        return $list;
    }

    /** @param list<array{name:string,tmp_name:string,error:int,size:int}> $files */
    public function create(int $actor, string $name, string $kind, string $note, float $lat, float $lng, array $files, ?Closure $isUploaded = null): int
    {
        $isUploaded ??= fn(string $path): bool => is_uploaded_file($path);
        $name = trim($name); $note = trim($note);
        if (mb_strlen($name) < 1 || mb_strlen($name) > 100) throw new InvalidArgumentException('Give the upload a name of up to 100 characters.');
        if (mb_strlen($note) > 2000) throw new InvalidArgumentException('Keep the note to 2,000 characters.');
        if (!in_array($kind, ['House', 'Commercial', 'Mixed use'], true)) throw new InvalidArgumentException('Choose a building type.');
        if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) throw new InvalidArgumentException('Set the lot location: search its address, use your location, or click the map.');
        if (!$files) throw new InvalidArgumentException('Choose at least one blueprint file.');
        if (count($files) > self::MAX_FILES) throw new InvalidArgumentException('Upload up to ' . self::MAX_FILES . ' files at a time.');
        $checked = []; $bytes = 0;
        foreach ($files as $f) {
            $label = mb_substr(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename((string)($f['name'] ?? ''))) ?: 'blueprint', 0, 120);
            if (($f['error'] ?? -1) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? -1) === UPLOAD_ERR_FORM_SIZE || (int)($f['size'] ?? 0) > self::MAX_BYTES) throw new InvalidArgumentException("“{$label}” is larger than 20 MB.");
            if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null) || !$isUploaded($f['tmp_name'])) throw new InvalidArgumentException("“{$label}” did not upload. Try again.");
            $mime = self::sniff($f['tmp_name']);
            if ($mime === null) throw new InvalidArgumentException("“{$label}” is not a PNG, JPG or PDF file.");
            $size = (int)filesize($f['tmp_name']); $bytes += $size;
            $checked[] = ['tmp' => $f['tmp_name'], 'name' => $label, 'mime' => $mime, 'size' => $size];
        }
        // Screen the lot against Project NOAH before saving; a data problem never blocks the upload.
        require_once __DIR__ . '/Hazards.php';
        try { $site = siteAssessment($lat, $lng); } catch (Throwable $e) { $site = ['version'=>1, 'assessed_at'=>time(), 'lat'=>$lat, 'lng'=>$lng, 'error'=>'Hazard data could not be read.']; }
        $moved = [];
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $this->service->user($actor);
            $q = $this->db->prepare('SELECT COALESCE(sum(f.size),0) FROM project_files f JOIN projects p ON p.id=f.project_id WHERE p.owner_id=?'); $q->execute([$actor]);
            if ((int)$q->fetchColumn() + $bytes > self::QUOTA) throw new DomainException('Your upload storage is full (200 MB). Delete an older upload first.');
            $q = $this->db->prepare('SELECT count(*) FROM projects WHERE owner_id=?'); $q->execute([$actor]);
            if ((int)$q->fetchColumn() >= 100) throw new DomainException('You have reached 100 uploads. Delete an older one first.');
            $public = bin2hex(random_bytes(16));
            $this->db->prepare('INSERT INTO projects(public_id,owner_id,name,kind,owner_request,state_json,lat,lng,site_json,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$public, $actor, $name, $kind, $note, self::SNAPSHOT, round($lat, 6), round($lng, 6), json_encode($site, JSON_THROW_ON_ERROR), time(), time()]);
            $id = (int)$this->db->lastInsertId();
            $dir = $this->root . '/' . $public;
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Upload storage is unavailable.');
            $insert = $this->db->prepare('INSERT INTO project_files(public_id,project_id,original_name,mime,size,created_at) VALUES(?,?,?,?,?,?)');
            $saved = [];
            foreach ($checked as $c) {
                $fileId = bin2hex(random_bytes(16));
                $path = $dir . '/' . $fileId . '.' . self::EXT[$c['mime']];
                if (!rename($c['tmp'], $path)) throw new RuntimeException('Could not save “' . $c['name'] . '”.');
                $moved[] = $path; chmod($path, 0600);
                $insert->execute([$fileId, $id, $c['name'], $c['mime'], $c['size'], time()]);
                $saved[] = [$fileId, $c['mime']];
            }
            $this->service->audit($actor, 'project_submitted', 'project', $id, ['files' => count($checked)]);
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            foreach ($moved as $path) @unlink($path);
            if (isset($dir) && is_dir($dir)) @rmdir($dir);
            throw $e;
        }
        // Copies are made once the upload is saved, so a watermark failure can never lose the original.
        foreach ($saved as [$fileId, $mime]) $this->makeMark($public, $fileId, $mime);
        return $id;
    }

    public function files(int $actor, int $projectId): array
    {
        $this->service->project($actor, $projectId);
        $q = $this->db->prepare('SELECT public_id,original_name,mime,size,mark_status,created_at FROM project_files WHERE project_id=? ORDER BY id');
        $q->execute([$projectId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{0:array,1:string,2:bool} file row, the path to serve (the original for the owner, else the watermarked copy) and whether it is the copy */
    public function file(int $actor, int $projectId, string $fileId): array
    {
        $project = $this->service->project($actor, $projectId);
        $row = $this->row($projectId, $fileId);
        $original = $this->path($this->root, $project['public_id'], $row);
        if (!is_file($original)) throw new AccessDenied('File unavailable.');
        if ((int)$project['owner_id'] === $actor || !isset(self::MARKABLE[$row['mime']])) return [$row, $original, false];
        $mark = $this->path($this->markRoot, $project['public_id'], $row);
        // Never fall back to the original: a reviewer only ever receives the watermarked copy.
        if (!is_file($mark) && $this->makeMark($project['public_id'], $row['public_id'], $row['mime']) !== 'ready') throw new AccessDenied('The watermarked copy could not be made.');
        return [$row, $mark, true];
    }

    /** The owner removes one file, original and watermarked copy, while the upload can still be changed. */
    public function removeFile(int $actor, int $projectId, string $fileId): void
    {
        $project = $this->service->project($actor, $projectId);
        if ((int)$project['owner_id'] !== $actor) throw new AccessDenied('Only the owner can remove files from an upload.');
        require_once __DIR__ . '/Projects.php';
        if (!ProjectSubmission::editableStatus($this->db, $project)) throw new DomainException('An architect has started reviewing this upload, so its files can no longer be removed.');
        $row = $this->row($projectId, $fileId);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $q = $this->db->prepare('SELECT count(*) FROM project_files WHERE project_id=?'); $q->execute([$projectId]);
            if ((int)$q->fetchColumn() <= 1) throw new DomainException('This is the only file in the upload. Delete the whole upload instead.');
            $this->db->prepare('DELETE FROM project_files WHERE id=?')->execute([$row['id']]);
            // The copy goes first: if the original then can't be deleted, the rollback keeps the record and the copy is remade on use.
            $this->unlinkOrFail($this->path($this->markRoot, $project['public_id'], $row));
            $this->unlinkOrFail($this->path($this->root, $project['public_id'], $row));
            $this->service->audit($actor, 'file_removed', 'project', $projectId, ['file' => $row['original_name']]);
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    /** An admin removes only the watermarked copy; the original stays, and a new copy is made the next time a reviewer opens the file. */
    public function removeMark(int $actor, int $projectId, string $fileId): void
    {
        $project = $this->service->project($actor, $projectId);
        if ($this->service->user($actor)['role'] !== 'admin') throw new AccessDenied('Only an admin can remove a watermarked copy.');
        $row = $this->row($projectId, $fileId);
        if (!isset(self::MARKABLE[$row['mime']])) throw new DomainException('PDF files have no watermarked copy.');
        $this->unlinkOrFail($this->path($this->markRoot, $project['public_id'], $row));
        $this->db->prepare('UPDATE project_files SET mark_status=NULL WHERE id=?')->execute([$row['id']]);
        $this->service->audit($actor, 'watermark_removed', 'project', $projectId, ['file' => $row['original_name']]);
    }

    /** Makes one file's watermarked copy and records the outcome. Never throws; never writes to the original. */
    private function makeMark(string $projectPublicId, string $fileId, string $mime): string
    {
        $status = 'none';
        if (isset(self::MARKABLE[$mime])) {
            $row = ['public_id' => $fileId, 'mime' => $mime];
            try {
                require_once __DIR__ . '/Watermark.php';
                watermarkImage($this->path($this->root, $projectPublicId, $row), $this->path($this->markRoot, $projectPublicId, $row), $mime);
                $status = 'ready';
            } catch (Throwable $e) {
                error_log('ARCHIspace: watermark failed for file ' . $fileId . ': ' . $e->getMessage());
                $status = 'failed';
            }
        }
        $this->db->prepare('UPDATE project_files SET mark_status=? WHERE public_id=?')->execute([$status, $fileId]);
        return $status;
    }

    private function row(int $projectId, string $fileId): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $fileId)) throw new AccessDenied('File unavailable.');
        $q = $this->db->prepare('SELECT id,public_id,original_name,mime,size,mark_status FROM project_files WHERE project_id=? AND public_id=?');
        $q->execute([$projectId, $fileId]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: throw new AccessDenied('File unavailable.');
    }

    private function path(string $base, string $projectPublicId, array $row): string
    {
        return $base . '/' . $projectPublicId . '/' . $row['public_id'] . '.' . self::EXT[$row['mime']];
    }

    private function unlinkOrFail(string $path): void
    {
        if (is_file($path) && !@unlink($path) && is_file($path)) throw new RuntimeException('A file could not be deleted. Try again.');
    }

    public function comments(int $actor, int $projectId): array
    {
        $this->service->project($actor, $projectId);
        $q = $this->db->prepare('SELECT c.id,c.body,c.created_at,c.author_id,u.name AS author_name,u.role AS author_role FROM project_comments c JOIN users u ON u.id=c.author_id WHERE c.project_id=? ORDER BY c.created_at,c.id');
        $q->execute([$projectId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function comment(int $actor, int $projectId, string $body): void
    {
        $this->service->project($actor, $projectId);
        $body = trim(str_replace("\0", '', $body));
        if ($body === '' || mb_strlen($body) > 2000) throw new InvalidArgumentException('Write a comment of up to 2,000 characters.');
        $this->db->prepare('INSERT INTO project_comments(project_id,author_id,body,created_at) VALUES(?,?,?,?)')->execute([$projectId, $actor, $body, time()]);
        $this->service->audit($actor, 'comment_added', 'project', $projectId);
    }

    /** Removes an upload's files from disk after its project row was deleted (rows cascade with the project). */
    public function purge(string $projectPublicId): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $projectPublicId)) return;
        foreach ([$this->root, $this->markRoot] as $base) {
            $dir = $base . '/' . $projectPublicId;
            foreach (glob($dir . '/*') ?: [] as $file) @unlink($file);
            if (is_dir($dir)) @rmdir($dir);
        }
    }
}
