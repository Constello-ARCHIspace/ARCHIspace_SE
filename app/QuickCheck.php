<?php
declare(strict_types=1);

require_once __DIR__ . '/Uploads.php';
require_once __DIR__ . '/Hazards.php';

/**
 * Public blueprint check (public/check.php): a visitor without an account uploads one blueprint with its lot
 * location and gets a short screening. The file is read once and never stored, and only the summary built here
 * is kept (in the visitor's session). The full Project NOAH report (readiness score, floor height and foundation,
 * per-layer table, advice) and the architect's review stay behind "Get started" or contacting the team.
 */
final class QuickCheck
{
    public const KINDS = ['House', 'Commercial', 'Mixed use'];

    /**
     * Validates the upload and location, screens both, and returns the public summary only.
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public static function run(array $file, string $kind, float $lat, float $lng, ?Closure $isUploaded = null, ?string $hazardRoot = null): array
    {
        $isUploaded ??= fn(string $path): bool => is_uploaded_file($path);
        if (!in_array($kind, self::KINDS, true)) throw new InvalidArgumentException('Choose a building type.');
        if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) throw new InvalidArgumentException('Set the lot location: search its address, use your location, or click the map.');
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) throw new InvalidArgumentException('Choose a blueprint file.');
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int)($file['size'] ?? 0) > Uploads::MAX_BYTES) throw new InvalidArgumentException('The blueprint is larger than 20 MB.');
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !$isUploaded($file['tmp_name'])) throw new InvalidArgumentException('The blueprint did not upload. Try again.');
        $mime = Uploads::sniff($file['tmp_name']);
        if ($mime === null) throw new InvalidArgumentException('The blueprint must be a PNG, JPG or PDF file.');
        $blueprint = self::blueprint($file['tmp_name'], $mime);
        @unlink($file['tmp_name']); // read once, never kept
        try { $site = self::site(siteAssessment($lat, $lng, $hazardRoot)); }
        catch (Throwable) { $site = ['covered' => false, 'rating' => null, 'hazards' => [], 'error' => true]; }
        return ['kind' => $kind, 'checked_at' => time(), 'lat' => round($lat, 4), 'lng' => round($lng, 4), 'blueprint' => $blueprint, 'site' => $site];
    }

    /** What can be told from the file itself: type, size in pixels or pages, and whether it looks readable. */
    public static function blueprint(string $path, string $mime): array
    {
        if ($mime === 'application/pdf') {
            $pdf = (string)file_get_contents($path, false, null, 0, Uploads::MAX_BYTES);
            $pages = preg_match_all('#/Type\s*/Page(?![a-zA-Z])#', $pdf);
            if (!$pages && preg_match_all('#/Type\s*/Pages\b[^>]*?/Count\s+(\d+)#s', $pdf, $m)) $pages = max(array_map('intval', $m[1]));
            $text = str_contains($pdf, '/Font'); $images = (bool)preg_match('#/Subtype\s*/Image#', $pdf);
            [$quality, $summary] = $text
                ? ['good', 'Digital drawing with text: architects can read the labels and take measurements easily.']
                : ($images ? ['fair', 'Scanned drawing (images only): fine for a review, as long as the scan is sharp and straight.']
                           : ['unknown', 'PDF received. An architect checks what it contains during the review.']);
            return ['type' => 'PDF', 'pages' => $pages ?: null, 'width' => null, 'height' => null, 'quality' => $quality, 'summary' => $summary];
        }
        $info = @getimagesize($path) ?: [0, 0];
        $long = max((int)$info[0], (int)$info[1]);
        [$quality, $summary] = $long >= 3000 ? ['good', 'Sharp enough to read room labels and dimensions.']
            : ($long >= 1500 ? ['fair', 'Readable, but small text and dimensions may blur. A higher-resolution scan or the original PDF helps.']
                             : ['poor', 'Low resolution: an architect may not be able to read the dimensions. Upload a sharper scan or the original PDF.']);
        return ['type' => $mime === 'image/png' ? 'PNG' : 'JPG', 'pages' => 1, 'width' => (int)$info[0], 'height' => (int)$info[1], 'quality' => $quality, 'summary' => $summary];
    }

    /**
     * The public part of a Project NOAH assessment: overall rating and which kinds of hazard reach the lot or its
     * surroundings, by name only. Levels, the score, floor height, foundation and advice are left out on purpose.
     */
    public static function site(array $assessment): array
    {
        $groups = ['Flooding' => ['flood-100', 'flood-25', 'flood-5'], 'Landslide' => ['landslide'], 'Storm surge' => ['surge-1', 'surge-2', 'surge-3', 'surge-4']];
        $hazards = [];
        foreach ($groups as $name => $keys) foreach ($keys as $k) {
            $l = $assessment['layers'][$k] ?? null;
            if ($l && $l['known'] && ((int)$l['lot'] > 0 || (int)$l['near'] >= 10)) { $hazards[] = $name; break; }
        }
        return ['covered' => (bool)($assessment['covered'] ?? false), 'rating' => $assessment['rating'] ?? null, 'hazards' => $hazards];
    }
}
