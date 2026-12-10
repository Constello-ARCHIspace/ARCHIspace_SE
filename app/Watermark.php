<?php
declare(strict_types=1);
/**
 * Writes a watermarked copy of a PNG or JPEG to $dst; $src is only read, never written.
 * A diagonal "ARCHIspace" pattern like the studio's export watermark. Needs PHP's GD extension.
 * The copy appears at $dst only when complete (written beside it, then renamed).
 */
function watermarkImage(string $src, string $dst, string $mime): void
{
    if (!function_exists('imagecreatefrompng')) throw new RuntimeException('The image extension (GD) is not enabled.');
    $size = @getimagesize($src);
    if (!$size) throw new RuntimeException('The image could not be read.');
    [$w, $h] = $size;
    // About 5 bytes a pixel in memory; this keeps one image well inside a 256 MB memory limit.
    if ($w * $h > 40_000_000) throw new RuntimeException('The image is too large to watermark.');
    $img = $mime === 'image/png' ? @imagecreatefrompng($src) : ($mime === 'image/jpeg' ? @imagecreatefromjpeg($src) : false);
    if (!$img) throw new RuntimeException('The image could not be read.');
    try {
        if (!imageistruecolor($img)) imagepalettetotruecolor($img);
        imagealphablending($img, true);
        $tile = textTile('ARCHIspace', max(1, (int)round(max($w, $h) / 28 / imagefontheight(5))));
        $tw = imagesx($tile); $th = imagesy($tile);
        // Staggered rows across the whole image so no part is left unmarked.
        for ($y = -$th, $row = 0; $y < $h; $y += (int)($th * 1.1), $row++)
            for ($x = -$tw + ($row % 2) * (int)($tw * 0.6); $x < $w; $x += (int)($tw * 1.2))
                imagecopy($img, $tile, $x, $y, 0, 0, $tw, $th);
        imagedestroy($tile);
        $dir = dirname($dst);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Watermark storage is unavailable.');
        $part = $dst . '.part';
        $ok = $mime === 'image/png' ? imagepng($img, $part, 6) : imagejpeg($img, $part, 88);
        if (!$ok || !rename($part, $dst)) { @unlink($part); throw new RuntimeException('The watermarked copy could not be saved.'); }
        chmod($dst, 0600);
    } finally {
        imagedestroy($img);
    }
}

/** The watermark text on a transparent tile, scaled up from GD's built-in font and turned 30 degrees. */
function textTile(string $text, int $scale)
{
    $font = 5; $pad = 2;
    $small = imagecreatetruecolor(imagefontwidth($font) * strlen($text) + 2 * $pad, imagefontheight($font) + 2 * $pad);
    imagealphablending($small, false); imagesavealpha($small, true);
    imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
    // A light outline under dark text keeps the mark visible on both white paper and dark scans.
    $light = imagecolorallocatealpha($small, 255, 255, 255, 96); $dark = imagecolorallocatealpha($small, 40, 44, 60, 80);
    foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dx, $dy]) imagestring($small, $font, $pad + $dx, $pad + $dy, $text, $light);
    imagestring($small, $font, $pad, $pad, $text, $dark);
    $big = imagescale($small, imagesx($small) * $scale, imagesy($small) * $scale, IMG_BILINEAR_FIXED);
    imagedestroy($small);
    imagealphablending($big, false); imagesavealpha($big, true);
    $turned = imagerotate($big, 30, imagecolorallocatealpha($big, 0, 0, 0, 127));
    imagedestroy($big);
    imagealphablending($turned, false); imagesavealpha($turned, true);
    return $turned;
}
