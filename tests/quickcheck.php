<?php
// Public blueprint check: file and location validation, blueprint feedback, and that only the summary is returned.
declare(strict_types=1);
require dirname(__DIR__) . '/app/QuickCheck.php';
$checks = 0;
function check(bool $v, string $label): void { global $checks; if (!$v) throw new RuntimeException('FAIL: ' . $label); $checks++; echo "PASS: $label\n"; }
function denies(Closure $f, string $label): void { try { $f(); } catch (InvalidArgumentException) { check(true, $label); return; } throw new RuntimeException('FAIL: ' . $label); }

$tmp = function (string $bytes): string { $p = tempnam(sys_get_temp_dir(), 'qc'); file_put_contents($p, $bytes); return $p; };
// A PNG header of any size: getimagesize() only reads the IHDR chunk.
$png = function (int $w, int $h): string {
    $chunk = fn(string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0)) . $chunk('IDAT', gzcompress('')) . $chunk('IEND', '');
};
$file = fn(string $bytes) => ['name' => 'plan', 'tmp_name' => $tmp($bytes), 'error' => UPLOAD_ERR_OK, 'size' => strlen($bytes)];
$trust = fn(string $p): bool => true;

// Blueprint feedback from the file alone.
$b = QuickCheck::blueprint($tmp($png(4200, 2970)), 'image/png');
check($b['type'] === 'PNG' && $b['width'] === 4200 && $b['quality'] === 'good', 'large scan is rated clear');
check(QuickCheck::blueprint($tmp($png(1800, 1200)), 'image/png')['quality'] === 'fair', 'medium scan is rated readable');
check(QuickCheck::blueprint($tmp($png(640, 480)), 'image/png')['quality'] === 'poor', 'small image is rated hard to read');
$vector = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Count 2/Kids[3 0 R 4 0 R]>>endobj 3 0 obj<</Type/Page/Resources<</Font<</F1 5 0 R>>>>>>endobj 4 0 obj<</Type /Page>>endobj\n%%EOF";
$p = QuickCheck::blueprint($tmp($vector), 'application/pdf');
check($p['type'] === 'PDF' && $p['pages'] === 2 && $p['quality'] === 'good', 'digital PDF: two pages counted, text means readable');
$scan = "%PDF-1.4\n1 0 obj<</Type/Page/Resources<</XObject<</Im1 2 0 R>>>>>>endobj 2 0 obj<</Type/XObject/Subtype/Image/Width 10>>endobj\n%%EOF";
check(QuickCheck::blueprint($tmp($scan), 'application/pdf')['quality'] === 'fair', 'image-only PDF is treated as a scan');

// Validation.
$ok = $png(3000, 2000);
denies(fn() => QuickCheck::run($file($ok), 'House', NAN, NAN, $trust), 'a check without a lot location is refused');
denies(fn() => QuickCheck::run($file($ok), 'House', 0.0, 0.0, $trust), '0,0 counts as no location');
denies(fn() => QuickCheck::run([], 'House', 6.91, 122.08, $trust), 'a check without a file is refused');
denies(fn() => QuickCheck::run($file('<?php echo 1;'), 'House', 6.91, 122.08, $trust), 'a non-image file is refused');
denies(fn() => QuickCheck::run($file($ok), 'Castle', 6.91, 122.08, $trust), 'an unknown building type is refused');
denies(fn() => QuickCheck::run($file($ok), 'House', 6.91, 122.08, fn($p) => false), 'a file that did not come from a real upload is refused');
denies(fn() => QuickCheck::run(['name' => 'big', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0], 'House', 6.91, 122.08, $trust), 'a file over the size limit is refused');

// The summary: the file is not kept, and none of the full assessment leaves the server.
$f = $file($ok);
$r = QuickCheck::run($f, 'House', 6.912345, 122.087654, $trust);
check(!is_file($f['tmp_name']), 'the uploaded file is deleted after the check');
check(abs($r['lat'] - 6.9123) < 1e-9 && abs($r['lng'] - 122.0877) < 1e-9, 'the location is kept only roughly (4 decimals)');
$json = json_encode($r);
foreach (['readiness', 'risk', 'floor', 'foundation', 'advice', 'layers', 'rings', 'min_m', 'near'] as $hidden)
    check(!str_contains($json, '"' . $hidden . '"'), "the public summary leaves out '$hidden'");
check(array_keys($r['site']) === ['covered', 'rating', 'hazards'], 'the site summary has only coverage, rating and hazard names');

if (is_file(dirname(__DIR__) . '/hazard-data/flood-100/index.json')) {
    $wet = QuickCheck::run($file($ok), 'House', 6.912, 122.09, $trust);
    check($wet['site']['covered'] && in_array($wet['site']['rating'], ['Low', 'Medium', 'High'], true) && in_array('Flooding', $wet['site']['hazards'], true), 'a flood-prone Zamboanga lot is named as flooding, with a rating');
    $coast = QuickCheck::run($file($ok), 'House', 6.905, 122.075, $trust);
    check($coast['site']['hazards'] === ['Storm surge'], 'a coastal lot is named as storm surge only');
    $far = QuickCheck::run($file($ok), 'House', 14.5995, 120.9842, $trust);
    check($far['site']['covered'] === false && $far['site']['rating'] === null, 'a lot outside the NOAH data is marked as not covered');
}
$missing = QuickCheck::run($file($ok), 'House', 6.91, 122.08, $trust, sys_get_temp_dir() . '/no-hazard-data-here');
check($missing['site']['covered'] === false && $missing['site']['hazards'] === [], 'missing hazard data never reads as "no hazard"');
echo "\n$checks checks passed\n";
