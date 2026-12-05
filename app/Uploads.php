<?php
declare(strict_types=1);
/**
 * Blueprint uploads. An upload is a normal review-queue project (so assignment, status, stats and feedback
 * keep working) whose content is the owner's files instead of a studio design, plus a two-way comment thread.
 * Every read and write goes through AdminService::project(), which allows the owner, any Admin and the
 * assigned Sub-admin only.
 */
final class Uploads {
    public const MAX_FILES = 10;
    public const MAX_BYTES = 20 * 1024 * 1024;
    public const QUOTA = 200 * 1024 * 1024;
    public const EXT = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'application/pdf' => 'pdf'];
    // Empty design shape so code written for studio snapshots (previews, downloads) still reads it safely.
    private const SNAPSHOT = '{"application":"ARCHIspace","version":"3.0","kind":"upload","state":{"rooms":[],"site":{},"blueprints":[]}}';

    public function __construct(private PDO $db, private AdminService $service, private string $root) {}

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
            foreach ($checked as $c) {
                $fileId = bin2hex(random_bytes(16));
                $path = $dir . '/' . $fileId . '.' . self::EXT[$c['mime']];
                if (!rename($c['tmp'], $path)) throw new RuntimeException('Could not save “' . $c['name'] . '”.');
                $moved[] = $path; chmod($path, 0600);
                $insert->execute([$fileId, $id, $c['name'], $c['mime'], $c['size'], time()]);
            }
            $this->service->audit($actor, 'project_submitted', 'project', $id, ['files' => count($checked)]);
            $this->db->exec('COMMIT');
            return $id;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            foreach ($moved as $path) @unlink($path);
            if (isset($dir) && is_dir($dir)) @rmdir($dir);
            throw $e;
        }
    }

    public function files(int $actor, int $projectId): array
    {
        $this->service->project($actor, $projectId);
        $q = $this->db->prepare('SELECT public_id,original_name,mime,size,created_at FROM project_files WHERE project_id=? ORDER BY id');
        $q->execute([$projectId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{0:array,1:string} file row and its path on disk */
    public function file(int $actor, int $projectId, string $fileId): array
    {
        $project = $this->service->project($actor, $projectId);
        if (!preg_match('/^[a-f0-9]{32}$/D', $fileId)) throw new AccessDenied('File unavailable.');
        $q = $this->db->prepare('SELECT public_id,original_name,mime,size FROM project_files WHERE project_id=? AND public_id=?');
        $q->execute([$projectId, $fileId]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        $path = $row ? $this->root . '/' . $project['public_id'] . '/' . $row['public_id'] . '.' . self::EXT[$row['mime']] : '';
        if (!$row || !is_file($path)) throw new AccessDenied('File unavailable.');
        return [$row, $path];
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
        $dir = $this->root . '/' . $projectPublicId;
        foreach (glob($dir . '/*') ?: [] as $file) @unlink($file);
        if (is_dir($dir)) @rmdir($dir);
    }
}
