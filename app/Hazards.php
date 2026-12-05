<?php
declare(strict_types=1);
/**
 * Project NOAH hazard lookups shared by hazard.php (studio) and blueprint uploads (site assessment).
 * Data: hazard-data/ (or ARCHISPACE_HAZARD_DIR), built by tools/noah_to_cells.py. No remote API.
 * No polygon at a point means NOAH mapped no hazard there or has no coverage; never "low hazard".
 */
const RING_RADII = [100, 250, 500];   // metres around the lot
const SAMPLE_SPACING = 20;            // metres between sample points

// ---- Older single-file layout (lot point only). Boundary points count as inside.
function inRing(float $x,float $y,array $ring): bool {
    $inside=false; $n=count($ring); if ($n<4) return false;
    for ($i=0,$j=$n-1;$i<$n;$j=$i++) {
        [$ax,$ay]=$ring[$i]; [$bx,$by]=$ring[$j];
        $cross=($x-$ax)*($by-$ay)-($y-$ay)*($bx-$ax);
        if (abs($cross)<1e-10 && $x>=min($ax,$bx)-1e-10 && $x<=max($ax,$bx)+1e-10 && $y>=min($ay,$by)-1e-10 && $y<=max($ay,$by)+1e-10) return true;
        if (($ay>$y)!==($by>$y) && $x<($bx-$ax)*($y-$ay)/($by-$ay)+$ax) $inside=!$inside;
    } return $inside;
}
function inPolygon(float $x,float $y,array $rings): bool {
    if (!$rings || !inRing($x,$y,$rings[0])) return false;
    foreach (array_slice($rings,1) as $hole) if (inRing($x,$y,$hole)) return false;
    return true;
}
function inGeometry(float $x,float $y,array $g): bool {
    if (($g['type']??'')==='Polygon') return inPolygon($x,$y,$g['coordinates']);
    if (($g['type']??'')==='MultiPolygon') foreach ($g['coordinates'] as $p) if (inPolygon($x,$y,$p)) return true;
    return false;
}
function legacyLookup(string $path,string $file,float $lng,float $lat): array {
    $data=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    if (($data['type']??'')!=='FeatureCollection' || !is_array($data['features']??null)) throw new RuntimeException('Invalid FeatureCollection');
    $level=null;$depth=null;
    foreach ($data['features'] as $feature) {
        $props=$feature['properties']??[];
        if (!isset($props['level']) || !is_int($props['level']) || $props['level']<0 || $props['level']>3) throw new RuntimeException('Normalize hazard levels to integers 0-3');
        if (isset($feature['bbox']) && ($lng<$feature['bbox'][0] || $lat<$feature['bbox'][1] || $lng>$feature['bbox'][2] || $lat>$feature['bbox'][3])) continue;
        if (!inGeometry($lng,$lat,$feature['geometry']??[])) continue;
        if ($level===null || $props['level']>$level) {$level=$props['level'];$depth=null;}
        if ($props['level']===$level && isset($props['depth_m']) && is_numeric($props['depth_m']) && $props['depth_m']>=0) $depth=max($depth??0,(float)$props['depth_m']);
    }
    return ['status'=>$level===null?'no_coverage':'matched','level'=>$level,'depth_m'=>$depth,'dataset'=>$file,'modified'=>gmdate('c',filemtime($path)),'rings'=>null];
}

// ---- Cell layout
/** Rings of one cell, grouped by NOAH record: [[level, [[minX,minY,maxX,maxY,[x1,y1,...]], ...]], ...] */
function loadCell(string $dir,int $ix,int $iy): array {
    static $cache=[];
    $key="$dir/{$ix}_{$iy}";
    if (isset($cache[$key])) return $cache[$key];
    $path=$key.'.json';
    if (!is_file($path)) return $cache[$key]=[];
    $data=json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
    if (!is_array($data['f']??null)) throw new RuntimeException('Invalid hazard cell');
    $out=[];
    foreach ($data['f'] as $f) {
        if (!is_int($f['l']??null) || $f['l']<1 || $f['l']>3 || !is_array($f['r']??null)) throw new RuntimeException('Invalid hazard cell entry');
        $out[]=[$f['l'],$f['r']];
    }
    return $cache[$key]=$out;
}
/** Highest hazard level at a point, or 0 when no polygon covers it. */
function levelAt(string $dir,float $cell,float $x,float $y): int {
    $best=0;
    foreach (loadCell($dir,(int)floor($x/$cell),(int)floor($y/$cell)) as [$level,$rings]) {
        if ($level<=$best) continue;
        $odd=false;
        foreach ($rings as $r) {
            if ($x<$r[0] || $y<$r[1] || $x>$r[2] || $y>$r[3]) continue;
            $c=$r[4]; $n=count($c); $inside=false;
            for ($i=0,$j=$n-2;$i<$n;$j=$i,$i+=2) {
                $ay=$c[$i+1]; $by=$c[$j+1];
                if (($ay>$y)!==($by>$y) && $x<($c[$j]-$c[$i])*($y-$ay)/($by-$ay)+$c[$i]) $inside=!$inside;
            }
            if ($inside) $odd=!$odd;
        }
        if ($odd) $best=$level;
    }
    return $best;
}
function cellLookup(string $dir,float $lng,float $lat): array {
    $meta=json_decode(file_get_contents($dir.'/index.json'),true,8,JSON_THROW_ON_ERROR);
    $cell=$meta['cell_deg']??null;
    if (($meta['format']??'')!=='archispace-hazard-cells-1' || !is_numeric($cell) || $cell<=0) throw new RuntimeException('Unknown hazard data format');
    $cell=(float)$cell;
    $info=['dataset'=>(string)($meta['dataset']??basename($dir)),'converted'=>(string)($meta['converted']??'')];
    $bb=$meta['clip_bbox']??null;
    if (is_array($bb) && count($bb)===4 && ($lng<$bb[0] || $lat<$bb[1] || $lng>$bb[2] || $lat>$bb[3]))
        return ['status'=>'outside_area','level'=>null,'depth_m'=>null,'rings'=>null]+$info;
    $point=levelAt($dir,$cell,$lng,$lat);
    // Sample a 20 m grid over the 500 m circle; each ring summary covers the whole circle of that radius.
    $mLat=111320.0; $mLng=111320.0*cos(deg2rad($lat)); $max=max(RING_RADII); $steps=intdiv($max,SAMPLE_SPACING);
    $counts=[]; foreach (RING_RADII as $r) $counts[$r]=[0,0,0,0];
    for ($i=-$steps;$i<=$steps;$i++) for ($j=-$steps;$j<=$steps;$j++) {
        $dx=$i*SAMPLE_SPACING; $dy=$j*SAMPLE_SPACING; $d2=$dx*$dx+$dy*$dy;
        if ($d2>$max*$max) continue;
        $lv=levelAt($dir,$cell,$lng+$dx/$mLng,$lat+$dy/$mLat);
        foreach (RING_RADII as $r) if ($d2<=$r*$r) $counts[$r][$lv]++;
    }
    $rings=[];
    foreach (RING_RADII as $r) {
        [$n0,$n1,$n2,$n3]=$counts[$r]; $n=$n0+$n1+$n2+$n3;
        $rings[]=['radius_m'=>$r,'max_level'=>$n3?3:($n2?2:($n1?1:null)),
            'share'=>['none'=>round(100*$n0/$n),'low'=>round(100*$n1/$n),'medium'=>round(100*$n2/$n),'high'=>round(100*$n3/$n)]];
    }
    return ['status'=>$point?'matched':'no_coverage','level'=>$point?:null,'depth_m'=>null,'rings'=>$rings]+$info;
}


/** One NOAH layer at a point: cell layout first, then the older single-file layout, else unavailable. */
function hazardLayerAt(string $root, string $file, float $lng, float $lat): array {
    if (is_file("$root/$file/index.json")) return cellLookup("$root/$file", $lng, $lat);
    if (is_file("$root/$file.geojson")) return legacyLookup("$root/$file.geojson", $file, $lng, $lat);
    return ['status'=>'unavailable','level'=>null,'depth_m'=>null,'rings'=>null];
}

/**
 * Site risk for one layer, the same formula as the studio's readiness score (studio.php siteHazard):
 * the level at the lot counts most (low 15, medium 35, high 60 points) and the surroundings add up to 40 points
 * from the most affected circle (high counts fully, medium 0.6, low 0.3; weighted 1.0 / 0.8 / 0.6 for 100 / 250 / 500 m).
 */
function hazardLayerRisk(array $r): ?array {
    if (!in_array($r['status'] ?? '', ['matched','no_coverage'], true) || !is_array($r['rings'] ?? null)) return null;
    $lot = (int)($r['level'] ?? 0); $weight = [100=>1, 250=>.8, 500=>.6]; $idx = 0.0;
    foreach ($r['rings'] as $g) $idx = max($idx, ($weight[$g['radius_m']] ?? 0) * ($g['share']['high'] + .6*$g['share']['medium'] + .3*$g['share']['low']) / 100);
    $near = (int)round(40 * min(1, $idx));
    return ['lot'=>$lot, 'near'=>$near, 'risk'=>min(100, [0,15,35,60][$lot] + $near)];
}

/**
 * Screening assessment of a building lot from Project NOAH data, stored with each blueprint upload.
 * Floor height uses NOAH's flood hazard classes (ReadMe: low = knee-deep or less, medium = knee to neck,
 * high = above the neck, for a 5'6" adult; fast water can raise the class) taken as about 0.5 m and 1.5 m,
 * plus the studio's 0.3 m screening margin. It is a concept estimate, never a substitute for a licensed engineer.
 */
function siteAssessment(float $lat, float $lng, ?string $root = null): array {
    $root ??= getenv('ARCHISPACE_HAZARD_DIR') ?: dirname(__DIR__) . '/hazard-data';
    $files = ['flood-100'=>'Flood, 100-year rain', 'flood-25'=>'Flood, 25-year rain', 'flood-5'=>'Flood, 5-year rain', 'landslide'=>'Landslide',
              'surge-1'=>'Storm surge advisory 1 (storm tide up to 2 m)', 'surge-2'=>'Storm surge advisory 2 (up to 3 m)',
              'surge-3'=>'Storm surge advisory 3 (up to 4 m)', 'surge-4'=>'Storm surge advisory 4 (over 4 m)'];
    $layers = [];
    foreach ($files as $file => $label) {
        $r = hazardLayerAt($root, $file, $lng, $lat);
        $risk = hazardLayerRisk($r);
        $layers[$file] = ['label'=>$label, 'status'=>$r['status'], 'known'=>$risk !== null, 'lot'=>$risk['lot'] ?? null, 'near'=>$risk['near'] ?? null,
                          'risk'=>$risk['risk'] ?? null, 'rings'=>$r['rings'] ?? null, 'dataset'=>$r['dataset'] ?? $file];
    }
    // Readiness uses the design scenarios: 100-year flood, landslide and the strongest storm-surge advisory.
    $design = array_filter([$layers['flood-100'], $layers['landslide'], $layers['surge-4']], fn($l) => $l['known']);
    $risk = $design ? max(array_column($design, 'risk')) : null;
    $words = ['no mapped','low','medium','high'];
    $flood = $layers['flood-100']; $surge = $layers['surge-4']; $slide = $layers['landslide'];
    // Water class at the lot: the worse of the 100-year flood and the strongest surge. A lot with no mapped flood
    // but medium/high flooding within 100 m is treated as low, since NOAH's 10 m grid can miss a single lot.
    $water = null; $basis = '';
    foreach ([['flood-100','100-year flood'],['surge-4','storm surge advisory 4']] as [$k,$name]) {
        $l = $layers[$k]; if (!$l['known']) continue;
        if ($water === null || $l['lot'] > $water) { $water = $l['lot']; $basis = $name; }
    }
    $near100 = 0; foreach ((array)$flood['rings'] as $g) if (($g['radius_m'] ?? 0) === 100) $near100 = (int)($g['max_level'] ?? 0);
    $nearOnly = $water === 0 && $near100 >= 2;
    if ($nearOnly) $water = 1;
    $floorPlans = [
        0 => [0.3, 'Conventional shallow foundation (spread footings) with the floor slab on a raised plinth and good site drainage.'],
        1 => [0.8, 'Raised slab on compacted fill, or a stem-wall (plinth) foundation, so the finished floor sits above knee-deep water. Keep outlets and the electrical panel above that line.'],
        2 => [1.8, 'Elevated floor on reinforced-concrete columns or piers, or a raised podium. Use the ground level only for parking, storage or flood-resistant finishes.'],
        3 => [2.5, 'Elevated (stilt) construction on deep pile or pier foundations designed for deep, fast water. Get a site-specific flood study from a licensed engineer first, and consider another site.'],
    ];
    $floor = $water === null
        ? ['min_m'=>null, 'level'=>null, 'basis'=>'No Project NOAH flood data for this location.', 'foundation'=>'Ask the city or municipal disaster office (CDRRMO/MDRRMO) for the local flood level before fixing the floor height. As a minimum, keep the floor on a 0.3 m plinth with good drainage.']
        : ['min_m'=>$floorPlans[$water][0], 'level'=>$water, 'basis'=>$nearOnly ? 'No mapped flood at the lot itself, but medium or high flooding within 100 m.' : ucfirst($words[$water]).' hazard at the lot in the '.$basis.'.', 'foundation'=>$floorPlans[$water][1]];
    $advice = [];
    if ($layers['flood-5']['known'] && $layers['flood-5']['lot'] > 0) $advice[] = 'Floods reach the lot even in the 5-year rain scenario, so expect frequent flooding: use flood-resistant materials below the floor line.';
    if ($flood['known'] && $flood['near'] >= 10) $advice[] = 'Land around the lot floods in the 100-year scenario: check that the access road and evacuation route stay passable.';
    if ($slide['known'] && $slide['lot'] >= 3) $advice[] = 'High landslide hazard at the lot: building is not advisable without a geotechnical engineer\'s clearance.';
    elseif ($slide['known'] && ($slide['lot'] >= 1 || $slide['near'] >= 10)) $advice[] = 'Landslide hazard at or near the lot: get a soil and slope investigation, and plan slope protection, retaining walls and surface drainage.';
    $maxSurge = 0; foreach (['surge-1','surge-2','surge-3','surge-4'] as $i => $k) if ($layers[$k]['known'] && $layers[$k]['lot'] > 0 && !$maxSurge) $maxSurge = $i + 1;
    if ($maxSurge) $advice[] = "Storm surge reaches the lot from advisory $maxSurge: keep an inland evacuation route and secure the roof and openings against typhoon winds.";
    $advice[] = 'Earthquake hazards (PHIVOLCS active faults, liquefaction) are not included in this check.';
    return ['version'=>1, 'assessed_at'=>time(), 'lat'=>round($lat, 6), 'lng'=>round($lng, 6), 'layers'=>$layers, 'covered'=>(bool)$design,
            'risk'=>$risk, 'readiness'=>$risk === null ? null : 100 - $risk, 'rating'=>$risk === null ? null : ($risk >= 60 ? 'High' : ($risk >= 30 ? 'Medium' : 'Low')),
            'floor'=>$floor, 'advice'=>$advice, 'source'=>'Project NOAH and contributors', 'license'=>'ODbL 1.0'];
}
