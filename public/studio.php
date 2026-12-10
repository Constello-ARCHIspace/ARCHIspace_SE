<?php
/**
 * ARCHIspace — Design studio.
 * Run with: php -S localhost:8000 -t public
 * Then open: http://localhost:8000/studio.php
 *
 * PHP renders the page; browser-side JavaScript and Three.js power the
 * interactive designer. Existing project storage and JSON export are retained.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
$currentUser = requireStaff();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$appTitle = 'Design Studio';
$defaultProjectName = 'Untitled house';
// Opened from a submission page (studio.php?submission=ID): the studio loads that snapshot for its owner.
$fromSubmission = null;
$sid = $_GET['submission'] ?? null;
if (is_string($sid) && preg_match('/^[0-9]{1,10}$/D', $sid)) {
    require_once dirname(__DIR__) . '/app/Projects.php';
    $q = $db->prepare('SELECT id,name,kind,owner_request,status,assigned_to,version FROM projects WHERE id=? AND owner_id=?');
    $q->execute([(int)$sid, (int)$currentUser['id']]);
    if ($row = $q->fetch(PDO::FETCH_ASSOC)) $fromSubmission = ['id' => (int)$row['id'], 'name' => $row['name'], 'kind' => $row['kind'], 'request' => $row['owner_request'], 'version' => (int)$row['version'], 'editable' => ProjectSubmission::editableStatus($db, $row)];
}
function htmlEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title><?= htmlEscape($appTitle) ?></title>
<link href="assets/fonts.css" rel="stylesheet"><link rel="stylesheet" href="assets/theme.css">
<style>
:root{--bg:#090d12;--panel:#10151c;--panel2:#161d27;--panel3:#1d2633;--line:#222c3a;--line2:#2f3b4e;--text:#e9eef5;--muted:#8592a6;--accent:#f2b84b;--accent2:#4fd1c5;--danger:#ff6b7a;--r:10px;--mono:'IBM Plex Mono',ui-monospace,Menlo,monospace}
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;background:var(--bg);color:var(--text);font:13px/1.45 Inter,system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;overflow:hidden;-webkit-font-smoothing:antialiased}
button,input,select{font:inherit;color:inherit}
button{cursor:pointer;border:1px solid var(--line2);background:var(--panel3);border-radius:8px;padding:7px 11px;transition:.15s;white-space:nowrap}
button:hover{border-color:#52627b;background:#243041}
button:active{transform:translateY(1px)}
button.on,button.primary{background:var(--accent);border-color:var(--accent);color:#17120a;font-weight:650}
button.primary:hover,button.on:hover{background:#ffc965}
button.ghost{background:transparent;border-color:transparent;color:var(--muted)}
button.ghost:hover{color:var(--text);background:var(--panel3)}
button.danger{color:#ffb3bb}
button:disabled{opacity:.35;cursor:default}
.shell{display:grid;grid-template-rows:56px minmax(0,1fr);height:100vh;height:100dvh}
header{display:flex;align-items:center;gap:10px;padding:0 14px;background:var(--panel);border-bottom:1px solid var(--line);z-index:30}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;letter-spacing:.2px;font-size:15px}
.logo{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:linear-gradient(135deg,var(--accent),#ff8f5a);color:#1a1206}
.brand small{display:block;font-size:8.5px;letter-spacing:2.2px;color:var(--muted);font-weight:500;margin-top:-2px}
.sep{width:1px;height:24px;background:var(--line2);margin:0 4px}
#projName{background:transparent;border:1px solid transparent;border-radius:8px;padding:6px 9px;width:210px;font-weight:600;color:var(--text)}
#projName:hover,#projName:focus{border-color:var(--line2);background:var(--panel2);outline:none}
.sp{flex:1}
.hgroup{display:flex;gap:6px;align-items:center}
details.menu{position:relative}
details.menu>summary{list-style:none;cursor:pointer;border:1px solid var(--line2);background:var(--panel3);border-radius:8px;padding:7px 11px}
details.menu>summary::-webkit-details-marker{display:none}
details.menu[open]>summary{border-color:var(--accent)}
.menu-list{position:absolute;right:0;top:40px;background:var(--panel2);border:1px solid var(--line2);border-radius:10px;padding:6px;min-width:170px;box-shadow:0 18px 50px #000a;z-index:50;display:flex;flex-direction:column;gap:2px}
.menu-list button{text-align:left;border:0;background:transparent}
.menu-list button:hover{background:var(--panel3)}
.only-small{display:none}
.app{display:grid;grid-template-columns:292px minmax(0,1fr) 292px;min-height:0}
.side{background:var(--panel);overflow:auto;min-height:0;scrollbar-width:thin;scrollbar-color:#2c3a4e transparent}
.left{border-right:1px solid var(--line)}
.right{border-left:1px solid var(--line);padding:12px}
.tabs{display:flex;gap:4px;padding:10px 10px 0;position:sticky;top:0;background:var(--panel);z-index:3}
.tab{flex:1;border:0;border-bottom:2px solid var(--line);background:transparent;border-radius:0;padding:9px 4px;color:var(--muted);font-weight:600;font-size:12px}
.tab.on{background:transparent;color:var(--accent);border-bottom-color:var(--accent)}
.pane{display:none;padding:12px}.pane.on{display:block}
.sect{margin-bottom:18px}
.stitle{font-size:10px;letter-spacing:1.6px;text-transform:uppercase;font-weight:700;color:var(--muted);margin:0 0 9px;display:flex;align-items:center;gap:8px}
.stitle::after{content:"";flex:1;height:1px;background:var(--line)}
.tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.tile{display:flex;flex-direction:column;align-items:center;gap:4px;padding:8px 4px 7px;background:var(--panel2);border:1px solid var(--line);border-radius:10px;font-size:10.5px;color:#c9d4e3}
.tile:hover{border-color:var(--accent);background:var(--panel3)}
.tile canvas{width:44px;height:44px}
.tile small{color:var(--muted);font-size:9.5px;font-family:var(--mono)}
.subhead{font-size:11px;color:#b5c2d6;margin:11px 0 6px;font-weight:600}
.field{margin:11px 0}
.field label{display:flex;justify-content:space-between;color:var(--muted);font-size:11.5px;margin-bottom:5px}
.field output{color:var(--text);font-family:var(--mono);font-size:11px}
input[type=range]{width:100%;accent-color:var(--accent);height:18px}
select,input[type=text],input[type=number]{width:100%;background:#0b1118;border:1px solid var(--line2);border-radius:8px;padding:7px 9px}
select:focus,input:focus{outline:none;border-color:var(--accent)}
input[type=color]{width:100%;height:32px;padding:2px;background:#0b1118;border:1px solid var(--line2);border-radius:8px;cursor:pointer}
.row{display:flex;gap:6px}.row>*{flex:1}
.chips{display:flex;gap:6px;flex-wrap:wrap}.chips button{padding:5px 9px;font-size:11.5px}
.help{color:var(--muted);font-size:11px;line-height:1.55}
.workspace{display:flex;flex-direction:column;min-width:0;min-height:0}
.toolbar{display:flex;gap:8px;align-items:center;padding:8px 10px;background:var(--panel);border-bottom:1px solid var(--line);flex-wrap:wrap}
.seg{display:flex;background:#0b1118;border:1px solid var(--line);border-radius:10px;padding:3px;gap:2px}
.seg button{border:0;background:transparent;padding:5px 11px;font-size:12px;color:var(--muted);border-radius:7px}
.seg button:hover{color:var(--text);background:transparent}
.seg button.on{background:var(--accent);color:#17120a}
.canvas-wrap{position:relative;flex:1;min-height:0;overflow:hidden;background:#0a1018}
canvas#view3d,canvas#plan2d{position:absolute;inset:0;width:100%;height:100%;display:block;touch-action:none}
canvas#plan2d{display:none;cursor:default}
.hud{position:absolute;left:12px;top:12px;pointer-events:none;background:#0c121bd9;backdrop-filter:blur(8px);border:1px solid var(--line2);border-radius:10px;padding:8px 12px;max-width:min(430px,70%)}
.hud b{display:block;font-size:12px}.hud span{color:var(--muted);font-size:11px}
.pills{position:absolute;left:12px;bottom:12px;display:flex;gap:6px;flex-wrap:wrap;pointer-events:none}
.pill{background:#0c121bd9;backdrop-filter:blur(8px);border:1px solid var(--line2);border-radius:8px;padding:5px 9px;font-size:10.5px;font-family:var(--mono);color:#cfdbea}
.coords{position:absolute;right:12px;bottom:12px;pointer-events:none}
.simbar{position:absolute;right:12px;top:12px;display:none;background:#0d2a37e6;border:1px solid #2c7d93;border-radius:10px;padding:7px 11px;font-size:11.5px;color:#bff0ff}
.toast{position:absolute;left:50%;top:14px;transform:translateX(-50%) translateY(-20px);opacity:0;transition:.25s;background:#12261fee;border:1px solid #2f8a6e;border-radius:10px;padding:8px 14px;pointer-events:none;z-index:6;max-width:80%}
.toast.show{opacity:1;transform:translateX(-50%)}
.foot{padding:6px 12px;border-top:1px solid var(--line);background:var(--panel);color:#6f7d92;font-size:10px}
.card{background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:11px}
.card h3{margin:0 0 10px;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#b5c2d6}
.stat{display:flex;justify-content:space-between;color:var(--muted);margin:6px 0;font-size:12px}.stat b{color:var(--text);font-family:var(--mono);font-weight:500}
.empty{color:var(--muted);font-size:12px;padding:6px 0;line-height:1.6}
.chip{display:inline-block;font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#2a3547;color:var(--accent)}
.insp-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0}
.if span{display:block;color:var(--muted);font-size:10.5px;margin-bottom:3px}
.if.full{grid-column:1/-1}
.btnrow{display:flex;gap:6px;margin-top:6px}.btnrow button{flex:1;padding:7px 4px;font-size:12px}
.list{display:flex;flex-direction:column;gap:5px;max-height:260px;overflow:auto}
.li{display:flex;align-items:center;gap:8px;padding:6px 8px;background:#0d131b;border:1px solid var(--line);border-radius:8px;cursor:pointer;font-size:12px}
.li:hover{border-color:var(--line2)}.li.sel{border-color:var(--accent);background:#211b0d}
.li i{width:8px;height:22px;border-radius:4px;flex-shrink:0}.li div{flex:1;min-width:0}.li small{display:block;color:var(--muted);font-size:10.5px}
.li button{padding:2px 7px;font-size:11px}
.padgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;width:132px;margin:8px auto 0}
.padgrid button{padding:7px 0}.padgrid .u{grid-column:2}.padgrid .l{grid-column:1;grid-row:2}.padgrid .d{grid-column:2;grid-row:2}.padgrid .r{grid-column:3;grid-row:2}
.sim{margin-top:10px;font-size:11.5px;line-height:1.6;color:#c4d0e0}
.sim b{color:var(--accent)}.sim .bad{color:#ffb3bb}.sim .ok{color:#8fe3b8}
.modal{display:none;position:fixed;inset:0;z-index:100;background:#03070dd9;backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:18px}
.modal.open{display:flex}
.mbox{width:min(980px,100%);max-height:92vh;overflow:auto;background:var(--panel);border:1px solid var(--line2);border-radius:18px;padding:22px;box-shadow:0 30px 120px #000c}
.mhead{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px}
.mhead h2{margin:0 0 3px;font-size:20px}
.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px}
.gcard{background:var(--panel2);border:1px solid var(--line);border-radius:14px;overflow:hidden;transition:.2s}
.gcard:hover{border-color:var(--accent);transform:translateY(-2px)}
.gcard canvas{width:100%;height:150px;display:block;background:#0b1118}
.ginfo{padding:12px}.ginfo h3{margin:0 0 3px;font-size:14px}.ginfo p{margin:0 0 10px;color:var(--muted);font-size:11.5px;min-height:32px}
.tags{display:flex;gap:5px;margin-bottom:10px;flex-wrap:wrap}.tags span{font-size:10px;font-family:var(--mono);background:#243041;color:#b9cbe0;border-radius:5px;padding:2px 6px}
/* multi-storey */
.fit-status{font-size:11.5px;line-height:1.5;padding:7px 9px;border-radius:8px;margin:2px 0 8px;display:none}.fit-status.ok{display:block;background:#e7f5ee;color:#185c42}.fit-status.warn{display:block;background:#f5eddf;color:#6b4a12}
.if.chk{display:flex;align-items:center;gap:8px;font-size:12.5px}.if.chk input{width:auto}
.floor-row{display:flex;gap:6px;align-items:center;margin-bottom:8px}.floor-row select{flex:1}
.floor-actions{display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;margin:8px 0}.floor-actions button{padding:6px 4px;font-size:11.5px}
#floorSelect{width:auto;min-width:118px;padding:5px 8px}
.show-pick{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600}.show-pick select{width:auto;min-width:150px;padding:5px 8px}
/* blueprint upload styles */
.bp-dropzone{border:2px dashed var(--line2);border-radius:14px;padding:28px 16px;text-align:center;transition:.2s;cursor:pointer;background:transparent}
.bp-dropzone:hover,.bp-dropzone.dragover{border-color:var(--accent);background:#f2b84b0a}
.bp-dropzone svg{display:block;margin:0 auto 10px;opacity:.45}
.bp-dropzone .bp-title{font-weight:600;font-size:13px;margin-bottom:4px}
.bp-dropzone .bp-sub{color:var(--muted);font-size:11px}
.bp-item{display:flex;align-items:center;gap:10px;padding:9px 10px;background:var(--panel2);border:1px solid var(--line);border-radius:10px;margin-bottom:8px;transition:.15s}
.bp-item:hover{border-color:var(--line2)}
.bp-item .bp-thumb{width:48px;height:48px;border-radius:8px;object-fit:cover;background:#0b1118;flex-shrink:0}
.bp-item .bp-info{flex:1;min-width:0}
.bp-item .bp-info .bp-name{font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bp-item .bp-info .bp-meta{font-size:10.5px;color:var(--muted);margin-top:2px}
.bp-item .bp-toggle{padding:4px 8px;font-size:10px;border-radius:6px}
.bp-item .bp-toggle.on{background:var(--accent);border-color:var(--accent);color:#17120a}
.bp-item .bp-remove{padding:4px 8px;font-size:11px;color:#ffb3bb;background:transparent;border-color:transparent}
.bp-item .bp-remove:hover{background:#ff6b7a22}
.bp-item .bp-suggest{padding:4px 7px;font-size:12px;color:var(--accent);background:transparent;border-color:transparent}
.bp-item .bp-suggest:hover{border-color:var(--accent)}
.bp-controls{margin-top:6px}
.bp-badge{display:inline-flex;align-items:center;gap:5px;font-size:9.5px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:3px 8px;border-radius:5px;margin-bottom:6px}
.bp-badge.house{background:#1a3a5e;color:#6dbbf5}
.bp-badge.lot{background:#2a4e3a;color:#7fd4a1}
/* Blueprint-assisted concept suggestion: compare before applying */
.suggest-intro{color:var(--muted);font-size:12px;line-height:1.6;margin:0 0 14px}
.suggest-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:15px}
.suggest-card{background:var(--panel2);border:1px solid var(--line2);border-radius:12px;overflow:hidden}
.suggest-card.proposed{border-color:var(--action)}
.suggest-card-title{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;font-size:12px;font-weight:700}
.suggest-card canvas{display:block;width:100%;height:auto;aspect-ratio:13/8;background:#101821}
.suggest-card .suggest-meta{padding:10px 12px;font-size:11px;color:var(--muted);line-height:1.55}
.suggest-actions{display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;margin-top:14px}
.suggest-actions button{min-width:165px}
.suggest-note{padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:#111b26;font-size:11px;color:#bac8d8;line-height:1.6}
@media(max-width:640px){.suggest-grid{grid-template-columns:1fr}.suggest-actions button{flex:1;min-width:130px}}
@media(max-width:1180px){
 .app{grid-template-columns:276px minmax(0,1fr)}
 .right{position:fixed;right:0;top:56px;bottom:0;width:310px;transform:translateX(105%);transition:.25s;z-index:40;box-shadow:-20px 0 60px #000a}
 .right.open{transform:none}
 .only-small{display:inline-block}
}
@media(max-width:820px){
 .app{grid-template-columns:1fr}
 .left{position:fixed;left:0;top:56px;bottom:0;width:310px;transform:translateX(-105%);transition:.25s;z-index:40;box-shadow:20px 0 60px #000a}
 .left.open{transform:none}
 #projName{width:120px}.brand small,.hide-s{display:none}
 .toolbar{gap:6px}.seg button{padding:5px 8px}
}
.lm-bar{align-items:center;margin-bottom:6px}
.lm-link{font-size:11.5px;color:var(--accent2)}
.lotmap{position:relative;height:230px;margin:8px 0 6px;border:1px solid var(--line2);border-radius:var(--r);overflow:hidden;background:#dfe3dc;cursor:grab;touch-action:none;user-select:none}
.lotmap.dragging{cursor:grabbing}
.lotmap:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.lm-tiles{position:absolute;inset:0}
.lm-tiles img{position:absolute;width:256px;height:256px;max-width:none;pointer-events:none}
.lotmap.big{position:fixed;left:272px;top:174px;right:12px;bottom:12px;height:auto;margin:0;z-index:60;box-shadow:0 10px 40px #0008}
@media(max-width:800px){.lotmap.big{left:10px;top:70px;right:10px;bottom:10px}}
.lm-pin.onlot{opacity:.75}
.lm-check{display:flex;gap:6px;align-items:flex-start;margin:8px 0;cursor:pointer}
.lm-check input{margin:2px 0 0;flex:none}
.sw{display:inline-block;width:10px;height:10px;border:1px solid #0003;border-radius:2px;vertical-align:-1px}
#northArrow{position:absolute;right:14px;top:14px;width:46px;height:46px;border-radius:50%;background:#fffd;border:1px solid #0003;box-shadow:0 1px 4px #0004;z-index:4;pointer-events:none}
#northArrow svg{width:100%;height:100%;display:block}
#gmAttr{position:absolute;right:0;bottom:0;padding:1px 6px;font-size:10px;background:#fffd;color:#333;z-index:4}
#gmAttr a{color:#245}
.lm-tiles img.err{visibility:hidden}
.lm-haz{position:absolute;inset:0;pointer-events:none}
.lm-rings{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;overflow:visible}
.lm-pin{position:absolute;width:22px;height:22px;margin:-26px 0 0 -11px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:var(--danger);border:2px solid #fff;box-shadow:0 2px 6px #0007;cursor:move;z-index:2}
.lm-zoom{position:absolute;top:6px;right:6px;display:flex;flex-direction:column;gap:3px;z-index:3}
.lm-zoom button{width:26px;height:26px;padding:0;text-align:center;font-size:15px;line-height:1;background:#fffe;color:#1b2430;border-color:#0003}
.lm-attr{position:absolute;right:0;bottom:0;padding:1px 5px;font-size:9.5px;background:#fffd;color:#333;z-index:3}
.lm-attr a{color:#245}
.help.warn{color:var(--accent)}
.hz{width:100%;margin:8px 0 4px;border-collapse:collapse;font-size:11px}
.hz th,.hz td{padding:4px 3px;border-bottom:1px solid var(--line2);text-align:center;white-space:nowrap}
.hz th{font-weight:600;color:var(--muted)}
.hz th:first-child{text-align:left}
.hz td b{font-weight:700}
.hz .l0{color:var(--muted)}
.hz .l2{color:var(--accent)}
.hz .l3{color:var(--danger)}
.hz .l3 b::after{content:" ▲"}
</style>
<link rel="stylesheet" href="assets/studio.css"><script src="assets/studio-ui.js" defer></script><link rel="stylesheet" href="assets/report.css">
</head>
<body>
<div class="shell">
<header>
  <a class="brand" href="dashboard.php" aria-label="Archispace workspace"><span class="studio-symbol"><img src="assets/figma/studio-imgArchispaceMark.svg" alt=""></span><span>archispace</span></a>
  <div class="sep"></div>
  <input id="projName" type="text" maxlength="48" aria-label="Project name" value="<?= htmlEscape($defaultProjectName) ?>"><span id="cloudState" class="cloud-state" role="status" title="Where this design is saved"></span>
  <div class="hgroup"><button id="undoBtn" class="ghost icon-button" title="Undo (Ctrl+Z)" aria-label="Undo"><img src="assets/figma/studio-imgUndo2.svg" alt=""></button><button id="redoBtn" class="ghost icon-button" title="Redo (Ctrl+Shift+Z)" aria-label="Redo"><img src="assets/figma/studio-imgRedo2.svg" alt=""></button></div>
  <div class="sp"></div>
  <button id="toolsToggle" class="only-small">☰ Tools</button>
  <button id="inspToggle" class="only-small">◧ Inspector</button>
  <div class="studio-actions" role="group" aria-label="Project actions">
    <details class="menu" id="workspaceMenu"><summary>Workspace</summary>
      <div class="menu-list">
        <button id="loadBtn">Open saved designs</button>
        <button id="galleryBtn">Sample designs</button>
        <button id="resetBtn" class="danger">Reset current project</button>
        <form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>"><button type="submit">Sign out</button></form>
      </div>
    </details>
    <details class="menu" id="reviewMenu"><summary>Review</summary><div class="menu-list"><button id="submitReviewBtn">Submit for review</button><a href="profile.php#submissions">My submissions</a><?php if ($currentUser['role'] !== 'user'): ?><a href="<?= esc(accountHome($currentUser)) ?>">Staff dashboard</a><?php endif; ?></div></details>
    <details class="menu" id="exportMenu"><summary>Export</summary><div class="menu-list"><button id="exportJson">Project file (.json)</button><button id="exportPng">Current view (.png)</button><button id="exportReport">Readiness report (print / PDF)</button></div></details>
    <button id="saveBtn" class="primary" title="Save to My designs (Ctrl+S)">Save</button>
  </div>
  <input type="file" id="loadFile" accept=".json,application/json" hidden>
</header>
<nav class="workflow" aria-label="Planning steps"><span class="workflow-label">RESIDENTIAL / CONCEPT PLAN</span><button data-step="blueprint"><span>01</span>Import blueprint</button><button data-step="design" class="active" aria-current="step"><span>02</span>Design site</button><button data-step="simulate"><span>03</span>Simulate</button><button data-step="readiness"><span>04</span>Review readiness</button><button class="quick-guide" id="quickGuide" data-tour-key="<?= esc('archispace-tour-v1-' . $currentUser['public_id']) ?>"><img src="assets/figma/studio-imgCircleHelp.svg" alt="">Quick guide</button><a class="studio-help" href="help.php" target="_blank" rel="noopener" title="Opens in a new tab">Help</a></nav>
<div class="app">
<aside class="side left" id="left">
  <div class="tabs"><button class="tab on" data-tab="build">Build</button><button class="tab" data-tab="site">Site</button><button class="tab" data-tab="env">Environment</button></div>

  <div class="pane on" data-pane="build">
    <details class="sect" name="studio-build" open><summary>Add rooms</summary><div class="tiles" id="roomPalette"></div></details>
    <details class="sect" name="studio-build"><summary>Building and floors</summary>
      <div class="field"><label for="buildingKind">Building type</label><select id="buildingKind"><option>House</option><option>Commercial</option><option>Mixed use</option></select></div>
      <div class="field" id="houseStyleField"><label for="houseStyle">House style</label><select id="houseStyle"></select></div>
      <div class="field" id="categoryField"><label for="buildingCategory">Category</label><select id="buildingCategory"></select></div>
      <div class="field" id="structureField"><label for="buildingStructure">How it's built</label><select id="buildingStructure"></select></div>
      <div class="floor-row"><select id="floorPanelSelect" aria-label="Floor being edited"></select></div>
      <div class="floor-actions"><button id="addFloorBtn" title="Add an empty floor on top">+ Add floor</button><button id="copyFloorBtn" title="Copy this floor's rooms and fixtures to a new top floor">⧉ Copy floor</button><button id="removeFloorBtn" class="danger" title="Remove this floor and everything on it">Remove</button></div>
      <div id="fitStatus" class="fit-status" role="status"></div>
      <div class="field" id="floorUseField"><label for="floorUse">Use of this floor</label><select id="floorUse"></select></div>
      <div class="field"><label for="floorHeight">Floor height (m) <output id="floorHeightOut"></output></label><input id="floorHeight" type="number" min="2.2" max="6" step="0.1" placeholder="Uses wall height"></div>
      <p class="help" id="floorHelp">Each floor sits one floor height plus a slab above the floor below. Leave the height empty to use the wall height in Site. Rooms and fixtures are added to the floor shown here.</p>
    </details>
    <details class="sect" name="studio-build"><summary>Furniture, fixtures and landscape</summary><div id="objPalette"></div>
      <p class="help" style="margin-top:10px">Doors and windows snap to the nearest wall and cut a real opening. Moving a room carries its furniture and openings with it.</p></details>
    <details class="sect" name="studio-build"><summary>Design versions</summary><p class="help" id="versionHelp"></p><div class="ver-save"><input id="versionName" maxlength="60" placeholder="Version name" title="For example: Option A – open kitchen" aria-label="Version name"><button id="saveVersionBtn">Save version</button></div><div id="versionPick"><select id="versionList" aria-label="Saved versions"></select><div class="btnrow"><button id="restoreVersion">Restore</button><button id="deleteVersion" class="danger">Delete</button></div></div></details>
  </div>

  <div class="pane" data-pane="site">
    <details class="sect" name="studio-site" open><summary>Blueprints</summary>
      <div id="bpList"></div>
      <div class="bp-dropzone" id="bpDropzone">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <div class="bp-title">Upload Blueprint</div>
        <div class="bp-sub">Drag &amp; drop or click · JPG, PNG, PDF, SVG</div>
      </div>
      <input type="file" id="bpFileInput" accept="image/*,.pdf,.svg" multiple hidden>
      <p class="help" style="margin-top:8px">Upload house or lot blueprints to overlay on the floor plan. Adjust opacity and scale to trace your design.</p>
    </details>
    <details class="sect" name="studio-site"><summary>Lot location and hazards</summary>
      <form class="lm-search" id="lmSearch" role="search" novalidate><label for="lmQuery">Find the lot by address</label><div class="row"><input id="lmQuery" type="search" maxlength="200" placeholder="Street, barangay, landmark or city" autocomplete="off" spellcheck="false"><button type="submit" id="lmSearchBtn">Search</button></div></form>
      <div id="lmResultsBox" hidden><ul id="lmResults" class="lm-results" aria-label="Places found"></ul><p class="help">Search by OpenStreetMap Nominatim · © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors</p></div>
      <div class="row lm-bar"><button id="useLocation" type="button">Use my location</button><a id="openInMap" class="lm-link" target="_blank" rel="noopener" hidden>Open in map</a></div>
      <div id="locStatus" class="help" role="status">Use this when you are standing on the lot, or click the map to place the pin.</div>
      <div class="lotmap" id="lotMap" tabindex="0" role="application" aria-label="Lot map. Drag to move the map, click to place the lot pin, plus and minus keys to zoom.">
        <div class="lm-tiles" id="lmTiles"></div>
        <canvas class="lm-haz" id="lmHaz" aria-hidden="true"></canvas>
        <svg class="lm-rings" id="lmRings" aria-hidden="true"></svg>
        <div class="lm-pin" id="lmPin" title="Drag onto your lot" hidden></div>
        <div class="lm-zoom"><button id="lmIn" type="button" aria-label="Zoom in">+</button><button id="lmOut" type="button" aria-label="Zoom out">−</button><button id="lmBig" type="button" aria-label="Larger map" title="Larger map">⤢</button></div>
        <div class="lm-attr">© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors</div>
      </div>
      <p class="help">Click the map or drag the pin onto the middle of your lot. Rings show 100 m, 250 m and 500 m around the pin.</p>
      <div class="field"><label for="lotBearing">Lot direction <output id="lotBearingOut"></output></label><input type="range" id="lotBearing" min="0" max="359" step="1" value="0"></div>
      <div class="row lm-bar"><button id="lmFit" type="button">Zoom to lot</button></div>
      <label class="help lm-check"><input type="checkbox" id="mapGround" checked> Show the street map around the lot in the 2D plan and 3D model</label>
      <p class="help" id="gmElevNote" role="status"></p>
      <div class="field"><label for="hazardOverlay">Hazard colours on the map</label><select id="hazardOverlay"><option value="off">Off</option><option value="flood">Flood</option><option value="landslide">Landslide</option><option value="surge">Storm surge</option></select></div>
      <p class="help" id="hzLegend" hidden><span class="sw" style="background:#eab30890"></span> low&ensp;<span class="sw" style="background:#f9731690"></span> medium&ensp;<span class="sw" style="background:#dc262690"></span> high · NOAH hazard areas within about 600 m</p>
      <div class="help" id="hzOverlayNote" role="status"></div>
      <p class="help" id="lotMapHelp">The blue outline is your lot and the green shapes are the house, drawn to scale at the pin. The short tick marks the top edge of the 2D plan. Turn the lot until it lines up with the street.</p>
      <div class="row"><div class="field"><label for="siteLat">Latitude</label><input id="siteLat" type="number" min="-90" max="90" step="any"></div><div class="field"><label for="siteLng">Longitude</label><input id="siteLng" type="number" min="-180" max="180" step="any"></div></div>
      <div class="field"><label for="hazardPeriod">Flood return period</label><select id="hazardPeriod"><option>5</option><option>25</option><option selected>100</option></select></div>
      <div class="field"><label for="surgeScenario">Storm surge scenario</label><select id="surgeScenario"><option>1</option><option>2</option><option>3</option><option selected>4</option></select></div>
      <button id="fetchHazard">Check location</button><div id="hazardStatus" class="help" role="status">No location checked.</div><div id="hazardRings"></div>
      <p class="help">Project NOAH and contributors. Beta screening of the lot point and the land within 100 m, 250 m and 500 m; coverage varies (including gaps in 100-year flood data for Tawi-Tawi). NOAH does not assess earthquakes; obtain PHIVOLCS active-fault and liquefaction information separately. <a href="https://noah.up.edu.ph/know-your-hazards" target="_blank" rel="noopener">NOAH</a> · <a href="https://hazardhunter.georisk.gov.ph/" target="_blank" rel="noopener">HazardHunterPH</a></p>
    </details><details class="sect" name="studio-site"><summary>Plot dimensions</summary>
      <div class="field"><label>Width <output></output></label><input type="range" data-s="site.width" data-a="r" data-u=" m" min="12" max="60" step="1"></div>
      <div class="field"><label>Depth <output></output></label><input type="range" data-s="site.depth" data-a="r" data-u=" m" min="12" max="60" step="1"></div>
    </details>
    <details class="sect" name="studio-site"><summary>Terrain</summary>
      <div class="field"><label>Hill height <output></output></label><input type="range" data-s="site.hills" data-a="r" data-u=" m" min="0" max="6" step="0.1"></div>
      <div class="field"><label>Hill frequency <output></output></label><input type="range" data-s="site.scale" data-a="r" data-u="×" min="0.4" max="2.4" step="0.1"></div>
      <div class="field"><label>Ground elevation <output></output></label><input type="range" data-s="site.ground" data-a="r" data-u=" m" min="-2" max="4" step="0.1"></div>
      <div class="field"><label>Ground material</label><select data-s="site.material" data-a="r"><option value="grass">Grass</option><option value="sand">Sand</option><option value="stone">Stone</option><option value="soil">Soil</option><option value="snow">Snow</option></select></div>
      <button id="shuffleBtn" style="width:100%">⟳ Reshuffle terrain</button>
    </details>
    <details class="sect" name="studio-site"><summary>River</summary>
      <button id="riverBtn" style="width:100%;margin-bottom:8px">〰 Draw river on plan</button>
      <div class="field"><label>River width <output></output></label><input type="range" data-s="river.width" data-a="r" data-u=" m" min="0.8" max="10" step="0.2"></div>
      <div class="field"><label>Channel depth <output></output></label><input type="range" data-s="river.depth" data-a="r" data-u=" m" min="0.2" max="1.5" step="0.05"></div>
      <button id="clearRiverBtn" style="width:100%">Remove river</button>
    </details>
    <details class="sect" name="studio-site"><summary>Walls and roof</summary>
      <div class="field"><label>Raised floor <output></output></label><input type="range" data-s="site.floorRaise" data-a="r" data-u=" m" min="0" max="5" step="0.1"></div><div class="field"><label>Wall height <output></output></label><input type="range" data-s="site.wall" data-a="r" data-u=" m" min="2.2" max="4.5" step="0.1"></div>
      <div class="field"><label>Roof</label><select data-s="site.roof" data-a="r"><option value="off">Open (interior view)</option><option value="flat">Flat roof</option><option value="gable">Gable roof</option><option value="hip">Hip roof</option><option value="shed">Shed roof (single slope)</option></select></div>
      <div class="row"><div class="field"><label>Walls</label><input type="color" data-s="site.wallColor" data-a="r"></div><div class="field"><label>Roof</label><input type="color" data-s="site.roofColor" data-a="r"></div></div>
    </details>
  </div>

  <div class="pane" data-pane="env">
    <details class="sect" name="studio-env" open><summary>Light &amp; sky</summary>
      <div class="field"><label>Time of day <output></output></label><input type="range" data-s="env.hour" data-a="e" data-f="hour" min="0" max="24" step="0.25"></div>
      <div class="chips"><button data-hour="8">Morning</button><button data-hour="12.5">Noon</button><button data-hour="17.75">Sunset</button><button data-hour="22">Night</button></div>
      <div class="field"><label>Weather</label><select data-s="env.weather" data-a="e"><option value="clear">Clear</option><option value="rain">Rain</option><option value="storm">Thunderstorm</option></select></div>
      <p class="help">Scrub the time slider to study shadows across the day.</p>
    </details>
    <details class="sect" name="studio-env"><summary>Flood scenario</summary>
      <div class="field"><label>Flood water level <output></output></label><input type="range" data-s="env.flood" data-a="f" data-u=" m" min="0" max="4" step="0.1"></div>
      <button id="simBtn" class="primary" style="width:100%">▶ Run simulation</button>
      <div class="sim" id="simReport">Simulation is off. This is a visual study only — not a safety certification.</div>
    </details>
    <details class="sect" name="studio-env"><summary>Design readiness</summary><button id="readinessBtn">Check readiness</button><div id="readinessReport" class="help" aria-live="polite"></div></details>
  </div>
</aside>

<main class="workspace">
  <div class="toolbar">
    <div class="seg"><button id="v3d" class="on">3D model</button><button id="v2d">2D plan</button><button id="vTop">Top</button></div>
    <select id="floorSelect" aria-label="Floor shown in the plan"></select>
    <div class="seg"><button id="gridBtn" class="on">Grid</button><button id="snapBtn" class="on">Snap</button><button id="labelBtn" class="on">Labels</button></div>
    <label class="show-pick" title="Choose which floors and roof to show in 3D and Top views"><span>Show</span><select id="showSelect" aria-label="Floors and roof shown"></select></label>
    <select id="compareMode" aria-label="Compare design"><option value="off">Comparison off</option><option value="ghost">Ghost suggestion</option><option value="split">Split plans</option></select><button id="fitBtn">⤢ Fit</button>
    <div class="sp"></div>
    <button id="playBtn" class="primary"><img src="assets/figma/studio-imgPlay.svg" alt="">Walk through</button>
  </div>
  <div class="canvas-wrap" id="canvasWrap">
    <canvas id="view3d"></canvas><canvas id="plan2d"></canvas>
    <div id="comparePanel" style="display:none;position:absolute;right:12px;top:12px;width:44%;background:var(--surface);border:1px solid var(--control-border);z-index:5;padding:8px;pointer-events:none"><b>Suggested concept · 2D</b><canvas id="workspaceCompare" width="520" height="320" style="width:100%"></canvas></div><div class="hud"><b id="viewTitle">3D model</b><span id="hint"></span></div>
    <div class="simbar" id="simBar">● Simulation running</div>
    <div class="toast" id="toast"></div>
    <div id="no3dNotice" role="status" hidden style="position:absolute;right:12px;bottom:12px;z-index:6;max-width:360px;background:#fff8e6;border:1px solid #e0c27a;border-radius:10px;padding:10px 12px;font-size:12px;line-height:1.5;color:#4a3b12;box-shadow:0 2px 8px rgba(0,0,0,.08)"><b>3D view could not start.</b> The 2D plan is shown instead, and all other tools still work. <button type="button" id="retry3d" style="margin-left:6px">Retry 3D</button></div>
    <div class="pills"><div class="pill" id="pSite"></div><div class="pill" id="pRooms"></div><div class="pill" id="pObjs"></div></div>
    <div class="pill coords" id="coords" style="display:none"></div>
  </div>
  <div class="foot">Concept design tool — not construction-ready CAD. Verify dimensions, structure, drainage and local codes with qualified professionals.</div>
</main>

<aside class="side right" id="right">
  <div class="card"><h3 class="properties-heading">Properties<img src="assets/figma/studio-imgSlidersHorizontal.svg" alt=""></h3><div id="inspector"></div></div>
  <div class="card"><h3>Project summary</h3>
    <div class="stat"><span>Storeys</span><b id="sFloors">1</b></div>
    <div class="stat"><span>Rooms</span><b id="sRooms">0</b></div>
    <div class="stat"><span>Bedrooms</span><b id="sBeds">0</b></div>
    <div class="stat"><span>Floor area</span><b id="sArea">0 m²</b></div>
    <div class="stat"><span>Plot coverage</span><b id="sCov">0%</b></div>
    <div class="stat"><span>Doors / windows</span><b id="sOpen">0 / 0</b></div>
    <div class="stat"><span>Stairs &amp; exits</span><b id="sExits">0</b></div>
    <div class="stat"><span>Furniture &amp; plants</span><b id="sObjs">0</b></div>
  </div>
  <div class="card"><h3>Outliner</h3><div class="list" id="outliner"></div></div>
  <div class="card"><h3>Nudge selection</h3><div class="padgrid"><button class="u" data-nudge="0,-1">↑</button><button class="l" data-nudge="-1,0">←</button><button class="d" data-nudge="0,1">↓</button><button class="r" data-nudge="1,0">→</button></div>
  <p class="help" style="margin-top:10px;text-align:center">Arrow keys nudge · Shift = fine · R rotates · Del removes · Ctrl+D duplicates</p></div>
</aside>
</div>
</div>

<div class="modal" id="galleryModal"><div class="mbox">
  <div class="mhead"><div><h2>Sample designs</h2><div class="help">Start from a complete house, then make it your own.</div></div><button id="closeGallery">✕ Close</button></div>
  <div class="gallery" id="gallery"></div>
</div></div>

<!-- Blueprint upload modal -->
<div class="modal" id="bpModal"><div class="mbox" style="width:min(560px,100%)">
  <div class="mhead"><div><h2>Upload Blueprint</h2><div class="help">Choose the type and configure the blueprint overlay.</div></div><button id="closeBpModal">✕ Close</button></div>
  <div style="margin-bottom:14px">
    <div class="help" style="margin-bottom:8px">Blueprint type:</div>
    <div class="chips">
      <button id="bpTypeHouse" class="on" data-bptype="house">🏠 House plan</button>
      <button id="bpTypeLot" class="on" data-bptype="lot" style="background:transparent;border-color:var(--line2);color:var(--text)">🗺 Lot / site plan</button>
    </div>
  </div>
  <div class="field" id="bpFloorField"><label for="bpFloor">Floor this plan belongs to</label><select id="bpFloor"></select></div>
  <div id="bpPreviewWrap" style="text-align:center;margin-bottom:14px;background:#0b1118;border-radius:12px;padding:16px;border:1px solid var(--line)">
    <img id="bpPreviewImg" src="" alt="Blueprint preview" style="max-width:100%;max-height:300px;border-radius:8px;display:none">
    <div id="bpPreviewEmpty" class="empty">No image selected yet.</div>
  </div>
  <div class="field" id="pdfPicker" hidden><label for="pdfPage">PDF page</label><select id="pdfPage"></select></div>
  <div class="help" id="batchStatus"></div>
  <button id="calibrateBp">Calibrate: click two points on image</button>
  <div class="row"><div class="field"><label for="realDistance">Real distance (m)</label><input id="realDistance" type="number" min="0.01" step="any"></div><button id="applyCalibration">Set scale</button></div>
  <div id="calibrationStatus" class="help">Uncalibrated. Scale slider is a visual adjustment only.</div>
  <div class="help">Lot: calibrated image extent sets a rectangular boundary and plot size. For irregular lots, mark boundary vertices on the image.</div>
  <button id="markBoundary">Mark lot boundary</button><button id="clearBoundary">Use image rectangle</button>
  <div class="field"><label>Blueprint name</label><input type="text" id="bpNameInput" maxlength="60" placeholder="e.g. Ground floor plan"></div>
  <div class="row">
    <div class="field"><label>Opacity <output id="bpOpOut">50%</output></label><input type="range" id="bpOpacity" min="5" max="100" step="5" value="50"></div>
    <div class="field"><label>Scale <output id="bpScOut">1.0×</output></label><input type="range" id="bpScale" min="0.1" max="5" step="0.1" value="1"></div>
  </div>
  <div class="row">
    <div class="field"><label>Offset X <output id="bpOxOut">0 m</output></label><input type="range" id="bpOffsetX" min="-30" max="30" step="0.5" value="0"></div>
    <div class="field"><label>Offset Z <output id="bpOzOut">0 m</output></label><input type="range" id="bpOffsetZ" min="-30" max="30" step="0.5" value="0"></div>
  </div>
  <div class="field"><label>Rotation <output id="bpRotOut">0°</output></label><input type="range" id="bpRotation" min="0" max="360" step="1" value="0"></div>
  <button id="bpConfirmBtn" class="primary" style="width:100%;margin-top:8px" disabled>Add blueprint to project</button>
</div></div>

<!-- Confirm a rule-based concept after adding a blueprint -->
<div class="modal" id="designSuggestModal" role="dialog" aria-modal="true" aria-labelledby="suggestTitle">
 <div class="mbox" style="width:min(940px,100%)">
  <div class="mhead"><div><h2 id="suggestTitle">Suggested design for your blueprint</h2><div class="help" id="suggestBlueprintName"></div></div><button id="suggestClose" aria-label="Keep current design and close">✕ Close</button></div>
  <p class="suggest-intro" id="suggestReason"></p>
  <div class="suggest-grid">
   <div class="suggest-card"><div class="suggest-card-title"><span>Current design</span><span class="chip">Keep</span></div><canvas id="currentDesignPreview" width="520" height="320" aria-label="Current floor plan preview"></canvas><div id="currentDesignMeta" class="suggest-meta"></div></div>
   <div class="suggest-card proposed"><div class="suggest-card-title"><span id="suggestDesignName">Suggested layout</span><span class="chip">Concept</span></div><canvas id="suggestedDesignPreview" width="520" height="320" aria-label="Suggested floor plan preview"></canvas><div id="suggestDesignMeta" class="suggest-meta"></div></div>
  </div>
  <div class="suggest-note">Conceptual suggestion only: this uses the blueprint image's proportions and visual detail plus the plot size to adapt a starter layout. It does <strong>not</strong> identify exact rooms, read dimensions, or reproduce structural plans. Check all dimensions, wall positions, and applicable building requirements with a professional. The rule selects one of three starter templates using image aspect ratio and line density, then fits it to the plot. Applying saves the current design and the suggestion as separate restorable versions.</div>
  <div class="suggest-actions"><button id="suggestKeep">Keep current design</button><button id="suggestUse" class="primary">Use suggested design</button></div>
 </div>
</div>

<!-- Libraries are served from this server (public/assets/vendor) so the studio works without outside CDNs. -->
<script src="assets/vendor/pdf.min.js"></script>
<script src="assets/vendor/three.min.js"></script>
<dialog id="newProjectDialog" aria-labelledby="newProjectTitle">
  <form id="newProjectForm">
    <h2 id="newProjectTitle">Create new project</h2>
    <p>Start on a blank site. Add rooms or import a blueprint, then save your project to My designs.</p>
    <label for="newProjectName">Project name</label>
    <input id="newProjectName" type="text" maxlength="100" required autofocus placeholder="e.g. Garden courtyard house">
    <div class="new-project-actions"><button id="cancelNewProject" type="button">Cancel</button><button type="submit" class="primary">Create project</button></div>
  </form>
</dialog>
<dialog id="confirmDialog" aria-labelledby="confirmTitle"><form method="dialog"><div class="guide-heading"><h2 id="confirmTitle"></h2><button value="no" aria-label="Cancel">×</button></div>
<p id="confirmText"></p>
<div class="confirm-actions"><button value="no" id="confirmNo">Cancel</button><button value="yes" id="confirmYes" class="primary"></button></div></form></dialog>
<dialog id="designsDialog" aria-labelledby="designsTitle"><div class="guide-heading"><h2 id="designsTitle">My designs</h2><button type="button" id="closeDesigns" aria-label="Close My designs">×</button></div>
<p id="designsCurrent" class="designs-current"></p>
<div class="designs-actions"><button type="button" id="designsSave" class="primary">Save current design</button><button type="button" id="designsSaveNew">Save as new design</button><button type="button" id="designsNew">New blank design</button><button type="button" id="designsImport">Import project file (.json)</button></div>
<p id="designsStatus" class="designs-status" role="status" aria-live="polite"></p>
<div id="designsList" class="designs-list"></div>
<p class="designs-note">Designs are private to your account until you submit one for review. Every save keeps a version; the newest 20 versions of each design are kept, and you can keep up to 50 designs.</p>
</dialog>
<dialog id="reviewSubmissionDialog"><div class="guide-heading"><h2>Submit for human review</h2><button type="button" id="closeReviewSubmission" aria-label="Close review form">×</button></div><form action="submit-project.php" method="post" id="reviewSubmissionForm"><input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>"><input type="hidden" name="snapshot" id="reviewSnapshot"><input type="hidden" name="replace" id="reviewReplace" value="0"><input type="hidden" name="version" id="reviewVersion" value="0"><fieldset id="reviewTargetBox" class="review-target" hidden><legend>This design was opened from a submission</legend><label><input type="radio" name="reviewMode" value="update" checked> Update “<span id="reviewTargetName"></span>” (no reviewer yet)</label><label><input type="radio" name="reviewMode" value="new"> Submit as a new submission</label></fieldset><label>Project name<input id="reviewName" name="name" maxlength="100" required></label><label>Building type<select name="kind"><option>House</option><option>Commercial</option><option>Mixed use</option></select></label><label>Review request<textarea name="request" maxlength="2000" rows="4" placeholder="What would you like your reviewer to focus on?"></textarea></label><p>This shares a saved snapshot and its blueprint images with Admins and your assigned reviewer. Later changes remain in your studio until you submit again.</p><p id="reviewSubmissionStatus" role="status"></p><button class="primary" id="confirmReviewSubmission">Submit for review</button></form></dialog>
<script>
(()=>{'use strict';
const $=id=>document.getElementById(id);
const spinEl=()=>Object.assign(document.createElement('span'),{className:'spin',ariaHidden:'true'});
const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
const lerp=(a,b,t)=>a+(b-a)*t;
const sm=t=>t*t*(3-2*t);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const r1=n=>Math.round(n*100)/100;
const projectStorageKey = <?= json_encode('archispace-v3-user-' . $currentUser['public_id']) ?>;
const FROM_SUBMISSION = <?= json_encode($fromSubmission, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const csrf = <?= json_encode($_SESSION['csrf']) ?>;
const T=.15, FLOOR=.14;
const hx=h=>[parseInt(h.slice(1,3),16),parseInt(h.slice(3,5),16),parseInt(h.slice(5,7),16)];
const toHex=a=>'#'+a.map(v=>clamp(Math.round(v),0,255).toString(16).padStart(2,'0')).join('');
const mixA=(a,b,t)=>a.map((v,i)=>lerp(v,b[i],t));
const shade=(h,f)=>{const a=hx(h);return toHex(f<1?a.map(v=>v*f):a.map(v=>v+(255-v)*(f-1)))};
const numHex=n=>'#'+Number(n).toString(16).padStart(6,'0');

/* ---------- catalogue ---------- */
const ROOMS={'Bedroom':{w:4,d:4,c:'#7ea6d8'},'Living room':{w:5.5,d:4.5,c:'#6fd0be'},'Kitchen':{w:3.5,d:3.5,c:'#ecbd6a'},'Bathroom':{w:2.5,d:2.5,c:'#bba4e6'},'Garage':{w:5.5,d:6,c:'#98a8bc'},'Dining':{w:4,d:3.5,c:'#e49a86'},'Office':{w:3,d:3,c:'#9ccb86'},'Hallway':{w:1.6,d:4,c:'#c4bfb0'},'Custom':{w:3.5,d:3.5,c:'#8fb0c9'},
 // Non-residential room types (concept sizes only).
 'Open office':{w:8,d:6,c:'#8fc1a9'},'Private office':{w:3,d:3.5,c:'#9ccb86'},'Meeting room':{w:4,d:3.5,c:'#a7b8e8'},'Reception':{w:4,d:3,c:'#e8c38f'},'Pantry':{w:3,d:2.5,c:'#ecbd6a'},'Restroom':{w:3,d:2.5,c:'#bba4e6'},'Corridor':{w:2.4,d:8,c:'#c4bfb0'},'Storage':{w:2.5,d:2.5,c:'#a9a294'},
 'Lobby':{w:8,d:6,c:'#e8c38f'},'Front desk':{w:3,d:2,c:'#d9a66b'},'Guest room':{w:4,d:6,c:'#7ea6d8'},'Suite':{w:6,d:7,c:'#6f93c8'},'Housekeeping':{w:3,d:3,c:'#a9a294'},'Restaurant':{w:8,d:7,c:'#e49a86'},
 'Storage bay':{w:12,d:10,c:'#a9a294'},'Loading dock':{w:6,d:4,c:'#98a8bc'},'Workshop':{w:8,d:8,c:'#b9a284'},'Site office':{w:4,d:3,c:'#9ccb86'},'Locker room':{w:3,d:3,c:'#bba4e6'},
 'Sales floor':{w:8,d:8,c:'#f0c27b'},'Dining area':{w:8,d:6,c:'#e49a86'},'Service counter':{w:3,d:2,c:'#d9a66b'},
 'Waiting area':{w:6,d:5,c:'#e8c38f'},'Consultation room':{w:3.5,d:3.5,c:'#8fc1a9'},'Treatment room':{w:4,d:4,c:'#7fb8c9'},'Ward':{w:7,d:6,c:'#7ea6d8'},'Nurse station':{w:3,d:3,c:'#9ccb86'},
 'Classroom':{w:7,d:8,c:'#7ea6d8'},'Laboratory':{w:8,d:8,c:'#7fb8c9'},'Library':{w:8,d:8,c:'#c9a27e'},'Faculty room':{w:5,d:4,c:'#9ccb86'},'Clinic':{w:3.5,d:3.5,c:'#8fc1a9'}};
const USES=['House','Office','Hospitality and lodging','Industrial and warehouse','Retail and restaurant','Healthcare','School'];
const CATEGORIES=USES.slice(1),HOUSE_STYLES=['Bungalow','Two-storey','Townhouse / Row house','Duplex','Elevated / stilt house'],STRUCTURES=['Reinforced concrete frame with CHB walls','Light steel frame','Timber / wood frame','Mixed'];
const ROOM_SETS={'House':['Bedroom','Living room','Kitchen','Bathroom','Garage','Dining','Office','Hallway'],
 'Office':['Open office','Private office','Meeting room','Reception','Pantry','Restroom','Corridor','Storage'],
 'Hospitality and lodging':['Lobby','Front desk','Guest room','Suite','Corridor','Housekeeping','Restaurant','Restroom'],
 'Industrial and warehouse':['Storage bay','Loading dock','Workshop','Site office','Locker room','Restroom'],
 'Retail and restaurant':['Sales floor','Dining area','Kitchen','Service counter','Storage','Restroom'],
 'Healthcare':['Waiting area','Consultation room','Treatment room','Ward','Nurse station','Corridor','Restroom'],
 'School':['Classroom','Laboratory','Library','Faculty room','Clinic','Corridor','Restroom']};
const CAT={
 Door:{g:'Openings',w:.9,d:.2,h:2.1,e:0,c:'#8a6a4a'},
 Window:{g:'Openings',w:1.2,d:.2,h:1.1,e:.9,c:'#9fd8f0'},
 Bed:{g:'Bedroom',w:1.6,d:2,h:.6,e:0,c:'#8aa4c4'},
 Wardrobe:{g:'Bedroom',w:1.2,d:.6,h:2,e:0,c:'#b89b7a'},
 Desk:{g:'Bedroom',w:1.4,d:.7,h:.75,e:0,c:'#a7845e'},
 Sofa:{g:'Living',w:2,d:.9,h:.85,e:0,c:'#5f8bb8'},
 Table:{g:'Living',w:1.4,d:.9,h:.75,e:0,c:'#a0764f'},
 Chair:{g:'Living',w:.5,d:.5,h:.9,e:0,c:'#c79a6b'},
 Rug:{g:'Living',w:2.4,d:1.6,h:.02,e:0,c:'#b86b6b'},
 Plant:{g:'Living',w:.5,d:.5,h:1.1,e:0,c:'#4f9a62'},
 Toilet:{g:'Kitchen & bath',w:.4,d:.7,h:.8,e:0,c:'#f2f4f6'},
 Sink:{g:'Kitchen & bath',w:.6,d:.5,h:.9,e:0,c:'#d9dfe5'},
 Bathtub:{g:'Kitchen & bath',w:.8,d:1.7,h:.55,e:0,c:'#f5f7f8'},
 Counter:{g:'Kitchen & bath',w:2.4,d:.65,h:.9,e:0,c:'#e8e4dc'},
 Fridge:{g:'Kitchen & bath',w:.7,d:.7,h:1.8,e:0,c:'#d6dde4'},
 Tree:{g:'Outdoor',w:2,d:2,h:4.5,e:0,c:'#3f8f5a',out:1},
 Bush:{g:'Outdoor',w:1.1,d:1.1,h:.8,e:0,c:'#4c8f4a',out:1},
 Car:{g:'Outdoor',w:1.9,d:4.4,h:1.45,e:0,c:'#9b3d3d',out:1},
 // Stairs connect the floor they are placed on to the floor above. An outside stair is
 // placed on the upper floor it serves and runs down to the ground beside the building.
 Stair:{g:'Stairs & exits',w:1,d:3,h:3,e:0,c:'#b9a284',stair:'inside'},
 'Fire exit stair':{g:'Stairs & exits',w:1.2,d:3.6,h:3,e:0,c:'#c8574d',stair:'fire'},
 'Outside stair':{g:'Stairs & exits',w:1,d:3,h:3,e:0,c:'#8e9aa8',stair:'outside'},
 Elevator:{g:'Stairs & exits',w:1.6,d:1.6,h:3,e:0,c:'#7d8aa0',stair:'lift'},
 // Ladders are fixed to an outer wall and placed on the upper floor they reach, like an outside stair.
 'Fire exit ladder':{g:'Stairs & exits',w:.6,d:.8,h:3,e:0,c:'#c8574d',stair:'fireladder'},
 'Outside ladder':{g:'Stairs & exits',w:.5,d:.35,h:3,e:0,c:'#8e9aa8',stair:'ladder'}
};
const stairKind=o=>CAT[o.type]?.stair||null;
// Items that stand outside the building and run from the ground up to their floor.
const isExterior=o=>['outside','fireladder','ladder'].includes(stairKind(o));
const isStair=o=>stairKind(o)==='inside'||stairKind(o)==='fire';
// Axis-aligned half sizes after rotation (rotations are multiples of 90°).
const halfWD=o=>Math.round(((o.rot||0)%180+180)%180)===90?[o.d/2,o.w/2]:[o.w/2,o.d/2];
function distToItem(o,x,z){const[hw,hd]=halfWD(o);return Math.hypot(Math.max(0,Math.abs(x-o.x)-hw),Math.max(0,Math.abs(z-o.z)-hd))}
const isOpening=t=>t==='Door'||t==='Window';
const PAL={grass:[[72,116,62],[132,170,92]],sand:[[190,168,120],[226,208,156]],stone:[[100,108,118],[158,166,176]],soil:[[110,82,58],[160,126,92]],snow:[[198,208,222],[247,251,255]]};

/* ---------- state ---------- */
function blank(){return{name:'Untitled house',site:{width:26,depth:28,ground:0,hills:.8,scale:1,seed:3,material:'grass',floorRaise:0,wall:2.8,roof:'off',wallColor:'#ebe6dc',roofColor:'#41546d',kind:'House',style:'Bungalow',structure:'Reinforced concrete frame with CHB walls',category:'Office'},floors:[{h:null}],river:{pts:[],width:3,depth:.5},env:{hour:12.5,weather:'clear',flood:.6,sim:false},rooms:[],objects:[],blueprints:[],versions:[],hazard:null,location:null,nextId:1,nextBpId:1}}
let S=blank();
let sel=null,view='3d',showGrid=true,snapOn=true,showLabels=true,riverMode=false,playMode=false,drag=null,nudgeTimer=null,flash=0,lastT=0,planCache=null;
// Each view starts with its own default roof visibility: 3D shows it; Top hides it.
// The user can override the current view, and the override resets on view change.
let roofOverride=null;
const roofMeshes=[];
const bpImages=new Map(); // id -> HTMLImageElement (runtime cache, not serialized)
let renderer,scene,camera,world,sun,moon,hemi,stars,rain,stage,stageGrid,selBox,floodMesh,raycaster,skyTex=null,baseHemi=1;
const glassMats=new Set();let matCache=new Map();
const cam={tx:0,ty:0,tz:0,dist:40,theta:.75,phi:1};
const play={x:0,z:0,yaw:0,pitch:0,y:0};const keys={};
const wrap=$('canvasWrap'),cv3=$('view3d'),plan=$('plan2d'),pctx=plan.getContext('2d');
const getItem=s=>s&&(s.kind==='room'?S.rooms:S.objects).find(i=>i.id===s.id)||null;
const G=.25;

/* ---------- history ---------- */
let hist=[],hi=-1;
function commit(){pruneOpenWalls();renderReadiness();queueMicrotask(()=>{if(typeof updateCloudBadge==='function')updateCloudBadge()});const j=JSON.stringify(S);if(hist[hi]===j)return;hist=hist.slice(0,hi+1);hist.push(j);if(hist.length>80)hist.shift();hi=hist.length-1;try{localStorage.setItem(projectStorageKey,JSON.stringify({application:'ARCHIspace',version:'3.0',state:S}))}catch(e){}updateUndo()}
function restore(j){S=JSON.parse(j);bpImages.clear();if(sel&&!getItem(sel))sel=null;syncUI();rebuild();renderPanels()}
function undo(){if(hi>0){hi--;restore(hist[hi]);updateUndo()}}
function redo(){if(hi<hist.length-1){hi++;restore(hist[hi]);updateUndo()}}
function updateUndo(){$('undoBtn').disabled=hi<=0;$('redoBtn').disabled=hi>=hist.length-1}

/* ---------- terrain ---------- */
function baseH(x,z){const s=S.site,f=.28*s.scale,p=s.seed*1.7;return s.ground+s.hills*(.5*Math.sin(x*f+p)*Math.cos(z*f*.9+p*.6)+.3*Math.sin((x+z)*f*.55+p*1.3)+.2*Math.sin(x*f*1.9-z*f*1.3+p*2.1))}
function segDist(px,pz,ax,az,bx,bz){const dx=bx-ax,dz=bz-az,l2=dx*dx+dz*dz;let t=l2?((px-ax)*dx+(pz-az)*dz)/l2:0;t=clamp(t,0,1);return Math.hypot(px-(ax+t*dx),pz-(az+t*dz))}
function riverDist(x,z){const p=S.river.pts;let b=1e9;for(let i=1;i<p.length;i++){const d=segDist(x,z,p[i-1].x,p[i-1].z,p[i].x,p[i].z);if(d<b)b=d}return b}
function terrainH(x,z){let h=baseH(x,z);if(S.river.pts.length>1){const rw=S.river.width/2,bank=rw+2.2+S.river.depth*2.5,d=riverDist(x,z);if(d<bank){const t=d<=rw?1:1-sm((d-rw)/(bank-rw));h=lerp(h,S.site.ground-S.river.depth,t)}}return h}
function terrainColor(x,z,h){const pal=PAL[S.site.material]||PAL.grass;let t=clamp((h-S.site.ground+S.site.hills)/(S.site.hills*2+.01),0,1);t=clamp(t+Math.sin(x*3.1+z*2.3)*Math.sin(x*1.7-z*2.9)*.07,0,1);let c=mixA(pal[0],pal[1],t);if(S.river.pts.length>1){const rw=S.river.width/2,d=riverDist(x,z);if(d<rw+.4)c=[48,112,150];else if(d<rw+1.6)c=mixA(c,[198,180,132],.65*(1-(d-rw-.4)/1.2))}return c}
function roomSamples(r){const a=[];for(const sx of[-1,0,1])for(const sz of[-1,0,1])a.push(terrainH(r.x+sx*r.w/2,r.z+sz*r.d/2));return a}
const roomPad=r=>Math.max(...roomSamples(r))+(Number(S.site.floorRaise)||0);
function inRoom(r,x,z,m){return Math.abs(x-r.x)<=r.w/2+m&&Math.abs(z-r.z)<=r.d/2+m}
/* ---------- storeys ---------- */
// Floors are numbered from 0 in data and shown as Floor 1, 2, 3… to users.
const MAX_FLOORS=30,MAX_ROOMS=500;
let curFloor=0,datumCache=null;
const lvl=it=>clamp(Math.round(Number(it&&it.level)||0),0,MAX_FLOORS-1);
const onFloor=(it,f)=>lvl(it)===f;
const floorName=i=>'Floor '+(i+1);
// Concept default floor heights per use (m); House uses the Site wall height (null).
function useHeight(use,i){return({'Office':i?3.5:4,'Hospitality and lodging':i?3.2:4.5,'Industrial and warehouse':i?4:6,'Retail and restaurant':i?3.5:4.5,'Healthcare':4,'School':3.5})[use]??null}
const defaultUse=(kind,i)=>kind==='Commercial'?(S.site.category||'Office'):kind==='Mixed use'?(i?'House':'Retail and restaurant'):'House';
function kindHeight(kind,i){return useHeight(defaultUse(kind,i),i)}
// What a floor is used for: House, a commercial category, or (Mixed use) the floor's own choice.
function floorUse(i){const k=S.site.kind;if(k==='Commercial')return S.site.category||'Office';if(k==='Mixed use'){const u=S.floors?.[i]?.use;return USES.includes(u)?u:defaultUse(k,i)}return'House'}
function floorH(i){const h=Number(S.floors?.[i]?.h);return Number.isFinite(h)&&h>0?clamp(h,2.2,6):S.site.wall}
function stackH(L){let t=0;for(let i=0;i<L;i++)t+=floorH(i)+FLOOR;return t}
function ensureFloors(){if(!Array.isArray(S.floors)||!S.floors.length)S.floors=[{h:null}];S.floors=S.floors.slice(0,MAX_FLOORS).map(f=>({h:Number.isFinite(Number(f&&f.h))&&Number(f.h)>0?clamp(Number(f.h),2.2,6):null,...(USES.includes(f&&f.use)?{use:f.use}:{})}));const top=Math.max(0,...S.rooms.map(lvl),...S.objects.map(lvl),...(S.blueprints||[]).map(lvl));while(S.floors.length<=top&&S.floors.length<MAX_FLOORS)S.floors.push({h:kindHeight(S.site.kind,S.floors.length)});curFloor=clamp(curFloor,0,S.floors.length-1)}
// Upper floors share one datum: the highest finished-floor pad on Floor 1.
function groundDatum(){if(datumCache!==null)return datumCache;const g=S.rooms.filter(r=>lvl(r)===0);datumCache=g.length?Math.max(...g.map(roomPad)):(Number(S.site.floorRaise)||0)+Math.max(S.site.ground,...S.rooms.map(r=>Math.max(...roomSamples(r))));return datumCache}
function roomBase(r){const L=lvl(r);return L?groundDatum()+stackH(L):roomPad(r)}
// 0 = open to the sky, 1 = partly built over, 2 = fully built over (sampled on a 5×5 grid).
function coverAbove(r){const L=lvl(r)+1,up=S.rooms.filter(o=>lvl(o)===L&&Math.abs(o.x-r.x)<(o.w+r.w)/2-.01&&Math.abs(o.z-r.z)<(o.d+r.d)/2-.01);if(!up.length)return 0;for(let i=0;i<5;i++)for(let j=0;j<5;j++){const x=r.x+(i/4-.5)*(r.w-.1),z=r.z+(j/4-.5)*(r.d-.1);if(!up.some(o=>inRoom(o,x,z,.01)))return 1}return 2}
// Wall height of a room. With upper floors, every Floor 1 room reaches the same top line (the datum
// plus Floor 1's height), so there is no gap under Floor 2 when Floor 1 rooms step with the terrain.
// Rooms sharing a roof all reach the group's highest wall top, so a room on lower ground gets taller walls instead of a gap.
function wallH(r){if(!roofJoined(r))return ownWallH(r);return Math.max(...roomGroup(r).filter(o=>coverAbove(o)===0).map(o=>roomBase(o)+ownWallH(o)))-roomBase(r)}
function ownWallH(r){const L=lvl(r);let h=floorH(L);
 // A room's own height applies only where nothing is built on top of it; built-over rooms keep the floor height.
 if(Number(r.h)>0&&coverAbove(r)===0)h=clamp(Number(r.h),2.2,8);
 return !L&&S.floors.length>1?h+Math.max(0,groundDatum()-roomPad(r)):h}
// Extra per-room fields, validated on load: own wall height and roof (style, turn, pitch, joined group).
const ROOF_STYLES=['off','flat','gable','hip','shed'],ROOF_NAMES={off:'Open (no roof)',flat:'Flat',gable:'Gable',hip:'Hip',shed:'Shed (single slope)'};
function roomExtras(r){const o={};const h=Number(r.h);if(h>0)o.h=clamp(h,2.2,8);if(ROOF_STYLES.includes(r.roof))o.roof=r.roof;
 const rot=Number(r.roofRot);if([90,180,270].includes(rot))o.roofRot=rot;const pi=Number(r.roofPitch);if(pi>0)o.roofPitch=clamp(pi,8,50);
 const gr=Number(r.roofGroup);if(Number.isInteger(gr)&&gr>0)o.roofGroup=gr;
 if(Array.isArray(r.openTo)){const ids=[...new Set(r.openTo.map(Number).filter(n=>Number.isInteger(n)&&n>0&&n!==r.id))].slice(0,40);if(ids.length)o.openTo=ids}return o}
const roofStyleOf=r=>ROOF_STYLES.includes(r.roof)?r.roof:(ROOF_STYLES.includes(S.site.roof)?S.site.roof:'off');
/* ---------- rooms never overlap ---------- */
// Rooms on the same floor may share a wall but never occupy the same space (0.01 m tolerance).
function overlapRoom(r,x=r.x,z=r.z,w=r.w,d=r.d,L=lvl(r)){return S.rooms.find(o=>o!==r&&lvl(o)===L&&Math.abs(o.x-x)<(o.w+w)/2-.01&&Math.abs(o.z-z)<(o.d+d)/2-.01)||null}
// Pushes a proposed position out of any room it overlaps, the shorter way out, so a dragged room slides along its neighbours.
function resolveRoomPos(r,x,z){for(let i=0;i<8;i++){const o=overlapRoom(r,x,z);if(!o)return[x,z];const px=(o.w+r.w)/2-Math.abs(x-o.x),pz=(o.d+r.d)/2-Math.abs(z-o.z);if(px<=pz)x+=(x>=o.x?1:-1)*px;else z+=(z>=o.z?1:-1)*pz}return overlapRoom(r,x,z)?null:[x,z]}
const overlapMsg=o=>'Rooms can sit side by side but not inside each other: that would overlap '+o.name+'.';
function overlapPairs(){let n=0;S.rooms.forEach((r,i)=>S.rooms.slice(i+1).forEach(o=>{if(lvl(o)===lvl(r)&&Math.abs(o.x-r.x)<(o.w+r.w)/2-.01&&Math.abs(o.z-r.z)<(o.d+r.d)/2-.01)n++}));return n}
/* ---------- fit check: does a floor sit on the floor below? ---------- */
// Samples the floor's rooms on a 0.25 m grid. A sample with no room below it is overhang.
// Returns the overhang area, the furthest overhang distance and its compass side, the overhang cells
// (for the 2D plan), and rooms with nothing at all below them.
const FIT_STEP=.25;
function fitCheck(L,rooms=S.rooms){
 const up=rooms.filter(r=>lvl(r)===L),below=rooms.filter(r=>lvl(r)===L-1),seen=new Set(),cells=[];let maxOut=0,far=null;const floating=[];
 if(!L||!up.length)return{area:0,maxOut:0,side:null,cells,floating,noBelow:!below.length&&L>0&&up.length>0};
 const dist=(r,x,z)=>Math.hypot(Math.max(0,Math.abs(x-r.x)-r.w/2),Math.max(0,Math.abs(z-r.z)-r.d/2));
 for(const r of up){let supported=0,total=0;
  for(let x=r.x-r.w/2+FIT_STEP/2;x<r.x+r.w/2;x+=FIT_STEP)for(let z=r.z-r.d/2+FIT_STEP/2;z<r.z+r.d/2;z+=FIT_STEP){total++;
   if(below.some(b=>inRoom(b,x,z,.01))){supported++;continue}
   const k=Math.round(x/FIT_STEP)+','+Math.round(z/FIT_STEP);if(seen.has(k))continue;seen.add(k);cells.push([x,z]);
   const d=below.length?Math.min(...below.map(b=>dist(b,x,z))):Infinity;if(d>maxOut&&d<Infinity){maxOut=d;far=[x,z]}}
  if(total&&!supported)floating.push(r.name)}
 let side=null;if(far){const near=below.reduce((a,b)=>dist(b,far[0],far[1])<dist(a,far[0],far[1])?b:a);const dx=far[0]-near.x,dz=far[1]-near.z;
  side=Math.abs(dx)/near.w>=Math.abs(dz)/near.d?(dx>0?'east':'west'):(dz>0?'south':'north')}
 // Samples are cell centres, so add half a cell to report the overhang to the room edge.
 return{area:cells.length*FIT_STEP*FIT_STEP,maxOut:far?maxOut+FIT_STEP/2:0,side,cells,floating,noBelow:!below.length}}
// Short text for one floor; null when the floor has no rooms or is Floor 1.
function fitText(L){if(!L)return null;const f=fitCheck(L);if(!S.rooms.some(r=>lvl(r)===L))return null;
 if(f.noBelow)return{ok:false,t:floorName(L)+' has nothing below it: '+floorName(L-1)+' has no rooms.'};
 if(f.area<.25)return{ok:true,t:floorName(L)+' fits on '+floorName(L-1)+'.'};
 return{ok:false,t:floorName(L)+' extends '+f.maxOut.toFixed(1)+' m beyond '+floorName(L-1)+' on the '+f.side+' side ('+f.area.toFixed(1)+' m²)'+(f.floating.length?'; nothing below: '+f.floating.join(', '):'')+'.'}}
function totalHeight(){return stackH(S.floors.length-1)+floorH(S.floors.length-1)+FLOOR}
function floorTopAt(x,z,m=.12,L=0){let best=null;for(const r of S.rooms)if(lvl(r)===L&&inRoom(r,x,z,m)){const v=roomBase(r)+FLOOR;if(best===null||v>best)best=v}if(best!==null)return best;return L?groundDatum()+stackH(L)+FLOOR:terrainH(x,z)}

/* ---------- three.js ---------- */
function mat(color,o={}){const k=color+JSON.stringify(o);let m=matCache.get(k);if(!m){m=new THREE.MeshStandardMaterial({color,roughness:o.r??.75,metalness:o.m??0,transparent:o.t!==undefined,opacity:o.t??1,flatShading:!!o.flat});if(o.glass){m.emissive=new THREE.Color(0xffd48a);m.emissiveIntensity=0;glassMats.add(m)}matCache.set(k,m)}return m}
// Without the 3D library the studio still opens: panels are filled and the 2D plan is shown.
function start2DOnly(){
 $('no3dNotice').hidden=false;$('retry3d').onclick=()=>location.reload();
 for(const id of ['v3d','vTop','playBtn']){const b=$(id);if(b){b.disabled=true;b.title='3D view unavailable'}}
 rebuild();
}
function init3D(){
 if(!window.THREE){start2DOnly();return}
 renderer=new THREE.WebGLRenderer({canvas:cv3,antialias:true});renderer.setPixelRatio(Math.min(devicePixelRatio||1,2));renderer.shadowMap.enabled=true;renderer.shadowMap.type=THREE.PCFSoftShadowMap;renderer.outputColorSpace=THREE.SRGBColorSpace;renderer.toneMapping=THREE.ACESFilmicToneMapping;renderer.toneMappingExposure=1.05;
 scene=new THREE.Scene();scene.fog=new THREE.Fog(0x9cc4e6,70,230);
 camera=new THREE.PerspectiveCamera(46,1,.1,500);
 hemi=new THREE.HemisphereLight(0xcfe6ff,0x40513a,1.6);scene.add(hemi);
 sun=new THREE.DirectionalLight(0xfff0d5,3);sun.castShadow=true;sun.shadow.mapSize.set(2048,2048);sun.shadow.bias=-.0004;sun.shadow.normalBias=.05;scene.add(sun,sun.target);
 moon=new THREE.DirectionalLight(0x8fb0ff,.4);moon.position.set(-20,30,18);scene.add(moon);
 const sg=new THREE.BufferGeometry(),sp=new Float32Array(900);for(let i=0;i<300;i++){const a=Math.random()*Math.PI*2,e=Math.random()*1.2+.15,rr=250;sp[i*3]=Math.cos(a)*Math.cos(e)*rr;sp[i*3+1]=Math.sin(e)*rr;sp[i*3+2]=Math.sin(a)*Math.cos(e)*rr}sg.setAttribute('position',new THREE.BufferAttribute(sp,3));
 stars=new THREE.Points(sg,new THREE.PointsMaterial({color:0xffffff,size:1.6,sizeAttenuation:false,transparent:true,opacity:0,fog:false}));scene.add(stars);
 stage=new THREE.Mesh(new THREE.CircleGeometry(160,64),new THREE.MeshStandardMaterial({color:0x101926,roughness:1}));stage.rotation.x=-Math.PI/2;stage.receiveShadow=true;scene.add(stage);
 stageGrid=new THREE.GridHelper(300,150,0x25364c,0x172334);scene.add(stageGrid);
 const rg=new THREE.BufferGeometry(),rp=new Float32Array(1400*3);for(let i=0;i<1400;i++){rp[i*3]=(Math.random()-.5)*90;rp[i*3+1]=Math.random()*30;rp[i*3+2]=(Math.random()-.5)*90}rg.setAttribute('position',new THREE.BufferAttribute(rp,3));
 rain=new THREE.Points(rg,new THREE.PointsMaterial({color:0xaed4ff,size:.09,transparent:true,opacity:.7}));rain.visible=false;scene.add(rain);
 world=new THREE.Group();scene.add(world);raycaster=new THREE.Raycaster();
 resize();fitCamera();rebuild();animate(0)}
function clearWorld(){if(!world)return;world.traverse(n=>{if(n.geometry)n.geometry.dispose();if(n.isSprite){n.material.map?.dispose();n.material.dispose()}});matCache.forEach(m=>m.dispose());matCache.clear();glassMats.clear();roofMeshes.length=0;world.clear();floodMesh=null;if(selBox){scene.remove(selBox);selBox.geometry.dispose();selBox=null}}
function makeLabel(text){const c=document.createElement('canvas');c.width=512;c.height=96;const x=c.getContext('2d');x.fillStyle='rgba(10,16,24,.82)';x.beginPath();x.roundRect?x.roundRect(6,10,500,76,38):x.rect(6,10,500,76);x.fill();x.strokeStyle='#f2b84b';x.lineWidth=3;x.stroke();x.fillStyle='#f4f7fb';x.font='600 36px Inter,system-ui,sans-serif';x.textAlign='center';x.textBaseline='middle';x.fillText(text,256,50,470);const tex=new THREE.CanvasTexture(c);tex.colorSpace=THREE.SRGBColorSpace;const s=new THREE.Sprite(new THREE.SpriteMaterial({map:tex,transparent:true,depthTest:false,fog:false}));s.scale.set(3.4,.64,1);s.renderOrder=10;return s}
function rebuild(){
 planCache=null;datumCache=null;ensureFloors();updateSummary();renderFloorUI();if(!scene){updateRoofVisibility();draw2D();return}
 clearWorld();buildTerrain();buildRiver();buildLotBoundary3D();S.rooms.forEach(buildRoom);buildJoinedRoofs();S.objects.forEach(buildObject);buildFlood();buildComparison();
 updateRoofVisibility();
 const m=Math.max(S.site.width,S.site.depth)*.8;const c=sun.shadow.camera;c.left=-m;c.right=m;c.top=m;c.bottom=-m;c.near=1;c.far=160;c.updateProjectionMatrix();
 const base=baseY();stage.position.y=base-.05;stageGrid.position.y=base-.04;
 applyEnv();applySelection3D();draw2D()}
const baseY=()=>S.site.ground-S.site.hills-S.river.depth-1.4;
function buildTerrain(){
 const sw=S.site.width,sd=S.site.depth,nx=clamp(Math.round(sw*2),20,100),nz=clamp(Math.round(sd*2),20,100);
 const geo=new THREE.PlaneGeometry(sw,sd,nx,nz);geo.rotateX(-Math.PI/2);const pos=geo.attributes.position,col=new Float32Array(pos.count*3),tc=new THREE.Color();
 for(let i=0;i<pos.count;i++){const x=pos.getX(i),z=pos.getZ(i),h=terrainH(x,z);pos.setY(i,h);const c=terrainColor(x,z,h);tc.setRGB(c[0]/255,c[1]/255,c[2]/255,THREE.SRGBColorSpace);col[i*3]=tc.r;col[i*3+1]=tc.g;col[i*3+2]=tc.b}
 geo.setAttribute('color',new THREE.BufferAttribute(col,3));geo.computeVertexNormals();
 const m=new THREE.Mesh(geo,new THREE.MeshStandardMaterial({vertexColors:true,roughness:1}));m.receiveShadow=true;m.castShadow=true;world.add(m);
 const by=baseY(),pts=[],edge=(ax,az,bx,bz)=>{const n=Math.max(8,Math.round(Math.hypot(bx-ax,bz-az)*2));for(let i=0;i<n;i++)pts.push([lerp(ax,bx,i/n),lerp(az,bz,i/n),lerp(ax,bx,(i+1)/n),lerp(az,bz,(i+1)/n)])};
 edge(-sw/2,-sd/2,sw/2,-sd/2);edge(sw/2,-sd/2,sw/2,sd/2);edge(sw/2,sd/2,-sw/2,sd/2);edge(-sw/2,sd/2,-sw/2,-sd/2);
 const p=[];pts.forEach(([x0,z0,x1,z1])=>{const y0=terrainH(x0,z0),y1=terrainH(x1,z1);p.push(x0,y0,z0,x1,y1,z1,x0,by,z0,x1,y1,z1,x1,by,z1,x0,by,z0)});
 const sg=new THREE.BufferGeometry();sg.setAttribute('position',new THREE.BufferAttribute(new Float32Array(p),3));sg.computeVertexNormals();
 world.add(new THREE.Mesh(sg,new THREE.MeshStandardMaterial({color:0x54402f,roughness:1,side:THREE.DoubleSide})));
 const bp=new THREE.Mesh(new THREE.PlaneGeometry(sw,sd),new THREE.MeshStandardMaterial({color:0x2b2118,roughness:1}));bp.rotation.x=-Math.PI/2;bp.position.y=by;world.add(bp)}
function buildRiver(){
 const pts=S.river.pts;if(pts.length<2)return;const hw=S.river.width/2+.3,y=S.site.ground-S.river.depth*.4,v=[],idx=[];
 for(let i=0;i<pts.length;i++){const a=pts[Math.max(0,i-1)],b=pts[Math.min(pts.length-1,i+1)];let tx=b.x-a.x,tz=b.z-a.z;const l=Math.hypot(tx,tz)||1;tx/=l;tz/=l;const nx=-tz,nz=tx;v.push(pts[i].x+nx*hw,y,pts[i].z+nz*hw,pts[i].x-nx*hw,y,pts[i].z-nz*hw);if(i>0){const k=(i-1)*2;idx.push(k,k+2,k+1,k+1,k+2,k+3)}}
 const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.BufferAttribute(new Float32Array(v),3));g.setIndex(idx);g.computeVertexNormals();
 world.add(new THREE.Mesh(g,new THREE.MeshStandardMaterial({color:0x2f93d1,roughness:.12,metalness:.25,transparent:true,opacity:.86,side:THREE.DoubleSide})))}
function buildFlood(){floodMesh=null;if(!S.env.sim||S.env.flood<=0)return;const m=new THREE.Mesh(new THREE.PlaneGeometry(S.site.width,S.site.depth),new THREE.MeshStandardMaterial({color:0x2f8fd0,transparent:true,opacity:.42,roughness:.1,metalness:.2,side:THREE.DoubleSide}));m.rotation.x=-Math.PI/2;m.position.y=S.site.ground+S.env.flood;world.add(m);floodMesh=m}
function openingsOnWall(r,side){const out=[];const hz=side.horiz;for(const o of S.objects){if(!isOpening(o.type)||lvl(o)!==lvl(r))continue;const orient=Math.round(((o.rot%180)+180)%180)===0;if(orient!==hz)continue;let u=null;if(hz){if(Math.abs(o.z-(r.z+side.off))<.35&&Math.abs(o.x-r.x)<=r.w/2)u=o.x-r.x}else{if(Math.abs(o.x-(r.x+side.off))<.35&&Math.abs(o.z-r.z)<=r.d/2)u=-(o.z-r.z)}if(u!==null)out.push({u,w:o.w,e:o.e||0,h:o.h})}return out.sort((a,b)=>a.u-b.u)}
function buildRoom(r){
 const g=new THREE.Group();g.userData={kind:'room',id:r.id};const L=lvl(r),pad=roomBase(r),wh=wallH(r);g.position.set(r.x,pad,r.z);
 if(!L){const low=Math.min(...roomSamples(r)),fh=Math.max(.25,pad-low+.35),fnd=new THREE.Mesh(new THREE.BoxGeometry(r.w+.3,fh,r.d+.3),mat('#8a8f96',{r:.95}));fnd.position.y=-fh/2;fnd.castShadow=fnd.receiveShadow=true;g.add(fnd)}
 const covered=coverAbove(r);
 const fl=slabMesh(r,L?openingsBelow(r,L-1):[],shade(r.c,.78));fl.receiveShadow=true;fl.castShadow=true;g.add(fl);
 const wm=mat(S.site.wallColor,{r:.9});
 const sides=[{horiz:true,off:-r.d/2,L:r.w+T},{horiz:true,off:r.d/2,L:r.w+T},{horiz:false,off:-r.w/2,L:r.d-T},{horiz:false,off:r.w/2,L:r.d-T}];
 const open=sharedWalls(r).filter(w=>wallOpen(r,w.o));['top','bottom','left','right'].forEach((n,i)=>sides[i].name=n);
 for(const sd of sides){const L=sd.L;let parts=[[-L/2,L/2]];
  // Wall u runs along x for top/bottom and along -z for left/right (the wall is turned 90°).
  for(const w of open.filter(w=>w.side===sd.name)){const c0=sd.horiz?w.lo-r.x:-(w.hi-r.z),c1=sd.horiz?w.hi-r.x:-(w.lo-r.z);parts=parts.flatMap(([a,b])=>[[a,Math.min(b,c0)],[Math.max(a,c1),b]]).filter(([a,b])=>b-a>.02)}
  for(const[p0,p1]of parts){const sh=new THREE.Shape();sh.moveTo(p0,0);sh.lineTo(p1,0);sh.lineTo(p1,wh);sh.lineTo(p0,wh);sh.closePath();
   let last=p0+.05;for(const op of openingsOnWall(r,sd)){if(op.u<p0||op.u>p1)continue;const u0=clamp(op.u-op.w/2,p0+.1,p1-.1),u1=clamp(op.u+op.w/2,p0+.1,p1-.1),y0=clamp(op.e,.02,wh-.3),y1=Math.min(wh-.05,y0+op.h);if(u1-u0<.2||y1-y0<.2||u0<last+.05)continue;last=u1;const h=new THREE.Path();h.moveTo(u0,y0);h.lineTo(u1,y0);h.lineTo(u1,y1);h.lineTo(u0,y1);h.closePath();sh.holes.push(h)}
   const geo=new THREE.ExtrudeGeometry(sh,{depth:T,bevelEnabled:false});geo.translate(0,0,-T/2);const m=new THREE.Mesh(geo,wm);m.castShadow=m.receiveShadow=true;m.position.set(sd.horiz?0:sd.off,FLOOR,sd.horiz?sd.off:0);m.rotation.y=sd.horiz?0:Math.PI/2;g.add(m)}}
 if(covered===2){}
 // Partly built over: a flat slab (terrace) instead of a roof, flush with the floor above.
 else if(covered===1){const m=slabMesh(r,openingsBelow(r,L),shade(S.site.wallColor,.92),T);m.position.y+=FLOOR+wh;m.castShadow=m.receiveShadow=true;g.add(m)}
 else if(!roofJoined(r)){const m=roofMesh(roofStyleOf(r),r.w+.5,r.d+.5,r);if(m){m.position.y=FLOOR+wh;g.add(m)}}
 world.add(g);
 if(showLabels){const lb=makeLabel(r.name);lb.position.set(r.x,pad+FLOOR+wh+.7,r.z);lb.userData.labelFor=r.id;world.add(lb)}}
// A roof for a w×d footprint (overhang included), base at y=0. Ridge or slope follows the longer side unless turned.
function roofMesh(style,w,d,r){if(!['flat','gable','hip','shed'].includes(style))return null;const rot=Number(r?.roofRot)||0,pitch=(Number(r?.roofPitch)||27)*Math.PI/180;let m;
 if(style==='flat'){const bg=new THREE.BoxGeometry(w,.2,d);bg.translate(0,.1,0);m=new THREE.Mesh(bg,mat(S.site.roofColor,{r:.8}))}
 else{const turn=rot%180===90,alongX=(w>=d)!==turn,len=alongX?w:d,span=alongX?d:w,geo=new THREE.BufferGeometry();let v;
  if(style==='gable'){const h=Math.tan(pitch)*span/2,A=len/2,B=span/2;v=[-A,0,-B,A,0,-B,A,h,0, -A,0,-B,A,h,0,-A,h,0, A,0,B,-A,0,B,-A,h,0, A,0,B,-A,h,0,A,h,0, -A,0,-B,-A,h,0,-A,0,B, A,0,B,A,h,0,A,0,-B, -A,0,-B,-A,0,B,A,0,B, -A,0,-B,A,0,B,A,0,-B]}
  else if(style==='hip'){const B=span/2,A=len/2,h=Math.tan(pitch)*B,q=Math.max(0,A-B);v=[-A,0,-B,A,0,-B,q,h,0, -A,0,-B,q,h,0,-q,h,0, A,0,B,-A,0,B,-q,h,0, A,0,B,-q,h,0,q,h,0, -A,0,B,-A,0,-B,-q,h,0, A,0,-B,A,0,B,q,h,0, -A,0,-B,-A,0,B,A,0,B, -A,0,-B,A,0,B,A,0,-B]}
  else{const h=Math.tan(pitch)*span*.5,A=len/2,B=span/2,s=rot>=180?-1:1;v=[-A,0,-B*s,A,0,-B*s,A,h,B*s, -A,0,-B*s,A,h,B*s,-A,h,B*s, -A,0,B*s,A,0,B*s,A,h,B*s, -A,0,B*s,A,h,B*s,-A,h,B*s, -A,0,-B*s,-A,h,B*s,-A,0,B*s, A,0,-B*s,A,0,B*s,A,h,B*s, -A,0,-B*s,-A,0,B*s,A,0,B*s, -A,0,-B*s,A,0,B*s,A,0,-B*s]}
  geo.setAttribute('position',new THREE.BufferAttribute(new Float32Array(v),3));geo.computeVertexNormals();
  m=new THREE.Mesh(geo,new THREE.MeshStandardMaterial({color:S.site.roofColor,roughness:.8,side:THREE.DoubleSide}));if(!alongX)m.rotation.y=Math.PI/2}
 m.castShadow=m.receiveShadow=true;m.userData.isRoof=true;roofMeshes.push(m);return m}
// Joined roofs: rooms the architect ticked to share a roof (same roofGroup, same floor, open to the sky). A group that fills
// a rectangle gets one roof of the chosen style; any other shape gets a roof that follows the rooms' outline, so wings meet
// in hips and valleys and open space between rooms stays open.
function roomGroup(r){const g=Number(r?.roofGroup);return g?S.rooms.filter(o=>Number(o.roofGroup)===g&&lvl(o)===lvl(r)):[r]}
function roofJoined(r){const g=roomGroup(r).filter(o=>coverAbove(o)===0);return g.length>=2&&g.includes(r)}
// True when the joined rooms leave part of their rectangle uncovered (an L-shape or a gap between rooms).
function roofHasGaps(r){const g=roomGroup(r).filter(o=>coverAbove(o)===0);
 const x0=Math.min(...g.map(o=>o.x-o.w/2)),x1=Math.max(...g.map(o=>o.x+o.w/2)),z0=Math.min(...g.map(o=>o.z-o.d/2)),z1=Math.max(...g.map(o=>o.z+o.d/2));
 return g.reduce((a,o)=>a+o.w*o.d,0)<(x1-x0)*(z1-z0)*.98}
function buildJoinedRoofs(){const done=new Set();for(const r of S.rooms){if(done.has(r)||!roofJoined(r))continue;const g=roomGroup(r).filter(o=>coverAbove(o)===0);g.forEach(o=>done.add(o));
 const x0=Math.min(...g.map(o=>o.x-o.w/2)),x1=Math.max(...g.map(o=>o.x+o.w/2)),z0=Math.min(...g.map(o=>o.z-o.d/2)),z1=Math.max(...g.map(o=>o.z+o.d/2));
 const top=Math.max(...g.map(o=>roomBase(o)+FLOOR+wallH(o)));
 if(!roofHasGaps(r)){const m=roofMesh(roofStyleOf(r),x1-x0+.5,z1-z0+.5,r);if(m){m.position.set((x0+x1)/2,top,(z0+z1)/2);world.add(m)}continue}
 const m=outlineRoofMesh(roofStyleOf(r),g.map(o=>({x0:o.x-o.w/2-.25,x1:o.x+o.w/2+.25,z0:o.z-o.d/2-.25,z1:o.z+o.d/2+.25})),r);if(m){m.position.y=top;world.add(m)}}}
// A roof over the union of rectangles (world x/z, overhang included), base at y=0. Hip and gable slope up from every eave at
// the chosen pitch: on a grid, height is the chessboard distance to the outline, which for right-angled outlines is exactly
// a hip roof (ridges, hips and valleys all fall on grid lines or diagonals). Shed is one slope with closed high sides.
function outlineRoofMesh(style,rects,r){if(!['flat','gable','hip','shed'].includes(style))return null;
 if(style==='flat'){const grp=new THREE.Group();for(const q of rects){const b=new THREE.Mesh(new THREE.BoxGeometry(q.x1-q.x0,.2,q.z1-q.z0),mat(S.site.roofColor,{r:.8}));b.position.set((q.x0+q.x1)/2,.1,(q.z0+q.z1)/2);b.castShadow=b.receiveShadow=true;b.userData.isRoof=true;roofMeshes.push(b);grp.add(b)}return grp}
 const X0=Math.min(...rects.map(q=>q.x0)),X1=Math.max(...rects.map(q=>q.x1)),Z0=Math.min(...rects.map(q=>q.z0)),Z1=Math.max(...rects.map(q=>q.z1));
 let f=.125;while(Math.max(X1-X0,Z1-Z0)/f>240)f*=2;
 const NX=Math.max(1,Math.round((X1-X0)/f)),NZ=Math.max(1,Math.round((Z1-Z0)/f)),W=NX+1;
 const inside=new Uint8Array(NX*NZ);for(let j=0;j<NZ;j++)for(let i=0;i<NX;i++){const x=X0+(i+.5)*f,z=Z0+(j+.5)*f;inside[j*NX+i]=rects.some(q=>x>q.x0&&x<q.x1&&z>q.z0&&z<q.z1)?1:0}
 const cell=(i,j)=>i>=0&&j>=0&&i<NX&&j<NZ&&inside[j*NX+i]===1;
 const d=new Float32Array(W*(NZ+1));for(let j=0;j<=NZ;j++)for(let i=0;i<=NX;i++)d[j*W+i]=cell(i-1,j-1)&&cell(i,j-1)&&cell(i-1,j)&&cell(i,j)?1e9:0;
 const at=(i,j)=>i<0||j<0||i>NX||j>NZ?1e9:d[j*W+i];
 for(let j=0;j<=NZ;j++)for(let i=0;i<=NX;i++){const k=j*W+i;d[k]=Math.min(d[k],at(i-1,j)+1,at(i,j-1)+1,at(i-1,j-1)+1,at(i+1,j-1)+1)}
 for(let j=NZ;j>=0;j--)for(let i=NX;i>=0;i--){const k=j*W+i;d[k]=Math.min(d[k],at(i+1,j)+1,at(i,j+1)+1,at(i+1,j+1)+1,at(i-1,j+1)+1)}
 const t=Math.tan((Number(r?.roofPitch)||27)*Math.PI/180),rot=(((Number(r?.roofRot)||0)%360)+360)%360;
 // Shed: rises toward +z at 0°, +x at 90°, -z at 180°, -x at 270°; half the pitch rate, like the single-room shed.
 const H=style==='shed'?(i,j)=>.5*t*f*(rot===90?i:rot===180?NZ-j:rot===270?NX-i:j):(i,j)=>t*f*d[j*W+i];
 const v=[],P=(i,j,y)=>v.push(X0+i*f,y,Z0+j*f);
 for(let j=0;j<NZ;j++)for(let i=0;i<NX;i++){if(!inside[j*NX+i])continue;
  const a=[i,j],b=[i+1,j],c=[i+1,j+1],e=[i,j+1],ha=H(...a),hb=H(...b),hc=H(...c),he=H(...e);
  // Split each cell along the diagonal a crease runs on: where the other two corners are level and these two are not.
  const ac=Math.abs(hb-he)<1e-6&&Math.abs(ha-hc)>1e-6;
  for(const [p1,p2,p3] of ac?[[a,c,b],[a,e,c]]:[[a,e,b],[b,e,c]])P(p1[0],p1[1],H(...p1)),P(p2[0],p2[1],H(...p2)),P(p3[0],p3[1],H(...p3));
  if(style==='shed')for(const [n,q1,q2] of [[[i,j-1],a,b],[[i+1,j],b,c],[[i,j+1],c,e],[[i-1,j],e,a]]){if(cell(...n))continue;const h1=H(...q1),h2=H(...q2);if(h1<1e-6&&h2<1e-6)continue;
   P(q1[0],q1[1],0);P(q2[0],q2[1],0);P(q2[0],q2[1],h2);P(q1[0],q1[1],0);P(q2[0],q2[1],h2);P(q1[0],q1[1],h1)}}
 const geo=new THREE.BufferGeometry();geo.setAttribute('position',new THREE.BufferAttribute(new Float32Array(v),3));geo.computeVertexNormals();
 const m=new THREE.Mesh(geo,new THREE.MeshStandardMaterial({color:S.site.roofColor,roughness:.8,side:THREE.DoubleSide}));m.castShadow=m.receiveShadow=true;m.userData.isRoof=true;roofMeshes.push(m);return m}
// Rooms that touch this one along a wall (on the same floor, open to the sky) can share its roof.
// Walls this room shares with other rooms on its floor: the neighbour, which side of this room, and the shared stretch
// (lo..hi in world x for top/bottom, world z for left/right). Only the shared stretch can be opened up.
function sharedWalls(r){const out=[];for(const o of S.rooms){if(o===r||lvl(o)!==lvl(r))continue;
  if(Math.abs(Math.abs(o.x-r.x)-(o.w+r.w)/2)<.05){const lo=Math.max(o.z-o.d/2,r.z-r.d/2),hi=Math.min(o.z+o.d/2,r.z+r.d/2);if(hi-lo>.3)out.push({o,side:o.x>r.x?'right':'left',lo,hi})}
  else if(Math.abs(Math.abs(o.z-r.z)-(o.d+r.d)/2)<.05){const lo=Math.max(o.x-o.w/2,r.x-r.w/2),hi=Math.min(o.x+o.w/2,r.x+r.w/2);if(hi-lo>.3)out.push({o,side:o.z>r.z?'bottom':'top',lo,hi})}}
 return out}
// A wall between two rooms is open only after the architect removes it; either room's list counts.
const wallOpen=(a,b)=>(a.openTo||[]).includes(b.id)||(b.openTo||[]).includes(a.id);
function setWallOpen(a,b,open){if(open){a.openTo=[...new Set([...(a.openTo||[]),b.id])]}else for(const[x,y]of[[a,b],[b,a]]){x.openTo=(x.openTo||[]).filter(id=>id!==y.id);if(!x.openTo.length)delete x.openTo}}
// Drops openings between rooms that no longer share a wall (moved apart, resized, deleted), so a wall never vanishes on its own later.
function pruneOpenWalls(){for(const r of S.rooms){if(!r.openTo)continue;const near=new Set(sharedWalls(r).map(w=>w.o.id));r.openTo=r.openTo.filter(id=>near.has(id));if(!r.openTo.length)delete r.openTo}}
function touchingRooms(r){return S.rooms.filter(o=>o!==r&&lvl(o)===lvl(r)&&coverAbove(o)===0&&((Math.abs(Math.abs(o.x-r.x)-(o.w+r.w)/2)<.05&&Math.min(o.z+o.d/2,r.z+r.d/2)-Math.max(o.z-o.d/2,r.z-r.d/2)>.5)||(Math.abs(Math.abs(o.z-r.z)-(o.d+r.d)/2)<.05&&Math.min(o.x+o.w/2,r.x+r.w/2)-Math.max(o.x-o.w/2,r.x-r.w/2)>.5)))}
// Rooms the architect can pick to share this room's roof: any other room on the same floor that is open to the sky.
function roofCandidates(r){return S.rooms.filter(o=>o!==r&&lvl(o)===lvl(r)&&coverAbove(o)===0)}
// Adds one chosen room (only that room, not its old roof group) to this room's roof, aligning wall heights and roof settings.
function joinRoof(r,other){if(!other||!roofCandidates(r).includes(other))return toast('Choose a room on the same floor with nothing built above it.');
 if(Number(other.roofGroup)&&other.roofGroup!==r.roofGroup)leaveRoof(other);
 const id=Number(r.roofGroup)||Math.max(0,...S.rooms.map(o=>Number(o.roofGroup)||0))+1;r.roofGroup=id;other.roofGroup=id;const group=roomGroup(r);
 const h=Math.max(...group.map(o=>Number(o.h)||floorH(lvl(o))));group.forEach(o=>{o.h=h;if(r.roof)o.roof=r.roof;else delete o.roof;if(r.roofRot)o.roofRot=r.roofRot;else delete o.roofRot;if(r.roofPitch)o.roofPitch=r.roofPitch;else delete o.roofPitch});
 toast(other.name+' now shares a roof with '+r.name+'. Their walls share one height.')}
// Takes one room out of its roof group; a group left with a single room goes back to a normal roof.
function leaveRoof(r){const rest=roomGroup(r).filter(o=>o!==r);delete r.roofGroup;if(rest.length===1)delete rest[0].roofGroup}
function splitRoof(r){leaveRoof(r);toast(r.name+' now has its own roof.')}
function buildModel(o){
 const g=new THREE.Group(),{w,d,h}=o,c=o.color||CAT[o.type].c;
 const box=(bw,bh,bd,x,y,z,col,op)=>{const m=new THREE.Mesh(new THREE.BoxGeometry(bw,bh,bd),mat(col,op));m.position.set(x,y+bh/2,z);m.castShadow=m.receiveShadow=true;g.add(m);return m};
 const cyl=(rt,rb,hh,x,y,z,col,seg=10,op)=>{const m=new THREE.Mesh(new THREE.CylinderGeometry(rt,rb,hh,seg),mat(col,op));m.position.set(x,y+hh/2,z);m.castShadow=m.receiveShadow=true;g.add(m);return m};
 switch(o.type){
 case'Door':{const fw=.07,tt=T+.04;box(fw,h,tt,-w/2+fw/2,0,0,'#6d5238');box(fw,h,tt,w/2-fw/2,0,0,'#6d5238');box(w,fw,tt,0,h-fw,0,'#6d5238');box(w-fw*2,h-fw,.05,0,0,0,c);box(.04,.04,.1,w/2-.16,h*.47,0,'#cfd6dd',{m:.8,r:.3});break}
 case'Window':{const fw=.06,tt=T+.04,y0=o.e||0;box(w,fw,tt,0,y0,0,'#f1f4f7');box(w,fw,tt,0,y0+h-fw,0,'#f1f4f7');box(fw,h,tt,-w/2+fw/2,y0,0,'#f1f4f7');box(fw,h,tt,w/2-fw/2,y0,0,'#f1f4f7');box(fw*.6,h-fw*2,tt*.6,0,y0+fw,0,'#f1f4f7');box(w-fw*2,h-fw*2,.025,0,y0+fw,0,'#a9dcf5',{glass:1,t:.38,r:.05,m:.1});box(w+.14,.05,tt+.12,0,y0-.05,0,'#dfe4ea');break}
 case'Bed':box(w,.22,d,0,.08,0,'#6b5646');box(w-.06,.22,d-.08,0,.3,.02,'#f3f1ec');box(w,h+.35,.08,0,.08,-d/2+.04,'#6b5646');box(w/2-.12,.1,.42,-w/4,.52,-d/2+.38,'#ffffff');box(w/2-.12,.1,.42,w/4,.52,-d/2+.38,'#ffffff');box(w-.04,.06,d*.55,0,.52,d*.17,c);break;
 case'Sofa':box(w,.4,d,0,.1,0,c);box(w-.5,.14,d-.3,0,.5,.1,shade(c,1.15));box(w-.1,h-.35,.25,0,.4,-d/2+.13,c);box(.22,.65,d,-(w/2-.11),.1,0,shade(c,.85));box(.22,.65,d,w/2-.11,.1,0,shade(c,.85));break;
 case'Table':box(w,.06,d,0,h-.06,0,c);for(const sx of[-1,1])for(const sz of[-1,1])box(.07,h-.06,.07,sx*(w/2-.08),0,sz*(d/2-.08),shade(c,.75));break;
 case'Chair':box(w,.05,d,0,.45,0,c);box(w,.45,.05,0,.5,-d/2+.03,c);for(const sx of[-1,1])for(const sz of[-1,1])box(.04,.45,.04,sx*(w/2-.04),0,sz*(d/2-.04),shade(c,.7));break;
 case'Wardrobe':box(w,h,d,0,0,0,c);box(.012,h*.88,.01,0,h*.06,d/2+.003,shade(c,.55));box(.04,.2,.02,-.07,h*.45,d/2+.01,'#2b2b2b');box(.04,.2,.02,.07,h*.45,d/2+.01,'#2b2b2b');break;
 case'Desk':box(w,.05,d,0,h-.05,0,c);box(.04,h-.05,d-.05,-(w/2-.03),0,0,shade(c,.8));box(.04,h-.05,d-.05,w/2-.03,0,0,shade(c,.8));box(.55,.32,.03,0,h+.12,-d/2+.15,'#1d2229');box(.06,.12,.06,0,h,-d/2+.15,'#333');break;
 case'Rug':box(w,h,d,0,0,0,c);break;
 case'Plant':cyl(w*.38,w*.28,.3,0,0,0,'#a1694b');{const m=new THREE.Mesh(new THREE.IcosahedronGeometry(w*.62,1),mat('#3f9457',{flat:1}));m.position.y=.3+(h-.3)*.55;m.scale.y=(h-.3)/(w*1.1);m.castShadow=true;g.add(m)}break;
 case'Toilet':box(w*.85,.4,d*.6,0,0,d*.18,'#f2f4f6');box(w,.45,.2,0,.35,-d/2+.1,'#f2f4f6');box(w*.85,.03,d*.58,0,.4,d*.18,'#e1e6ea');break;
 case'Sink':box(w,h-.1,d,0,0,0,c);box(w+.02,.05,d+.02,0,h-.1,0,'#f0f3f6');box(w*.55,.02,d*.5,0,h-.05,0,'#b9d1e3');cyl(.015,.015,.14,0,h-.05,-d*.3,'#c0c7ce',6);break;
 case'Bathtub':box(w,h,d,0,0,0,c);box(w-.16,.03,d-.16,0,h-.015,0,'#bcd5e8');break;
 case'Counter':box(w,h-.04,d,0,0,0,c);box(w+.02,.04,d+.02,0,h-.04,0,'#2f3a46');for(const x of[-w*.25,w*.05])cyl(.12,.12,.012,x,h,0,'#1b1f24',16);box(w*.22,.012,d*.6,w*.3,h,0,'#9aa7b5',{m:.8,r:.3});break;
 case'Fridge':box(w,h,d,0,0,0,c);box(w-.02,.012,.01,0,h*.66,d/2+.003,'#8c97a3');box(.03,.5,.03,w/2-.08,h*.7,d/2+.02,'#8a949e');box(.03,.3,.03,w/2-.08,h*.3,d/2+.02,'#8a949e');break;
 case'Tree':{const s=w/2;cyl(.1*s,.17*s,h*.38,0,0,0,'#7a5639',8);const tiers=[[.52,.46,.28],[.4,.38,.5],[.28,.32,.7]];tiers.forEach(([rr,hh,yy],i)=>{const m=new THREE.Mesh(new THREE.ConeGeometry(w*rr,h*hh,9),mat(shade(c,1-i*.08),{flat:1,r:.9}));m.position.y=h*yy+h*hh*.35;m.castShadow=true;g.add(m)})}break;
 case'Bush':{const m=new THREE.Mesh(new THREE.IcosahedronGeometry(w/2,1),mat(c,{flat:1,r:.95}));m.scale.y=h/w;m.position.y=h/2;m.castShadow=true;g.add(m)}break;
 case'Stair':case'Fire exit stair':case'Outside stair':{const rise=stairRise(o),n=Math.max(3,Math.round(rise/.18)),run=d/n;
  // Solid flight: the bottom step is at +d/2 and the flight climbs toward -d/2.
  for(let i=0;i<n;i++)box(w,rise*(i+1)/n,run+.005,0,0,d/2-(i+.5)*run,shade(c,1-(i%2)*.06),{r:.85});
  if(o.type==='Fire exit stair'){const op={t:.28,r:.6};box(.06,rise+.9,d,-w/2-.03,0,0,c,op);box(.06,rise+.9,d,w/2+.03,0,0,c,op);box(w+.12,rise+.9,.06,0,0,-d/2-.03,c,op)}
  else for(const sx of[-1,1]){box(.04,.9,.04,sx*(w/2-.03),0,d/2-.05,'#5b6470');box(.04,.9,.04,sx*(w/2-.03),rise,-d/2+.05,'#5b6470')}
  if(o.type==='Outside stair'&&o.landing){box(w+.4,.08,1.1,0,rise-.08,-d/2-.55+.02,'#5b6470',{m:.4,r:.5});box(w+.4,.04,.04,0,rise+.95,-d/2-.02,'#5b6470')}
  // Guard railing around the floor opening on the floor above: both long sides and the low end.
  if(o.type==='Stair'&&lvl(o)<S.floors.length-1){const rc='#4a5560',rh=.95,y=rise;for(const sx of[-1,1]){box(.05,.05,d,sx*(w/2+.05),y+rh,0,rc);for(const pz of[-d/2,0,d/2])box(.04,rh,.04,sx*(w/2+.05),y,pz,rc)}box(w+.1,.05,.05,0,y+rh,d/2+.05,rc);box(.04,rh,.04,0,y,d/2+.05,rc)}
  break}
 case'Fire exit ladder':case'Outside ladder':{const rise=stairRise(o),rc=c,lw=Math.min(w,.5);
  // Two rails with rungs every 0.3 m, against the wall at -d/2; the rails stand 1 m above the floor for stepping off.
  const lz=-d/2+.12;for(const sx of[-1,1])box(.05,rise,.05,sx*lw/2,0,lz,rc,{m:.6,r:.4});for(let y=.3;y<rise-.05;y+=.3)box(lw,.03,.03,0,y,lz,rc,{m:.6,r:.4});
  // Landing platforms: one at the top of the climb and one every 6 m below it.
  if(o.landing){const tops=[rise-1];for(let y=rise-1-6;y>1.5;y-=6)tops.push(y);for(const y of tops){box(lw+.6,.06,1,0,y-.06,lz+.55,'#5b6470',{m:.5,r:.5});box(lw+.6,.04,.04,0,y+.95,lz+1.03,'#5b6470');for(const sx of[-1,1])box(.04,.95,1,sx*(lw/2+.3),y,lz+.55,'#5b6470',{t:.25})}}
  if(o.cage)for(let y=2.2;y<rise;y+=.9){box(.03,.03,d-.15,-(lw/2+.12),y,lz+(d-.15)/2,rc);box(.03,.03,d-.15,lw/2+.12,y,lz+(d-.15)/2,rc);box(lw+.27,.03,.03,0,y,lz+d-.15,rc)}
  break}
 case'Elevator':{const rise=stairRise(o);box(w,rise,d,0,0,0,c,{t:.45,r:.3,m:.3});box(w*.6,2.1,.04,0,0,d/2+.02,'#c9d1db',{m:.7,r:.3});break}
 case'Car':box(w,.5,d,0,.28,0,c,{m:.5,r:.3});box(w*.86,.46,d*.5,0,.78,-d*.04,shade(c,.9),{m:.4,r:.3});box(w*.82,.34,d*.46,0,.84,-d*.04,'#1b2733',{r:.1,m:.6});for(const sx of[-1,1])for(const sz of[-1,1]){const m=new THREE.Mesh(new THREE.CylinderGeometry(.33,.33,.22,14),mat('#15181c'));m.rotation.z=Math.PI/2;m.position.set(sx*(w/2-.05),.33,sz*(d/2-.85));m.castShadow=true;g.add(m)}break;
 }
 return g}
// Height a stair or lift climbs: to the floor above, or for an outside stair from the ground to its floor.
const floorTop=L=>groundDatum()+stackH(L)+FLOOR;
function stairRise(o){const L=lvl(o);if(isExterior(o))return Math.max(.3,(o.toRoof?floorTop(L)+floorH(L):floorTop(L))-terrainH(o.x,o.z))+(stairKind(o)==='outside'?0:1);if(L>=S.floors.length-1)return floorH(L);return Math.max(.5,floorTop(L+1)-objBaseY(o))}
// Stairs and lifts on floor L cut an opening in the floor above them.
const openingsBelow=(r,L)=>S.objects.filter(o=>lvl(o)===L&&(isStair(o)||stairKind(o)==='lift')&&inRoom(r,o.x,o.z,0));
// A floor slab with rectangular openings, spanning y 0..FLOOR in the room's local space.
function slabMesh(r,holes,color,pad=0){
 if(!holes.length){const m=new THREE.Mesh(new THREE.BoxGeometry(r.w+pad,FLOOR-(pad?.01:0),r.d+pad),mat(color,{r:.55}));m.position.y=(FLOOR-(pad?.01:0))/2;return m}
 const hw0=(r.w+pad)/2,hd0=(r.d+pad)/2,sh=new THREE.Shape();sh.moveTo(-hw0,hd0);sh.lineTo(hw0,hd0);sh.lineTo(hw0,-hd0);sh.lineTo(-hw0,-hd0);sh.closePath();
 for(const o of holes){const[hw,hd]=halfWD(o),x0=Math.max(-hw0+.05,o.x-r.x-hw),x1=Math.min(hw0-.05,o.x-r.x+hw),z0=Math.max(-hd0+.05,o.z-r.z-hd),z1=Math.min(hd0-.05,o.z-r.z+hd);if(x1-x0<.2||z1-z0<.2)continue;const h=new THREE.Path();h.moveTo(x0,-z0);h.lineTo(x0,-z1);h.lineTo(x1,-z1);h.lineTo(x1,-z0);h.closePath();sh.holes.push(h)}
 const geo=new THREE.ExtrudeGeometry(sh,{depth:FLOOR-(pad?.01:0),bevelEnabled:false});geo.rotateX(-Math.PI/2);return new THREE.Mesh(geo,mat(color,{r:.55}))}
const objBaseY=o=>isExterior(o)?terrainH(o.x,o.z):floorTopAt(o.x,o.z,.12,lvl(o));
function buildObject(o){
 const g=buildModel(o);g.userData={kind:'object',id:o.id};g.position.set(o.x,objBaseY(o),o.z);g.rotation.y=(o.rot||0)*Math.PI/180;world.add(g)}
function applySelection3D(){if(selBox){scene.remove(selBox);selBox.geometry.dispose();selBox=null}if(!sel||!world)return;const g=world.children.find(c=>c.userData.kind===sel.kind&&c.userData.id===sel.id);if(g){selBox=new THREE.BoxHelper(g,0xf2b84b);scene.add(selBox)}}
function syncLive(kind,it){const g=world.children.find(c=>c.userData.kind===kind&&c.userData.id===it.id);if(!g)return;g.position.x=it.x;g.position.z=it.z;if(kind==='object'){g.position.y=objBaseY(it);g.rotation.y=it.rot*Math.PI/180}else{const pad=roomBase(it);g.position.y=pad;const lb=world.children.find(c=>c.userData.labelFor===it.id);if(lb)lb.position.set(it.x,pad+FLOOR+wallH(it)+.7,it.z)}}

/* ---------- environment ---------- */
function applyEnv(){
 if(!scene)return;const h=S.env.hour,w=S.env.weather,e=Math.sin((h-6)/12*Math.PI),day=clamp(e*2.4,0,1),warm=1-clamp(e*3,0,1),dim={clear:1,rain:.55,storm:.33}[w]||1;
 const az=(h-6)/12*Math.PI;sun.position.set(-Math.cos(az)*38,Math.max(e,.05)*38+3,-12);sun.target.position.set(0,0,0);
 sun.color.setRGB(1,lerp(1,.6,warm),lerp(.94,.35,warm));sun.intensity=e>0?(.4+2.9*Math.pow(e,.55))*dim:0;moon.intensity=(1-day)*.55;
 baseHemi=(.28+1.5*day)*(w==='clear'?1:.8);hemi.intensity=baseHemi;hemi.color.setHex(day>.2?0xcfe6ff:0x6f86b5);
 const topN=[5,9,18],horN=[22,36,58],topD=[70,148,222],horD=[190,222,246],topS=[48,60,120],horS=[255,150,100],grey=[100,112,126];
 let top=mixA(topN,topD,day),hor=mixA(horN,horD,day);top=mixA(top,topS,warm*day*.8);hor=mixA(hor,horS,warm*day*.85);
 if(w!=='clear'){const k=w==='storm'?.7:.45;top=mixA(top,mixA(grey,[20,24,32],1-day),k);hor=mixA(hor,mixA(grey,[24,28,36],1-day),k)}
 const c=document.createElement('canvas');c.width=4;c.height=256;const x=c.getContext('2d'),gr=x.createLinearGradient(0,0,0,256);gr.addColorStop(0,toHex(top));gr.addColorStop(.62,toHex(hor));gr.addColorStop(1,toHex(hor));x.fillStyle=gr;x.fillRect(0,0,4,256);
 if(skyTex)skyTex.dispose();skyTex=new THREE.CanvasTexture(c);skyTex.colorSpace=THREE.SRGBColorSpace;scene.background=skyTex;scene.fog.color.setRGB(hor[0]/255,hor[1]/255,hor[2]/255,THREE.SRGBColorSpace);
 stars.material.opacity=(1-day)*(w==='clear'?1:.2);rain.visible=w!=='clear';rain.material.opacity=w==='storm'?.8:.55;
 glassMats.forEach(m=>{m.emissiveIntensity=(1-day)*1.3});updateSim();}
function updateFlood(){if(floodMesh)floodMesh.position.y=S.site.ground+S.env.flood;updateSim()}
function updateSim(){
 $('simBar').style.display=S.env.sim?'block':'none';$('simBtn').textContent=S.env.sim?'■ Stop simulation':'▶ Run simulation';$('simBtn').classList.toggle('primary',!S.env.sim);
 const el=$('simReport');if(!S.env.sim){el.textContent='Simulation is off. This is a visual study only — not a safety certification.';return}
 const lvl=S.site.ground+S.env.flood,wet=S.rooms.filter(r=>roomBase(r)+FLOOR<lvl),h=S.env.hour,hh=String(Math.floor(h)).padStart(2,'0')+':'+String(Math.round((h%1)*60)).padStart(2,'0');
 let t=`<b>Conditions:</b> ${hh}, ${esc(S.env.weather)}.<br><b>Flood plane:</b> +${S.env.flood.toFixed(1)} m above datum. `;
 t+=wet.length?`<span class="bad">${wet.length} room${wet.length>1?'s':''} sit below this level: ${wet.map(r=>esc(r.name)).join(', ')}.</span> Consider raising the finished floor or regrading.`:'<span class="ok">All finished floors sit above the flood plane.</span>';
 el.innerHTML=t}

/* ---------- camera ---------- */
function updateCam(){if(!camera||playMode)return;camera.position.set(cam.tx+cam.dist*Math.sin(cam.phi)*Math.sin(cam.theta),cam.ty+cam.dist*Math.cos(cam.phi),cam.tz+cam.dist*Math.sin(cam.phi)*Math.cos(cam.theta));camera.lookAt(cam.tx,cam.ty,cam.tz)}
function fitCamera(top){const tall=S.floors&&S.floors.length>1?totalHeight():0;Object.assign(cam,{tx:0,ty:S.site.ground+1+(top?0:tall*.35),tz:0,dist:Math.max(S.site.width,S.site.depth,tall*1.1)*(top?1.25:1.35),theta:top?0:.75,phi:top?.0001:1.0});updateCam()}
function resize(){const w=wrap.clientWidth,h=wrap.clientHeight;if(renderer&&w&&h){renderer.setSize(w,h,false);camera.aspect=w/h;camera.updateProjectionMatrix()}fit2D();draw2D()}
function animate(t){requestAnimationFrame(animate);if(!renderer)return;const dt=Math.min(.05,(t-lastT)/1000||0);lastT=t;if(view==='2d')return;
 if(playMode)stepPlay(dt);
 if(rain.visible){const a=rain.geometry.attributes.position,sp=S.env.weather==='storm'?26:16;for(let i=0;i<a.count;i++){let y=a.array[i*3+1]-sp*dt;if(y<0)y=30;a.array[i*3+1]=y}a.needsUpdate=true}
 if(S.env.weather==='storm'&&Math.random()<.006)flash=1;if(flash>0){hemi.intensity=baseHemi+flash*4;flash-=dt*5;if(flash<=0)hemi.intensity=baseHemi}
 if(floodMesh)floodMesh.position.y=S.site.ground+S.env.flood+Math.sin(t*.002)*.03;
 if(selBox&&!playMode){selBox.update();selBox.visible=true}else if(selBox)selBox.visible=false;
 renderer.render(scene,camera)}

/* ---------- play mode ---------- */
function enterPlay(){if(!renderer)return;if(view!=='3d')setView('3d');playMode=true;play.x=0;play.z=Math.min(S.site.depth/2-2,(S.rooms.length?Math.max(...S.rooms.map(r=>r.z+r.d/2)):0)+4);play.yaw=0;play.pitch=0;play.y=floorTopAt(play.x,play.z,.12,0)+1.65;camera.rotation.order='YXZ';$('playBtn').textContent='■ Exit walk';$('viewTitle').textContent='Walk-through';$('hint').textContent='WASD / arrows move · mouse look (click scene to capture) · Shift run · Esc exit';cv3.requestPointerLock?.();toast('Walk-through started')}
function exitPlay(){playMode=false;document.exitPointerLock?.();$('playBtn').textContent='▶ Walk through';updateCam();setView(view)}
function stepPlay(dt){const sp=(keys.shift?6:3)*dt;let f=0,s=0;if(keys.w||keys.arrowup)f++;if(keys.s||keys.arrowdown)f--;if(keys.d||keys.arrowright)s++;if(keys.a||keys.arrowleft)s--;
 const fx=-Math.sin(play.yaw),fz=-Math.cos(play.yaw),rx=Math.cos(play.yaw),rz=-Math.sin(play.yaw);play.x=clamp(play.x+(fx*f+rx*s)*sp,-S.site.width/2+.4,S.site.width/2-.4);play.z=clamp(play.z+(fz*f+rz*s)*sp,-S.site.depth/2+.4,S.site.depth/2-.4);
 play.y=lerp(play.y,floorTopAt(play.x,play.z,0,0)+1.65,Math.min(1,dt*10));camera.position.set(play.x,play.y,play.z);camera.rotation.set(play.pitch,play.yaw,0)}

/* ---------- geometry helpers ---------- */
function clampRoom(r){const sw=S.site.width,sd=S.site.depth;r.w=Math.min(r.w,sw);r.d=Math.min(r.d,sd);r.x=clamp(r.x,-sw/2+r.w/2,sw/2-r.w/2);r.z=clamp(r.z,-sd/2+r.d/2,sd/2-r.d/2)}
function clampRooms(){S.rooms.forEach(clampRoom);S.objects.forEach(o=>{o.x=clamp(o.x,-S.site.width/2+.2,S.site.width/2-.2);o.z=clamp(o.z,-S.site.depth/2+.2,S.site.depth/2-.2)});S.river.pts.forEach(p=>{p.x=clamp(p.x,-S.site.width/2,S.site.width/2);p.z=clamp(p.z,-S.site.depth/2,S.site.depth/2)})}
const objectsInRoom=r=>S.objects.filter(o=>lvl(o)===lvl(r)&&inRoom(r,o.x,o.z,T));
function moveRoomTo(r,x,z,loud){const sw=S.site.width,sd=S.site.depth,cl=()=>{x=clamp(x,-sw/2+r.w/2,sw/2-r.w/2);z=clamp(z,-sd/2+r.d/2,sd/2-r.d/2)};cl();
 if(overlapRoom(r,x,z)){const p=resolveRoomPos(r,x,z);if(p){[x,z]=p;cl()}const o=overlapRoom(r,x,z);if(o){if(loud)toast(overlapMsg(o));return[]}}
 const dx=x-r.x,dz=z-r.z;if(!dx&&!dz)return[];const at=objectsInRoom(r);at.forEach(o=>{o.x+=dx;o.z+=dz});r.x=x;r.z=z;return at}
function edgeSnap(r,x,z){const th=.35;let bx=th,bz=th,nx=x,nz=z;for(const o of S.rooms){if(o===r||lvl(o)!==lvl(r))continue;if(Math.abs(z-o.z)<(r.d+o.d)/2+th)for(const tx of[o.x+o.w/2+r.w/2,o.x-o.w/2-r.w/2,o.x-o.w/2+r.w/2,o.x+o.w/2-r.w/2]){const dd=Math.abs(tx-x);if(dd<bx){bx=dd;nx=tx}}if(Math.abs(x-o.x)<(r.w+o.w)/2+th)for(const tz of[o.z+o.d/2+r.d/2,o.z-o.d/2-r.d/2,o.z-o.d/2+r.d/2,o.z+o.d/2-r.d/2]){const dd=Math.abs(tz-z);if(dd<bz){bz=dd;nz=tz}}}return[nx,nz]}
function wallSnap(o,x,z){let best=null,bd=.9;for(const r of S.rooms.filter(q=>lvl(q)===lvl(o)))for(const sd of[{h:1,off:-r.d/2,rot:0},{h:1,off:r.d/2,rot:180},{h:0,off:-r.w/2,rot:90},{h:0,off:r.w/2,rot:270}]){let d,px,pz;if(sd.h){const z0=r.z+sd.off,lo=r.x-r.w/2+o.w/2+.1,hi=r.x+r.w/2-o.w/2-.1;if(lo>hi)continue;d=Math.hypot(Math.max(0,Math.abs(x-r.x)-r.w/2),z-z0);px=clamp(Math.round(x*10)/10,lo,hi);pz=z0}else{const x0=r.x+sd.off,lo=r.z-r.d/2+o.w/2+.1,hi=r.z+r.d/2-o.w/2-.1;if(lo>hi)continue;d=Math.hypot(x-x0,Math.max(0,Math.abs(z-r.z)-r.d/2));pz=clamp(Math.round(z*10)/10,lo,hi);px=x0}if(d<bd){bd=d;const keep=Math.round(((o.rot%180)+180)%180)===(sd.h?0:90);best={x:px,z:pz,rot:keep?o.rot:sd.rot}}}return best}
// Outside stairs and ladders snap flush against the nearest outer wall on their floor, facing outward
// (their back, local -z, against the wall). Only walls with no room on the other side count as outer walls.
function exteriorSnap(o,x,z){const L=lvl(o),rs=S.rooms.filter(q=>lvl(q)===L);let best=null,bd=1.5;
 for(const r of rs)for(const sd of[{n:[0,1],rot:0},{n:[0,-1],rot:180},{n:[1,0],rot:90},{n:[-1,0],rot:270}]){
  const horiz=sd.n[0]===0,ex=r.x+sd.n[0]*r.w/2,ez=r.z+sd.n[1]*r.d/2,along=horiz?clamp(x,r.x-r.w/2+o.w/2,r.x+r.w/2-o.w/2):clamp(z,r.z-r.d/2+o.w/2,r.z+r.d/2-o.w/2);
  const px=horiz?along:ex+sd.n[0]*.1,pz=horiz?ez+sd.n[1]*.1:along;if(rs.some(q=>q!==r&&inRoom(q,px,pz,0)))continue;
  const dist=horiz?Math.abs(z-ez):Math.abs(x-ex);if(dist<bd){bd=dist;const off=T/2+o.d/2+.02;best={x:horiz?along:ex+sd.n[0]*off,z:horiz?ez+sd.n[1]*off:along,rot:sd.rot}}}
 return best}
function placeObject(o,x,z){if(isOpening(o.type)){const w=wallSnap(o,x,z);if(w){o.x=w.x;o.z=w.z;o.rot=w.rot;return}}
 if(isExterior(o)){const w=exteriorSnap(o,x,z);if(w){o.x=w.x;o.z=w.z;o.rot=w.rot;return}}if(snapOn){x=Math.round(x/G)*G;z=Math.round(z/G)*G}o.x=clamp(x,-S.site.width/2+.2,S.site.width/2-.2);o.z=clamp(z,-S.site.depth/2+.2,S.site.depth/2-.2)}
function placeRoom(r,x,z){if(snapOn){x=Math.round((x-r.w/2)/G)*G+r.w/2;z=Math.round((z-r.d/2)/G)*G+r.d/2}[x,z]=edgeSnap(r,x,z);const p=resolveRoomPos(r,x,z);if(!p)return[];return moveRoomTo(r,p[0],p[1])}
function freeSpot(w,d,L=curFloor){const sw=S.site.width,sd=S.site.depth,c=[];for(let z=-sd/2+d/2;z<=sd/2-d/2+.01;z+=.5)for(let x=-sw/2+w/2;x<=sw/2-w/2+.01;x+=.5)c.push([x,z]);c.sort((a,b)=>Math.hypot(a[0],a[1])-Math.hypot(b[0],b[1]));for(const[x,z]of c)if(!S.rooms.some(o=>lvl(o)===L&&Math.abs(o.x-x)<(o.w+w)/2-.01&&Math.abs(o.z-z)<(o.d+d)/2-.01)&&(S.river.pts.length<2||riverDist(x,z)>S.river.width/2+Math.max(w,d)/2+1))return{x:Math.round(x*4)/4,z:Math.round(z*4)/4};return{x:0,z:0}}

/* ---------- add / remove ---------- */
function addRoom(type){if(S.rooms.length>=MAX_ROOMS)return toast('A project can have up to '+MAX_ROOMS+' rooms');const p=ROOMS[type]||ROOMS.Custom,pos=freeSpot(p.w,p.d),r={id:S.nextId++,name:type==='Custom'?'Room':type,w:p.w,d:p.d,c:p.c,x:pos.x,z:pos.z,level:curFloor};S.rooms.push(r);select({kind:'room',id:r.id});rebuild();commit();renderPanels();toast(r.name+' added to '+floorName(curFloor)+' — drag to position, edit size in the inspector')}
function addObject(type){const c=CAT[type],ext=['outside','fireladder','ladder'].includes(c.stair);if(ext&&!curFloor)return toast((/^[aeiou]/i.test(type)?'An ':'A ')+type.toLowerCase()+' belongs to the upper floor it reaches. Switch to Floor 2 or higher, then add it beside '+(c.stair==='outside'?'a door':'a window or door')+'.');
 const o={id:S.nextId++,type,x:0,z:0,rot:0,w:c.w,d:c.d,h:c.h,e:c.e,level:c.out?0:curFloor};
 const fr=S.rooms.filter(r=>lvl(r)===o.level),selRoom=sel&&sel.kind==='room'&&lvl(getItem(sel))===o.level?getItem(sel):(sel&&getItem(sel)&&lvl(getItem(sel))===o.level?fr.find(r=>inRoom(r,getItem(sel).x,getItem(sel).z,0)):null),room=selRoom||fr[fr.length-1];
 if(ext){if(fr.length){const b=roomLayoutBounds(fr);o.x=clamp(b.x1+o.w/2+.2,-S.site.width/2+o.w/2,S.site.width/2-o.w/2);o.z=clamp((b.z0+b.z1)/2,-S.site.depth/2+o.d/2,S.site.depth/2-o.d/2);
  const op=S.objects.find(q=>lvl(q)===o.level&&(q.type==='Door'||(c.stair!=='outside'&&q.type==='Window'))&&fr.filter(r=>Math.abs(Math.abs(q.z-r.z)-r.d/2)<.22&&Math.abs(q.x-r.x)<=r.w/2||Math.abs(Math.abs(q.x-r.x)-r.w/2)<.22&&Math.abs(q.z-r.z)<=r.d/2).length===1);
  if(op){const hz=Math.abs(Math.sin((op.rot||0)*Math.PI/180))<.5,shift=op.w/2+o.w/2+.15;o.x=op.x+(hz?shift:0);o.z=op.z+(hz?0:shift)}
  const w=exteriorSnap(o,o.x,o.z);if(w){o.x=w.x;o.z=w.z;o.rot=w.rot}}
  if(c.stair==='fireladder')o.cage=true;}
 else if(isOpening(type)&&room){const side=type==='Door'?{n:'s',z:room.z+room.d/2,rot:180}:{n:'n',z:room.z-room.d/2,rot:0},L=room.w;let px=room.x;for(const off of[0,-1.4,1.4,-2.8,2.8,-4.2,4.2]){const x=room.x+off;if(Math.abs(off)+o.w/2+.2>L/2)continue;if(!S.objects.some(q=>isOpening(q.type)&&lvl(q)===o.level&&Math.abs(q.z-side.z)<.3&&Math.abs(q.x-x)<(q.w+o.w)/2+.1)){px=x;break}}o.x=px;o.z=side.z;o.rot=side.rot}
 else if(c.out||!room){const rw=S.river.width/2;let ok=false;for(let i=0;i<80&&!ok;i++){const x=(Math.random()-.5)*(S.site.width-3),z=(Math.random()-.5)*(S.site.depth-3);if(S.rooms.some(r=>inRoom(r,x,z,1.2)))continue;if(S.river.pts.length>1&&riverDist(x,z)<rw+1.2)continue;o.x=Math.round(x*2)/2;o.z=Math.round(z*2)/2;ok=true}}
 else{let done=false;const rad=Math.max(c.w,c.d)/2;for(let r=0;r<=2&&!done;r+=.5)for(let a=0;a<12&&!done;a++){const x=room.x+Math.cos(a)*r,z=room.z+Math.sin(a)*r;if(Math.abs(x-room.x)>room.w/2-rad-.1||Math.abs(z-room.z)>room.d/2-rad-.1)continue;if(S.objects.some(q=>lvl(q)===o.level&&!isOpening(q.type)&&q.type!=='Rug'&&Math.hypot(q.x-x,q.z-z)<rad+Math.max(q.w,q.d)/2-.1))continue;o.x=Math.round(x*4)/4;o.z=Math.round(z*4)/4;done=true}if(!done){o.x=room.x;o.z=room.z}}
 S.objects.push(o);select({kind:'object',id:o.id});rebuild();commit();renderPanels();
 toast(ext?type+' added beside '+floorName(o.level)+' — drag it next to '+(c.stair==='outside'?'a door':'a window or door')+' on an outer wall':(c.stair==='inside'||c.stair==='fire')&&o.level>=S.floors.length-1?type+' added — add a floor above for it to reach':c.stair?type+' added — it rises to '+floorName(o.level+1)+'; place it inside a room on both floors':type+' added'+(c.out&&curFloor?' at ground level':''))}
function removeSel(){if(!sel)return;if(sel.kind==='room')S.rooms=S.rooms.filter(r=>r.id!==sel.id);else S.objects=S.objects.filter(o=>o.id!==sel.id);sel=null;rebuild();commit();renderPanels()}
function dupSel(){const it=getItem(sel);if(!it)return;if(sel.kind==='room'&&S.rooms.length>=MAX_ROOMS)return toast('A project can have up to '+MAX_ROOMS+' rooms');const n=JSON.parse(JSON.stringify(it));n.id=S.nextId++;if(sel.kind==='room'){delete n.roofGroup;delete n.openTo;const f=freeSpot(n.w,n.d,lvl(n));n.x=f.x;n.z=f.z;clampRoom(n);if(overlapRoom(n))return toast('No free space on this floor for a copy of '+it.name+'.');S.rooms.push(n)}else{n.x+=.75;n.z+=.75;S.objects.push(n)}select({kind:sel.kind,id:n.id});rebuild();commit();renderPanels()}
function rotSel(){const it=getItem(sel);if(!it||sel.kind==='room'){if(it){[it.w,it.d]=[it.d,it.w];clampRoom(it);const o=overlapRoom(it);if(o){[it.w,it.d]=[it.d,it.w];clampRoom(it);return toast(overlapMsg(o))}rebuild();commit();renderPanels()}return}it.rot=(it.rot+90)%360;rebuild();commit();renderPanels()}
function select(s){sel=s;const it=getItem(s);if(it&&lvl(it)!==curFloor){curFloor=lvl(it);renderFloorUI()}applySelection3D();renderInspector();renderOutliner();draw2D()}

/* ---------- 2D plan ---------- */
const pv={s:10,ox:0,oy:0};
function fit2D(){const W=wrap.clientWidth,H=wrap.clientHeight;pv.s=Math.max(2,Math.min((W-130)/S.site.width,(H-130)/S.site.depth));pv.ox=W/2;pv.oy=H/2}
function toW(e){const r=plan.getBoundingClientRect();return{x:(e.clientX-r.left-pv.ox)/pv.s,z:(e.clientY-r.top-pv.oy)/pv.s}}
function rr(c,x,y,w,h,r){r=Math.min(r,Math.abs(w)/2,Math.abs(h)/2);c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath()}
function buildPlanCache(){const sw=S.site.width,sd=S.site.depth,res=2,w=Math.round(sw*res),h=Math.round(sd*res),c=document.createElement('canvas');c.width=w;c.height=h;const x=c.getContext('2d'),img=x.createImageData(w,h);
 for(let j=0;j<h;j++)for(let i=0;i<w;i++){const wx=-sw/2+(i+.5)/res,wz=-sd/2+(j+.5)/res,hg=terrainH(wx,wz),sh=clamp((terrainH(wx-.5,wz-.5)-terrainH(wx+.5,wz+.5))*.28,-.3,.3),col=terrainColor(wx,wz,hg),k=(j*w+i)*4;img.data[k]=clamp(col[0]*(1+sh)*.8,0,255);img.data[k+1]=clamp(col[1]*(1+sh)*.8,0,255);img.data[k+2]=clamp(col[2]*(1+sh)*.8,0,255);img.data[k+3]=255}
 x.putImageData(img,0,0);planCache=c}
function sym(ctx,type,w,d,col,lw){const hw=w/2,hd=d/2;ctx.lineWidth=lw||1.2;ctx.strokeStyle='#e4ecf6';ctx.fillStyle=col+'77';ctx.lineJoin='round';
 const R=(x,y,ww,hh,r)=>{rr(ctx,x,y,ww,hh,r??2);ctx.fill();ctx.stroke()},L=(a,b,c,e)=>{ctx.beginPath();ctx.moveTo(a,b);ctx.lineTo(c,e);ctx.stroke()},C=(x,y,r)=>{ctx.beginPath();ctx.arc(x,y,Math.max(.5,r),0,7);ctx.fill();ctx.stroke()};
 switch(type){
 case'Bed':R(-hw,-hd,w,d,3);ctx.fillStyle='#ffffff66';R(-hw+w*.08,-hd+d*.06,w*.38,d*.17,2);R(hw-w*.46,-hd+d*.06,w*.38,d*.17,2);L(-hw,-hd+d*.4,hw,-hd+d*.4);break;
 case'Sofa':R(-hw,-hd,w,d,3);R(-hw,-hd,w,d*.3,3);R(-hw,-hd,w*.1,d,3);R(hw-w*.1,-hd,w*.1,d,3);break;
 case'Table':R(-hw,-hd,w,d,2);ctx.setLineDash([3,3]);R(-hw+w*.1,-hd+d*.12,w*.8,d*.76,1);ctx.setLineDash([]);break;
 case'Chair':R(-hw,-hd,w,d,3);L(-hw,-hd+d*.22,hw,-hd+d*.22);break;
 case'Wardrobe':R(-hw,-hd,w,d,1);L(0,-hd,0,hd);L(-hw,-hd,0,hd);L(hw,-hd,0,hd);break;
 case'Desk':R(-hw,-hd,w,d,1);R(-w*.22,-hd+d*.1,w*.44,d*.16,1);break;
 case'Rug':R(-hw,-hd,w,d,4);ctx.setLineDash([4,3]);R(-hw+w*.07,-hd+d*.1,w*.86,d*.8,3);ctx.setLineDash([]);break;
 case'Plant':C(0,0,Math.min(hw,hd));for(let i=0;i<6;i++){const a=i*Math.PI/3;L(0,0,Math.cos(a)*hw*.9,Math.sin(a)*hd*.9)}break;
 case'Toilet':ctx.beginPath();ctx.ellipse(0,hd*.22,hw*.85,hd*.7,0,0,7);ctx.fill();ctx.stroke();R(-hw*.9,-hd,w*.9,d*.28,1);break;
 case'Sink':R(-hw,-hd,w,d,2);ctx.beginPath();ctx.ellipse(0,0,hw*.55,hd*.5,0,0,7);ctx.stroke();break;
 case'Bathtub':R(-hw,-hd,w,d,Math.min(hw,hd)*.5);R(-hw+w*.1,-hd+d*.05,w*.8,d*.9,Math.min(hw,hd)*.6);C(0,hd*.78,Math.min(hw,hd)*.08);break;
 case'Counter':R(-hw,-hd,w,d,1);C(-w*.25,0,Math.min(hd*.28,w*.06));C(w*.02,0,Math.min(hd*.28,w*.06));R(w*.2,-hd*.55,w*.24,d*.55*1.6,2);break;
 case'Fridge':R(-hw,-hd,w,d,1);L(-hw,-hd+d*.35,hw,-hd+d*.35);L(-hw,hd,hw,-hd);break;
 case'Tree':ctx.fillStyle='#4f9a6299';C(0,0,hw);ctx.fillStyle='#5fb17a66';C(0,0,hw*.62);ctx.fillStyle='#8a5a38';C(0,0,Math.max(1.5,hw*.1));break;
 case'Bush':ctx.fillStyle='#5a9a50aa';for(let i=0;i<7;i++){const a=i*Math.PI*2/7;C(Math.cos(a)*hw*.5,Math.sin(a)*hd*.5,hw*.5)}C(0,0,hw*.55);break;
 case'Car':R(-hw,-hd,w,d,Math.min(hw,hd)*.45);R(-hw*.78,-hd*.5,w*.78,d*.2,3);R(-hw*.78,hd*.35,w*.78,d*.15,3);break;
 case'Stair':case'Fire exit stair':case'Outside stair':{R(-hw,-hd,w,d,1);const n=Math.max(4,Math.round(d/Math.max(4,lw*6)));for(let i=1;i<n;i++)L(-hw,-hd+d*i/n,hw,-hd+d*i/n);ctx.lineWidth=(lw||1.2)*1.4;L(0,hd*.85,0,-hd*.75);L(0,-hd*.75,-hw*.45,-hd*.45);L(0,-hd*.75,hw*.45,-hd*.45);break}
 case'Elevator':R(-hw,-hd,w,d,1);L(-hw,-hd,hw,hd);L(hw,-hd,-hw,hd);break;
 case'Fire exit ladder':case'Outside ladder':R(-hw,-hd,w,d,1);L(-hw*.6,-hd,-hw*.6,hd);L(hw*.6,-hd,hw*.6,hd);for(let i=1;i<4;i++)L(-hw*.6,-hd+d*i/4,hw*.6,-hd+d*i/4);break;
 case'Door':L(-hw,0,-hw,w);ctx.beginPath();ctx.arc(-hw,0,w,0,Math.PI/2);ctx.stroke();break;
 case'Window':L(-hw,-lw*1.5,hw,-lw*1.5);L(-hw,0,hw,0);L(-hw,lw*1.5,hw,lw*1.5);break;
 default:R(-hw,-hd,w,d,2)}}
function drawIcon(cv,kind,name){const x=cv.getContext('2d'),S0=44,dpr=2;cv.width=S0*dpr;cv.height=S0*dpr;x.scale(dpr,dpr);x.translate(S0/2,S0/2);
 if(kind==='room'){const p=ROOMS[name],k=34/Math.max(p.w,p.d),w=p.w*k,d=p.d*k;x.fillStyle=p.c;rr(x,-w/2,-d/2,w,d,3);x.fill();x.strokeStyle='#f1f4f8';x.lineWidth=2.5;x.stroke();if(name==='Custom'){x.strokeStyle='#0b1118';x.lineWidth=2;x.beginPath();x.moveTo(-6,0);x.lineTo(6,0);x.moveTo(0,-6);x.lineTo(0,6);x.stroke()}return}
 const c=CAT[name];let w=c.w,d=c.d;if(isOpening(name)){x.translate(0,-8);const k=30/w;w*=k;sym(x,name,w,4,c.c,2);return}const k=34/Math.max(w,d,.1);sym(x,name,Math.max(6,w*k),Math.max(6,d*k),c.c,1.4)}
function draw2D(){
 if(view!=='2d')return;const W=wrap.clientWidth,H=wrap.clientHeight,dpr=Math.min(devicePixelRatio||1,2);if(plan.width!==Math.round(W*dpr)||plan.height!==Math.round(H*dpr)){plan.width=Math.round(W*dpr);plan.height=Math.round(H*dpr)}
 const ctx=pctx;ctx.setTransform(dpr,0,0,dpr,0,0);ctx.fillStyle='#eef2f6';ctx.fillRect(0,0,W,H);drawGroundMap2D(ctx);
 const s=pv.s,sw=S.site.width,sd=S.site.depth,x0=pv.ox-sw*s/2,y0=pv.oy-sd*s/2;
 if(!planCache)buildPlanCache();ctx.imageSmoothingEnabled=true;ctx.drawImage(planCache,x0,y0,sw*s,sd*s);
 drawBlueprintOverlays(ctx,s);drawLotBoundary(ctx,s);drawGhostPlan(ctx,s);
 if(showGrid){for(let gx=Math.ceil(-sw/2);gx<=Math.floor(sw/2);gx++){const maj=gx%5===0;if(!maj&&s<7)continue;ctx.strokeStyle=maj?'rgba(255,255,255,.2)':'rgba(255,255,255,.07)';ctx.lineWidth=1;const px=pv.ox+gx*s;ctx.beginPath();ctx.moveTo(px,y0);ctx.lineTo(px,y0+sd*s);ctx.stroke()}for(let gz=Math.ceil(-sd/2);gz<=Math.floor(sd/2);gz++){const maj=gz%5===0;if(!maj&&s<7)continue;ctx.strokeStyle=maj?'rgba(255,255,255,.2)':'rgba(255,255,255,.07)';const py=pv.oy+gz*s;ctx.beginPath();ctx.moveTo(x0,py);ctx.lineTo(x0+sw*s,py);ctx.stroke()}}
 ctx.setLineDash([8,5]);ctx.strokeStyle='#0b766e';ctx.lineWidth=1.6;ctx.strokeRect(x0,y0,sw*s,sd*s);ctx.setLineDash([]);
 ctx.fillStyle='#0b766e';ctx.font='500 11px "JetBrains Mono",monospace';ctx.textAlign='center';ctx.fillText(sw.toFixed(1)+' m',pv.ox,y0-10);ctx.save();ctx.translate(x0-12,pv.oy);ctx.rotate(-Math.PI/2);ctx.fillText(sd.toFixed(1)+' m',0,0);ctx.restore();
 const bgGap='#0e151e',fRooms=S.rooms.filter(r=>lvl(r)===curFloor),fObjs=S.objects.filter(o=>lvl(o)===curFloor);
 if(curFloor>0){ctx.save();ctx.setLineDash([5,4]);ctx.strokeStyle='rgba(15,31,53,.75)';ctx.lineWidth=1.5;ctx.fillStyle='rgba(15,31,53,.08)';S.rooms.filter(r=>lvl(r)===curFloor-1).forEach(r=>{const x=pv.ox+(r.x-r.w/2)*s,y=pv.oy+(r.z-r.d/2)*s;ctx.fillRect(x,y,r.w*s,r.d*s);ctx.strokeRect(x,y,r.w*s,r.d*s)});ctx.restore()}
 fRooms.forEach(r=>{const x=pv.ox+(r.x-r.w/2)*s,y=pv.oy+(r.z-r.d/2)*s;ctx.fillStyle=r.c;ctx.fillRect(x,y,r.w*s,r.d*s);ctx.strokeStyle='#f3f6fa';ctx.lineWidth=Math.max(T*s,2.5);ctx.lineJoin='miter';ctx.strokeRect(x,y,r.w*s,r.d*s)});
 {const wt=Math.max(T*s,2.5);for(const r of fRooms)for(const w of sharedWalls(r)){if(w.o.id<r.id||!wallOpen(r,w.o))continue;const a=w.lo+T/2,b=w.hi-T/2;if(b<=a)continue;
  const hz=w.side==='top'||w.side==='bottom',e=hz?(w.side==='top'?r.z-r.d/2:r.z+r.d/2):(w.side==='left'?r.x-r.w/2:r.x+r.w/2),sgn=w.side==='top'||w.side==='left'?-1:1;
  for(const[room,dir]of[[r,-sgn],[w.o,sgn]]){ctx.fillStyle=room.c;if(hz)ctx.fillRect(pv.ox+a*s,pv.oy+e*s+(dir<0?-wt/2-.5:0),(b-a)*s,wt/2+.5);else ctx.fillRect(pv.ox+e*s+(dir<0?-wt/2-.5:0),pv.oy+a*s,wt/2+.5,(b-a)*s)}
  ctx.save();ctx.setLineDash([4,4]);ctx.strokeStyle='rgba(243,246,250,.7)';ctx.lineWidth=1;ctx.beginPath();if(hz){ctx.moveTo(pv.ox+a*s,pv.oy+e*s);ctx.lineTo(pv.ox+b*s,pv.oy+e*s)}else{ctx.moveTo(pv.ox+e*s,pv.oy+a*s);ctx.lineTo(pv.ox+e*s,pv.oy+b*s)}ctx.stroke();ctx.restore()}}
 fRooms.forEach(r=>{const cx=pv.ox+r.x*s,cy=pv.oy+r.z*s;ctx.fillStyle='#0b1118';ctx.textAlign='center';ctx.font='700 '+clamp(s*.42,10,15)+'px Inter,system-ui,sans-serif';ctx.fillText(r.name,cx,cy-(s>9?-0:0)-Math.min(10,s*.3),Math.max(30,r.w*s-8));ctx.font='500 '+clamp(s*.32,9,12)+'px "JetBrains Mono",monospace';ctx.globalAlpha=.75;ctx.fillText((r.w*r.d).toFixed(1)+' m²',cx,cy+Math.min(10,s*.38)+2,Math.max(30,r.w*s-8));ctx.globalAlpha=1});
 const drawObj=o=>{ctx.save();ctx.translate(pv.ox+o.x*s,pv.oy+o.z*s);ctx.rotate(-(o.rot||0)*Math.PI/180);const w=o.w*s,d=Math.max(o.d*s,2);
  if(isOpening(o.type)){ctx.fillStyle=o.type==='Window'?'#1c2a3a':bgGap;ctx.fillRect(-w/2,-(T*s/2+1),w,T*s+2);sym(ctx,o.type,w,d,o.type==='Door'?'#c08850':'#7ed7ef',Math.max(1,s*.07))}else sym(ctx,o.type,w,d,o.color||CAT[o.type].c,Math.max(1,Math.min(1.8,s*.1)));ctx.restore()};
 if(curFloor>0){ctx.save();ctx.setLineDash([4,3]);ctx.strokeStyle='#0f1f35';ctx.lineWidth=1.5;ctx.fillStyle='#0f1f35';ctx.font='600 11px Inter,system-ui,sans-serif';ctx.textAlign='center';
  for(const o of S.objects.filter(o=>lvl(o)===curFloor-1&&(isStair(o)||stairKind(o)==='lift'))){const[hw,hd]=halfWD(o);ctx.strokeRect(pv.ox+(o.x-hw)*s,pv.oy+(o.z-hd)*s,hw*2*s,hd*2*s);ctx.fillText(stairKind(o)==='lift'?'Lift':'↑ from '+floorName(curFloor-1),pv.ox+o.x*s,pv.oy+o.z*s+4)}ctx.restore()}
 fObjs.filter(o=>o.type==='Rug').forEach(drawObj);fObjs.filter(o=>o.type!=='Rug'&&!isOpening(o.type)).forEach(drawObj);fObjs.filter(o=>isOpening(o.type)).forEach(drawObj);
 // Exit labels above stairs, ladders and lifts.
 const exitLabel=o=>({fire:'FIRE EXIT',fireladder:'FIRE EXIT',outside:'EXIT STAIR',lift:'LIFT',ladder:o.toRoof?'ROOF ACCESS':'ACCESS'})[stairKind(o)];
 if(curFloor>0){const f=fitCheck(curFloor);if(f.cells.length){ctx.save();ctx.fillStyle='rgba(214,69,65,.38)';const c=FIT_STEP*s;for(const[x,z]of f.cells)ctx.fillRect(pv.ox+(x-FIT_STEP/2)*s,pv.oy+(z-FIT_STEP/2)*s,c+.5,c+.5);ctx.restore()}}
 ctx.save();ctx.font='700 10px Inter,system-ui,sans-serif';ctx.textAlign='center';for(const o of fObjs){const t=exitLabel(o);if(!t)continue;const[,hd]=halfWD(o),x=pv.ox+o.x*s,y=pv.oy+(o.z-hd)*s-5,tw=ctx.measureText(t).width+8;ctx.fillStyle=/FIRE/.test(t)?'#c8574d':'#0f1f35';ctx.fillRect(x-tw/2,y-11,tw,14);ctx.fillStyle='#fff';ctx.fillText(t,x,y)}ctx.restore();
 const it=getItem(sel);
 if(it){ctx.strokeStyle='#0b766e';ctx.lineWidth=2;ctx.setLineDash([6,4]);if(sel.kind==='room'){const x=pv.ox+(it.x-it.w/2)*s,y=pv.oy+(it.z-it.d/2)*s;ctx.strokeRect(x-3,y-3,it.w*s+6,it.d*s+6);ctx.setLineDash([]);ctx.fillStyle='#0b766e';ctx.beginPath();ctx.arc(x+it.w*s,y+it.d*s,7,0,7);ctx.fill();ctx.strokeStyle='#17120a';ctx.lineWidth=1.5;ctx.stroke();
   ctx.strokeStyle='#0b766e';ctx.fillStyle='#0b766e';ctx.lineWidth=1;ctx.font='500 11px "JetBrains Mono",monospace';const dy=y-14;ctx.beginPath();ctx.moveTo(x,dy);ctx.lineTo(x+it.w*s,dy);ctx.moveTo(x,dy-4);ctx.lineTo(x,dy+4);ctx.moveTo(x+it.w*s,dy-4);ctx.lineTo(x+it.w*s,dy+4);ctx.stroke();ctx.textAlign='center';ctx.fillText(it.w.toFixed(2)+' m',x+it.w*s/2,dy-6);const dx=x+it.w*s+16;ctx.beginPath();ctx.moveTo(dx,y);ctx.lineTo(dx,y+it.d*s);ctx.moveTo(dx-4,y);ctx.lineTo(dx+4,y);ctx.moveTo(dx-4,y+it.d*s);ctx.lineTo(dx+4,y+it.d*s);ctx.stroke();ctx.save();ctx.translate(dx+14,y+it.d*s/2);ctx.rotate(Math.PI/2);ctx.fillText(it.d.toFixed(2)+' m',0,0);ctx.restore()}
  else{ctx.save();ctx.translate(pv.ox+it.x*s,pv.oy+it.z*s);ctx.rotate(-(it.rot||0)*Math.PI/180);const w=it.w*s,d=Math.max(it.d*s,10);ctx.strokeRect(-w/2-4,-d/2-4,w+8,d+8);ctx.restore();ctx.setLineDash([]);ctx.fillStyle='#0b766e';ctx.font='500 11px "JetBrains Mono",monospace';ctx.textAlign='left';ctx.fillText(it.type+' '+it.w.toFixed(2)+'×'+it.d.toFixed(2),pv.ox+it.x*s+Math.max(it.w,it.d)*s/2+8,pv.oy+it.z*s-6)}ctx.setLineDash([])}
 if(drag&&drag.mode==='river'&&drag.pts.length>1){ctx.strokeStyle='#3da5e8';ctx.globalAlpha=.8;ctx.lineWidth=Math.max(3,S.river.width*s);ctx.lineCap='round';ctx.lineJoin='round';ctx.beginPath();drag.pts.forEach((p,i)=>{const px=pv.ox+p.x*s,py=pv.oy+p.z*s;i?ctx.lineTo(px,py):ctx.moveTo(px,py)});ctx.stroke();ctx.globalAlpha=1;ctx.lineCap='butt'}
 // compass
 const cx=W-48,cy=56;ctx.fillStyle='#f7f9fbe6';ctx.beginPath();ctx.arc(cx,cy,28,0,7);ctx.fill();ctx.strokeStyle='#e2e7ee';ctx.lineWidth=1;ctx.stroke();ctx.save();ctx.translate(cx,cy-4);ctx.rotate(-lotBearing()*Math.PI/180);ctx.fillStyle='#0b766e';ctx.beginPath();ctx.moveTo(0,-16);ctx.lineTo(7,12);ctx.lineTo(0,7);ctx.lineTo(-7,12);ctx.closePath();ctx.fill();ctx.restore();ctx.fillStyle='#0f1f35';ctx.font='700 11px Inter,sans-serif';ctx.textAlign='center';ctx.fillText('N',cx,cy+22);
 // scale bar
 let L=1;for(const v of[1,2,5,10,20])if((L=v)*s>=80)break;const bx=W-30-L*s,by=H-26;ctx.fillStyle='#0f1f35';ctx.fillRect(bx,by,L*s,3);ctx.fillRect(bx,by-4,1.5,11);ctx.fillRect(bx+L*s-1.5,by-4,1.5,11);ctx.font='500 11px "JetBrains Mono",monospace';ctx.textAlign='center';ctx.fillText(L+' m',bx+L*s/2,by-8);
 plan.style.cursor=riverMode?'crosshair':'default'}
function hitPlan(e){const p=toW(e);const pad=8/pv.s;for(let i=S.objects.length-1;i>=0;i--){if(lvl(S.objects[i])!==curFloor)continue;const o=S.objects[i],a=(o.rot||0)*Math.PI/180,dx=p.x-o.x,dz=p.z-o.z,lx=dx*Math.cos(a)-dz*Math.sin(a),lz=dx*Math.sin(a)+dz*Math.cos(a),op=isOpening(o.type);if(Math.abs(lx)<=o.w/2+pad*.4&&Math.abs(lz)<=Math.max(o.d/2,op?.3:0)+pad*.4)return{kind:'object',id:o.id}}for(let i=S.rooms.length-1;i>=0;i--){const r=S.rooms[i];if(lvl(r)!==curFloor)continue;if(Math.abs(p.x-r.x)<=r.w/2&&Math.abs(p.z-r.z)<=r.d/2)return{kind:'room',id:r.id}}return null}
function onHandle(e){const r=sel&&sel.kind==='room'&&getItem(sel);if(!r)return false;const rect=plan.getBoundingClientRect(),hx=pv.ox+(r.x+r.w/2)*pv.s+rect.left,hy=pv.oy+(r.z+r.d/2)*pv.s+rect.top;return Math.hypot(e.clientX-hx,e.clientY-hy)<14}

/* ---------- plan pointer ---------- */
plan.addEventListener('pointerdown',e=>{plan.setPointerCapture(e.pointerId);const p=toW(e);
 if(riverMode&&e.button===0){drag={mode:'river',pts:[{x:clamp(p.x,-S.site.width/2,S.site.width/2),z:clamp(p.z,-S.site.depth/2,S.site.depth/2)}]};return}
 if(e.button===1||e.button===2){drag={mode:'pan',px:e.clientX,py:e.clientY};return}
 if(onHandle(e)){drag={mode:'resize'};return}
 const hit=hitPlan(e);select(hit);
 if(hit){const it=getItem(hit);drag={mode:'move',kind:hit.kind,id:hit.id,ox:p.x-it.x,oz:p.z-it.z,moved:false}}else drag={mode:'pan',px:e.clientX,py:e.clientY}});
plan.addEventListener('pointermove',e=>{const p=toW(e);const c=$('coords');c.style.display='block';c.textContent=`x ${p.x.toFixed(2)}  z ${p.z.toFixed(2)}  elev ${terrainH(p.x,p.z).toFixed(2)} m`;if(!drag)return;
 if(drag.mode==='river'){const l=drag.pts[drag.pts.length-1],q={x:clamp(p.x,-S.site.width/2,S.site.width/2),z:clamp(p.z,-S.site.depth/2,S.site.depth/2)};if(Math.hypot(q.x-l.x,q.z-l.z)>.3)drag.pts.push(q)}
 else if(drag.mode==='pan'){pv.ox+=e.clientX-drag.px;pv.oy+=e.clientY-drag.py;drag.px=e.clientX;drag.py=e.clientY}
 else if(drag.mode==='resize'){const r=getItem(sel);if(r){const sx=r.x-r.w/2,sz=r.z-r.d/2;let nw=p.x-sx,nd=p.z-sz;if(snapOn){nw=Math.round(nw/G)*G;nd=Math.round(nd/G)*G}const keep=[r.w,r.d,r.x,r.z];r.w=clamp(nw,1,S.site.width);r.d=clamp(nd,1,S.site.depth);r.x=sx+r.w/2;r.z=sz+r.d/2;clampRoom(r);if(overlapRoom(r))[r.w,r.d,r.x,r.z]=keep;drag.moved=true}}
 else if(drag.mode==='move'){const it=getItem({kind:drag.kind,id:drag.id});if(!it)return;drag.moved=true;if(drag.kind==='room')placeRoom(it,p.x-drag.ox,p.z-drag.oz);else placeObject(it,p.x-drag.ox,p.z-drag.oz)}
 draw2D()});
function endDrag(){if(!drag)return;const d=drag;drag=null;
 if(d.mode==='river'){riverMode=false;$('riverBtn').classList.remove('on');$('riverBtn').textContent='〰 Draw river on plan';if(d.pts.length>2){S.river.pts=smoothPath(d.pts);rebuild();commit();toast('River created — adjust width and depth in Site')}else draw2D();return}
 if((d.mode==='move'||d.mode==='resize')&&d.moved){rebuild();commit();renderPanels()}}
plan.addEventListener('pointerup',endDrag);plan.addEventListener('pointercancel',endDrag);plan.addEventListener('contextmenu',e=>e.preventDefault());
plan.addEventListener('wheel',e=>{e.preventDefault();const r=plan.getBoundingClientRect(),mx=e.clientX-r.left,my=e.clientY-r.top,f=e.deltaY>0?.9:1.1,ns=clamp(pv.s*f,2,120),k=ns/pv.s;pv.ox=mx-(mx-pv.ox)*k;pv.oy=my-(my-pv.oy)*k;pv.s=ns;draw2D()},{passive:false});
function smoothPath(p){const out=[p[0]];for(const q of p)if(Math.hypot(q.x-out[out.length-1].x,q.z-out[out.length-1].z)>.7)out.push(q);if(out.length<2)return p;let a=out;for(let it=0;it<2;it++){const b=[a[0]];for(let i=0;i<a.length-1;i++){b.push({x:a[i].x*.75+a[i+1].x*.25,z:a[i].z*.75+a[i+1].z*.25},{x:a[i].x*.25+a[i+1].x*.75,z:a[i].z*.25+a[i+1].z*.75})}b.push(a[a.length-1]);a=b}return a.map(q=>({x:r1(q.x),z:r1(q.z)}))}

/* ---------- 3D pointer ---------- */
const ptrs=new Map();let pinch=0;
function ndc(e){const r=cv3.getBoundingClientRect();return new THREE.Vector2((e.clientX-r.left)/r.width*2-1,-(e.clientY-r.top)/r.height*2+1)}
function pick3D(e){raycaster.setFromCamera(ndc(e),camera);const hits=raycaster.intersectObjects(world.children.filter(c=>c.userData.kind),true);let best=null,bd=1e9;for(const h of hits){let n=h.object;while(n&&!n.userData.kind)n=n.parent;if(!n)continue;const d=h.distance-(n.userData.kind==='object'?.8:0);if(d<bd){bd=d;best={kind:n.userData.kind,id:n.userData.id}}}return best}
function groundPt(e,y){raycaster.setFromCamera(ndc(e),camera);const ry=raycaster.ray;if(Math.abs(ry.direction.y)<1e-4)return null;const t=(y-ry.origin.y)/ry.direction.y;if(t<0)return null;return{x:ry.origin.x+ry.direction.x*t,z:ry.origin.z+ry.direction.z*t}}
cv3.addEventListener('pointerdown',e=>{cv3.setPointerCapture(e.pointerId);ptrs.set(e.pointerId,{x:e.clientX,y:e.clientY});if(ptrs.size===2){const[a,b]=[...ptrs.values()];pinch=Math.hypot(a.x-b.x,a.y-b.y);drag={mode:'pinch'};return}
 if(playMode){if(document.pointerLockElement!==cv3)cv3.requestPointerLock?.();drag={mode:'look'};return}
 const hit=e.button===0?pick3D(e):null;
 if(hit){select(hit);const it=getItem(hit),y=hit.kind==='room'?roomBase(it)+FLOOR:objBaseY(it),p=groundPt(e,y);drag={mode:'move',kind:hit.kind,id:hit.id,y,ox:p?p.x-it.x:0,oz:p?p.z-it.z:0,moved:false};toast('Selected '+(hit.kind==='room'?it.name:it.type)+' — drag to move')}
 else{if(e.button===0&&!e.shiftKey)select(null);drag={mode:(e.shiftKey||e.button===2||e.button===1)?'pan':'orbit',px:e.clientX,py:e.clientY}}});
cv3.addEventListener('pointermove',e=>{if(ptrs.has(e.pointerId))ptrs.set(e.pointerId,{x:e.clientX,y:e.clientY});
 if(playMode){if(document.pointerLockElement===cv3||(drag&&drag.mode==='look')){play.yaw-=(e.movementX||0)*.0025;play.pitch=clamp(play.pitch-(e.movementY||0)*.0025,-1.3,1.3)}return}
 if(!drag)return;
 if(drag.mode==='pinch'&&ptrs.size===2){const[a,b]=[...ptrs.values()],d=Math.hypot(a.x-b.x,a.y-b.y);cam.dist=clamp(cam.dist*pinch/(d||1),6,400);pinch=d;updateCam();return}
 if(drag.mode==='move'){const it=getItem({kind:drag.kind,id:drag.id}),p=groundPt(e,drag.y);if(!it||!p)return;drag.moved=true;let carried=[];if(drag.kind==='room')carried=placeRoom(it,p.x-drag.ox,p.z-drag.oz);else placeObject(it,p.x-drag.ox,p.z-drag.oz);syncLive(drag.kind,it);carried.forEach(o=>syncLive('object',o));return}
 const dx=e.clientX-drag.px,dy=e.clientY-drag.py;drag.px=e.clientX;drag.py=e.clientY;
 if(drag.mode==='orbit'){cam.theta-=dx*.007;cam.phi=clamp(cam.phi-dy*.006,.0001,1.5);updateCam()}
 else if(drag.mode==='pan'){const k=cam.dist*.0017;cam.tx-=Math.cos(cam.theta)*dx*k;cam.tz+=Math.sin(cam.theta)*dx*k;cam.tx+=-Math.sin(cam.theta)*dy*k*-1*-1;cam.tz+=-Math.cos(cam.theta)*dy*k*-1*-1;updateCam()}});
function end3D(e){ptrs.delete(e.pointerId);if(ptrs.size<2&&drag&&drag.mode==='pinch')drag=null;if(drag&&drag.mode==='move'&&drag.moved){rebuild();commit();renderPanels()}if(ptrs.size===0)drag=null}
cv3.addEventListener('pointerup',end3D);cv3.addEventListener('pointercancel',end3D);cv3.addEventListener('contextmenu',e=>e.preventDefault());
cv3.addEventListener('wheel',e=>{e.preventDefault();if(playMode)return;cam.dist=clamp(cam.dist*(e.deltaY>0?1.08:.92),6,400);updateCam()},{passive:false});
document.addEventListener('pointerlockchange',()=>{if(playMode&&document.pointerLockElement!==cv3&&!drag)exitPlay()});

/* ---------- Show: floors and roof ---------- */
// View only; never changes the design. 'all' = whole building, 'noroof' = without roof,
// a number N = cutaway showing Floor 1 up to Floor N+1 with no roof. roofOverride holds the
// user's choice and resets to the view's default (3D: whole building, Top: without roof) on view change.
function showMode(){const m=roofOverride===null?(view==='top'?'noroof':'all'):roofOverride;return typeof m==='number'&&m>=S.floors.length-1?'noroof':m}
function updateRoofVisibility(){
 const modeSupported=view==='3d'||view==='top',m=showMode(),maxL=typeof m==='number'?m:Infinity;
 roofMeshes.forEach(mesh=>mesh.visible=modeSupported&&m==='all');
 if(world){const levelOf=c=>{const ud=c.userData||{};if(ud.kind==='room'||ud.labelFor!==undefined){const r=S.rooms.find(x=>x.id===(ud.kind==='room'?ud.id:ud.labelFor));return r?lvl(r):0}if(ud.kind==='object'){const o=S.objects.find(x=>x.id===ud.id);return o?lvl(o):0}return 0};
  for(const c of world.children)if(c.userData&&(c.userData.kind==='room'||c.userData.kind==='object'||c.userData.labelFor!==undefined))c.visible=levelOf(c)<=maxL}
 const sel=$('showSelect'),opts=[['all','Whole building'],['noroof','Without roof'],...(S.floors.length>1?S.floors.slice(0,-1).map((_,i)=>[String(i),'Up to '+floorName(i)]):[])];
 if(sel.options.length!==opts.length||[...sel.options].some((o,i)=>o.value!==opts[i][0]||o.text!==opts[i][1]))sel.replaceChildren(...opts.map(([v,t])=>new Option(t,v)));
 sel.value=String(m);sel.disabled=!modeSupported;
 sel.title=!modeSupported?'Available in 3D and Top views; the 2D plan already shows one floor at a time':!roofMeshes.length?'No room has a roof (set one in Site → Building, or per room in its properties), so Whole building and Without roof look the same':'Choose which floors and roof to show';
}

/* ---------- views ---------- */
function setView(v){if(!scene&&v!=='2d')v='2d';if(playMode&&v!==view)exitPlay();if(v!==view)roofOverride=null;view=v;const is2=v==='2d';cv3.style.display=is2?'none':'block';plan.style.display=is2?'block':'none';$('coords').style.display='none';
 ['3d','2d','Top'].forEach(k=>$('v'+k).classList.toggle('on',(k==='3d'&&v==='3d')||(k==='2d'&&v==='2d')||(k==='Top'&&v==='top')));
 $('viewTitle').textContent=v==='3d'?'3D model':v==='2d'?'Floor plan · '+floorName(curFloor):'Top view';
 $('hint').textContent=is2?'Drag to move · corner handle resizes a room · drag empty space or right-drag to pan · scroll to zoom':'Drag items to move · drag empty space to orbit · Shift/right-drag to pan · scroll to zoom';
 if(v==='top')fitCamera(true);else if(v==='3d'&&!playMode)fitCamera();if(is2){fit2D();draw2D()}updateRoofVisibility()}

/* ---------- UI ---------- */
function toast(m){const t=$('toast');t.textContent=m;t.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(()=>t.classList.remove('show'),2300)}
function fmtOut(inp){const v=Number(inp.value);if(inp.dataset.f==='hour')return String(Math.floor(v)).padStart(2,'0')+':'+String(Math.round((v%1)*60)).padStart(2,'0');return v.toFixed(Number(inp.step)<1?(Number(inp.step)<.1?2:1):0)+(inp.dataset.u||'')}
const getP=p=>{const[a,b]=p.split('.');return S[a][b]},setP=(p,v)=>{const[a,b]=p.split('.');S[a][b]=v};
function syncUI(){for(const k of ['width','depth']){const e=document.querySelector('[data-s="site.'+k+'"]');e.min=.1;e.max=Math.max(60,S.site[k]);e.step=.1}document.querySelector('[data-s="env.flood"]').max=Math.max(4,S.env.flood);if(S.location){$('siteLat').value=S.location.lat;$('siteLng').value=S.location.lng;$('hazardPeriod').value=S.location.period||100;$('surgeScenario').value=S.location.surge||4}else{$('siteLat').value='';$('siteLng').value=''}document.querySelectorAll('[data-s]').forEach(i=>{i.value=getP(i.dataset.s);const o=i.closest('.field')?.querySelector('output');if(o)o.textContent=fmtOut(i)});$('projName').value=S.name;updateSim()}
function onSetting(p,a){if(p==='site.width'||p==='site.depth'){clampRooms();fit2D()}if(a==='r')rebuild();else if(a==='e')applyEnv();else if(a==='f')updateFlood()}
document.addEventListener('input',e=>{const t=e.target;if(!t.dataset||!t.dataset.s)return;setP(t.dataset.s,t.type==='range'?Number(t.value):t.value);const o=t.closest('.field')?.querySelector('output');if(o)o.textContent=fmtOut(t);onSetting(t.dataset.s,t.dataset.a)});
document.addEventListener('change',e=>{const t=e.target;if(!t.dataset||!t.dataset.s)return;setP(t.dataset.s,t.type==='range'?Number(t.value):t.value);onSetting(t.dataset.s,t.dataset.a);commit()});
$('projName').addEventListener('change',e=>{S.name=e.target.value.trim()||'Untitled house';commit()});
document.querySelectorAll('.tab').forEach(b=>b.onclick=()=>{document.querySelectorAll('.tab').forEach(x=>x.classList.toggle('on',x===b));document.querySelectorAll('.pane').forEach(p=>p.classList.toggle('on',p.dataset.pane===b.dataset.tab))});
document.querySelectorAll('[data-hour]').forEach(b=>b.onclick=()=>{S.env.hour=Number(b.dataset.hour);syncUI();applyEnv();commit()});
$('shuffleBtn').onclick=()=>{S.site.seed=Math.round(Math.random()*1000)/10;rebuild();commit();toast('Terrain reshuffled')};
$('riverBtn').onclick=()=>{riverMode=!riverMode;$('riverBtn').classList.toggle('on',riverMode);$('riverBtn').textContent=riverMode?'● Drag on the plan to sketch…':'〰 Draw river on plan';if(riverMode){setView('2d');toast('Drag across the plan to sketch a river')}};
$('clearRiverBtn').onclick=()=>{S.river.pts=[];rebuild();commit();toast('River removed')};
$('resetBtn').onclick=()=>{if(confirm('Remove all rooms, objects and the river?')){const n=S.name;S=blank();S.name=n;sel=null;syncUI();rebuild();fitCamera();commit();renderPanels()}};
$('simBtn').onclick=()=>{S.env.sim=!S.env.sim;rebuild();commit()};
$('v3d').onclick=()=>setView('3d');$('v2d').onclick=()=>setView('2d');$('vTop').onclick=()=>setView('top');
$('gridBtn').onclick=()=>{showGrid=!showGrid;$('gridBtn').classList.toggle('on',showGrid);if(stageGrid)stageGrid.visible=showGrid;draw2D()};
$('snapBtn').onclick=()=>{snapOn=!snapOn;$('snapBtn').classList.toggle('on',snapOn);toast('Snap '+(snapOn?'on (0.25 m grid, wall & edge snapping)':'off'))};
$('labelBtn').onclick=()=>{showLabels=!showLabels;$('labelBtn').classList.toggle('on',showLabels);rebuild()};
$('showSelect').onchange=e=>{if(view==='2d')return;const v=e.target.value;roofOverride=v==='all'||v==='noroof'?v:clamp(Number(v)||0,0,S.floors.length-1);updateRoofVisibility();toast(v==='all'?'Showing the whole building':v==='noroof'?'Roof hidden':'Showing '+floorName(0)+(Number(v)?' to '+floorName(Number(v)):'')+' — floors above and the roof are hidden')};
$('fitBtn').onclick=()=>{if(view==='2d'){fit2D();draw2D()}else fitCamera(view==='top')};
$('playBtn').onclick=()=>playMode?exitPlay():enterPlay();
$('undoBtn').onclick=undo;$('redoBtn').onclick=redo;
$('toolsToggle').onclick=()=>$('left').classList.toggle('open');$('inspToggle').onclick=()=>$('right').classList.toggle('open');
document.querySelectorAll('[data-nudge]').forEach(b=>b.onclick=()=>nudge(...b.dataset.nudge.split(',').map(Number),false));
function nudge(dx,dz,fine){const it=getItem(sel);if(!it){toast('Select a room or object first');return}const st=fine?.05:G;let carried=[];if(sel.kind==='room')carried=moveRoomTo(it,it.x+dx*st,it.z+dz*st,true);else{it.x=clamp(it.x+dx*st,-S.site.width/2+.2,S.site.width/2-.2);it.z=clamp(it.z+dz*st,-S.site.depth/2+.2,S.site.depth/2-.2)}if(world)syncLive(sel.kind,it),carried.forEach(o=>syncLive('object',o));draw2D();clearTimeout(nudgeTimer);nudgeTimer=setTimeout(()=>{rebuild();commit();renderPanels()},350)}
window.addEventListener('keydown',e=>{const tg=(e.target.tagName||'');if(['INPUT','TEXTAREA','SELECT'].includes(tg)&&!(e.ctrlKey||e.metaKey))return;const k=e.key.toLowerCase();keys[k]=true;keys.shift=e.shiftKey;
 if(playMode){if(['w','a','s','d','arrowup','arrowdown','arrowleft','arrowright'].includes(k))e.preventDefault();if(k==='escape')exitPlay();return}
 if((e.ctrlKey||e.metaKey)&&k==='z'){e.preventDefault();e.shiftKey?redo():undo();return}if((e.ctrlKey||e.metaKey)&&k==='y'){e.preventDefault();redo();return}
 if((e.ctrlKey||e.metaKey)&&k==='d'){e.preventDefault();dupSel();return}if((e.ctrlKey||e.metaKey)&&k==='s'){e.preventDefault();$('saveBtn').click();return}
 if(['INPUT','TEXTAREA','SELECT'].includes(tg))return;
 if(k==='delete'||k==='backspace'){e.preventDefault();removeSel()}else if(k==='r'){rotSel()}else if(k==='escape'){if(riverMode)$('riverBtn').click();else select(null)}
 else if(k.startsWith('arrow')){e.preventDefault();nudge(k==='arrowleft'?-1:k==='arrowright'?1:0,k==='arrowup'?-1:k==='arrowdown'?1:0,e.shiftKey)}});
window.addEventListener('keyup',e=>{keys[e.key.toLowerCase()]=false;keys.shift=e.shiftKey});window.addEventListener('blur',()=>{for(const k in keys)keys[k]=false});
window.addEventListener('resize',resize);if(window.ResizeObserver)new ResizeObserver(resize).observe(wrap);

/* storeys UI */
function renderFloorUI(){
 if(!S.floors)return;const opts=S.floors.map((_,i)=>{const n=S.rooms.filter(r=>lvl(r)===i).length;return[i,floorName(i)+' · '+n+' room'+(n===1?'':'s')]});
 for(const id of['floorSelect','floorPanelSelect']){const e=$(id);e.replaceChildren(...opts.map(([i,t])=>new Option(t,i)));e.value=String(curFloor)}
 const fill=(id,list,val)=>{const e=$(id);if(e.options.length!==list.length)e.replaceChildren(...list.map(t=>new Option(t,t)));e.value=val};
 fill('houseStyle',HOUSE_STYLES,S.site.style||'Bungalow');fill('buildingCategory',CATEGORIES,S.site.category||'Office');fill('buildingStructure',STRUCTURES,S.site.structure||STRUCTURES[0]);fill('floorUse',USES,floorUse(curFloor));
 const wl=document.querySelector('.workflow-label');if(wl)wl.textContent=({'House':'RESIDENTIAL','Commercial':'COMMERCIAL','Mixed use':'MIXED USE'}[S.site.kind]||'RESIDENTIAL')+' / CONCEPT PLAN';
 $('houseStyleField').hidden=S.site.kind!=='House';$('categoryField').hidden=S.site.kind!=='Commercial';$('floorUseField').hidden=S.site.kind!=='Mixed use';
 if(paletteUse!==floorUse(curFloor))buildRoomPalette();
 {const ft=fitText(curFloor),el=$('fitStatus');el.className='fit-status'+(ft?(ft.ok?' ok':' warn'):'');el.textContent=ft?(ft.ok?'✓ ':'⚠ ')+ft.t:''}
 const h=S.floors[curFloor]?.h;$('floorHeight').value=h??'';$('floorHeightOut').textContent=floorH(curFloor).toFixed(1)+' m';$('buildingKind').value=S.site.kind||'House';
 $('removeFloorBtn').disabled=S.floors.length<2;$('addFloorBtn').disabled=$('copyFloorBtn').disabled=S.floors.length>=MAX_FLOORS;
 if(view==='2d')$('viewTitle').textContent='Floor plan · '+floorName(curFloor)}
function setFloor(i){curFloor=clamp(Number(i)||0,0,S.floors.length-1);const it=getItem(sel);if(it&&lvl(it)!==curFloor)select(null);renderFloorUI();draw2D()}
$('floorSelect').onchange=e=>setFloor(e.target.value);$('floorPanelSelect').onchange=e=>setFloor(e.target.value);
$('addFloorBtn').onclick=()=>{if(S.floors.length>=MAX_FLOORS)return toast('Up to '+MAX_FLOORS+' floors are supported');S.floors.push({h:kindHeight(S.site.kind,S.floors.length)});curFloor=S.floors.length-1;sel=null;rebuild();commit();renderPanels();toast(floorName(curFloor)+' added — add rooms or upload its blueprint')};
$('copyFloorBtn').onclick=()=>{if(S.floors.length>=MAX_FLOORS)return toast('Up to '+MAX_FLOORS+' floors are supported');const src=curFloor,rooms=S.rooms.filter(r=>lvl(r)===src),objs=S.objects.filter(o=>lvl(o)===src&&!CAT[o.type]?.out);if(!rooms.length)return toast(floorName(src)+' has no rooms to copy');if(S.rooms.length+rooms.length>MAX_ROOMS)return toast('Copying would pass the '+MAX_ROOMS+'-room limit');const L=S.floors.length;S.floors.push({...S.floors[src]});rooms.forEach(r=>S.rooms.push({...structuredClone(r),id:S.nextId++,level:L}));objs.forEach(o=>S.objects.push({...structuredClone(o),id:S.nextId++,level:L}));curFloor=L;sel=null;rebuild();commit();renderPanels();toast(floorName(src)+' copied to '+floorName(L))};
$('removeFloorBtn').onclick=()=>{if(S.floors.length<2)return;const L=curFloor,n=S.rooms.filter(r=>lvl(r)===L).length,b=S.blueprints.filter(bp=>bp.type==='house'&&lvl(bp)===L).length;if(!confirm('Remove '+floorName(L)+' with its '+n+' rooms, fixtures and '+b+' blueprint(s)? Floors above move down one level.'))return;
 S.rooms=S.rooms.filter(r=>lvl(r)!==L);S.objects=S.objects.filter(o=>lvl(o)!==L);S.blueprints=S.blueprints.filter(bp=>bp.type!=='house'||lvl(bp)!==L);for(const it of[...S.rooms,...S.objects,...S.blueprints])if(lvl(it)>L)it.level=lvl(it)-1;S.floors.splice(L,1);curFloor=Math.max(0,L-1);sel=null;bpImages.clear();rebuild();commit();renderPanels();toast('Floor removed')};
$('floorHeight').onchange=e=>{const v=e.target.value.trim()===''?null:Number(e.target.value);S.floors[curFloor].h=v===null||!Number.isFinite(v)?null:clamp(v,2.2,6);rebuild();commit()};
$('houseStyle').onchange=e=>{S.site.style=e.target.value;let msg='House style: '+S.site.style;
 if(S.site.style==='Elevated / stilt house'&&(Number(S.site.floorRaise)||0)<1.5){S.site.floorRaise=2;syncUI();msg+=' — Raised floor set to 2.0 m (Site → Building)'}
 else if(S.site.style==='Two-storey'&&S.floors.length<2)msg+=' — use + Add floor for the second storey';
 rebuild();commit();toast(msg)};
$('buildingCategory').onchange=e=>{S.site.category=e.target.value;S.floors.forEach((f,i)=>f.h=useHeight(S.site.category,i));rebuild();commit();toast(S.site.category+': rough concept floor heights applied; edit any floor')};
$('buildingStructure').onchange=e=>{S.site.structure=e.target.value;rebuild();commit();toast('Structure: '+S.site.structure+' (used in the wind and earthquake screening)')};
$('floorUse').onchange=e=>{const f=S.floors[curFloor];f.use=e.target.value;f.h=useHeight(f.use,curFloor);rebuild();commit();toast(floorName(curFloor)+' is now used as '+f.use)};
$('buildingKind').onchange=e=>{S.site.kind=e.target.value;S.floors.forEach((f,i)=>{if(S.site.kind==='Mixed use'&&!USES.includes(f.use))f.use=defaultUse('Mixed use',i);f.h=useHeight(floorUse(i),i)});rebuild();commit();toast(S.site.kind==='House'?'Floor heights follow the wall height in Site':'Floor heights set to rough '+S.site.kind+' concept defaults; edit any floor')};

/* palettes */
function buildPalettes(){
 buildRoomPalette();
 const op=$('objPalette'),groups={};Object.entries(CAT).forEach(([n,c])=>(groups[c.g]=groups[c.g]||[]).push(n));
 for(const [group,items] of Object.entries(groups)){
  const category=document.createElement('details');
  category.name='fixture-category';
  const title=document.createElement('summary');
  title.textContent=group;
  const tiles=document.createElement('div');
  tiles.className='tiles';
  for(const name of items){
   const button=document.createElement('button');
   button.className='tile';button.title='Add '+name;
   const canvas=document.createElement('canvas');drawIcon(canvas,'obj',name);
   button.append(canvas,document.createTextNode(name));
   button.onclick=()=>addObject(name);
   tiles.append(button);
  }
  category.append(title,tiles);op.append(category);
 }
}
// The Rooms palette lists the room types for the use of the floor being edited, plus Custom.
let paletteUse=null;
function buildRoomPalette(){paletteUse=S&&S.floors?floorUse(curFloor):'House';const rp=$('roomPalette');rp.replaceChildren();[...(ROOM_SETS[paletteUse]||ROOM_SETS.House),'Custom'].forEach(n=>{const b=document.createElement('button');b.className='tile';b.title='Add '+n;const c=document.createElement('canvas');drawIcon(c,'room',n);const l=document.createElement('span');l.textContent=n==='Custom'?'Custom':n;const sm=document.createElement('small');sm.textContent=ROOMS[n].w+'×'+ROOMS[n].d;b.append(c,l,sm);b.onclick=()=>addRoom(n);rp.append(b)})}

/* inspector & panels */
function renderInspector(){
 const el=$('inspector'),it=getItem(sel);if(!it){el.innerHTML='<div class="empty">Nothing selected.<br>Click a room or object in the 3D model or floor plan to edit its dimensions, position and colour.</div>';return}
 const room=sel.kind==='room',F=(l,k,v,st,mn,mx,full)=>`<label class="if${full?' full':''}"><span>${l}</span><input type="number" data-k="${k}" value="${r1(v)}" step="${st}" min="${mn}" max="${mx}"></label>`;
 let h=`<div style="display:flex;align-items:center;gap:8px;margin-bottom:8px"><span class="chip">${room?'Room':esc(it.type)}</span><span class="help">#${it.id}</span></div><div class="insp-grid">`;
 if(room)h+=`<label class="if full"><span>Name</span><input type="text" data-k="name" value="${esc(it.name)}" maxlength="40"></label>`;
 if(!room&&isExterior(it)){const top=S.floors.length-1;h+=`<label class="if full"><span>Reaches</span><select data-k="level">${S.floors.map((_,i)=>i?`<option value="${i}"${i===lvl(it)&&!it.toRoof?' selected':''}>${floorName(i)}</option>`:'').join('')}${stairKind(it)==='ladder'?`<option value="roof"${it.toRoof?' selected':''}>Roof (access)</option>`:''}</select></label>`;
  if(stairKind(it)!=='outside')h+=`<label class="if full chk"><input type="checkbox" data-k="cage"${it.cage?' checked':''}> Safety cage</label>`;
  h+=`<label class="if full chk"><input type="checkbox" data-k="landing"${it.landing?' checked':''}> Landing platform${stairKind(it)==='outside'?' at the top':'s (top and every 6 m)'}</label>`;
  if(top<1)h+=`<div class="help">Add a floor above Floor 1 for this to reach.</div>`}
 else if(room||!CAT[it.type]?.out)h+=`<label class="if full"><span>Floor${room?' (moves its fixtures too)':''}</span><select data-k="level">${S.floors.map((_,i)=>`<option value="${i}"${i===lvl(it)?' selected':''}>${floorName(i)}</option>`).join('')}</select></label>`;
 h+=F('Width (m)','w',it.w,.1,room?1:.05,40)+F('Depth (m)','d',it.d,.1,room?1:.05,40);
 if(!room&&!CAT[it.type]?.stair)h+=F('Height (m)','h',it.h,.1,.01,10);if(!room&&isOpening(it.type))h+=F('Sill height (m)','e',it.e||0,.05,0,6);
 h+=F('Position X (m)','x',it.x,.25,-100,100)+F('Position Z (m)','z',it.z,.25,-100,100);
 if(!room)h+=F('Rotation (°)','rot',it.rot,15,0,359);
 if(room||it.type!=='Window')h+=`<label class="if full"><span>${room?'Floor colour':'Colour'}</span><input type="color" data-k="${room?'c':'color'}" value="${room?it.c:(it.color||CAT[it.type].c)}"></label>`;
 h+='</div>';if(room)h+=`<div class="help" style="margin-bottom:6px">Area ${(it.w*it.d).toFixed(1)} m² · perimeter ${(2*(it.w+it.d)).toFixed(1)} m</div>`;
 if(room){const open=coverAbove(it)===0,st=roofStyleOf(it),grp=roomGroup(it).filter(o=>o!==it);
  h+=`<div class="insp-sub"><b>Height &amp; roof</b>`;
  if(!open)h+=`<p class="help">${floorName(lvl(it)+1)} is built over this room, so it uses the floor height (${floorH(lvl(it)).toFixed(1)} m) and has no roof of its own.</p>`;
  else{h+=`<div class="insp-grid"><label class="if"><span>Wall height (m)</span><input type="number" data-k="rh" value="${Number(it.h)>0?r1(it.h):''}" placeholder="${floorH(lvl(it)).toFixed(1)} (floor)" step="0.1" min="2.2" max="8"></label>`;
   h+=`<label class="if"><span>Roof style</span><select data-k="roof"><option value="">Project default (${ROOF_NAMES[ROOF_STYLES.includes(S.site.roof)?S.site.roof:'off']})</option>${ROOF_STYLES.map(k=>`<option value="${k}"${it.roof===k?' selected':''}>${ROOF_NAMES[k]}</option>`).join('')}</select></label>`;
   if(['gable','hip','shed'].includes(st))h+=`<label class="if full"><span>Roof pitch <output>${Math.round(Number(it.roofPitch)||27)}°</output></span><input type="range" data-k="roofPitch" min="8" max="50" step="1" value="${Math.round(Number(it.roofPitch)||27)}"></label>`;
   h+=`</div><div class="btnrow">${['gable','hip','shed'].includes(st)?`<button data-act="roofturn">↻ Turn roof</button>`:''}${grp.length?`<button data-act="roofsplit">Separate roof</button>`:''}</div>`;
   {const cand=roofCandidates(it);h+=cand.length?`<fieldset class="roof-join"><legend>Share roof with</legend>${cand.map(o=>`<label><input type="checkbox" data-share="${o.id}"${grp.includes(o)?' checked':''}> ${esc(o.name)}${Number(o.roofGroup)&&!grp.includes(o)?' <small>(moves from its current shared roof)</small>':''}</label>`).join('')}</fieldset>`:`<p class="help">No other room on this floor is open to the sky, so there is nothing to share a roof with.</p>`}
   if(grp.length)h+=`<p class="help">Roof shared with ${grp.map(o=>esc(o.name)).join(', ')}${roofHasGaps(it)?' as one roof that follows the rooms\' outline'+(st==='gable'?' with sloped ends where the wings meet (a gable needs the rooms to make a rectangle).':'.')+' Rooms that do not touch get matching roofs.':' as one continuous roof.'} Changes to height or roof apply to all of them.</p>`}
  h+='</div>';
  const sw=sharedWalls(it),SN={top:'Top',bottom:'Bottom',left:'Left',right:'Right'};
  h+=`<div class="insp-sub"><b>Walls</b>`;
  if(!sw.length)h+=`<p class="help">This room has no wall shared with another room. Walls can be removed only between rooms that touch.</p>`;
  else{h+=`<p class="help">Remove a wall to open this room into its neighbour. Only the stretch the two rooms share is removed; all other walls stay.</p><ul class="wall-list">`;
   for(const w of sw.sort((a,b)=>['top','right','bottom','left'].indexOf(a.side)-['top','right','bottom','left'].indexOf(b.side))){const op=wallOpen(it,w.o);
    h+=`<li><span>${SN[w.side]} wall · ${esc(w.o.name)}<small>${(w.hi-w.lo).toFixed(2)} m shared${op?' · removed':''}</small></span><button data-wall="${w.o.id}"${op?' class="on"':''}>${op?'Restore wall':'Remove wall'}</button></li>`}
   h+='</ul>'}
  h+='</div>'}
 h+=`<div class="btnrow"><button data-act="rot">⟳ ${room?'Swap W/D':'Rotate 90°'}</button><button data-act="dup">⧉ Duplicate</button><button data-act="del" class="danger">🗑 Delete</button></div>`;el.innerHTML=h}
$('inspector').addEventListener('change',e=>{if(e.target.dataset.share){const it=getItem(sel),o=S.rooms.find(r=>r.id===Number(e.target.dataset.share));if(!it||!o)return;
  if(e.target.checked)joinRoof(it,o);else{leaveRoof(o);toast(o.name+' no longer shares a roof with '+it.name+'.')}rebuild();commit();renderPanels();return}
 const k=e.target.dataset.k;if(!k)return;const it=getItem(sel);if(!it)return;const room=sel.kind==='room';let v=e.target.value;
 if(k==='cage'||k==='landing')it[k]=e.target.checked;
 else if(k==='level'&&v==='roof'){it.level=S.floors.length-1;it.toRoof=true;curFloor=it.level;toast(it.type+' now reaches the roof')}
 else if(k==='level'){if(!room)delete it.toRoof;const L=clamp(Math.round(Number(v))||0,0,S.floors.length-1);if(room){const o=overlapRoom(it,it.x,it.z,it.w,it.d,L);if(o){toast(overlapMsg(o)+' Move it to a free spot first.');renderPanels();return}delete it.roofGroup}if(room)objectsInRoom(it).forEach(o=>o.level=L);it.level=L;curFloor=L;toast((room?it.name:it.type)+' moved to '+floorName(L))}
 else if(k==='name')it.name=String(v).slice(0,40)||'Room';else if(k==='c'||k==='color')it[k]=v;
 else if(k==='roof'){roomGroup(it).forEach(m=>{if(v)m.roof=v;else delete m.roof})}
 else if(k==='rh'&&v===''){roomGroup(it).forEach(m=>delete m.h)}
 else{v=Number(v);if(!Number.isFinite(v))return;
  if(k==='x'||k==='z'){if(room)moveRoomTo(it,k==='x'?v:it.x,k==='z'?v:it.z,true);else it[k]=v}else if(k==='rot')it.rot=((v%360)+360)%360;else if(k==='w'||k==='d'){const old=[it.w,it.d,it.x,it.z];it[k]=clamp(v,room?1:.05,40);if(room){clampRoom(it);const o=overlapRoom(it);if(o){[it.w,it.d,it.x,it.z]=old;toast(overlapMsg(o))}}}
  else if(k==='rh'){if(v>0){it.h=clamp(v,2.2,8);roomGroup(it).forEach(m=>m.h=it.h)}else delete it.h}
  else if(k==='roofPitch'){roomGroup(it).forEach(m=>m.roofPitch=clamp(v,8,50))}else if(k==='h')it.h=clamp(v,.01,10);else if(k==='e')it.e=clamp(v,0,6)}
 rebuild();commit();renderPanels()});
$('inspector').addEventListener('click',e=>{const wb=e.target.closest('[data-wall]');if(wb){const it=getItem(sel),o=S.rooms.find(r=>r.id===Number(wb.dataset.wall));if(!it||!o)return;const op=!wallOpen(it,o);setWallOpen(it,o,op);
  toast(op?'Wall between '+it.name+' and '+o.name+' removed.':'Wall between '+it.name+' and '+o.name+' restored.');rebuild();commit();renderPanels();return}
 const a=e.target.closest('[data-act]')?.dataset.act;if(a==='rot')rotSel();else if(a==='dup')dupSel();else if(a==='del')removeSel();
 else if(['roofturn','roofsplit'].includes(a)){const it=getItem(sel);if(!it)return;
  // Gable and hip ridges turn between the two axes; a shed's high side goes round all four sides.
  if(a==='roofturn'){const mod=roofStyleOf(it)==='shed'?360:180,n=((Number(it.roofRot)||0)+90)%mod;roomGroup(it).forEach(m=>{if(n)m.roofRot=n;else delete m.roofRot})}
  else splitRoof(it);
  rebuild();commit();renderPanels()}});
$('inspector').addEventListener('input',e=>{if(e.target.dataset.k==='roofPitch'){const o=e.target.closest('label')?.querySelector('output');if(o)o.textContent=e.target.value+'°'}});
function renderOutliner(){const el=$('outliner');el.innerHTML='';if(!S.rooms.length&&!S.objects.length){el.innerHTML='<div class="empty">Add a room to begin.</div>';return}
 const row=(kind,it,color,title,sub)=>{const d=document.createElement('div');d.className='li'+(sel&&sel.kind===kind&&sel.id===it.id?' sel':'');d.innerHTML=`<i style="background:${color}"></i><div>${esc(title)}<small>${esc(sub)}</small></div>`;const b=document.createElement('button');b.className='ghost';b.textContent='✕';b.title='Delete';b.onclick=ev=>{ev.stopPropagation();sel={kind,id:it.id};removeSel()};d.onclick=()=>select({kind,id:it.id});d.append(b);el.append(d)};
 const fl=it=>S.floors.length>1?'F'+(lvl(it)+1)+' · ':'';
 S.rooms.forEach(r=>row('room',r,r.c,r.name,`${fl(r)}${r.w.toFixed(1)} × ${r.d.toFixed(1)} m · ${(r.w*r.d).toFixed(1)} m²`));S.objects.forEach(o=>row('object',o,o.color||CAT[o.type].c,o.type,`${fl(o)}${o.w.toFixed(2)} × ${o.d.toFixed(2)} m`))}
function updateSummary(){const area=S.rooms.reduce((s,r)=>s+r.w*r.d,0),foot=S.rooms.filter(r=>lvl(r)===0).reduce((s,r)=>s+r.w*r.d,0),doors=S.objects.filter(o=>o.type==='Door').length,wins=S.objects.filter(o=>o.type==='Window').length;
 $('sRooms').textContent=S.rooms.length;$('sBeds').textContent=S.rooms.filter(r=>/bed/i.test(r.name)).length;$('sArea').textContent=area.toFixed(1)+' m²';$('sCov').textContent=(foot/(S.site.width*S.site.depth)*100).toFixed(1)+'%';$('sFloors').textContent=(S.floors||[1]).length;$('sOpen').textContent=doors+' / '+wins;const sx=S.objects.filter(o=>stairKind(o)).length;$('sExits').textContent=sx;$('sObjs').textContent=S.objects.length-doors-wins-sx;
 $('pSite').textContent='SITE '+S.site.width+' × '+S.site.depth+' m';$('pRooms').textContent=S.rooms.length+' ROOM'+(S.rooms.length===1?'':'S');$('pObjs').textContent=S.objects.length+' OBJECT'+(S.objects.length===1?'':'S')}
function renderPanels(){renderInspector();renderOutliner();updateSummary();renderBpList();renderVersions();renderReadiness()}

/* save / load */
function normalize(d){
 if(!d)throw Error('Empty file');if(d.version==='3.0'&&d.state)d=d.state;const s=blank();
 if(d.rooms&&d.site&&d.site.width!==undefined&&d.name!==undefined&&d.river){Object.assign(s.site,d.site);Object.assign(s.river,d.river);Object.assign(s.env,d.env||{});s.name=d.name}
 else if(d.site){const o=d.site;const m={width:'width',depth:'depth',ground:'groundElevation',hills:'hills',wall:'wallHeight'};for(const k in m)if(o[m[k]]!==undefined)s.site[k]=o[m[k]];if(o.terrainMaterial&&PAL[o.terrainMaterial])s.site.material=o.terrainMaterial;if(o.roof)s.site.roof=o.roof==='on'?'flat':o.roof==='off'?'off':o.roof;if(o.weather)s.env.weather=o.weather;if(o.floodLevel!==undefined)s.env.flood=o.floodLevel;if(o.riverWidth)s.river.width=o.riverWidth;if(o.timeOfDay)s.env.hour={day:12.5,sunset:17.75,night:22}[o.timeOfDay]||12.5;s.river.pts=(d.riverPoints||[]).map(p=>({x:+p.x,z:+p.z}))}
 if(!Array.isArray(d.rooms))throw Error('Invalid project file');
 let id=1;const nid=()=>id++;s.rooms=d.rooms.map(r=>{const c=typeof r.c==='number'?numHex(r.c):(typeof r.c==='string'&&/^#[0-9a-f]{6}$/i.test(r.c)?r.c:'#8fb0c9');return{id:nid(),name:String(r.name||'Room'),w:clamp(+(r.w??r.width)||3,1,40),d:clamp(+(r.d??r.depth)||3,1,40),c,x:+r.x||0,z:+r.z||0,level:lvl(r),...roomExtras(r)}});
 s.objects=(d.objects||[]).filter(o=>CAT[o.type]).map(o=>{const c=CAT[o.type],q={id:nid(),type:o.type,level:c.out?0:lvl(o),x:+o.x||0,z:+o.z||0,rot:+(o.rot??o.rotation)||0,w:+o.w||c.w,d:+(o.d??o.depth)||c.d,h:+o.h||c.h,e:+(o.e??o.elevation)||c.e};if(isOpening(o.type))q.d=c.d;if(o.color)q.color=o.color;if(c.stair){if(o.cage)q.cage=true;if(o.landing)q.landing=true;if(o.toRoof&&c.stair==='ladder')q.toRoof=true}return q});
 s.floors=Array.isArray(d.floors)&&d.floors.length?d.floors.slice(0,MAX_FLOORS).map(f=>({h:Number.isFinite(Number(f&&f.h))&&Number(f.h)>0?clamp(Number(f.h),2.2,6):null,...(USES.includes(f&&f.use)?{use:f.use}:{})})):[{h:null}];
 if(!HOUSE_STYLES.includes(s.site.style))s.site.style='Bungalow';if(!STRUCTURES.includes(s.site.structure))s.site.structure=STRUCTURES[0];if(!CATEGORIES.includes(s.site.category))s.site.category='Office';if(!['House','Commercial','Mixed use'].includes(s.site.kind))s.site.kind='House';
 s.nextId=id;s.versions=Array.isArray(d.versions)?d.versions:[];s.hazard=d.hazard||null;s.location=d.location||null;
 // restore blueprints
 s.blueprints=(d.blueprints||[]).map(bp=>({...bp,id:bp.id||s.nextBpId++,name:bp.name||'Blueprint',type:bp.type==='lot'?'lot':'house',data:typeof bp.data==='string'&&(/^(data:image\/|blueprint\.php\?id=[a-f0-9]{48}$)/.test(bp.data))?bp.data:'',opacity:bp.opacity??50,scale:bp.scale??1,offsetX:bp.offsetX??0,offsetZ:bp.offsetZ??0,rotation:bp.rotation??0,visible:bp.visible!==false,w:bp.w||0,h:bp.h||0,level:bp.type==='lot'?0:lvl(bp)}));
 s.nextBpId=Math.max(s.nextBpId||1,...s.blueprints.map(b=>b.id+1));
 return s}
let reviewTarget=null;// the submission this design was opened from, while its owner can still update it
function loadState(d){reviewTarget=null;try{S=normalize(d);{const n=overlapPairs();if(n)setTimeout(()=>toast(n+' pair'+(n>1?'s':'')+' of rooms overlap in this design. Drag them apart: rooms can no longer be placed inside each other.'),600)}if(!openingCloud){cloud=null;storeCloud()}bpImages.clear();comparisonSuggestion=null;comparisonBlueprint=null;$('compareMode').value='off';sel=null;clampRooms();syncUI();rebuild();fitCamera(view==='top');fit2D();renderPanels();commit();return true}catch(e){toast('Could not load project: '+e.message);return false}}
$('submitReviewBtn').onclick=()=>{$('reviewMenu').open=false;const f=$('reviewSubmissionForm');
 f.elements.kind.value=reviewTarget && S.site.kind===reviewTarget.initialPlanKind ? reviewTarget.kind : S.site.kind||'House';
 $('reviewName').value=S.name||'Untitled project';$('reviewSubmissionStatus').textContent='';
 $('reviewTargetBox').hidden=!reviewTarget;if(reviewTarget){$('reviewTargetName').textContent=reviewTarget.name;f.elements.reviewMode.value='update';$('reviewName').value=reviewTarget.name;f.elements.request.value=reviewTarget.request||''}reviewModeSync();$('reviewSubmissionDialog').showModal()};
function reviewModeSync(){const up=!!reviewTarget&&$('reviewSubmissionForm').elements.reviewMode.value==='update';$('reviewReplace').value=up?reviewTarget.id:0;$('reviewVersion').value=up?reviewTarget.version:0;$('confirmReviewSubmission').textContent=up?'Update submission':'Submit for review'}
for(const r of document.querySelectorAll('input[name=reviewMode]'))r.onchange=reviewModeSync;
$('closeReviewSubmission').onclick=()=>$('reviewSubmissionDialog').close();
$('reviewSubmissionForm').onsubmit=async e=>{
 e.preventDefault();const button=$('confirmReviewSubmission');button.disabled=true;$('reviewSubmissionStatus').textContent='Saving blueprint images and preparing your snapshot…';
 try{for(const bp of S.blueprints)if(bp.data.startsWith('data:')){bp.data=await storeBlueprint(bp.data);bpImages.delete(bp.id)}commit();renderPanels();
 const snapshot=JSON.stringify({application:'ARCHIspace',version:'3.0',state:S});
 if(new Blob([snapshot]).size>4*1024*1024)throw new Error('This snapshot exceeds 4 MB. Reduce project history or blueprint data before submitting.');
 localStorage.setItem(projectStorageKey,snapshot);$('reviewSnapshot').value=snapshot;HTMLFormElement.prototype.submit.call($('reviewSubmissionForm'));
 }catch(error){$('reviewSubmissionStatus').textContent='Submission failed: '+error.message;button.disabled=false}
};
// ---- My designs: designs saved on the server, with versions (designs.php) ----
const cloudKey=projectStorageKey+'-cloud';
let cloud=null;try{const c=JSON.parse(localStorage.getItem(cloudKey)||'null');if(c&&/^[a-f0-9]{32}$/.test(c.id)&&Number.isInteger(c.version))cloud=c}catch(e){cloud=null}
let openingCloud=false,pristineHash=null; // pristineHash: the untouched starter design shown to a new user
const cloudSnapshot=()=>JSON.stringify({application:'ARCHIspace',version:'3.0',state:S});
const hashText=t=>{let h=2166136261;for(let i=0;i<t.length;i++){h^=t.charCodeAt(i);h=Math.imul(h,16777619)}return (h>>>0).toString(16)+':'+t.length};
function storeCloud(){try{cloud?localStorage.setItem(cloudKey,JSON.stringify(cloud)):localStorage.removeItem(cloudKey)}catch(e){}}
function cloudDirty(){return !cloud||cloud.hash!==hashText(cloudSnapshot())}
function updateCloudBadge(){const b=$('cloudState');if(!b)return;
 if(!cloud){b.textContent='Not saved to My designs';b.className='cloud-state off';return}
 const dirty=cloudDirty();b.textContent=(dirty?'Unsaved changes':'Saved')+' · v'+cloud.version;b.className='cloud-state '+(dirty?'dirty':'ok')}
function detachCloud(){cloud=null;storeCloud();updateCloudBadge()}
async function designsApi(params,body){
 const url='designs.php'+(params?'?'+new URLSearchParams(params):'');let res;
 if(body){const f=new FormData();f.append('csrf',csrf);for(const k in body)f.append(k,body[k]);res=await fetch(url,{method:'POST',body:f})}else res=await fetch(url);
 let out={};try{out=await res.json()}catch(e){}
 if(!res.ok){const err=Error(out.error||('Request failed ('+res.status+')'));err.status=res.status;err.stale=!!out.stale;throw err}
 return out}
async function saveToAccount(asNew){
 for(const bp of S.blueprints)if(bp.data.startsWith('data:')){bp.data=await storeBlueprint(bp.data);bpImages.delete(bp.id)}
 commit();renderPanels();
 const snapshot=cloudSnapshot();
 if(new Blob([snapshot]).size>4*1024*1024)throw Error('This design exceeds 4 MB. Remove unused blueprints or old design versions, then save again.');
 const body={action:'save',name:(S.name||'').trim()||'Untitled design',kind:S.site.kind||'House',snapshot};
 if(cloud&&!asNew){body.id=cloud.id;body.base_version=cloud.version}
 const out=await designsApi(null,body);
 cloud={id:out.id,version:out.version,savedAt:out.saved_at,hash:hashText(snapshot)};storeCloud();
 try{localStorage.setItem(projectStorageKey,snapshot)}catch(e){}
 updateCloudBadge();return out}
async function saveAndReport(asNew){
 try{const out=await saveToAccount(asNew);toast((asNew?'Saved as a new design':'Saved to My designs')+' · version '+out.version);if($('designsDialog').open)renderDesigns();return true}
 catch(e){if(e.stale){toast(e.message);openDesigns(e.message)}else toast('Save failed: '+e.message+' Your design is still in this browser.');return false}}
$('saveBtn').onclick=()=>saveAndReport(false);
const when=t=>new Date(t*1000).toLocaleString([], {dateStyle:'medium',timeStyle:'short'});
function designsStatus(t){$('designsStatus').textContent=t||''}
function renderCurrent(){$('designsCurrent').textContent=cloud?`Current design: "${S.name}" · version ${cloud.version}${cloudDirty()?' · unsaved changes':' · saved'}`:`Current design: "${S.name}" · not saved to My designs yet`}
async function renderDesigns(){
 renderCurrent();const list=$('designsList');
 let data;try{data=await designsApi()}catch(e){list.replaceChildren();designsStatus(e.message);return}
 list.replaceChildren();
 if(!data.designs.length){const p=document.createElement('p');p.className='designs-empty';p.textContent='No saved designs yet. Use "Save current design" to keep this design on your account.';list.append(p);return}
 for(const d of data.designs){
  const row=document.createElement('div');row.className='design-row'+(cloud&&cloud.id===d.id?' current':'');
  row.innerHTML=`<div class="design-info"><b>${esc(d.name)}</b><small>${esc(d.kind)} · version ${d.version} · saved ${esc(when(d.updated_at))}${cloud&&cloud.id===d.id?' · open now':''}</small></div><div class="design-buttons"><button type="button" data-act="open">Open</button><button type="button" data-act="versions" aria-expanded="false">Versions (${d.versions})</button><button type="button" data-act="rename">Rename</button><button type="button" data-act="delete" class="danger">Delete</button></div><div class="design-versions" hidden></div>`;
  row.querySelector('[data-act=open]').onclick=()=>openDesign(d.id,null);
  row.querySelector('[data-act=rename]').onclick=()=>renameDesign(d);
  row.querySelector('[data-act=delete]').onclick=()=>deleteDesign(d);
  row.querySelector('[data-act=versions]').onclick=e=>toggleVersions(d,row,e.currentTarget);
  list.append(row)}
 designsStatus(`${data.designs.length} of ${data.limit} designs`)}
async function toggleVersions(d,row,btn){
 const box=row.querySelector('.design-versions');if(!box.hidden){box.hidden=true;btn.setAttribute('aria-expanded','false');return}
 box.hidden=false;btn.setAttribute('aria-expanded','true');box.textContent='Loading versions…';box.prepend(spinEl());
 try{const {versions}=await designsApi({id:d.id,versions:1});box.replaceChildren();
  for(const v of versions){const line=document.createElement('div');line.className='version-row';
   line.innerHTML=`<span>Version ${v.version}${v.version===d.version?' (latest)':''} · ${esc(when(v.saved_at))}</span><button type="button">Open this version</button>`;
   line.querySelector('button').onclick=()=>openDesign(d.id,v.version===d.version?null:v.version);box.append(line)}}
 catch(e){box.textContent=e.message}}
function okToReplace(){return !cloudDirty()||(!cloud&&pristineHash===hashText(cloudSnapshot()))||confirm('Your current design has changes that are not saved to My designs. Replace it anyway?\n\nChoose Cancel, then "Save current design" to keep them.')}
async function openDesign(id,version){
 if(!(cloud&&cloud.id===id&&version===null&&!cloudDirty())&&!okToReplace())return;
 designsStatus('Opening…');
 try{const d=await designsApi(version===null?{id}:{id,version});
  openingCloud=true;const ok=loadState(d.snapshot);openingCloud=false;if(!ok){designsStatus('');return}
  S.name=d.name;$('projName').value=d.name;commit();
  cloud={id:d.id,version:d.latest,savedAt:d.saved_at,hash:version===null?hashText(cloudSnapshot()):''};storeCloud();updateCloudBadge();
  $('designsDialog').close();
  toast(version===null?`Opened "${d.name}" · version ${d.version}`:`Opened version ${d.version} of "${d.name}". Save to make it the newest version.`)}
 catch(e){openingCloud=false;designsStatus(e.message)}}
async function renameDesign(d){
 const name=prompt('New name for this design',d.name);if(name===null)return;
 try{await designsApi(null,{action:'rename',id:d.id,name});if(cloud&&cloud.id===d.id){S.name=name.trim().replace(/\s+/g,' ');$('projName').value=S.name;commit();cloud.hash=hashText(cloudSnapshot());storeCloud();updateCloudBadge()}renderDesigns()}
 catch(e){designsStatus(e.message)}}
async function deleteDesign(d){
 if(!await askConfirm('Delete design?',`Delete "${d.name}" and all ${d.versions} saved versions? This cannot be undone.`,'Delete',true))return;
 if(!await askConfirm('Final check',`Permanently delete "${d.name}"?`,'Yes, delete it',true))return;
 try{await designsApi(null,{action:'delete',id:d.id});if(cloud&&cloud.id===d.id)detachCloud();designsStatus(`Deleted "${d.name}".`);renderDesigns()}
 catch(e){designsStatus(e.message)}}
function openDesigns(message){designsStatus(message||'');if(!$('designsDialog').open)$('designsDialog').showModal();renderDesigns().then(()=>{if(message)designsStatus(message)})}
$('loadBtn').onclick=()=>openDesigns();
$('closeDesigns').onclick=()=>$('designsDialog').close();
// In-page confirm (replaces the browser's confirm box). Resolves true only on the confirm button.
function askConfirm(title,text,okLabel,danger){
 const dlg=$('confirmDialog');$('confirmTitle').textContent=title;$('confirmText').textContent=text;
 const yes=$('confirmYes');yes.textContent=okLabel;yes.className=danger?'danger':'primary';dlg.returnValue='';
 dlg.showModal();$('confirmNo').focus();
 return new Promise(r=>dlg.addEventListener('close',()=>r(dlg.returnValue==='yes'),{once:true}))}
async function confirmSave(asNew){
 const name=(S.name||'').trim()||'Untitled design';
 const first=asNew?`Save "${name}" as a new design?`:cloud?`Save "${name}" as version ${cloud.version+1}?`:`Save "${name}" to My designs?`;
 return await askConfirm(asNew?'Save as new design?':'Save design?',first,'Save')
  &&await askConfirm('Final check',asNew?'Create this new design now?':'Save this design now?','Yes, save it')}
$('designsSave').onclick=async()=>{if(await confirmSave(false))saveAndReport(false)};
$('designsSaveNew').onclick=async()=>{if(await confirmSave(true))saveAndReport(true)};
function startBlankDesign(name){
 if(!okToReplace())return false;
 const design=blank();
 if(name)design.name=name;
 if(!loadState(design))return false;
 // Undo in the new project must stop at its own initial state.
 hist=[JSON.stringify(S)];hi=0;updateUndo();
 setView('2d');
 toast('New project started. Save it to keep it in My designs.');
 return true;
}
$('designsNew').onclick=()=>{if(startBlankDesign())$('designsDialog').close()};
$('cancelNewProject').onclick=()=>$('newProjectDialog').close();
$('newProjectForm').onsubmit=e=>{
 e.preventDefault();
 const input=$('newProjectName'), name=input.value.trim();
 if(!name){input.value='';input.reportValidity();return}
 if(startBlankDesign(name))$('newProjectDialog').close();
};
$('designsImport').onclick=()=>{if(!okToReplace())return;$('designsDialog').close();$('loadFile').click()};
$('loadFile').onchange=async e=>{const f=e.target.files[0];if(!f)return;try{if(loadState(JSON.parse(await f.text())))toast('Project loaded')}catch(err){toast('That file is not valid project JSON')}e.target.value=''};
// Faint on purpose: darker marks would count as drawing lines in inspectBlueprintImage (luminance step over 48).
function watermark(canvas){
 const x=canvas.getContext('2d'),w=canvas.width,h=canvas.height,size=Math.max(14,Math.round(Math.max(w,h)/28)),half=Math.hypot(w,h)/2;
 x.save();x.setTransform(1,0,0,1,w/2,h/2);x.rotate(-Math.PI/6);x.font='700 '+size+'px Inter,system-ui,sans-serif';x.textAlign='center';x.textBaseline='middle';
 x.lineWidth=size/16;x.strokeStyle='rgba(255,255,255,.18)';x.fillStyle='rgba(0,0,0,.18)';
 const dx=size*8,dy=size*4,rows=Math.ceil(half/dy),cols=Math.ceil(half/dx);
 for(let r=-rows;r<=rows;r++)for(let c=-cols-1;c<=cols;c++){const px=(c+(r&1)/2)*dx;x.strokeText('ARCHIspace',px,r*dy);x.fillText('ARCHIspace',px,r*dy)}
 x.restore();return canvas}
function download(url,name){const a=document.createElement('a');a.href=url;a.download=name;a.click()}
$('exportJson').onclick=()=>{const blob=new Blob([JSON.stringify({application:'ARCHIspace',version:'3.0',state:S},null,2)],{type:'application/json'}),u=URL.createObjectURL(blob);download(u,(S.name.replace(/[^\w-]+/g,'-')||'project')+'.json');setTimeout(()=>URL.revokeObjectURL(u),1500);$('exportMenu').open=false;toast('Project exported')};
$('exportPng').onclick=()=>{$('exportMenu').open=false;try{const src=view==='2d'?plan:cv3,c=document.createElement('canvas');if(view==='2d')draw2D();else renderer.render(scene,camera);c.width=src.width;c.height=src.height;c.getContext('2d').drawImage(src,0,0);const u=watermark(c).toDataURL('image/png');download(u,(S.name.replace(/[^\w-]+/g,'-')||'view')+'-'+view+'.png');toast('Image exported')}catch(e){toast('Could not export image')}};

/* ---------- sample designs ---------- */
function makeTemplate(def){
 const st=blank();st.name=def.name;Object.assign(st.site,def.site||{});if(def.river)st.river.pts=def.river.map(p=>({...p}));
 const rs=[];let z=0;def.rows.forEach(row=>{let x=0,md=0;row.forEach(([t,w,d,l])=>{rs.push({t,w,d,l,x:x+w/2,z:z+d/2});x+=w;md=Math.max(md,d)});z+=md});
 const minx=Math.min(...rs.map(r=>r.x-r.w/2)),maxx=Math.max(...rs.map(r=>r.x+r.w/2)),minz=Math.min(...rs.map(r=>r.z-r.d/2)),maxz=Math.max(...rs.map(r=>r.z+r.d/2)),cx=(minx+maxx)/2-(def.at?def.at[0]:0),cz=(minz+maxz)/2-(def.at?def.at[1]:0);
 rs.forEach(r=>{r.x-=cx;r.z-=cz;st.rooms.push({id:st.nextId++,name:r.l||r.t,w:r.w,d:r.d,c:(ROOMS[r.t]||ROOMS.Custom).c,x:r.x,z:r.z})});
 const SIDE={n:[0,-1,0],s:[0,1,180],w:[-1,0,90],e:[1,0,270]},mk=(t,x,zz,rot,ov)=>{const c=CAT[t];st.objects.push({id:st.nextId++,type:t,x,z:zz,rot,w:c.w,d:c.d,h:c.h,e:c.e,...(ov||{})})};
 (def.ops||[]).forEach(([t,i,sd,off,ov])=>{const r=rs[i],[ux,uz,rot]=SIDE[sd];mk(t,ux===0?r.x+off:r.x+ux*r.w/2,ux===0?r.z+uz*r.d/2:r.z+off,rot,ov)});
 (def.items||[]).forEach(([t,i,dx,dz,rot,ov])=>mk(t,rs[i].x+dx,rs[i].z+dz,rot||0,ov));(def.out||[]).forEach(([t,x,zz,rot,ov])=>mk(t,x,zz,rot||0,ov));return st}
const TEMPLATES=[
{name:'Coastal Retreat',desc:'Open living space, two bedrooms and a garden beside a winding river.',tags:['2 bed','river','gable roof'],def:{name:'Coastal Retreat',site:{width:32,depth:34,hills:1.1,seed:5,roof:'gable',wallColor:'#f1ede4',roofColor:'#3f5671'},river:[{x:-12,z:-17},{x:-11,z:-9},{x:-13.5,z:-1},{x:-12,z:7},{x:-13,z:12},{x:-11.5,z:17}],
 rows:[[['Living room',6,5],['Kitchen',3.5,5]],[['Bedroom',4,4,'Bedroom'],['Bathroom',2.5,4],['Bedroom',3.5,4,'Guest bedroom']]],
 ops:[['Door',0,'n',-1.5],['Window',0,'n',1.6,{w:1.8}],['Window',0,'w',0,{w:2.4,h:1.6,e:.5}],['Door',0,'e',1.2],['Window',1,'n',0],['Window',1,'e',0],['Door',0,'s',-2],['Door',3,'w',0],['Door',4,'n',-.3],['Window',2,'w',0],['Window',2,'s',0],['Window',3,'s',0,{w:.7,e:1.3,h:.7}],['Window',4,'e',0],['Window',4,'s',0]],
 items:[['Sofa',0,1.2,1.95,180],['Rug',0,.6,.3,0,{w:3,d:2}],['Table',0,.6,.3,0,{w:1.1,d:.6,h:.42,color:'#8a6f55'}],['Chair',0,-1.9,0,90],['Plant',0,-2.6,-2],['Plant',0,2.6,-2],
  ['Counter',1,0,2.1,180],['Fridge',1,-1.3,2.1,180],['Table',1,0,-.6],['Chair',1,0,-1.4,0],['Chair',1,0,.2,180],
  ['Bed',2,0,-.9,0],['Wardrobe',2,1.65,.9,270],['Plant',2,-1.5,1.5],
  ['Toilet',3,.7,-1.6,0],['Sink',3,-.6,-1.7,0],['Bathtub',3,.75,.9,0],
  ['Bed',4,-.7,.4,90],['Desk',4,.9,1.5,180]],
 out:[['Tree',-6,-12],['Tree',9,-11],['Tree',10,10],['Tree',-7,12],['Bush',-4,8],['Bush',6,-6],['Bush',8,5],['Car',7.5,12.5,0,{color:'#2f5d8c'}]]}},
{name:'Compact City Home',desc:'A smart starter home: open living and kitchen, bedroom and bathroom.',tags:['1 bed','flat roof'],def:{name:'Compact City Home',site:{width:22,depth:24,hills:.4,seed:2,roof:'flat',wallColor:'#e6e1d8',roofColor:'#59616b'},
 rows:[[['Living room',5,4.5],['Kitchen',3.5,4.5]],[['Bedroom',4.5,4],['Bathroom',2.5,4]]],
 ops:[['Door',0,'n',-1.3],['Window',0,'n',1.2],['Window',0,'w',0],['Door',0,'e',-1],['Window',1,'n',0],['Window',1,'e',0],['Door',0,'s',-1.5],['Window',2,'w',0],['Window',2,'s',-1],['Door',3,'w',0],['Window',3,'s',0,{w:.7,e:1.3,h:.7}]],
 items:[['Sofa',0,-.2,-1.65,0],['Rug',0,-.2,-.2,0,{w:2.4,d:1.6}],['Table',0,-.2,-.2,0,{w:1.1,d:.6,h:.42,color:'#8a6f55'}],['Chair',0,1.6,.9,270],['Plant',0,2.1,-1.8],
  ['Counter',1,.5,1.9,180],['Fridge',1,-1.3,1.85,180],['Table',1,0,-.4],['Chair',1,0,-1.1,0],['Chair',1,0,.3,180],
  ['Bed',2,-1.15,0,90],['Wardrobe',2,1.2,-1.65,0],['Plant',2,1.8,1.4],
  ['Toilet',3,.7,-1.6,0],['Sink',3,-.6,-1.65,0],['Bathtub',3,.8,1,0]],
 out:[['Tree',-8,-8],['Tree',8,7],['Tree',-8,6],['Bush',7,-8],['Bush',-6,9]]}},
{name:'Modern Family House',desc:'Four-bedroom plan with an attached garage and a home office.',tags:['3 bed','garage','gable roof'],def:{name:'Modern Family House',site:{width:36,depth:34,hills:.6,seed:8,roof:'gable',wallColor:'#f2f0ea',roofColor:'#2f3b4a'},
 rows:[[['Living room',6.5,6],['Kitchen',4,6],['Garage',5.5,6]],[['Bedroom',4.5,4.5,'Master bedroom'],['Bathroom',2.5,4.5],['Bedroom',4,4.5],['Office',5,4.5]]],
 ops:[['Door',0,'n',1.5],['Window',0,'n',-1.6,{w:1.8}],['Window',0,'w',0,{w:2.2,h:1.5,e:.6}],['Door',0,'e',1.5],['Door',0,'s',-1],['Window',1,'n',0],['Door',1,'s',.3],['Door',2,'n',0,{w:3,h:2.3}],['Door',2,'w',1.8],['Window',3,'w',0],['Window',3,'s',0],['Door',4,'w',0],['Window',4,'s',0,{w:.7,e:1.3,h:.7}],['Window',5,'s',0],['Door',5,'e',0],['Window',6,'s',0],['Window',6,'e',0]],
 items:[['Sofa',0,0,2.3,180],['Rug',0,0,.6,0,{w:3.2,d:2}],['Table',0,0,.6,0,{w:1.2,d:.7,h:.42,color:'#8a6f55'}],['Chair',0,-2.3,.5,90],['Plant',0,-2.8,-2.4],['Plant',0,2.8,-2.4],
  ['Counter',1,0,-2.62,0],['Fridge',1,1.4,-2.55,0],['Table',1,-.2,.4,0,{w:1.8}],['Chair',1,-.9,-.5,0],['Chair',1,.5,-.5,0],['Chair',1,-.9,1.3,180],['Chair',1,.5,1.3,180],
  ['Car',2,0,.2,0],
  ['Bed',3,0,-.6,0,{w:1.8}],['Wardrobe',3,-1.45,1.8,0],
  ['Toilet',4,.7,-1.9,0],['Sink',4,-.6,-2,0],['Bathtub',4,.7,.7,0],
  ['Bed',5,-.4,-.4,90],['Wardrobe',5,1.6,-1.7,0],
  ['Desk',6,0,-1.8,0],['Chair',6,0,-1,0],['Plant',6,2,1.6]],
 out:[['Tree',-11,-11],['Tree',12,-12],['Tree',-12,10],['Tree',13,10],['Tree',0,13],['Bush',-4,11],['Bush',5,11],['Bush',-9,-4],['Bush',10,-5],['Car',-10.5,3,0,{color:'#2e7a67'}]]}}
];
function thumb(cv,st){const w=cv.width=520,h=cv.height=300,x=cv.getContext('2d');x.fillStyle='#16241c';x.fillRect(0,0,w,h);const k=Math.min((w-30)/st.site.width,(h-30)/st.site.depth),ox=w/2,oy=h/2;x.fillStyle='#38603f';x.fillRect(ox-st.site.width*k/2,oy-st.site.depth*k/2,st.site.width*k,st.site.depth*k);
 if(st.river.pts.length>1){x.strokeStyle='#3d9fd8';x.lineWidth=st.river.width*k;x.lineCap='round';x.lineJoin='round';x.beginPath();st.river.pts.forEach((p,i)=>{const px=ox+p.x*k,py=oy+p.z*k;i?x.lineTo(px,py):x.moveTo(px,py)});x.stroke()}
 st.rooms.forEach(r=>{x.fillStyle=r.c;x.fillRect(ox+(r.x-r.w/2)*k,oy+(r.z-r.d/2)*k,r.w*k,r.d*k);x.strokeStyle='#f3f6fa';x.lineWidth=Math.max(2,T*k);x.strokeRect(ox+(r.x-r.w/2)*k,oy+(r.z-r.d/2)*k,r.w*k,r.d*k)});
 st.objects.filter(o=>o.type==='Tree').forEach(o=>{x.fillStyle='#2f7a4a';x.beginPath();x.arc(ox+o.x*k,oy+o.z*k,o.w*k/2,0,7);x.fill()})}
function openGallery(){const g=$('gallery');g.innerHTML='';
 TEMPLATES.concat([{name:'Blank plot',desc:'Start from scratch on an empty site.',tags:['empty'],def:null}]).forEach(t=>{const c=document.createElement('div');c.className='gcard';const cv=document.createElement('canvas');const st=t.def?makeTemplate(t.def):blank();thumb(cv,st);const info=document.createElement('div');info.className='ginfo';info.innerHTML=`<h3>${esc(t.name)}</h3><p>${esc(t.desc)}</p><div class="tags">${t.tags.map(x=>`<span>${esc(x)}</span>`).join('')}${t.def?`<span>${st.rooms.reduce((s,r)=>s+r.w*r.d,0).toFixed(0)} m²</span>`:''}</div>`;const b=document.createElement('button');b.className='primary';b.style.width='100%';b.textContent=t.def?'Use this design':'Start blank';b.onclick=()=>{S=st;detachCloud();sel=null;$('galleryModal').classList.remove('open');syncUI();rebuild();setView('3d');fitCamera();renderPanels();commit();toast(t.name+' loaded — make it your own')};info.append(b);c.append(cv,info);g.append(c)});
 $('galleryModal').classList.add('open')}
$('galleryBtn').onclick=openGallery;document.addEventListener('keydown',e=>{if(e.key==='Escape'&&$('galleryModal').classList.contains('open')){e.preventDefault();$('galleryModal').classList.remove('open')}});$('closeGallery').onclick=()=>$('galleryModal').classList.remove('open');$('galleryModal').onclick=e=>{if(e.target===$('galleryModal'))$('galleryModal').classList.remove('open')};

/* ---------- blueprint upload system ---------- */
let pendingBpData=null,pendingBpType='house';
function fillBpFloor(selected){const e=$('bpFloor');e.replaceChildren(...S.floors.map((_,i)=>new Option(floorName(i),i)));if(S.floors.length<MAX_FLOORS)e.add(new Option('New floor ('+floorName(S.floors.length)+')','new'));e.value=String(selected);if(!e.value)e.value='0'}
function chosenBpLevel(){if(pendingBpType==='lot')return 0;const v=$('bpFloor').value;if(v==='new'){if(S.floors.length<MAX_FLOORS)S.floors.push({h:kindHeight(S.site.kind,S.floors.length)});return S.floors.length-1}return clamp(Number(v)||0,0,S.floors.length-1)}
function initBpUI(){
  const dropzone=$('bpDropzone'),fileInput=$('bpFileInput');
  dropzone.onclick=()=>fileInput.click();
  dropzone.addEventListener('dragover',e=>{e.preventDefault();dropzone.classList.add('dragover')});
  dropzone.addEventListener('dragleave',()=>dropzone.classList.remove('dragover'));
  dropzone.addEventListener('drop',e=>{e.preventDefault();dropzone.classList.remove('dragover');if(e.dataTransfer.files.length)handleBpFiles(e.dataTransfer.files)});
  fileInput.onchange=e=>{if(e.target.files.length)handleBpFiles(e.target.files);e.target.value=''};

  // modal controls
  $('closeBpModal').onclick=cancelBlueprint;
  $('bpModal').onclick=e=>{if(e.target===$('bpModal'))cancelBlueprint()};
  $('bpTypeHouse').onclick=()=>{pendingBpType='house';$('bpFloorField').hidden=false;$('bpTypeHouse').classList.add('on');$('bpTypeHouse').style.cssText='';$('bpTypeLot').classList.remove('on');$('bpTypeLot').style.cssText='background:transparent;border-color:var(--line2);color:var(--text)'};
  $('bpTypeLot').onclick=()=>{pendingBpType='lot';$('bpFloorField').hidden=true;$('bpTypeLot').classList.add('on');$('bpTypeLot').style.cssText='';$('bpTypeHouse').classList.remove('on');$('bpTypeHouse').style.cssText='background:transparent;border-color:var(--line2);color:var(--text)'};
  $('bpOpacity').oninput=()=>$('bpOpOut').textContent=$('bpOpacity').value+'%';
  $('bpScale').oninput=()=>$('bpScOut').textContent=Number($('bpScale').value).toFixed(1)+'×';
  $('bpOffsetX').oninput=()=>$('bpOxOut').textContent=$('bpOffsetX').value+' m';
  $('bpOffsetZ').oninput=()=>$('bpOzOut').textContent=$('bpOffsetZ').value+' m';
  $('bpRotation').oninput=()=>$('bpRotOut').textContent=$('bpRotation').value+'°';
  $('bpConfirmBtn').onclick=confirmBpUpload;
}
// PDF blueprints render the selected page as an overlay.
async function blueprintDataUrl(file,pageNumber=1){
  if(file.type==='application/pdf'||/\.pdf$/i.test(file.name)){
    if(!window.pdfjsLib)throw Error('PDF preview library is unavailable. Try PNG or JPG.');
    pdfjsLib.GlobalWorkerOptions.workerSrc='assets/vendor/pdf.worker.min.js';
    const doc=await pdfjsLib.getDocument({data:new Uint8Array(await file.arrayBuffer())}).promise;
    try{
      const page=await doc.getPage(pageNumber),natural=page.getViewport({scale:1});
      const viewport=page.getViewport({scale:Math.min(2.2,1800/Math.max(natural.width,natural.height))});
      const canvas=document.createElement('canvas');canvas.width=Math.ceil(viewport.width);canvas.height=Math.ceil(viewport.height);
      const ctx=canvas.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);
      await page.render({canvasContext:ctx,viewport}).promise;
      return canvas.toDataURL('image/jpeg',.91);
    }finally{await doc.destroy()}
  }
  return await new Promise((resolve,reject)=>{
    const reader=new FileReader();reader.onload=()=>resolve(reader.result);
    reader.onerror=()=>reject(Error('Could not read blueprint file'));reader.readAsDataURL(file);
  });
}
// Large photo scans are reduced so typical uploads fit browser storage.
async function compactBlueprintData(data,file){
  if(data.length<1500000||/\.svg$/i.test(file.name))return data;
  try{
    const img=await new Promise((resolve,reject)=>{const i=new Image();i.onload=()=>resolve(i);i.onerror=reject;i.src=data});
    const ratio=Math.min(1,1800/Math.max(img.naturalWidth,img.naturalHeight));
    const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(img.naturalWidth*ratio));canvas.height=Math.max(1,Math.round(img.naturalHeight*ratio));
    const ctx=canvas.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(img,0,0,canvas.width,canvas.height);
    const smaller=canvas.toDataURL('image/jpeg',.86);
    return smaller.length<data.length?smaller:data;
  }catch(e){return data}
}
async function handleBpFiles(files){
  bpQueue.push(...Array.from(files));if(bpBusy)return;await nextBlueprint();
}
async function nextBlueprint(){
  const file=bpQueue.shift();if(!file){bpBusy=false;return}if(file.size>10*1024*1024){toast('File too large (max 10 MB)');return nextBlueprint()}bpBusy=true;activeBpFile=file;editBpId=null;calibration=null;boundaryPoints=[];calibrationPoints=[];
  $('bpScale').disabled=false;drawImageMarkers();$('pdfPicker').hidden=true;$('batchStatus').textContent=`${bpQueue.length} more files queued`;$('calibrationStatus').textContent='Uncalibrated';
  if(file.type==='application/pdf'||/\.pdf$/i.test(file.name)){try{const doc=await pdfjsLib.getDocument({data:new Uint8Array(await file.arrayBuffer())}).promise;const select=$('pdfPage');select.replaceChildren();for(let i=1;i<=doc.numPages;i++)select.add(new Option('Page '+i,i));await doc.destroy();$('pdfPicker').hidden=false;}catch(e){toast('PDF could not be read');return nextBlueprint()}}
  if(file.size>10*1024*1024){toast('File too large (max 10 MB)');return nextBlueprint()}
  if(!file.type.startsWith('image/')&&!/\.(png|jpe?g|webp|gif|svg|pdf)$/i.test(file.name)){
    toast('Use a JPG, PNG, SVG, or PDF blueprint');return nextBlueprint();
  }
  try{
    pendingBpData=await blueprintDataUrl(file);
    pendingBpData=await compactBlueprintData(pendingBpData,file);
    $('bpPreviewImg').src=pendingBpData;
    $('bpPreviewImg').style.display='block';$('bpPreviewEmpty').style.display='none';
    $('bpNameInput').value=file.name.replace(/\.[^.]+$/,'');
    $('bpConfirmBtn').textContent='Add blueprint to project';
    $('bpConfirmBtn').onclick=confirmBpUpload;
    $('bpConfirmBtn').disabled=false;
    $('bpOpacity').value=50;$('bpOpOut').textContent='50%';
    $('bpScale').value=1;$('bpScOut').textContent='1.0×';
    $('bpOffsetX').value=0;$('bpOxOut').textContent='0 m';
    $('bpOffsetZ').value=0;$('bpOzOut').textContent='0 m';
    $('bpRotation').value=0;$('bpRotOut').textContent='0°';
    pendingBpType='house';
    // Default floor: the one being edited if it has no plan yet, else the lowest floor without one, else a new floor.
    {const has=i=>S.blueprints.some(b=>b.type==='house'&&lvl(b)===i),free=S.floors.findIndex((_,i)=>!has(i));fillBpFloor(!has(curFloor)?curFloor:free>=0?free:S.floors.length<MAX_FLOORS?'new':curFloor)}$('bpFloorField').hidden=false;
    $('bpTypeHouse').classList.add('on');$('bpTypeHouse').style.cssText='';
    $('bpTypeLot').classList.remove('on');$('bpTypeLot').style.cssText='background:transparent;border-color:var(--line2);color:var(--text)';
    $('bpModal').classList.add('open');
  }catch(e){toast(e.message||'Blueprint could not be opened');console.error(e);nextBlueprint()}
}
async function confirmBpUpload(){
  if(!pendingBpData)return;
  if(S.blueprints.length>=20){toast('A project can hold up to 20 blueprint images. Use Copy floor for repeated typical floors.');return}
  if(!validateBlueprint())return;
  $('bpConfirmBtn').disabled=true;
  try{pendingBpData=await storeBlueprint(pendingBpData)}catch(e){$('bpConfirmBtn').disabled=false;toast(e.message);return}
  const img=new Image();
  img.onload=()=>{
    const bp={
      id:S.nextBpId++,
      name:$('bpNameInput').value.trim()||'Blueprint',
      type:pendingBpType,
      data:pendingBpData,
      opacity:Number($('bpOpacity').value),
      scale:Number($('bpScale').value),
      offsetX:Number($('bpOffsetX').value),
      offsetZ:Number($('bpOffsetZ').value),
      rotation:Number($('bpRotation').value),
      metersPerPixel:calibration,boundary:boundaryPoints.slice(),
      level:chosenBpLevel(),
      visible:true,
      w:img.naturalWidth,
      h:img.naturalHeight
    };
    S.blueprints.push(bp);if(bp.type==='house')curFloor=bp.level;
    bpImages.set(bp.id,img);
    pendingBpData=null;
    applyLotBlueprint(bp);$('bpModal').classList.remove('open');
    rebuild();renderBpList();
    draw2D();
    commit();
    // Every house plan gets a suggestion for its own floor; other floors are never changed.
    const suggest=bp.type==='house';
    if(suggest){comparisonSuggestion=makeBlueprintSuggestion(bp,img);comparisonBlueprint=bp}if(bpQueue.length)nextBlueprint();else{bpBusy=false;if(suggest)showDesignSuggestion(bp,img)}
  };
  img.onerror=()=>{$('bpConfirmBtn').disabled=false;toast('Image could not be retrieved; retry or reload')};
  img.src=pendingBpData;
}
function ensureBpImage(bp){
  if(bpImages.has(bp.id))return bpImages.get(bp.id);
  if(!bp.data)return null;
  const img=new Image();
  img.onload=()=>{if(view==='2d')draw2D()};img.onerror=()=>toast('Blueprint unavailable in this server session; re-upload the image');
  img.src=bp.data;
  bpImages.set(bp.id,img);
  return img;
}
function drawBlueprintOverlays(ctx,s){
  if(!S.blueprints||!S.blueprints.length)return;
  for(const bp of S.blueprints){
    if(!bp.visible||(bp.type==='house'&&lvl(bp)!==curFloor))continue;
    const img=ensureBpImage(bp);
    if(!img||!img.complete||!img.naturalWidth)continue;
    ctx.save();
    ctx.globalAlpha=bp.opacity/100;
    // position: center of plot + offset
    const cx=pv.ox+bp.offsetX*s;
    const cy=pv.oy+bp.offsetZ*s;
    ctx.translate(cx,cy);
    ctx.rotate((bp.rotation||0)*Math.PI/180);
    // size: scale relative to plot. default: image maps to plot width
    const imgW=(bp.metersPerPixel?bp.w*bp.metersPerPixel:S.site.width)*s*bp.scale;
    const imgH=imgW*(img.naturalHeight/img.naturalWidth);
    ctx.drawImage(img,-imgW/2,-imgH/2,imgW,imgH);
    ctx.restore();
  }
  ctx.globalAlpha=1;
}
function renderBpList(){
  const el=$('bpList');
  if(!el)return;
  el.innerHTML='';
  if(!S.blueprints||!S.blueprints.length)return;
  S.blueprints.forEach(bp=>{
    const div=document.createElement('div');
    div.className='bp-item';
    const img=ensureBpImage(bp);
    const thumbSrc=img&&img.src?img.src:'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg"/>';
    div.innerHTML=`
      <img class="bp-thumb" src="${esc(thumbSrc)}" alt="">
      <div class="bp-info">
        <div class="bp-badge ${bp.type}">${bp.type==='house'?'🏠 House':'🗺 Lot'}</div>
        <div class="bp-name">${esc(bp.name)}</div>
        <div class="bp-meta">${bp.type==='house'?floorName(lvl(bp))+' · ':''}${bp.opacity}% opacity · ${bp.scale.toFixed(1)}× scale</div>
      </div>
      <button class="bp-suggest" data-bpid="${bp.id}" title="Suggest a design from this blueprint" aria-label="Suggest a design">✦</button>
      <button class="bp-toggle ${bp.visible?'on':''}" data-bpid="${bp.id}" title="Toggle visibility">${bp.visible?'👁':'🚫'}</button>
      <button class="bp-remove" data-bpid="${bp.id}" title="Remove">✕</button>
    `;
    div.querySelector('.bp-suggest').onclick=function(){
      const image=ensureBpImage(bp);
      if(image&&image.complete&&image.naturalWidth)showDesignSuggestion(bp,image);
      else if(image){image.addEventListener('load',()=>showDesignSuggestion(bp,image),{once:true});toast('Loading blueprint preview…')}
      else toast('This blueprint has no preview image');
    };
    // toggle visibility
    div.querySelector('.bp-toggle').onclick=function(){const b=S.blueprints.find(x=>x.id===bp.id);if(b){b.visible=!b.visible;renderBpList();draw2D();commit()}};
    // remove
    div.querySelector('.bp-remove').onclick=function(){S.blueprints=S.blueprints.filter(x=>x.id!==bp.id);bpImages.delete(bp.id);renderBpList();draw2D();commit();toast('Blueprint removed')};
    // click to edit controls
    div.querySelector('.bp-info').style.cursor='pointer';
    div.querySelector('.bp-info').onclick=function(){openBpEdit(bp.id)};
    el.append(div);
  });
}
function openBpEdit(id){
  if(bpBusy)return toast('Finish or skip the queued uploads first');
  const bp=S.blueprints.find(x=>x.id===id);
  if(!bp)return;
  editBpId=id;calibration=bp.metersPerPixel||null;$('bpScale').disabled=!!calibration;boundaryPoints=(bp.boundary||[]).slice();calibrationPoints=[];$('pdfPicker').hidden=true;$('calibrationStatus').textContent=calibration?calibration.toFixed(5)+' m/pixel':'Uncalibrated';
  pendingBpData=bp.data;
  $('bpPreviewImg').src=bp.data;
  $('bpPreviewImg').style.display='block';
  $('bpPreviewEmpty').style.display='none';
  $('bpNameInput').value=bp.name;
  $('bpOpacity').value=bp.opacity;$('bpOpOut').textContent=bp.opacity+'%';
  $('bpScale').value=bp.scale;$('bpScOut').textContent=bp.scale.toFixed(1)+'×';
  $('bpOffsetX').value=bp.offsetX;$('bpOxOut').textContent=bp.offsetX+' m';
  $('bpOffsetZ').value=bp.offsetZ;$('bpOzOut').textContent=bp.offsetZ+' m';
  $('bpRotation').value=bp.rotation;$('bpRotOut').textContent=bp.rotation+'°';
  pendingBpType=bp.type;fillBpFloor(lvl(bp));$('bpFloorField').hidden=bp.type==='lot';
  if(bp.type==='house'){$('bpTypeHouse').classList.add('on');$('bpTypeHouse').style.cssText='';$('bpTypeLot').classList.remove('on');$('bpTypeLot').style.cssText='background:transparent;border-color:var(--line2);color:var(--text)'}
  else{$('bpTypeLot').classList.add('on');$('bpTypeLot').style.cssText='';$('bpTypeHouse').classList.remove('on');$('bpTypeHouse').style.cssText='background:transparent;border-color:var(--line2);color:var(--text)'}
  // change confirm button to "Update"
  $('bpConfirmBtn').textContent='Update blueprint';
  $('bpConfirmBtn').disabled=false;
  $('bpConfirmBtn').onclick=function(){
    if(!validateBlueprint())return;
    bp.metersPerPixel=calibration;bp.boundary=boundaryPoints.slice();
    bp.name=$('bpNameInput').value.trim()||'Blueprint';
    bp.type=pendingBpType;bp.level=chosenBpLevel();if(bp.type==='house')curFloor=bp.level;
    bp.opacity=Number($('bpOpacity').value);
    bp.scale=Number($('bpScale').value);
    bp.offsetX=Number($('bpOffsetX').value);
    bp.offsetZ=Number($('bpOffsetZ').value);
    bp.rotation=Number($('bpRotation').value);
    applyLotBlueprint(bp);$('bpModal').classList.remove('open');
    rebuild();renderBpList();
    draw2D();
    commit();
    toast('Blueprint updated');
    // reset confirm button for next add
    $('bpConfirmBtn').textContent='Add blueprint to project';
    $('bpConfirmBtn').onclick=confirmBpUpload;
  };
  $('bpModal').classList.add('open');
}
/* ---------- Blueprint-assisted design recommendation ---------- */
let pendingDesignSuggestion=null;

// Contrast and line changes indicate drawing density, not recognized wall labels.
// This runs locally in the browser; no image or floor plan is sent to a service.
function inspectBlueprintImage(img,bp){
  let aspect=clamp(img.naturalWidth/Math.max(1,img.naturalHeight),.5,2.5),detail=0;
  try{
    const canvas=document.createElement('canvas');canvas.width=128;canvas.height=128;
    const c=canvas.getContext('2d',{willReadFrequently:true});c.drawImage(img,0,0,128,128);
    const data=c.getImageData(0,0,128,128).data,lum=new Float32Array(128*128);
    for(let i=0;i<lum.length;i++){const k=i*4;lum[i]=(data[k]*.2126+data[k+1]*.7152+data[k+2]*.0722)*(data[k+3]/255)+255*(1-data[k+3]/255)}
    let edges=0,comparisons=0;
    for(let y=2;y<126;y++)for(let x=2;x<126;x++){
      const i=y*128+x;
      if(Math.abs(lum[i]-lum[i+1])>48)edges++;
      if(Math.abs(lum[i]-lum[i+128])>48)edges++;
      comparisons+=2;
    }
    detail=clamp(edges/comparisons*5,0,1);
  }catch(e){detail=0} // Canvas may reject a complex externally-linked SVG.
  // Quarter-turns swap the effective dimensions of the blueprint overlay.
  const turn=((bp.rotation%180)+180)%180;
  if(turn>45&&turn<135)aspect=1/aspect;
  return{aspect,detail};
}
function roomLayoutBounds(rooms){
  const xs=rooms.map(r=>r.x-r.w/2),xe=rooms.map(r=>r.x+r.w/2),zs=rooms.map(r=>r.z-r.d/2),ze=rooms.map(r=>r.z+r.d/2);
  return{x0:Math.min(...xs),x1:Math.max(...xe),z0:Math.min(...zs),z1:Math.max(...ze)};
}
// Why the last call to makeBlueprintSuggestion returned no suggestion (shown to the user).
let suggestionSkipReason='';
function makeBlueprintSuggestion(bp,img){
  suggestionSkipReason='';
  // The starter layouts are homes, so they are never offered for commercial or mixed-use buildings.
  if((S.site.kind||'House')!=='House'){suggestionSkipReason='Design suggestions are available for houses only. Your '+S.site.kind.toLowerCase()+' blueprint was added as an overlay that you can trace.';return null}
  const info=inspectBlueprintImage(img,bp),plotArea=S.site.width*S.site.depth;
  let templateIndex;
  if(bp.type==='lot'||plotArea<440||S.site.width<19||S.site.depth<16||info.aspect<.82)templateIndex=1; // compact home
  else if(info.aspect>1.32||info.detail>.36)templateIndex=2; // wider family arrangement
  else templateIndex=0; // medium layout
  // Upper floors: no garage template, and the layout is fitted to the outline of the floor below.
  const L=bp.type==='house'?lvl(bp):0,below=L?S.rooms.filter(r=>lvl(r)===L-1):[];
  if(L&&templateIndex===2)templateIndex=0;
  // Never suggest a layout that is the same as the current floor, or a copy of the floor below.
  const roomSig=rs=>rs.map(r=>r.name).sort().join('|');
  const avoid=new Set([roomSig(S.rooms.filter(r=>lvl(r)===L))]);if(L)avoid.add(roomSig(S.rooms.filter(r=>lvl(r)===L-1)));
  const firstChoice=templateIndex;
  const order=[templateIndex,...TEMPLATES.map((_,i)=>i).filter(i=>i!==templateIndex&&!(L&&i===2))];
  templateIndex=order.find(i=>!avoid.has(roomSig(makeTemplate(TEMPLATES[i].def).rooms)));
  if(templateIndex===undefined){suggestionSkipReason=L?'No different suggestion for '+floorName(L)+': every starter layout matches this floor or the floor below.':'Your current design already matches the starter layout for this blueprint, so there is no different suggestion to show.';return null}
  const source=TEMPLATES[templateIndex],starter=makeTemplate(source.def),b=roomLayoutBounds(starter.rooms);
  const width=b.x1-b.x0,depth=b.z1-b.z0;
  const targetW=Math.min(S.site.width-2.5,S.site.width*(bp.type==='lot'?.46:.58)*clamp(bp.scale,.75,1.2));
  const targetD=Math.min(S.site.depth-2.5,targetW/Math.max(.55,info.aspect));
  let sx=clamp(targetW/width,.90,Math.min(1.45,(S.site.width-1.5)/width));
  let sz=clamp(targetD/depth,.90,Math.min(1.45,(S.site.depth-1.5)/depth));
  const midx=(b.x0+b.x1)/2,midz=(b.z0+b.z1)/2;
  let moveX=clamp(bp.offsetX,-S.site.width/2+width*sx/2+.5,S.site.width/2-width*sx/2-.5);
  let moveZ=clamp(bp.offsetZ,-S.site.depth/2+depth*sz/2+.5,S.site.depth/2-depth*sz/2-.5);
  if(below.length){const fb=roomLayoutBounds(below);sx=clamp((fb.x1-fb.x0)/width,.5,1.6);sz=clamp((fb.z1-fb.z0)/depth,.5,1.6);moveX=(fb.x0+fb.x1)/2;moveZ=(fb.z0+fb.z1)/2}
  for(const r of starter.rooms){r.x=(r.x-midx)*sx+moveX;r.z=(r.z-midz)*sz+moveZ;r.w=r.w*sx;r.d=r.d*sz}
  // Keep fixture dimensions realistic. Their positions follow the scaled rooms.
  starter.objects=starter.objects.filter(o=>!CAT[o.type]?.out);
  for(const o of starter.objects){o.x=(o.x-midx)*sx+moveX;o.z=(o.z-midz)*sz+moveZ;o.level=L}
  for(const r of starter.rooms)r.level=L;
  const nBeds=starter.rooms.filter(r=>/bed/i.test(r.name)).length;
  const reason=bp.type==='lot'
    ?'A compact, site-conscious home concept is proposed for the uploaded lot plan.'
    :info.aspect>1.32?'A wider house concept is proposed to reflect the blueprint’s visual proportions.'
    :info.aspect<.82?'A compact layout is proposed for this portrait-oriented blueprint.'
    :info.detail>.36?'A larger room arrangement is proposed for a line-dense blueprint.'
    :'A balanced home concept is proposed for the uploaded blueprint.';
  const where=L?`For ${floorName(L)}: ${below.length?'the layout is fitted to the outline of '+floorName(L-1)+'. ':''}`:'';
  // If the closest match had to be skipped, say so instead of giving the closest match's reason.
  const why=templateIndex!==firstChoice?'A different starter layout is proposed because the closest match is the same as your current design'+(L?' or the floor below':'')+'.':reason;
  return {name:source.name,rooms:starter.rooms,objects:starter.objects,roof:source.def.site.roof,reason:where+why,nBeds,level:L};
}
function paintConceptPreview(canvas,rooms,objects,bp){
  const ctx=canvas.getContext('2d'),w=canvas.width,h=canvas.height,sc=Math.min((w-35)/S.site.width,(h-35)/S.site.depth);
  const ox=w/2,oy=h/2,x0=ox-S.site.width*sc/2,y0=oy-S.site.depth*sc/2;
  ctx.clearRect(0,0,w,h);ctx.fillStyle='#0b131d';ctx.fillRect(0,0,w,h);
  ctx.fillStyle='#294936';ctx.fillRect(x0,y0,S.site.width*sc,S.site.depth*sc);
  const img=ensureBpImage(bp);
  if(img&&img.complete&&img.naturalWidth){
    ctx.save();ctx.beginPath();ctx.rect(x0,y0,S.site.width*sc,S.site.depth*sc);ctx.clip();
    ctx.globalAlpha=Math.min(.28,bp.opacity/100);
    ctx.translate(ox+bp.offsetX*sc,oy+bp.offsetZ*sc);
    ctx.rotate((bp.rotation||0)*Math.PI/180);
    const iw=(bp.metersPerPixel?bp.w*bp.metersPerPixel:S.site.width)*sc*bp.scale,ih=iw*img.naturalHeight/img.naturalWidth;
    ctx.drawImage(img,-iw/2,-ih/2,iw,ih);ctx.restore();
  }
  ctx.lineWidth=1.8;ctx.strokeStyle='#e8bb57';ctx.strokeRect(x0,y0,S.site.width*sc,S.site.depth*sc);
  for(const r of rooms){
    const x=ox+(r.x-r.w/2)*sc,y=oy+(r.z-r.d/2)*sc;
    ctx.fillStyle=r.c;ctx.globalAlpha=.92;ctx.fillRect(x,y,r.w*sc,r.d*sc);ctx.globalAlpha=1;
    ctx.strokeStyle='#f3f6fa';ctx.lineWidth=Math.max(2,T*sc);ctx.strokeRect(x,y,r.w*sc,r.d*sc);
    ctx.fillStyle='#101820';ctx.font='bold 11px Inter,system-ui,sans-serif';ctx.textAlign='center';
    ctx.fillText(r.name,ox+r.x*sc,oy+r.z*sc+4,Math.max(15,r.w*sc-3));
  }
  if(!rooms.length){ctx.fillStyle='rgba(11,19,29,.75)';ctx.fillRect(ox-120,oy-22,240,44);ctx.fillStyle='#f3f6fa';ctx.font='bold 13px Inter,system-ui,sans-serif';ctx.textAlign='center';ctx.fillText('No rooms on this floor yet',ox,oy+5)}
  // Doors and windows show as small markers over the suggested wall positions.
  for(const o of objects.filter(o=>isOpening(o.type))){
    ctx.save();ctx.translate(ox+o.x*sc,oy+o.z*sc);ctx.rotate(-o.rot*Math.PI/180);
    ctx.strokeStyle=o.type==='Door'?'#f6c888':'#77def1';ctx.lineWidth=3;
    ctx.beginPath();ctx.moveTo(-o.w*sc/2,0);ctx.lineTo(o.w*sc/2,0);ctx.stroke();ctx.restore();
  }
}
function closeDesignSuggestion(){
  $('designSuggestModal').classList.remove('open');pendingDesignSuggestion=null;
}
function keepCurrentDesign(){
  closeDesignSuggestion();setView('2d');toast('Current design kept — blueprint overlay is available in Site');
}
function applySuggestedDesign(){
  const suggestion=pendingDesignSuggestion;if(!suggestion)return;
  // Preserve site, environment, river, uploaded blueprints and outdoor objects.
  // Only the suggestion's own floor is replaced; every other floor and outdoor item is kept.
  const L=suggestion.level||0,keep=S.objects.filter(o=>CAT[o.type]?.out||lvl(o)!==L);
  if(S.rooms.length-S.rooms.filter(r=>lvl(r)===L).length+suggestion.rooms.length>MAX_ROOMS){toast('Applying would pass the '+MAX_ROOMS+'-room limit');return}
  saveVersion('Before suggestion');
  S.rooms=S.rooms.filter(r=>lvl(r)!==L).concat(suggestion.rooms.map(r=>({...r,level:L,id:S.nextId++})));
  S.objects=keep.concat(suggestion.objects.map(o=>({...o,level:L,id:S.nextId++})));curFloor=L;
  if(!L)S.site.roof=suggestion.roof;sel=null;saveVersion('Suggested design');comparisonSuggestion=suggestion;
  closeDesignSuggestion();syncUI();rebuild();renderPanels();commit();setView('2d');
  toast('Suggested design applied — edit it on the floor plan or 3D view');
}
function showDesignSuggestion(bp,img){
  pendingDesignSuggestion=makeBlueprintSuggestion(bp,img);comparisonSuggestion=pendingDesignSuggestion;comparisonBlueprint=bp;
  if(!pendingDesignSuggestion){toast(suggestionSkipReason||'No suggestion is available for this blueprint');return}
  const suggested=pendingDesignSuggestion,area=rs=>rs.reduce((sum,r)=>sum+r.w*r.d,0);
  $('suggestBlueprintName').textContent='Uploaded blueprint: '+bp.name;
  $('suggestReason').textContent=suggested.reason+' Compare both layouts before making a choice.';
  $('suggestDesignName').textContent=suggested.name+' concept';
  const L=suggested.level||0,curRooms=S.rooms.filter(r=>lvl(r)===L),curObjs=S.objects.filter(o=>lvl(o)===L&&!CAT[o.type]?.out);
  $('suggestTitle').textContent='Suggested design for '+floorName(L);
  $('currentDesignMeta').textContent=(curRooms.length?'':`${floorName(L)} has no rooms yet, so the current design is an empty lot. `)+`${floorName(L)}: ${curRooms.length} rooms · ${area(curRooms).toFixed(1)} m² · ${curObjs.length} objects. Your design will remain unchanged if you keep it. Other floors are never changed.`;
  $('suggestDesignMeta').textContent=`${suggested.rooms.length} rooms (${suggested.nBeds} bedrooms) · ${area(suggested.rooms).toFixed(1)} m² · ${suggested.objects.length} fixtures/openings. Saved as a new design version if applied.`;
  // Readiness compares the whole building with and without the suggested floor.
  const withRooms=S.rooms.filter(r=>lvl(r)!==L).concat(suggested.rooms),withObjs=S.objects.filter(o=>CAT[o.type]?.out||lvl(o)!==L).concat(suggested.objects);
  const curScore=assessReadiness(S.rooms,S.objects,S.site.roof).score,sugScore=assessReadiness(withRooms,withObjs,L?S.site.roof:suggested.roof).score;
  $('currentDesignMeta').textContent+=' · Readiness '+curScore+'/100';$('suggestDesignMeta').textContent+=' · Readiness '+sugScore+'/100';
  if(sugScore<curScore)$('suggestReason').textContent+=` Note: the suggestion scores lower on readiness (${sugScore} vs ${curScore}), so keeping your design may be the better choice.`;
  paintConceptPreview($('currentDesignPreview'),curRooms,curObjs,bp);
  paintConceptPreview($('suggestedDesignPreview'),suggested.rooms,suggested.objects,bp);
  $('designSuggestModal').classList.add('open');
}
$('suggestKeep').onclick=keepCurrentDesign;
$('suggestClose').onclick=keepCurrentDesign;
$('suggestUse').onclick=applySuggestedDesign;
$('designSuggestModal').onclick=e=>{if(e.target===$('designSuggestModal'))keepCurrentDesign()};
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&$('designSuggestModal').classList.contains('open')){e.preventDefault();e.stopPropagation();keepCurrentDesign()}},true);

/* EXTENSIONS */
let bpQueue=[],bpBusy=false,activeBpFile=null,editBpId=null,calibration=null,calibrationPoints=[],boundaryPoints=[],imageClickMode=null;
let comparisonSuggestion=null,comparisonBlueprint=null,hazardRequest=0;
async function storeBlueprint(data){
 if(!data.startsWith('data:'))return data;
 const blob=await (await fetch(data)).blob();
 // Rasterize all formats, including SVG, so active content is never served.
 const img=await new Promise((resolve,reject)=>{const i=new Image();i.onload=()=>resolve(i);i.onerror=()=>reject(Error('Invalid blueprint'));i.src=data});
 const c=document.createElement('canvas');if(Math.max(img.naturalWidth,img.naturalHeight)>8000)throw Error('Blueprint must be at most 8000 pixels per side');const k=1;c.width=Math.round(img.naturalWidth*k);c.height=Math.round(img.naturalHeight*k);c.getContext('2d').drawImage(img,0,0,c.width,c.height);watermark(c);
 const raster=await new Promise(resolve=>c.toBlob(resolve,'image/png'));
 const f=new FormData();f.append('file',raster,'blueprint.png');f.append('csrf',csrf);
 const res=await fetch('blueprint.php',{method:'POST',body:f});const out=await res.json();if(!res.ok)throw Error(out.error||'Upload failed');
 // Calibration uses the preview pixel dimensions; preserve those dimensions.
 if(calibration)calibration*=img.naturalWidth/c.width;
 return out.url;
}
$('pdfPage').onchange=async()=>{if(!activeBpFile)return;$('bpConfirmBtn').disabled=true;try{pendingBpData=await blueprintDataUrl(activeBpFile,Number($('pdfPage').value));$('bpPreviewImg').src=pendingBpData;calibration=null;boundaryPoints=[];calibrationPoints=[];$('bpScale').disabled=false;$('calibrationStatus').textContent='New page: calibrate again';}catch(e){toast(e.message)}finally{$('bpConfirmBtn').disabled=false}};
$('calibrateBp').onclick=()=>{imageClickMode='scale';calibrationPoints=[];drawImageMarkers();$('calibrationStatus').textContent='Click the first and second reference point on the image';};
$('markBoundary').onclick=()=>{imageClickMode='boundary';boundaryPoints=[];drawImageMarkers();$('calibrationStatus').textContent='Click each lot corner in order. Set scale separately; corners save on confirmation.';};
$('clearBoundary').onclick=()=>{boundaryPoints=[];imageClickMode=null;drawImageMarkers();toast('Image rectangle will be used')};
$('bpPreviewImg').onclick=e=>{if(!imageClickMode)return;const b=e.target.getBoundingClientRect(),q={x:(e.clientX-b.left)/b.width,z:(e.clientY-b.top)/b.height};if(imageClickMode==='scale'){calibrationPoints.push(q);if(calibrationPoints.length===2){imageClickMode=null;$('calibrationStatus').textContent='Two points selected. Enter their real distance, then Set scale.'}}else{boundaryPoints.push(q);$('calibrationStatus').textContent=boundaryPoints.length+' boundary corners selected';}drawImageMarkers()};
$('applyCalibration').onclick=()=>{const d=Number($('realDistance').value),img=$('bpPreviewImg');if(calibrationPoints.length!==2||!Number.isFinite(d)||d<=0)return toast('Select two points and enter a positive distance');const [a,b]=calibrationPoints,px=Math.hypot((a.x-b.x)*img.naturalWidth,(a.z-b.z)*img.naturalHeight);if(px<2)return toast('Choose points farther apart');calibration=d/px;$('bpScale').value=1;$('bpScale').disabled=true;$('bpScOut').textContent='1.0×';$('calibrationStatus').textContent=calibration.toFixed(5)+' m/pixel · calibrated';};
// Cancel advances the queue and never silently drops the remaining files.
function validateBlueprint(){
 if(pendingBpType==='lot'&&!calibration){toast('Calibrate the lot blueprint before applying its dimensions');return false}
 if(boundaryPoints.length>0&&boundaryPoints.length<3){toast('Mark at least three boundary corners or use the image rectangle');return false}
 if(boundaryPoints.length>=3){const area=Math.abs(boundaryPoints.reduce((sum,p,i)=>{const q=boundaryPoints[(i+1)%boundaryPoints.length];return sum+p.x*q.z-q.x*p.z},0));if(area<.0001){toast('The boundary must enclose an area');return false}}
 return true;
}
function drawImageMarkers(){const wrap=$('bpPreviewWrap'),img=$('bpPreviewImg');wrap.style.position='relative';wrap.querySelectorAll('.bp-marker').forEach(n=>n.remove());const rect=img.getBoundingClientRect(),base=wrap.getBoundingClientRect();[...boundaryPoints,...calibrationPoints].forEach((p,i)=>{const m=document.createElement('span');m.className='bp-marker';m.textContent=i+1;m.style.cssText=`position:absolute;pointer-events:none;left:${rect.left-base.left+p.x*rect.width}px;top:${rect.top-base.top+p.z*rect.height}px;transform:translate(-50%,-50%);background:#ffdf78;color:#111;border:1px solid #111;border-radius:50%;min-width:18px;font-size:11px`;wrap.append(m)})}
$('bpPreviewImg').addEventListener('load',drawImageMarkers);
function cancelBlueprint(){pendingBpData=null;$('bpModal').classList.remove('open');if(bpBusy)nextBlueprint()}
function applyLotBlueprint(bp){
 if(bp.type!=='lot')return;
 if(!bp.metersPerPixel){toast('Lot saved as overlay: calibrate it to set plot dimensions');return}
 const points=bp.boundary?.length>=3?bp.boundary:[{x:0,z:0},{x:1,z:0},{x:1,z:1},{x:0,z:1}];
 const a=(bp.rotation||0)*Math.PI/180,w=bp.w*bp.metersPerPixel*bp.scale,d=bp.h*bp.metersPerPixel*bp.scale;
 const worldPoints=points.map(p=>{const x=(p.x-.5)*w,z=(p.z-.5)*d;return{x:x*Math.cos(a)-z*Math.sin(a)+bp.offsetX,z:x*Math.sin(a)+z*Math.cos(a)+bp.offsetZ}});
 S.site.boundary=worldPoints;S.site.width=Math.max(...worldPoints.map(p=>Math.abs(p.x)))*2;S.site.depth=Math.max(...worldPoints.map(p=>Math.abs(p.z)))*2;
 document.querySelector('[data-s="site.width"]').min=.1;document.querySelector('[data-s="site.depth"]').min=.1;
 syncUI();rebuild();fit2D();
}
function lineMaterial(color,opacity=1){const key='line-'+color+opacity;if(!matCache.has(key))matCache.set(key,new THREE.LineBasicMaterial({color,transparent:opacity<1,opacity}));return matCache.get(key)}
function buildLotBoundary3D(){if(!S.site.boundary?.length)return;const pts=S.site.boundary.concat(S.site.boundary[0]).map(p=>new THREE.Vector3(p.x,terrainH(p.x,p.z)+.15,p.z));const g=new THREE.BufferGeometry().setFromPoints(pts);world.add(new THREE.Line(g,lineMaterial('#ffdf78')))}
function drawLotBoundary(ctx,s){if(!S.site.boundary?.length)return;ctx.save();ctx.strokeStyle='#ffdf78';ctx.lineWidth=3;ctx.beginPath();S.site.boundary.forEach((p,i)=>ctx[i?'lineTo':'moveTo'](pv.ox+p.x*s,pv.oy+p.z*s));ctx.closePath();ctx.stroke();ctx.restore()}
// Design versions: named snapshots of the layout (rooms and their walls and roofs, furniture, floors, project roof) kept
// inside this design, so an architect can try alternatives and switch between them. The oldest go past MAX_VERSIONS.
const MAX_VERSIONS=30;
function saveVersion(name){S.versions??=[];S.versions.push({name:name+' · '+new Date().toLocaleString(),rooms:structuredClone(S.rooms),objects:structuredClone(S.objects),roof:S.site.roof,floors:structuredClone(S.floors)});if(S.versions.length>MAX_VERSIONS)S.versions.splice(0,S.versions.length-MAX_VERSIONS)}
function renderVersions(){const e=$('versionList'),prev=e.value,n=(S.versions||[]).length;e.replaceChildren();(S.versions||[]).forEach((v,i)=>e.add(new Option(v.name,i)));
 e.value=prev!==''&&Number(prev)<n?prev:String(n-1);$('versionPick').hidden=!n;
 $('versionHelp').textContent=n?n+' saved version'+(n>1?'s':'')+'. Restoring saves your current layout first, so you can switch back.':'Save the current layout to try alternatives. A version keeps the rooms, walls, roofs, furniture and floors; you can restore it at any time.'}
function saveNamedVersion(){const i=$('versionName'),name=i.value.trim().slice(0,60)||'Version '+((S.versions||[]).length+1);saveVersion(name);i.value='';$('versionList').value='';renderVersions();commit();toast('Saved version “'+name+'”.')}
$('saveVersionBtn').onclick=saveNamedVersion;
$('versionName').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();saveNamedVersion()}});
$('restoreVersion').onclick=()=>{const v=S.versions?.[Number($('versionList').value)];if(!v)return;saveVersion('Before restore');S.rooms=structuredClone(v.rooms);S.objects=structuredClone(v.objects);S.site.roof=v.roof;if(v.floors)S.floors=structuredClone(v.floors);S.nextId=Math.max(1,...S.rooms.concat(S.objects).map(o=>o.id+1));sel=null;syncUI();rebuild();renderPanels();commit();toast('Restored “'+v.name.split(' · ')[0]+'”. Your previous layout is saved as “Before restore”.')};
$('deleteVersion').onclick=()=>{const k=Number($('versionList').value),v=S.versions?.[k];if(!v)return;S.versions.splice(k,1);$('versionList').value='';renderVersions();commit();toast('Deleted “'+v.name.split(' · ')[0]+'”. Undo brings it back.')};
function drawGhostPlan(ctx,s){if($('compareMode').value!=='ghost'||!comparisonSuggestion||(comparisonSuggestion.level||0)!==curFloor)return;ctx.save();ctx.globalAlpha=.5;ctx.strokeStyle='#60ffd2';ctx.lineWidth=3;for(const r of comparisonSuggestion.rooms)ctx.strokeRect(pv.ox+(r.x-r.w/2)*s,pv.oy+(r.z-r.d/2)*s,r.w*s,r.d*s);ctx.restore()}
function buildComparison(){
 const mode=$('compareMode').value;$('comparePanel').style.display=mode==='split'&&comparisonSuggestion?'block':'none';
 if(mode==='split'&&comparisonSuggestion&&comparisonBlueprint)paintConceptPreview($('workspaceCompare'),comparisonSuggestion.rooms,comparisonSuggestion.objects,comparisonBlueprint);
 if(!world||mode!=='ghost'||!comparisonSuggestion)return;
 const g=new THREE.Group();g.userData.comparison=true;for(const r of comparisonSuggestion.rooms){const wh=floorH(lvl(r)),geo=new THREE.BoxGeometry(r.w,wh,r.d),edge=new THREE.EdgesGeometry(geo);geo.dispose();const mesh=new THREE.LineSegments(edge,lineMaterial('#60ffd2',.6));mesh.position.set(r.x,roomBase(r)+FLOOR+wh/2,r.z);g.add(mesh)}world.add(g);
}
$('compareMode').onchange=()=>{if(!comparisonSuggestion){$('compareMode').value='off';return toast('Generate a suggestion with the ✦ button beside a blueprint first')}rebuild()};
// Site hazards from Project NOAH (hazard.php) for the readiness score.
// Per layer: the level at the lot pin counts most (low 15, medium 35, high 60 points). The surroundings add up to 40 points
// from the most affected circle: share of mapped area (high counts fully, medium 0.6, low 0.3) times 1.0 within 100 m,
// 0.8 within 250 m or 0.6 within 500 m.
// A layer that was not checked, is not installed, or is outside the data area adds nothing and is reported as not checked.
const HZ_LOT_RISK=[0,15,35,60],HZ_RING_WEIGHT={100:1,250:.8,500:.6},HZ_WORD={flood:'flood',landslide:'landslide',surge:'storm-surge'},HZ_LEVEL_WORD=['no mapped','low','medium','high'];
function siteHazard(h=S.hazard){
 const layers=[];
 for(const [k,name] of hazardLayers(h||{})){const r=h?.results?.[k];
  if(!r||!Array.isArray(r.rings)||!['matched','no_coverage'].includes(r.status)){layers.push({k,name,known:false,why:!h?'not checked yet':r?.status==='outside_area'?'outside the installed data area':'data not installed'});continue}
  const lot=r.level||0;let idx=0;for(const g of r.rings)idx=Math.max(idx,(HZ_RING_WEIGHT[g.radius_m]||0)*(g.share.high+.6*g.share.medium+.3*g.share.low)/100);
  const near=Math.round(40*Math.min(1,idx)),risk=Math.min(100,HZ_LOT_RISK[lot]+near),word=HZ_WORD[k],reasons=[];
  if(lot)reasons.push(`the lot is in a ${HZ_LEVEL_WORD[lot]} ${word} area`);
  const g100=r.rings.find(g=>g.radius_m===100),mapped=r.rings.filter(g=>g.share.none<100),most=mapped.reduce((m,g)=>!m||100-g.share.none>100-m.share.none?g:m,null);
  if(g100&&g100.share.none<100)reasons.push(`${100-g100.share.none}% of the land within 100 m is in a mapped ${word} area`);
  if(most&&most!==g100&&100-most.share.none>(g100?100-g100.share.none:0))reasons.push(`${100-most.share.none}% within ${most.radius_m} m${most.share.high?' ('+most.share.high+'% high)':''}`);
  layers.push({k,name,known:true,lot,near,risk,reasons})}
 const known=layers.filter(l=>l.known);
 return {layers,known:known.length,risk:known.length?Math.max(...known.map(l=>l.risk)):null,get:k=>layers.find(l=>l.k===k)}}
function assessReadiness(rooms=S.rooms,objects=S.objects,roof=S.site.roof){
 const water=S.site.ground+S.env.flood,points=rooms.flatMap(r=>[-1,0,1].flatMap(a=>[-1,0,1].map(b=>({x:r.x+a*r.w/2,z:r.z+b*r.d/2}))));
 let slope=0;for(const p of points){const gx=terrainH(p.x+.25,p.z)-terrainH(p.x-.25,p.z),gz=terrainH(p.x,p.z+.25)-terrainH(p.x,p.z-.25);slope=Math.max(slope,Math.atan(Math.hypot(gx,gz)/.5)*180/Math.PI)}
 const elevations=points.map(p=>terrainH(p.x,p.z)),river=points.length?Math.min(...points.map(p=>riverDist(p.x,p.z))):Infinity;
 const clearance=rooms.length?Math.min(...rooms.map(r=>roomBase(r)+FLOOR-water)):null;
 // A door connects rooms only when its segment lies on both room edges;
 // room adjacency alone is never treated as a traversable route.
 // Doors and windows only belong to rooms on their own floor.
 const touches=(r,o)=>{if(lvl(r)!==lvl(o))return false;const dx=Math.abs(o.x-r.x),dz=Math.abs(o.z-r.z),horizontal=Math.abs(Math.sin((o.rot||0)*Math.PI/180))<.5;return horizontal?Math.abs(dz-r.d/2)<.22&&dx+o.w/2<=r.w/2+.15:Math.abs(dx-r.w/2)<.22&&dz+o.w/2<=r.d/2+.15};
 const graph=rooms.map(()=>new Set()),exitRooms=new Set();let exits=0;
 // Stairs and exits (screening only): an outside door on Floor 1 is an exit; an outside door on an
 // upper floor counts only when an outside stair on that floor stands within 1.2 m of it.
 const nF=Math.max(1,S.floors.length),waysDown=Array(nF).fill(0),wayKinds=Array.from({length:nF},()=>[]),stairIssues=[],usedOutside=new Set();
 const outside=objects.filter(o=>stairKind(o)==='outside'),roomAt=(L,x,z)=>rooms.findIndex(r=>lvl(r)===L&&inRoom(r,x,z,.05));
 for(const o of objects.filter(o=>o.type==='Door'&&o.w>=.75)){const ids=rooms.map((r,i)=>touches(r,o)?i:-1).filter(i=>i>=0);if(ids.length===1){if(!lvl(o)){exits++;exitRooms.add(ids[0])}else{const st=outside.find(q=>lvl(q)===lvl(o)&&distToItem(q,o.x,o.z)<=1.2);if(st){exitRooms.add(ids[0]);if(!usedOutside.has(st.id)){usedOutside.add(st.id);waysDown[lvl(o)]++;wayKinds[lvl(o)].push('outside stair')}}}}else if(ids.length===2){graph[ids[0]].add(ids[1]);graph[ids[1]].add(ids[0]);}}
 for(const q of outside)if(!usedOutside.has(q.id))stairIssues.push(`Outside stair on ${floorName(lvl(q))} is not within 1.2 m of an outside door on that floor.`);
 const multiUse=S.site.kind==='Commercial'||S.site.kind==='Mixed use',ladders=objects.filter(o=>stairKind(o)==='ladder').length;
 // Fire exit ladders: a way down for a house when within 1.2 m of an outside window or door; not counted for commercial buildings.
 for(const q of objects.filter(o=>stairKind(o)==='fireladder')){const L=lvl(q);if(!L)continue;
  const op=objects.find(o=>(o.type==='Door'||o.type==='Window')&&lvl(o)===L&&distToItem(q,o.x,o.z)<=1.2&&rooms.filter(r=>touches(r,o)).length===1);
  if(!op){stairIssues.push(`Fire exit ladder on ${floorName(L)} is not within 1.2 m of an outside window or door on that floor.`);continue}
  // Screening values: a window used to reach the ladder should be at least 0.6 m wide, 0.9 m tall, with a sill no higher than 1.1 m.
  if(op.type==='Window'&&(op.w<.6||op.h<.9||(op.e||0)>1.1)){stairIssues.push(`The window next to the fire exit ladder on ${floorName(L)} is too small or too high to climb out (screening: at least 0.6 m wide and 0.9 m tall, sill no higher than 1.1 m).`);continue}
  if(multiUse){stairIssues.push(`Fire exit ladder on ${floorName(L)} is not counted for a ${S.site.kind.toLowerCase()} building; use a fire exit stair.`);continue}
  exitRooms.add(rooms.findIndex(r=>touches(r,op)));waysDown[L]++;wayKinds[L].push('fire exit ladder')}
 const lifts=objects.filter(o=>stairKind(o)==='lift').length;
 // Outside stairs and ladders: long climbs, and feet standing in the river or below the flood level.
 for(const q of objects.filter(isExterior)){const name=q.type+' on '+floorName(lvl(q)),rise=stairRise(q),ladder=stairKind(q)!=='outside';
  if(ladder&&rise>3&&!q.cage)stairIssues.push(`${name} climbs ${rise.toFixed(1)} m without a safety cage (screening: cage above 3 m).`);
  if(ladder&&rise>6&&!q.landing)stairIssues.push(`${name} climbs ${rise.toFixed(1)} m without landing platforms (screening: a rest platform at least every 6 m).`);
  if(S.river.pts.length>1&&riverDist(q.x,q.z)<S.river.width/2+.3)stairIssues.push(`The foot of the ${q.type.toLowerCase()} on ${floorName(lvl(q))} stands in the river.`);
  else if(terrainH(q.x,q.z)<water)stairIssues.push(`The foot of the ${q.type.toLowerCase()} on ${floorName(lvl(q))} is below the selected flood level, so it may be unusable in a flood.`)}
 for(const o of objects.filter(isStair)){const L=lvl(o),label=(o.type==='Fire exit stair'?'Fire exit stair':'Stair')+' on '+floorName(L),a=roomAt(L,o.x,o.z),b=L+1<nF?roomAt(L+1,o.x,o.z):-1;
  if(L+1>=nF){stairIssues.push(label+' leads to no floor above.');continue}
  if(b<0){stairIssues.push(label+' arrives outside any room on '+floorName(L+1)+'.');continue}
  if(a<0&&L>0){stairIssues.push(label+' starts outside any room.');continue}
  if(a<0)exitRooms.add(b);else{graph[a].add(b);graph[b].add(a)}
  waysDown[L+1]++;wayKinds[L+1].push(o.type==='Fire exit stair'?'fire exit stair':'stair');
  if(o.type==='Fire exit stair'){if(L>0&&!objects.some(q=>q.type==='Fire exit stair'&&lvl(q)===L-1&&Math.hypot(q.x-o.x,q.z-o.z)<=1))stairIssues.push(label+' has no fire exit stair below it at the same spot, so it does not continue to the ground.');
   if(!L&&a>=0&&!exitRooms.has(a))stairIssues.push(label+' ends in '+rooms[a].name+', which has no outside door.')}}
 // Building-use checks (concept screening, by the use of each floor).
 const useIssues=[],useNotes=[],floorsWith=u=>Array.from({length:nF},(_,F)=>F).filter(F=>floorUse(F)===u&&rooms.some(r=>lvl(r)===F));
 const RESTROOM=/rest ?room|toilet|\bcr\b|bath|comfort|locker/i,CORRIDOR=/corridor|hall/i,roomsOn=F=>rooms.filter(r=>lvl(r)===F),minSide=r=>Math.min(r.w,r.d);
 const outsideDoorOf=i=>objects.some(o=>o.type==='Door'&&o.w>=.75&&!lvl(o)&&rooms.filter(r=>touches(r,o)).length===1&&touches(rooms[i],o));
 for(const F of floorsWith('Office'))if(!roomsOn(F).some(r=>RESTROOM.test(r.name)))useIssues.push(`Office ${floorName(F)} has no restroom.`);
 for(const F of floorsWith('School')){if(!roomsOn(F).some(r=>RESTROOM.test(r.name)))useIssues.push(`School ${floorName(F)} has no restroom.`);for(const r of roomsOn(F).filter(r=>CORRIDOR.test(r.name)&&minSide(r)<2))useIssues.push(`School corridor "${r.name}" on ${floorName(F)} is ${minSide(r).toFixed(1)} m wide (screening: at least 2.0 m).`)}
 for(const F of floorsWith('Healthcare'))for(const r of roomsOn(F).filter(r=>CORRIDOR.test(r.name)&&minSide(r)<2.4))useIssues.push(`Healthcare corridor "${r.name}" on ${floorName(F)} is ${minSide(r).toFixed(1)} m wide (screening: at least 2.4 m for beds and wheelchairs).`);
 if(floorsWith('Healthcare').some(F=>F>0)&&!objects.some(o=>stairKind(o)==='lift'))useIssues.push('Healthcare rooms on upper floors need an elevator for patients who cannot use stairs.');
 for(const F of floorsWith('Hospitality and lodging').filter(F=>F>0))if(roomsOn(F).some(r=>/guest|suite/i.test(r.name))&&!wayKinds[F].includes('fire exit stair'))useIssues.push(`Guest rooms on ${floorName(F)} have no fire exit stair down from that floor.`);
 if(floorsWith('Industrial and warehouse').length&&!objects.some(o=>o.type==='Door'&&!lvl(o)&&o.w>=2.4))useIssues.push('Industrial or warehouse building has no loading door at least 2.4 m wide on Floor 1.');
 rooms.forEach((r,i)=>{if(floorUse(lvl(r))==='Retail and restaurant'&&/kitchen/i.test(r.name)&&!outsideDoorOf(i))useIssues.push(`Restaurant kitchen "${r.name}" has no outside door of its own (service exit).`)});
 if(floorsWith('Retail and restaurant').length&&!rooms.some(r=>floorUse(lvl(r))==='Retail and restaurant'&&RESTROOM.test(r.name)))useIssues.push('Retail or restaurant space has no customer restroom.');
 if(S.site.kind==='House'){const used=Array.from({length:nF},(_,F)=>F).filter(F=>rooms.some(r=>lvl(r)===F)).length;
  if(S.site.style==='Bungalow'&&used>1)useNotes.push('A bungalow is normally single-storey; this design has '+used+' storeys with rooms.');
  if(S.site.style==='Two-storey'&&used<2)useNotes.push('Two-storey style: add rooms on Floor 2.');
  if(/Townhouse|Duplex/.test(S.site.style))useNotes.push('Townhouses and duplexes share side walls with neighbours; those walls need to work as fire separation walls.');
  if(S.site.style==='Elevated / stilt house'&&(Number(S.site.floorRaise)||0)<1.5)useIssues.push('Elevated / stilt house: raise the floor at least 1.5 m (Site → Building → Raised floor).')}
 if(S.site.kind==='Mixed use'&&new Set(Array.from({length:nF},(_,F)=>floorUse(F))).has('House')&&nF>1)useNotes.push('Homes above a business need a way out that does not pass through the business when it is closed.');
 // Floor fit: overhangs beyond the floor below are cantilevers that need structural design.
 const fits=Array.from({length:nF},(_,F)=>F).filter(F=>F>0&&rooms.some(r=>lvl(r)===F)).map(F=>({F,...fitCheck(F,rooms)}));
 const overhangs=fits.filter(f=>f.noBelow||f.area>=.25);
 const multi=S.site.kind==='Commercial'||S.site.kind==='Mixed use',shortFloors=[];for(let F=1;F<nF;F++)if(rooms.some(r=>lvl(r)===F)&&waysDown[F]<2)shortFloors.push(F);
 const reached=new Set(exitRooms),queue=[...reached];while(queue.length){const i=queue.shift();for(const j of graph[i])if(!reached.has(j)){reached.add(j);queue.push(j)}}
 const noWindow=rooms.filter(r=>!objects.some(o=>o.type==='Window'&&touches(r,o))).length,narrow=rooms.filter(r=>/hall/i.test(r.name)&&Math.min(r.w,r.d)<1.2).length,unreachable=rooms.filter((r,i)=>!reached.has(i)).length,upper=rooms.filter(r=>lvl(r)>0).length;
 const beds=rooms.filter(r=>/bed/i.test(r.name)&&roomBase(r)+FLOOR<=water).length;
 // The footprint check uses Floor 1, the part of the building that meets the ground.
 const ground=rooms.filter(r=>!lvl(r));
 const minX=Math.min(...ground.map(r=>r.x-r.w/2)),maxX=Math.max(...ground.map(r=>r.x+r.w/2)),minZ=Math.min(...ground.map(r=>r.z-r.d/2)),maxZ=Math.max(...ground.map(r=>r.z+r.d/2));
 // Sample occupancy in the bounding box; this avoids double-counting overlapping rooms.
 let occupied=0;for(let x=0;x<30;x++)for(let z=0;z<30;z++)if(ground.some(r=>inRoom(r,minX+(x+.5)*(maxX-minX)/30,minZ+(z+.5)*(maxZ-minZ)/30,0)))occupied++;
 const irregular=ground.length>0&&occupied/900<.75,large=rooms.some(r=>/garage/i.test(r.name))||objects.some(o=>o.type==='Door'&&o.w>2.4);
 const site=siteHazard(),fl=site.get('flood'),ls=site.get('landslide'),sg=site.get('surge');
 const terrainRisk=Math.min(100,(slope>25?55:slope>10?25:5)+(river<10?25:river<30?10:0)+(elevations.some(h=>h<water)?20:0));
 // How it's built (concept weights): timber and light steel are lighter and more wind-sensitive; open stilts form a soft storey.
 const st=S.site.structure||STRUCTURES[0],stilts=S.site.kind==='House'&&S.site.style==='Elevated / stilt house';
 const structAdd=/Timber/.test(st)?15:/Light steel/.test(st)?5:/Mixed/.test(st)?10:0,windAdd=/Timber/.test(st)?10:/Light steel/.test(st)?10:0;
 const fitRisk=Math.min(25,overhangs.reduce((t,f)=>t+(f.noBelow||f.floating.length?15:f.maxOut>1.5?10:5),0));
 const structureRisk=Math.min(100,fitRisk+structAdd+(stilts?10:0)+(S.site.wall>3.3?20:5)+(roof==='off'?25:roof==='gable'?15:5)+(irregular?25:0)+(large?20:0)+(clearance!==null&&clearance<.3?25:0));
 // Two ways down per upper floor: required for Commercial and Mixed use, recommended for houses.
 const stairRisk=Math.min(multi?30:15,shortFloors.length*(multi?15:5))+(stairIssues.length?10:0);
 const planRisk=Math.min(100,(exits<2?25:0)+(unreachable?35:0)+(narrow?15:0)+Math.min(15,noWindow*5)+(beds?20:0)+stairRisk+Math.min(25,useIssues.length*5));
 // Site hazards only lower the design score: no mapped hazard leaves it unchanged, the worst site halves it.
 const designScore=Math.max(0,100-(terrainRisk+structureRisk+planRisk)/3),siteFactor=site.risk===null?1:1-site.risk/200;
 const score=rooms.length?Math.round(designScore*siteFactor):0;
 const rating=n=>n>=60?'High':n>=30?'Medium':'Low';
 const flood=Math.max(clearance===null?50:clearance<0?80:clearance<.3?45:10,fl?.known?fl.risk:0);
 const noah=l=>l?.known&&l.reasons.length?' NOAH: '+l.reasons.join('; ')+'.':'';
 const rows=[['Flood',rating(flood),(clearance!==null&&clearance<.3?'Raise the floor at least '+(.3-clearance).toFixed(2)+' m for the selected water scenario and 0.3 m screening margin.':'Verify drainage, local flood datum and an evacuation route.')+noah(fl)+(fl?.known&&fl.near>=10?' Check that the access road and evacuation route stay passable in a flood.':'')],['Landslide',rating(Math.max(terrainRisk,ls?.known?ls.risk:0)),'Obtain geotechnical slope review; move away from unstable slopes and river banks.'+noah(ls)],['Storm surge',sg?.known?rating(sg.risk):'Unknown',(sg?.known?'':'Run the NOAH check (Site → Hazard data) to rate storm surge. ')+'Verify coastal evacuation and design elevation with local authorities.'+noah(sg)],['Typhoon wind',rating(Math.min(100,structureRisk+windAdd)),'Have an engineer design roof tie-downs, opening protection and the continuous load path.'+(windAdd?' A '+st.toLowerCase()+' is lighter, so uplift and connections need extra attention.':'')],['Earthquake',rating(Math.min(100,structureRisk+(irregular?15:0)+(stilts?10:0))),'Obtain PHIVOLCS fault/liquefaction screening and engineering review of walls and large openings.'+({'Reinforced concrete frame with CHB walls':' Check column and beam detailing and that CHB walls are reinforced and tied to the frame.','Light steel frame':' Check bracing and connection design.','Timber / wood frame':' Check bracing, hold-downs and connections; timber also needs fire protection.','Mixed':' Check how the different structural systems connect.'}[st]||'')+(stilts?' Open stilts form a soft storey and need engineered bracing.':'')]];
 return {elevationRange:elevations.length?[Math.min(...elevations),Math.max(...elevations)]:null,score,rows,terrainRisk,structureRisk,planRisk,slope,river,clearance,exits,noWindow,narrow,unreachable,upper,beds,irregular,large,waysDown,wayKinds,shortFloors,stairIssues,lifts,ladders,multi,nF,useIssues,useNotes,fits,points:rooms.map((r,i)=>({name:(lvl(r)?floorName(lvl(r))+' · ':'')+r.name,route:reached.has(i)})),hazardKnown:site.known,site,designScore:Math.round(designScore),siteFactor};
}
function renderReadiness(){const a=assessReadiness();$('readinessReport').innerHTML=`<b>Readiness ${a.score}/100 · ${a.hazardKnown}/3 NOAH layers checked</b><p>Flood and landslide ratings combine model assumptions and the NOAH levels at the lot and within 500 m. ${a.site.risk===null?'Site hazards are not in the score yet: set the lot location and run the hazard check in Site.':`Design score ${a.designScore} × site factor ${a.siteFactor.toFixed(2)} (site hazards ${100-a.site.risk}/100) = ${a.score}.`} Wind and earthquake ratings assess design features only; storm surge is unknown without a map. Higher scores mean fewer flagged features. These thresholds are illustrative, not code requirements.</p><p>Heuristic design score, not a probability or safety certification. Model terrain uses relative elevations; it is not a surveyed terrain model.</p><p>Area scores: terrain ${100-a.terrainRisk}; structure ${100-a.structureRisk}; floor plan ${100-a.planRisk}; site hazards ${a.site.risk===null?'not checked':100-a.site.risk} /100.</p><p><b>Site hazards (Project NOAH)</b><br>${a.site.layers.map(l=>esc(l.name)+': '+(l.known?`${100-l.risk}/100 (lot ${HZ_LEVEL_WORD[l.lot]} −${HZ_LOT_RISK[l.lot]}, surroundings −${l.near})${l.reasons.length?' · '+esc(l.reasons.join('; ')):' · no mapped hazard at the lot or within 500 m'}`:esc(l.why))).join('<br>')}</p><p class="help">Site hazard score per layer: 100 minus the lot level (low 15, medium 35, high 60) minus up to 40 for the most affected circle (100 m counts fully, 250 m 0.8, 500 m 0.6). The worst layer sets the site factor: 1.00 with no mapped hazard, down to 0.50 for the worst site. No mapped hazard is not a guarantee of low risk.</p><p>Terrain elevation ${a.elevationRange?a.elevationRange.map(v=>v.toFixed(2)).join('–')+' m':'no footprint'} · maximum sampled slope ${a.slope.toFixed(1)}° · river ${a.river<1e8?a.river.toFixed(1)+' m':'not drawn'} · floor clearance ${a.clearance===null?'no house':a.clearance.toFixed(2)+' m'} above selected water level.</p><p>${a.exits} modeled exits · ${a.narrow} hallways below 1.2 m · ${a.noWindow} rooms without modeled windows · ${a.beds} flood-exposed bedrooms · ${a.irregular?'irregular':'regular'} footprint · ${a.large?'large opening/garage':'no large opening detected'} · ${S.floors.length} storey${S.floors.length>1?'s':''} · wall ${S.site.wall} m · roof ${esc(S.site.roof)}.</p>${a.nF>1?`<p><b>Floors and stairs</b><br>${Array.from({length:a.nF-1},(_,i)=>i+1).map(F=>`${floorName(F)}: ${a.waysDown[F]} way${a.waysDown[F]===1?'':'s'} down${a.wayKinds[F].length?' ('+a.wayKinds[F].join(', ')+')':''}`).join('<br>')}</p>${a.shortFloors.length?`<p>${a.multi?'Required':'Recommended'} for a ${esc(S.site.kind.toLowerCase())}: two separate ways down from every upper floor, such as the main stair plus a fire exit stair or an outside stair. Short on ${a.shortFloors.map(floorName).join(', ')}.</p>`:''}${a.stairIssues.map(t=>`<p>${esc(t)}</p>`).join('')}${a.lifts?'<p>Elevators are not counted as a way down in a fire.</p>':''}${a.ladders?'<p>Outside ladders are access ladders and are not counted as a way down in a fire.</p>':''}`:''}${a.fits.length?`<p><b>Floor fit</b><br>${a.fits.map(f=>esc(f.noBelow?floorName(f.F)+' has nothing below it.':f.area<.25?floorName(f.F)+' fits on '+floorName(f.F-1)+'.':floorName(f.F)+' extends '+f.maxOut.toFixed(1)+' m beyond '+floorName(f.F-1)+' on the '+f.side+' side ('+f.area.toFixed(1)+' m²)'+(f.floating.length?'; nothing below: '+f.floating.join(', '):'')+'.')).join('<br>')}</p>${a.fits.some(f=>f.noBelow||f.area>=.25)?'<p class="help">Parts of a floor beyond the floor below are cantilevers or balconies; they need beams or columns designed by an engineer. Overhangs over 1.5 m and rooms with nothing below them are weighted more in the structure score.</p>':''}`:''}<p><b>Building use</b><br>${esc(S.site.kind==='House'?'House · '+(S.site.style||'Bungalow'):S.site.kind==='Commercial'?'Commercial · '+(S.site.category||'Office'):'Mixed use · '+Array.from({length:a.nF},(_,F)=>floorName(F)+': '+floorUse(F)).join(', '))} · ${esc(S.site.structure||STRUCTURES[0])}</p>${a.useIssues.map(t=>`<p>${esc(t)}</p>`).join('')}${a.useNotes.map(t=>`<p class="help">${esc(t)}</p>`).join('')}${a.useIssues.length?'':'<p class="help">No building-use issues found for this category.</p>'}<p class="help">Category checks are rough concept screening, not National Building Code or Fire Code compliance.</p>${a.rows.map(([h,r,f])=>`<p><b>${h}: ${r} risk</b><br>${esc(f)}</p>`).join('')}<p>${a.exits<2?'Add a second independent exterior exit. ':''}${a.unreachable?'Connect '+a.unreachable+' rooms to an exit with usable doors. ':''}${a.narrow?'Widen narrow hallways to at least the 1.2 m screening target. ':''}${a.noWindow?'Add suitable windows where missing. ':''}${a.beds?'Move flood-exposed bedrooms above the flood scenario. ':''}${a.shortFloors.length?'Add a second way down (fire exit stair or outside stair) on '+a.shortFloors.map(floorName).join(', ')+'. ':''}${a.stairIssues.length?'Fix the stair issues listed above.':''}</p><details><summary>Room-to-exit paths</summary>${a.points.map(p=>`<div>${esc(p.name)}: ${p.route?'doors and stairs reach an exterior exit':'no modeled route'}</div>`).join('')}<p>Connectivity ignores furniture blockage, door swing, stair width and travel distance. Stairs and exits are screening checks, not fire-code compliance. Check routes physically.</p></details><p>NOAH lot badges: ${a.site.layers.map(l=>HZ_WORD[l.k]+': '+(l.known?['none mapped','low','medium','high'][l.lot]:'unavailable')).join(' · ')}. Project NOAH and contributors. Earthquake rating is design-only; PHIVOLCS data is not connected.</p><p>This is a screening tool and does not replace an engineer’s assessment. Missing maps never mean no hazard.</p>`;}
$('readinessBtn').onclick=renderReadiness;
async function fetchHazard(){const request=++hazardRequest;const lat=Number($('siteLat').value),lng=Number($('siteLng').value);if(!$('siteLat').value||!$('siteLng').value||!Number.isFinite(lat)||!Number.isFinite(lng)||Math.abs(lat)>90||Math.abs(lng)>180)return toast('Enter valid latitude and longitude');const period=Number($('hazardPeriod').value),surge=Number($('surgeScenario').value);S.location={lat,lng,period,surge};S.hazard=null;$('hazardStatus').textContent='Checking cached layers…';try{const r=await fetch(`hazard.php?lat=${lat}&lng=${lng}&period=${period}&surge=${surge}`),h=await r.json();if(!r.ok)throw Error(h.error||'Hazard lookup failed');if(request!==hazardRequest)return;S.hazard=h;const f=h.results.flood;if(f?.level===0){S.env.flood=0;syncUI();rebuild()}if(f?.level>0){const depth=f.depth_m??({1:.5,2:1.5,3:1.6}[f.level]);S.env.flood=depth;$('hazardStatus').textContent=`Flood scenario set to ${depth} m. `+(f.level===3?'Level 3 exceeds 1.5 m; 1.6 m is a lower-bound visualization, not a predicted depth.':'Class upper bound used unless measured depth is supplied.');syncUI();rebuild()}else $('hazardStatus').textContent=hazardMessage(h);renderReadiness();commit()}catch(e){if(request!==hazardRequest)return;$('hazardStatus').textContent=e.message;renderReadiness();commit()}}
$('fetchHazard').onclick=fetchHazard;
for(const id of ['siteLat','siteLng','hazardPeriod','surgeScenario'])$(id).onchange=()=>{hazardRequest++;S.hazard=null;S.location=null;$('hazardStatus').textContent='Location or scenario changed; check again.';renderReadiness();commit();gmSchedule()};
/* Lot map: OpenStreetMap tiles served and cached by tile.php, draggable lot pin, 100/250/500 m rings. */
const LM={z:13,cx:0,cy:0,pin:null,acc:null,tiles:new Map(),W:0,H:0,drag:null,ready:false};
const LM_DEFAULT=[6.9214,122.079];// Zamboanga City, where the first NOAH data set is loaded
const LM_RINGS=[100,250,500];
const LM_TILEZ=19,LM_MAXZ=21;// OpenStreetMap tiles stop at zoom 19; closer views enlarge them
function lmProj(lat,lng,z){lat=Math.max(-85.05,Math.min(85.05,lat));const s=256*2**z,t=Math.sin(lat*Math.PI/180);return[(lng+180)/360*s,(.5-Math.log((1+t)/(1-t))/(4*Math.PI))*s]}
function lmUnproj(x,y,z){const s=256*2**z,n=Math.PI-2*Math.PI*y/s;return[180/Math.PI*Math.atan(Math.sinh(n)),(((x/s*360)%360)+360)%360-180]}
function lmCenter(lat,lng){[LM.cx,LM.cy]=lmProj(lat,lng,LM.z)}
function lmZoom(dz,px,py){const nz=Math.max(3,Math.min(LM_MAXZ,LM.z+dz));if(nz===LM.z)return;px??=LM.W/2;py??=LM.H/2;const wx=LM.cx-LM.W/2+px,wy=LM.cy-LM.H/2+py,[la,lo]=lmUnproj(wx,wy,LM.z);LM.z=nz;const[nx,ny]=lmProj(la,lo,nz);LM.cx=nx-px+LM.W/2;LM.cy=ny-py+LM.H/2;lmRender()}
function lmMetersPerPx(lat){return 156543.03392*Math.cos(lat*Math.PI/180)/2**LM.z}
function lmRender(){const box=$('lotMap'),W=box.clientWidth,H=box.clientHeight;if(!W||!H)return;LM.W=W;LM.H=H;const x0=LM.cx-W/2,y0=LM.cy-H/2,need=new Set(),layer=$('lmTiles');
 const tz=Math.min(LM.z,LM_TILEZ),ts=256*2**(LM.z-tz),tn=2**tz;
 for(let ty=Math.max(0,Math.floor(y0/ts));ty<=Math.min(tn-1,Math.floor((y0+H)/ts));ty++)for(let tx=Math.floor(x0/ts);tx<=Math.floor((x0+W)/ts);tx++){const wx=((tx%tn)+tn)%tn,key=tz+'/'+tx+'/'+ty;need.add(key);let im=LM.tiles.get(key);if(!im){im=new Image();im.alt='';im.decoding='async';im.onerror=()=>im.classList.add('err');im.src=`tile.php?z=${tz}&x=${wx}&y=${ty}`;LM.tiles.set(key,im);layer.appendChild(im)}im.style.left=Math.round(tx*ts-x0)+'px';im.style.top=Math.round(ty*ts-y0)+'px';im.style.width=im.style.height=(ts+(ts>256?1:0))+'px'}
 for(const[k,im]of LM.tiles)if(!need.has(k)){im.remove();LM.tiles.delete(k)}
 const hc=$('lmHaz');if(hc.width!==W||hc.height!==H){hc.width=W;hc.height=H}const hx=hc.getContext('2d');hx.clearRect(0,0,W,H);
 if(GM&&GM.over&&hazardOverlayKind()&&HZO.key&&HZO.painted===HZO.key){const sc=2**(LM.z-GM_Z);hx.drawImage(GM.over,GM.ox*sc-x0,GM.oy*sc-y0,GM_N*sc,GM_N*sc)}
 const pin=$('lmPin'),svg=$('lmRings');if(!LM.pin){pin.hidden=true;svg.innerHTML='';return}
 const[px,py]=lmProj(LM.pin[0],LM.pin[1],LM.z),sx=px-x0,sy=py-y0,mpp=lmMetersPerPx(LM.pin[0]);pin.hidden=false;pin.style.left=sx+'px';pin.style.top=sy+'px';const lot=lmLotSvg(sx,sy,mpp);pin.classList.toggle('onlot',!!lot);
 svg.innerHTML=lot+(LM.acc?`<circle cx="${sx}" cy="${sy}" r="${LM.acc/mpp}" fill="#4fd1c522" stroke="#2a9d93" stroke-width="1"/>`:'')+LM_RINGS.map(m=>`<circle cx="${sx}" cy="${sy}" r="${m/mpp}" fill="none" stroke="#c2410c" stroke-width="1.3" stroke-dasharray="5 4" opacity=".85"/><text x="${sx+m/mpp+3}" y="${sy-3}" font-size="10" font-family="IBM Plex Mono,monospace" fill="#7c2d12" stroke="#fff" stroke-width="3" paint-order="stroke">${m} m</text>`).join('')}
/* Lot outline and house footprint on the map. Model x runs along the lot width and z along its depth; the lot centre sits at the pin.
   With direction 0 the top edge of the 2D plan faces north; the direction turns the lot clockwise. */
function lotBearing(){const b=Number(S.site.bearing);return Number.isFinite(b)?((Math.round(b)%360)+360)%360:0}
function lmLotSvg(sx,sy,mpp){const sw=S.site.width,sd=S.site.depth;if(!(sw>0&&sd>0)||Math.max(sw,sd)/mpp<3)return '';
 const t=lotBearing()*Math.PI/180,c=Math.cos(t),n=Math.sin(t),pt=(x,z)=>(sx+(x*c-z*n)/mpp).toFixed(1)+','+(sy+(x*n+z*c)/mpp).toFixed(1),box=(x,z,w,d)=>[pt(x-w/2,z-d/2),pt(x+w/2,z-d/2),pt(x+w/2,z+d/2),pt(x-w/2,z+d/2)].join(' ');
 const edge=S.site.boundary?.length>2?S.site.boundary.map(p=>pt(p.x,p.z)).join(' '):box(0,0,sw,sd);
 const rooms=[...S.rooms].sort((a,b)=>lvl(b)-lvl(a)).map(r=>`<polygon points="${box(r.x,r.z,r.w,r.d)}" fill="#3D6652" fill-opacity="${lvl(r)?.35:.8}" stroke="#16281f" stroke-width=".8"/>`).join('');
 return `<polygon points="${edge}" fill="#3b82f6" fill-opacity=".14" stroke="#fff" stroke-width="4" stroke-linejoin="round"/><polygon points="${edge}" fill="none" stroke="#1d4ed8" stroke-width="2" stroke-linejoin="round"/>${rooms}<line x1="${pt(0,-sd/2).split(',')[0]}" y1="${pt(0,-sd/2).split(',')[1]}" x2="${pt(0,-sd/2-Math.min(4,sd/5)).split(',')[0]}" y2="${pt(0,-sd/2-Math.min(4,sd/5)).split(',')[1]}" stroke="#1d4ed8" stroke-width="2"/>`}
function lmFitLot(){if(!LM.pin)return lmStatus('Place the pin on your lot first.',true);const size=Math.max(S.site.width,S.site.depth,5),want=156543.03392*Math.cos(LM.pin[0]*Math.PI/180)*.55*Math.min(LM.W,LM.H)/size;LM.z=Math.max(3,Math.min(LM_MAXZ,Math.floor(Math.log2(want))));lmCenter(LM.pin[0],LM.pin[1]);lmRender()}
function lmSyncBearing(){const b=lotBearing();$('lotBearing').value=b;$('lotBearingOut').textContent=b+'°'+(b%90?'':' · plan top faces '+['north','east','south','west'][b/90])}
function lmSetBig(on){const box=$('lotMap');if(on===box.classList.contains('big'))return;if(on){LM.home=document.createComment('lot map');box.replaceWith(LM.home);document.body.appendChild(box)}else{LM.home.replaceWith(box);LM.home=null}box.classList.toggle('big',on);$('lmBig').textContent=on?'×':'⤢';$('lmBig').title=on?'Close larger map':'Larger map';$('lmBig').setAttribute('aria-label',$('lmBig').title);lmRender();if(on)box.focus()}
function lmStatus(t,warn=false){const e=$('locStatus');e.textContent=t;e.classList.toggle('warn',warn)}
function lmLink(){gmSchedule();const a=$('openInMap');if(!LM.pin){a.hidden=true;return}const[la,lo]=LM.pin.map(v=>v.toFixed(6));a.href=`https://www.openstreetmap.org/?mlat=${la}&mlon=${lo}#map=18/${la}/${lo}`;a.hidden=false}
function lmSetPin(lat,lng,{acc=null,center=false,fromInputs=false}={}){lat=+lat.toFixed(6);lng=+lng.toFixed(6);LM.pin=[lat,lng];LM.forS=S;LM.acc=acc;if(center)lmCenter(lat,lng);lmLink();if(!fromInputs){$('siteLat').value=lat.toFixed(6);$('siteLng').value=lng.toFixed(6);$('siteLat').dispatchEvent(new Event('change'))}lmRender()}
function lmFromInputs(center=true){const la=Number($('siteLat').value),lo=Number($('siteLng').value);if($('siteLat').value!==''&&$('siteLng').value!==''&&Number.isFinite(la)&&Number.isFinite(lo)&&Math.abs(la)<=85&&Math.abs(lo)<=180){if(!LM.pin||LM.pin[0]!==la||LM.pin[1]!==lo)lmSetPin(la,lo,{center,fromInputs:true})}else{LM.pin=null;LM.acc=null;lmLink();lmRender()}}
function lmInit(){const box=$('lotMap');const la=Number($('siteLat').value),lo=Number($('siteLng').value);if($('siteLat').value!==''&&$('siteLng').value!==''&&Number.isFinite(la)&&Number.isFinite(lo)){LM.z=17;lmCenter(la,lo);lmFromInputs(false)}else lmCenter(...LM_DEFAULT);
 new ResizeObserver(()=>lmRender()).observe(box);
 const local=e=>{const r=box.getBoundingClientRect();return[e.clientX-r.left,e.clientY-r.top]};
 box.addEventListener('pointerdown',e=>{if(e.button!==0||e.target.closest('.lm-zoom,.lm-attr'))return;const[x,y]=local(e);LM.drag={pin:e.target===$('lmPin'),sx:x,sy:y,cx:LM.cx,cy:LM.cy,moved:false};try{box.setPointerCapture(e.pointerId)}catch(_){}box.classList.add('dragging')});
 box.addEventListener('pointermove',e=>{const d=LM.drag;if(!d)return;const[x,y]=local(e);if(Math.hypot(x-d.sx,y-d.sy)>3)d.moved=true;if(!d.moved)return;if(d.pin){const[la,lo]=lmUnproj(LM.cx-LM.W/2+x,LM.cy-LM.H/2+y,LM.z);LM.pin=[la,lo];LM.acc=null;lmRender()}else{LM.cx=d.cx-(x-d.sx);LM.cy=d.cy-(y-d.sy);lmRender()}});
 const end=e=>{const d=LM.drag;if(!d)return;LM.drag=null;box.classList.remove('dragging');const[x,y]=local(e);if(d.pin&&d.moved){lmSetPin(...LM.pin);lmStatus('Pin moved. Click Check location to update the hazard results.')}else if(!d.moved&&!d.pin){const[la,lo]=lmUnproj(LM.cx-LM.W/2+x,LM.cy-LM.H/2+y,LM.z);lmSetPin(la,lo);lmStatus('Pin placed. Drag it to adjust, then click Check location.')}};
 box.addEventListener('pointerup',end);box.addEventListener('pointercancel',()=>{LM.drag=null;box.classList.remove('dragging');lmRender()});
 box.addEventListener('wheel',e=>{e.preventDefault();const[x,y]=local(e);lmZoom(e.deltaY<0?1:-1,x,y)},{passive:false});
 box.addEventListener('keydown',e=>{const k=e.key,step=60;if(k==='+'||k==='=')lmZoom(1);else if(k==='-'||k==='_')lmZoom(-1);else if(k.startsWith('Arrow')){LM.cx+=k==='ArrowLeft'?-step:k==='ArrowRight'?step:0;LM.cy+=k==='ArrowUp'?-step:k==='ArrowDown'?step:0;lmRender()}else return;e.preventDefault()});
 $('lmIn').onclick=()=>lmZoom(1);$('lmOut').onclick=()=>lmZoom(-1);$('lmBig').onclick=()=>lmSetBig(!box.classList.contains('big'));$('lmFit').onclick=lmFitLot;
 $('lotBearing').addEventListener('input',e=>{S.site.bearing=Number(e.target.value);lmSyncBearing();lmRender();gmSync()});
 $('mapGround').addEventListener('change',e=>{S.site.mapGround=e.target.checked;gmSync();commit()});
 $('hazardOverlay').addEventListener('change',e=>{S.site.hazardOverlay=e.target.value;gmSync();commit()});$('lotBearing').addEventListener('change',()=>commit());
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&box.classList.contains('big'))lmSetBig(false)});lmSyncBearing();
 for(const id of['siteLat','siteLng'])$(id).addEventListener('input',()=>lmFromInputs(true));
 LM.ready=true;lmRender()}
/* Address search (geocode.php → OpenStreetMap Nominatim). Runs only when the user presses Search, as Nominatim asks. */
let lmSearching=false;
$('lmSearch').onsubmit=async e=>{e.preventDefault();const q=$('lmQuery').value.trim(),box=$('lmResultsBox'),list=$('lmResults');
 if(q.length<3){lmStatus('Type at least 3 characters, for example a street, barangay or landmark.',true);return}
 if(lmSearching)return;lmSearching=true;$('lmSearchBtn').disabled=true;lmStatus('Searching…');$('locStatus').prepend(spinEl());
 try{const c=LM.pin||lmUnproj(LM.cx,LM.cy,LM.z),r=await fetch('geocode.php?q='+encodeURIComponent(q)+'&near='+c[0].toFixed(4)+','+c[1].toFixed(4)),d=await r.json().catch(()=>({}));
  if(!r.ok)throw Error(d.error||'Address search failed.');
  list.replaceChildren();
  if(!d.results.length){box.hidden=true;lmStatus('No places found. Try fewer words, add the city (for example “Tetuan, Zamboanga City”), or click the map.',true);return}
  for(const p of d.results){const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.textContent=p.name;b.onclick=()=>lmPickPlace(p);li.append(b);list.append(li)}
  box.hidden=false;lmStatus(d.results.length===1?'1 place found. Choose it to move the pin.':d.results.length+' places found. Choose one to move the pin.');list.querySelector('button').focus()}
 catch(err){box.hidden=true;lmStatus(err.message||'Address search failed.',true)}
 finally{lmSearching=false;$('lmSearchBtn').disabled=false}};
function lmPickPlace(p){
 // Zoom so the whole place fits (a barangay or a street), but at least close enough to see lots.
 let z=18;if(p.bbox){const[s,n,w,e]=p.bbox,mpp=156543.03392*Math.cos(p.lat*Math.PI/180),span=Math.max((n-s)*111320,(e-w)*111320*Math.cos(p.lat*Math.PI/180),1),W=$('lotMap').clientWidth||300;z=Math.max(13,Math.min(18,Math.floor(Math.log2(W*mpp/span))))}
 LM.z=z;lmSetPin(p.lat,p.lng,{center:true});$('lmResultsBox').hidden=true;
 lmStatus('Pin placed at “'+p.name.split(',').slice(0,3).join(',')+'”. An address search finds the street or area, not your exact lot: drag the pin onto the middle of your lot, then click Check location.',true);$('lotMap').focus()}
$('useLocation').onclick=()=>{if(!navigator.geolocation)return lmStatus('This browser cannot share its location. Click the map to place the pin.',true);if(!window.isSecureContext)return lmStatus('Location only works on a secure (HTTPS) page. Click the map to place the pin instead.',true);
 lmStatus('Asking for your location…');$('useLocation').disabled=true;
 navigator.geolocation.getCurrentPosition(p=>{$('useLocation').disabled=false;const{latitude:la,longitude:lo,accuracy:a}=p.coords;LM.z=Math.max(LM.z,a>200?15:17);lmSetPin(la,lo,{acc:a,center:true});const m=Math.round(a);lmStatus(a>50?`Located within about ±${m} m (the shaded circle). That is less precise than a lot, so drag the pin onto your lot, then click Check location.`:`Located within about ±${m} m. Drag the pin if it is not on your lot, then click Check location.`,a>50)},
  e=>{$('useLocation').disabled=false;lmStatus(e.code===1?'Location permission was denied. Click the map to place the pin instead.':e.code===3?'Finding your location took too long. Try again, or click the map.':'Your location is not available right now. Click the map to place the pin.',true)},
  {enableHighAccuracy:true,timeout:15000,maximumAge:0})};
/* Hazard results for the lot point and the 100 / 250 / 500 m circles (hazard.php). */
const HZ_NAMES=['No mapped hazard','Low','Medium','High'],HZ_SHORT=['None','Low','Med','High'];
function hazardLayers(h){return[['flood','Flood · '+(h.period||100)+'-yr'],['landslide','Landslide'],['surge','Storm surge · '+(h.surge_scenario||4)]]}
function hazardMessage(h){const v=Object.values(h.results||{});if(h.setup)return h.setup;if(v.length&&v.every(r=>r.status==='outside_area'))return 'This location is outside the hazard data installed on this server. To cover it, download that province from the official Project NOAH site (noah.up.edu.ph, Downloads) and add it with tools/noah_to_cells.py.';const missing=hazardLayers(h).filter(([k])=>h.results[k]?.status==='unavailable').map(([,n])=>n);return 'Check complete. The table shows the highest NOAH level at the lot and nearby.'+(missing.length?' Not installed on this server: '+missing.join(', ')+'.':'')}
function renderHazardRings(){const box=$('hazardRings'),h=S.hazard;if(!h?.results||!Object.values(h.results).some(r=>Array.isArray(r.rings))){box.innerHTML='';return}
 const cell=(l,title)=>`<td class="l${l||0}" title="${esc(title)}"><b>${HZ_SHORT[l||0]}</b></td>`,radii=h.radii_m||[100,250,500];
 const rows=hazardLayers(h).map(([k,name])=>{const r=h.results[k];if(!Array.isArray(r?.rings))return `<tr><th>${esc(name)}</th><td colspan="${radii.length+1}" class="l0">${r?.status==='outside_area'?'outside data area':'not installed'}</td></tr>`;return `<tr><th>${esc(name)}</th>${cell(r.level,HZ_NAMES[r.level||0]+' at the lot pin')}${r.rings.map(g=>cell(g.max_level,`Within ${g.radius_m} m: ${100-g.share.none}% of the area is in a mapped hazard area (${g.share.low}% low, ${g.share.medium}% medium, ${g.share.high}% high)`)).join('')}</tr>`}).join('');
 const notes=hazardLayers(h).map(([k,name])=>{const g=h.results[k]?.rings?.at(-1);return g&&g.max_level?`${esc(name)}: ${100-g.share.none}% of the area within ${g.radius_m} m is in a mapped hazard area (${g.share.low}% low, ${g.share.medium}% medium, ${g.share.high}% high).`:''}).filter(Boolean);
 box.innerHTML=`<table class="hz"><thead><tr><th scope="col">Highest level</th><th scope="col">Lot</th>${radii.map(r=>`<th scope="col">${r} m</th>`).join('')}</tr></thead><tbody>${rows}</tbody></table>${notes.map(t=>`<p class="help">${t}</p>`).join('')}<p class="help">None means NOAH maps no hazard there. It is not a guarantee of low risk. Earthquake data (PHIVOLCS) is not installed yet.</p>`}
function hazardReportText(){const h=S.hazard;if(!h?.results||!Object.values(h.results).some(r=>Array.isArray(r.rings)))return '';return '<p><b>Lot and surroundings (Project NOAH)</b><br>'+hazardLayers(h).map(([k,name])=>{const r=h.results[k];if(!Array.isArray(r?.rings))return esc(name)+': '+(r?.status==='outside_area'?'outside the installed data area':'data not installed');return esc(name)+': lot '+HZ_NAMES[r.level||0].toLowerCase()+' · '+r.rings.map(g=>'within '+g.radius_m+' m '+(g.max_level?'up to '+HZ_NAMES[g.max_level].toLowerCase()+' ('+(100-g.share.none)+'% of area)':'none mapped')).join(' · ')}).join('<br>')+'</p><p class="help">Highest NOAH hazard level found at the lot pin and inside each circle, sampled every 20 m. No mapped hazard is not a guarantee of low risk. Concept screening only.</p>'}
{const sync0=syncUI;syncUI=function(){sync0();if(LM.ready){if(LM.pin&&LM.forS===S&&!S.location&&$('siteLat').value===''){$('siteLat').value=LM.pin[0].toFixed(6);$('siteLng').value=LM.pin[1].toFixed(6)}lmFromInputs(true);lmSyncBearing();lmRender();$('mapGround').checked=S.site.mapGround!==false;$('hazardOverlay').value=hazardOverlayKind()||'off';gmSync()}renderHazardRings()}}
{const ready0=renderReadiness;renderReadiness=function(){ready0();$('readinessReport').insertAdjacentHTML('beforeend',hazardReportText());renderHazardRings();if(LM.ready&&!LM.drag)lmRender()}}
/* Street map as the ground: one north-up picture of the area around the pin (OpenStreetMap tiles through tile.php),
   drawn under the 2D plan and laid around the lot in the 3D model, both turned by the lot direction. */
var GM=null;
const GM_Z=18,GM_N=1536;// zoom 18, 1536 px: about 900 m across at this latitude (49 tiles, cached by tile.php)
function gmInit(){const mk=()=>{const c=document.createElement('canvas');c.width=c.height=GM_N;return c};const c=mk(),ov=mk(),out=mk();GM={canvas:c,ctx:c.getContext('2d'),over:ov,overCtx:ov.getContext('2d'),out,outCtx:out.getContext('2d'),ox:0,oy:0,key:'',mpp:1,ok:false,tex:null,mesh:null,timer:0,dirty:false};
 const n=document.createElement('div');n.id='northArrow';n.title='North';n.hidden=true;n.innerHTML='<svg viewBox="0 0 46 46" aria-hidden="true"><g id="northNeedle"><path d="M23 6 30 26 23 22 16 26Z" fill="#b91c1c"/><path d="M23 40 16 26 23 30 30 26Z" fill="#94a3b8"/><text x="23" y="19.5" text-anchor="middle" font-size="8" font-weight="700" font-family="Inter,sans-serif" fill="#fff">N</text></g></svg>';wrap.appendChild(n);
 const a=document.createElement('div');a.id='gmAttr';a.hidden=true;a.innerHTML='© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors<span id="gmTerrainCredit" hidden> · terrain © DLR e.V. and Airbus Defence and Space, provided under COPERNICUS by the European Union and ESA</span>';wrap.appendChild(a);
 setInterval(gmCompass,150)}
/* Ground around the lot as a grid in lot coordinates (x along the width, z along the depth), with picture
   coordinates for each point. Points that fall inside the lot are moved to its edge, so the lot's own terrain
   shows through. With elevation data (a north-up grid of heights around the pin) each point is raised or
   lowered by its height relative to the pin; the relief fades in over the first 60 m so it meets the lot edge. */
const GM_GRID=64,GM_FADE=60;
function gmTerrain(bearing,sw,sd,side,elev){const t=bearing*Math.PI/180,c=Math.cos(t),n=Math.sin(t),H=side/2/Math.SQRT2,hx=Math.min(sw/2,H*.9),hz=Math.min(sd/2,H*.9),N=GM_GRID,V=N+1;
 const pos=new Float32Array(V*V*3),uv=new Float32Array(V*V*2),nor=new Float32Array(V*V*3),inside=new Uint8Array(V*V),idx=[];
 const half=elev?(elev.n-1)/2:0,rel=(e,sth)=>{let gj=e/elev.step+half,gi=-sth/elev.step+half;gj=Math.max(0,Math.min(elev.n-1.001,gj));gi=Math.max(0,Math.min(elev.n-1.001,gi));const j0=Math.floor(gj),i0=Math.floor(gi),tx=gj-j0,ty=gi-i0,h=elev.h,a=h[i0*elev.n+j0],b=h[i0*elev.n+j0+1],d=h[(i0+1)*elev.n+j0],f=h[(i0+1)*elev.n+j0+1];return(a*(1-tx)+b*tx)*(1-ty)+(d*(1-tx)+f*tx)*ty-elev.point};
 for(let r=0;r<V;r++)for(let q=0;q<V;q++){let x=-H+2*H*q/N,z=-H+2*H*r/N;const k=r*V+q;
  if(Math.abs(x)<hx&&Math.abs(z)<hz){inside[k]=1;const dx=hx-Math.abs(x),dz=hz-Math.abs(z);if(dx<dz)x=x<0?-hx:hx;else z=z<0?-hz:hz}
  const e=x*c-z*n,sth=x*n+z*c;let y=0;
  if(elev){const out=Math.hypot(Math.max(0,Math.abs(x)-hx),Math.max(0,Math.abs(z)-hz)),f=Math.min(1,out/GM_FADE);y=rel(e,sth)*f*f*(3-2*f)}
  pos[k*3]=x;pos[k*3+1]=y;pos[k*3+2]=z;nor[k*3+1]=1;uv[k*2]=.5+e/side;uv[k*2+1]=.5-sth/side}
 for(let r=0;r<N;r++)for(let q=0;q<N;q++){const a=r*V+q,b=a+1,d=a+V,f=d+1;if(inside[a]&&inside[b]&&inside[d]&&inside[f])continue;idx.push(a,d,b,b,d,f)}
 return{pos,uv,nor,idx,relief:!!elev}}
function gmEdgeY(){const sw=S.site.width/2,sd=S.site.depth/2;let y=Infinity;for(let i=0;i<=40;i++){const u=-1+i/20;y=Math.min(y,baseH(u*sw,-sd),baseH(u*sw,sd),baseH(-sw,u*sd),baseH(sw,u*sd))}return y-.03}
function gmLoad(){const[la,lo]=LM.pin,key=la.toFixed(5)+','+lo.toFixed(5);if(key===GM.key)return;GM.key=key;GM.mpp=156543.03392*Math.cos(la*Math.PI/180)/2**GM_Z;
 const x=GM.ctx;x.fillStyle='#dfe3dc';x.fillRect(0,0,GM_N,GM_N);const[cx,cy]=lmProj(la,lo,GM_Z),x0=cx-GM_N/2,y0=cy-GM_N/2,n=2**GM_Z;GM.ox=x0;GM.oy=y0;
 for(let ty=Math.max(0,Math.floor(y0/256));ty<=Math.min(n-1,Math.floor((y0+GM_N)/256));ty++)for(let tx=Math.floor(x0/256);tx<=Math.floor((x0+GM_N)/256);tx++){const im=new Image();im.onload=()=>{if(GM.key!==key)return;x.drawImage(im,Math.round(tx*256-x0),Math.round(ty*256-y0));gmChanged()};im.src=`tile.php?z=${GM_Z}&x=${((tx%n)+n)%n}&y=${ty}`}}
function gmChanged(){if(GM.dirty)return;GM.dirty=true;requestAnimationFrame(()=>{GM.dirty=false;GM.outCtx.drawImage(GM.canvas,0,0);GM.outCtx.drawImage(GM.over,0,0);if(GM.tex)GM.tex.needsUpdate=true;draw2D();if(LM.ready&&!LM.drag)lmRender()})}
function gmSchedule(){if(!GM)return;clearTimeout(GM.timer);GM.timer=setTimeout(gmSync,700)}
function gmSync(){if(!GM)return;const on=S.site.mapGround!==false&&!!LM.pin;GM.ok=on;$('gmAttr').hidden=!on;
 if(LM.pin&&(on||hazardOverlayKind()))gmLoad();
 gmElevLoad();
 if(on){try{gmMesh3D()}catch(e){console.warn('Map ground (3D):',e)}}else if(GM.mesh)GM.mesh.visible=false;
 gmCompass();gmOverlayLoad();draw2D()}
/* Real heights around the pin (elevation.php, Copernicus DEM): shapes the 3D ground and reports the height at the pin. */
function gmElevNote(){const el=$('gmElevNote'),v=GM.elev;if(!LM.pin||!v||v.key!==GM.key){el.textContent='';return}
 el.textContent=v.status==='ok'?'Ground at the pin: about '+v.point.toFixed(1)+' m above sea level. In the 3D model the land around the lot follows real heights (Copernicus DEM, 30 m data), so it shows hills and valleys nearby but not small slopes inside the lot.':v.status==='unavailable'?'Real terrain data is not installed on this server, so the land around the lot is shown flat.':v.status==='outside_area'?'There is no terrain data for this location, so the land around the lot is shown flat.':'Terrain heights could not be loaded, so the land around the lot is shown flat.'}
async function gmElevLoad(){if(!LM.pin||!GM.key){gmElevNote();return}const key=GM.key;if(GM.elev&&GM.elev.key===key){gmElevNote();return}
 const req=GM.elevReq=(GM.elevReq||0)+1;let v={key,status:'error'};
 try{const res=await fetch('elevation.php?lat='+LM.pin[0]+'&lng='+LM.pin[1]),d=await res.json().catch(()=>({}));
  if(res.ok)v=d.status==='ok'&&Array.isArray(d.heights)&&d.heights.length===d.n*d.n?{key,status:'ok',n:d.n,step:d.step_m,h:d.heights,point:d.point_m,credit:d.attribution||''}:{key,status:d.status==='unavailable'||d.status==='outside_area'?d.status:'error'}}catch(e){}
 if(req!==GM.elevReq||GM.key!==key)return;GM.elev=v;gmElevNote();
 $('gmAttr').title=v.status==='ok'?'Terrain: '+v.credit:'';$('gmTerrainCredit').hidden=v.status!=='ok';
 if(GM.ok)try{gmMesh3D()}catch(e){console.warn('Map ground (3D):',e)}}
/* Hazard colours on the ground map: the NOAH records within 600 m (hazard.php?cells=1), painted level by level. */
const HZO={key:'',painted:'',data:null,req:0};
function hzNoteText(label){const d=HZO.data;if(!d)return '';return d.status==='unavailable'?label+': data is not installed on this server.':d.status==='outside_area'?'The pin is outside the installed hazard data.':!d.features.length?label+': NOAH maps nothing within 600 m of the pin. That is not a guarantee of low risk.':label+' painted on the map. Unpainted land is not a guarantee of low risk.'+(GM.ok?'':' Turn on the street map above to colour the 2D plan and 3D model too.')}
function hazardOverlayKind(){const v=S.site.hazardOverlay;return v==='flood'||v==='landslide'||v==='surge'?v:null}
function gmOverlayPaint(){const x=GM.overCtx;x.clearRect(0,0,GM_N,GM_N);const d=HZO.data,k=hazardOverlayKind();
 if(k&&d&&d.features&&d.features.length&&HZO.key){const colors={1:'#eab308',2:'#f97316',3:'#dc2626'},tmp=GM.tmp||(GM.tmp=document.createElement('canvas'));if(tmp.width!==GM_N)tmp.width=tmp.height=GM_N;const t=tmp.getContext('2d');
  for(const lv of[1,2,3]){t.clearRect(0,0,GM_N,GM_N);t.fillStyle=colors[lv];let any=false;
   for(const f of d.features){if(f.l!==lv)continue;any=true;t.beginPath();
    for(const r of f.r){const c=r[4];for(let i=0;i<c.length;i+=2){const[wx,wy]=lmProj(c[i+1],c[i],GM_Z);i?t.lineTo(wx-GM.ox,wy-GM.oy):t.moveTo(wx-GM.ox,wy-GM.oy)}t.closePath()}
    t.fill('evenodd')}
   if(any){x.globalAlpha=.38;x.drawImage(tmp,0,0);x.globalAlpha=1}}}
 HZO.painted=HZO.key;gmChanged()}
async function gmOverlayLoad(){const k=hazardOverlayKind(),note=$('hzOverlayNote');$('hzLegend').hidden=!(k&&LM.pin);
 if(!k||!LM.pin){note.textContent=!k?'':'Place the pin to see hazard colours.';HZO.key='';gmOverlayPaint();return}
 const label=k==='flood'?'Flood · '+$('hazardPeriod').value+'-yr':k==='surge'?'Storm surge · '+$('surgeScenario').value:'Landslide';
 const key=GM.key+'|'+k+'|'+$('hazardPeriod').value+'|'+$('surgeScenario').value;
 if(HZO.key===key){if(HZO.painted!==key)gmOverlayPaint();note.textContent=hzNoteText(label);return}
 const req=++HZO.req;note.textContent='Loading '+label+' areas\u2026';note.prepend(spinEl());
 try{const res=await fetch('hazard.php?cells=1&layer='+k+'&lat='+LM.pin[0]+'&lng='+LM.pin[1]+'&period='+$('hazardPeriod').value+'&surge='+$('surgeScenario').value);const d=await res.json().catch(()=>({}));
  if(req!==HZO.req)return;if(!res.ok)throw Error(d.error||'lookup failed');
  HZO.key=key;HZO.data=d;
  note.textContent=hzNoteText(label);
  gmOverlayPaint()}
 catch(e){if(req===HZO.req){HZO.key='';note.textContent='Could not load hazard areas: '+e.message}}}
function gmMesh3D(){if(!scene||!renderer)return;const a=gmTerrain(lotBearing(),S.site.width,S.site.depth,GM_N*GM.mpp,GM.elev&&GM.elev.key===GM.key&&GM.elev.h?GM.elev:null),g=new THREE.BufferGeometry();
 g.setAttribute('position',new THREE.BufferAttribute(a.pos,3));g.setAttribute('normal',new THREE.BufferAttribute(a.nor,3));g.setAttribute('uv',new THREE.BufferAttribute(a.uv,2));g.setIndex(a.idx);if(a.relief)g.computeVertexNormals();
 if(!GM.mesh){GM.tex=new THREE.CanvasTexture(GM.out);GM.tex.colorSpace=THREE.SRGBColorSpace;GM.tex.anisotropy=8;GM.mesh=new THREE.Mesh(g,new THREE.MeshStandardMaterial({map:GM.tex,roughness:1,metalness:0,side:THREE.DoubleSide,fog:false}));GM.mesh.receiveShadow=true;scene.add(GM.mesh)}
 else{GM.mesh.geometry.dispose();GM.mesh.geometry=g}
 GM.tex.needsUpdate=true;GM.mesh.position.y=gmEdgeY();GM.mesh.visible=true}
function drawGroundMap2D(ctx){if(!GM||!GM.ok)return;const side=GM_N*GM.mpp*pv.s;ctx.save();ctx.translate(pv.ox,pv.oy);ctx.rotate(-lotBearing()*Math.PI/180);ctx.drawImage(GM.out,-side/2,-side/2,side,side);ctx.restore()}
/* North arrow: in the 2D plan north is the top of the plan turned back by the lot direction; in 3D it follows the camera. */
function gmCompass(){const el=document.getElementById('northNeedle');if(!el)return;$('northArrow').hidden=!LM.pin||view==='2d';if(!LM.pin)return;const t=lotBearing()*Math.PI/180;let deg=-lotBearing();
 if(view!=='2d'&&camera){const e=camera.matrixWorld.elements,nx=-Math.sin(t),nz=-Math.cos(t);let fx=-e[8],fz=-e[10];if(Math.hypot(fx,fz)<.15){fx=e[4];fz=e[6]}const a=Math.atan2(nx*e[0]+nz*e[2],nx*fx+nz*fz)*180/Math.PI;if(Number.isFinite(a)&&Math.hypot(fx,fz)>1e-6)deg=a}
 el.setAttribute('transform',`rotate(${deg.toFixed(1)} 23 23)`)}
{const rebuild0=rebuild;rebuild=function(){rebuild0();if(GM&&LM.ready)gmSync()}}
gmInit();
lmInit();gmSync();
// Settings and layout changes refresh the report, without rebuilding the scene.
document.addEventListener('change',()=>renderReadiness());

initBpUI();

/* Readiness report: one printable page with the project summary, pictures of the 3D model, the lot map and
   every floor plan, the readiness score and the full findings. Opens as a preview over the studio; Print or
   "Save as PDF" in the browser's print dialog produces the file. Uses the studio's own state and functions. */
{
const PIC_Q=.9;// JPEG quality for pictures in the report

function rpPicture(canvas,maxW,mark=true){
 // Copies a canvas to a JPEG no wider than maxW, on a white background.
 const k=Math.min(1,maxW/canvas.width),c=document.createElement('canvas');c.width=Math.round(canvas.width*k);c.height=Math.round(canvas.height*k);
 const x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(canvas,0,0,c.width,c.height);if(mark)watermark(c);return c.toDataURL('image/jpeg',PIC_Q)}
function rpBlank(canvas){
 // True when a canvas is one flat colour (for example a 3D view the browser could not read back).
 try{const c=document.createElement('canvas');c.width=c.height=48;const x=c.getContext('2d');x.drawImage(canvas,0,0,48,48);const d=x.getImageData(0,0,48,48).data;
  for(let i=4;i<d.length;i+=4)if(Math.abs(d[i]-d[0])+Math.abs(d[i+1]-d[1])+Math.abs(d[i+2]-d[2])+Math.abs(d[i+3]-d[3])>6)return false;return true}catch(e){return true}}

function rp3D(){
 if(!scene||!renderer||!camera)return null;
 try{renderer.render(scene,camera);return rpBlank(cv3)?null:rpPicture(cv3,1400)}catch(e){console.warn('Report 3D picture:',e);return null}}

function rpPlans(){
 // Draws each floor zoomed to the building (same scale on every floor), without the selection, then puts everything back.
 const keep={view,floor:curFloor,sel,pv:{...pv}},out=[];
 try{view='2d';sel=null;fit2D();
  if(S.rooms.length){const M=2,x0=Math.min(...S.rooms.map(r=>r.x-r.w/2))-M,x1=Math.max(...S.rooms.map(r=>r.x+r.w/2))+M,z0=Math.min(...S.rooms.map(r=>r.z-r.d/2))-M,z1=Math.max(...S.rooms.map(r=>r.z+r.d/2))+M,W=wrap.clientWidth,H=wrap.clientHeight;
   pv.s=Math.max(pv.s,Math.min((W-60)/(x1-x0),(H-60)/(z1-z0)));pv.ox=W/2-(x0+x1)/2*pv.s;pv.oy=H/2-(z0+z1)/2*pv.s}
  for(let F=0;F<S.floors.length;F++){curFloor=F;draw2D();out.push({name:floorName(F),src:rpPicture(plan,1400),rooms:S.rooms.filter(r=>lvl(r)===F)})}}
 catch(e){console.warn('Report floor plans:',e)}
 finally{view=keep.view;curFloor=keep.floor;sel=keep.sel;Object.assign(pv,keep.pv);if(view==='2d')draw2D()}
 return out}

function rpMap(){
 // The street map around the pin (already loaded for the map ground), with the 100 m and 250 m circles.
 if(typeof GM==='undefined'||!GM||!GM.key||!LM.pin)return null;
 const[la,lo]=LM.pin;if(GM.key!==la.toFixed(5)+','+lo.toFixed(5))return null;
 // Skip the map when no street tiles have loaded (offline or tile server down): the centre would still be blank.
 {const d=GM.ctx.getImageData(GM_N/2-128,GM_N/2-128,256,256).data;let seen=false;for(let i=0;i<d.length;i+=64)if(d[i]!==0xdf||d[i+1]!==0xe3||d[i+2]!==0xdc){seen=true;break}if(!seen)return null}
 try{const side=Math.min(GM_N,Math.round(2*300/GM.mpp)),c=document.createElement('canvas');c.width=c.height=side;const x=c.getContext('2d'),h=side/2;
  x.drawImage(GM.out,(GM_N-side)/2,(GM_N-side)/2,side,side,0,0,side,side);
  x.lineWidth=Math.max(2,side/300);x.setLineDash([side/60,side/90]);x.font='600 '+Math.round(side/38)+'px Inter,system-ui,sans-serif';x.textAlign='center';
  for(const m of [100,250]){const r=m/GM.mpp;if(r>h)continue;x.strokeStyle='rgba(17,24,39,.85)';x.beginPath();x.arc(h,h,r,0,7);x.stroke();x.fillStyle='rgba(17,24,39,.9)';x.fillText(m+' m',h,h-r-side/120)}
  x.setLineDash([]);x.fillStyle='#b91c1c';x.strokeStyle='#fff';x.lineWidth=side/250;x.beginPath();x.arc(h,h,side/90,0,7);x.fill();x.stroke();
  return{src:rpPicture(c,900,false),metres:Math.round(side*GM.mpp)}}
 catch(e){console.warn('Report map:',e);return null}}

function rpRow(k,v){return `<tr><th scope="row">${esc(k)}</th><td>${v}</td></tr>`}

function rpBuild(){
 // Run the same assessment the Readiness Report button shows, so the page and the panel agree.
 renderReadiness();
 const a=assessReadiness(),findings=document.createElement('div');findings.innerHTML=$('readinessReport').innerHTML;
 findings.querySelectorAll('details').forEach(d=>d.open=true);
 const rings=$('hazardRings').innerHTML,pic3=rp3D(),plans=rpPlans(),map=rpMap();
 const area=S.rooms.reduce((s,r)=>s+r.w*r.d,0),foot=S.rooms.filter(r=>lvl(r)===0).reduce((s,r)=>s+r.w*r.d,0);
 const use=S.site.kind==='House'?'House · '+(S.site.style||'Bungalow'):S.site.kind==='Commercial'?'Commercial · '+(S.site.category||'Office'):'Mixed use';
 const loc=S.location||(LM.pin?{lat:LM.pin[0],lng:LM.pin[1]}:null);
 const when=new Date().toLocaleString(undefined,{year:'numeric',month:'long',day:'numeric',hour:'2-digit',minute:'2-digit'});
 const scoreNote=a.site.risk===null?'Site hazards are not in this score: the lot location was not checked against Project NOAH.':`Design score ${a.designScore} × site factor ${a.siteFactor.toFixed(2)} = ${a.score}.`;
 const fig=(src,cap,cls='')=>`<figure class="${cls}"><img src="${src}" alt="${esc(cap)}"><figcaption>${esc(cap)}</figcaption></figure>`;
 return `<header class="rp-head"><div><p class="rp-kicker">Archispace · Design readiness report</p><h1>${esc(S.name||'Untitled project')}</h1><p class="rp-muted">Generated ${esc(when)}</p></div>
 <div class="rp-score"><b>${a.score}</b><span>/100</span><small>${a.hazardKnown}/3 NOAH layers checked</small></div></header>
 <p class="rp-note">Concept screening only. This report does not replace an engineer’s assessment, a building permit review, or National Building Code and Fire Code compliance checks.</p>
 <section><h2>Project summary</h2><table class="rp-facts"><tbody>
 ${rpRow('Building use',esc(use))}${rpRow('Structure',esc(S.site.structure||STRUCTURES[0]))}
 ${rpRow('Storeys',S.floors.length)}${rpRow('Rooms',S.rooms.length)}
 ${rpRow('Total floor area',area.toFixed(1)+' m²')}${rpRow('Ground floor footprint',foot.toFixed(1)+' m² ('+(foot/(S.site.width*S.site.depth)*100).toFixed(1)+'% of the lot)')}
 ${rpRow('Lot size',S.site.width+' × '+S.site.depth+' m')}${rpRow('Wall height · roof',S.site.wall+' m · '+esc(S.site.roof))}
 ${rpRow('Lot location',loc?loc.lat.toFixed(6)+', '+loc.lng.toFixed(6):'Not set')}
 ${rpRow('Hazard scenario',S.location?'Flood '+S.location.period+'-year return period · storm surge scenario '+S.location.surge:'Not checked')}
 </tbody></table></section>
 <section><h2>Readiness score</h2><p><b>${a.score}/100.</b> ${esc(scoreNote)}</p>
 <table class="rp-areas"><thead><tr><th scope="col">Terrain</th><th scope="col">Structure</th><th scope="col">Floor plan</th><th scope="col">Site hazards</th></tr></thead>
 <tbody><tr><td>${100-a.terrainRisk}</td><td>${100-a.structureRisk}</td><td>${100-a.planRisk}</td><td>${a.site.risk===null?'not checked':100-a.site.risk}</td></tr></tbody></table>
 <p class="rp-muted">Higher scores mean fewer flagged features. Heuristic score, not a probability or a safety certification.</p></section>
 ${pic3||map?`<section class="rp-pics"><h2>Model and location</h2><div class="rp-grid">${pic3?fig(pic3,'3D model'):''}${map?fig(map.src,'Lot location: the red dot is the lot pin; dashed circles are 100 m and 250 m (map about '+map.metres+' m across, north up). © OpenStreetMap contributors'):''}</div></section>`:''}
 ${rings?`<section><h2>Site hazards around the lot (Project NOAH)</h2><div class="rp-rings">${rings}</div></section>`:''}
 <section class="rp-plans"><h2>Floor plans</h2>${plans.length?plans.map(p=>fig(p.src,p.name+' · '+p.rooms.length+' room'+(p.rooms.length===1?'':'s')+(p.rooms.length?': '+p.rooms.map(r=>r.name+' '+(r.w*r.d).toFixed(1)+' m²').join(', '):''),'rp-plan')).join(''):'<p>Floor plans could not be drawn.</p>'}</section>
 <section class="rp-findings"><h2>Findings and recommendations</h2>${findings.innerHTML}</section>
 <footer class="rp-foot"><p>Hazard data: Project NOAH (UP NOAH Center) and contributors. Map data © OpenStreetMap contributors. Terrain heights © DLR e.V. and Airbus Defence and Space, provided under COPERNICUS by the European Union and ESA. Earthquake data (PHIVOLCS) is not connected; earthquake ratings assess design features only.</p><p>No mapped hazard is not a guarantee of low risk. Generated by Archispace.</p></footer>`}

let rpBox=null,lastFocus=null,oldTitle='';
function rpCloseReport(){if(!rpBox)return;rpBox.hidden=true;rpBox.querySelector('.rp-page').innerHTML='';document.body.classList.remove('rp-open');if(lastFocus)lastFocus.focus()}
function rpOpenReport(){
 if(!S.rooms.length){toast('Add rooms before making a readiness report');return}
 if(!rpBox){rpBox=document.createElement('div');rpBox.id='printReport';rpBox.hidden=true;rpBox.setAttribute('role','dialog');rpBox.setAttribute('aria-modal','true');rpBox.setAttribute('aria-label','Readiness report preview');
  rpBox.innerHTML='<div class="rp-bar"><span>Readiness report preview</span><button type="button" class="primary" id="rpPrint">Print / Save as PDF</button><button type="button" id="rpClose">Close</button></div><article class="rp-page"></article>';
  document.body.appendChild(rpBox);
  $('rpClose').onclick=rpCloseReport;
  $('rpPrint').onclick=()=>{oldTitle=document.title;document.title=((S.name||'Archispace').replace(/[^\w -]+/g,'').trim()||'Archispace')+' readiness report';window.print()};
  addEventListener('afterprint',()=>{if(oldTitle){document.title=oldTitle;oldTitle=''}});
  // While the preview is open, keys stay in it: Escape closes it and studio shortcuts (Delete, arrows) are not run.
  document.addEventListener('keydown',e=>{if(rpBox.hidden)return;if(e.key==='Escape'){e.preventDefault();rpCloseReport()}e.stopPropagation()},true)}
 lastFocus=document.activeElement;
 try{rpBox.querySelector('.rp-page').innerHTML=rpBuild()}catch(e){console.error(e);toast('Could not make the report');return}
 rpBox.hidden=false;rpBox.scrollTop=0;document.body.classList.add('rp-open');$('rpPrint').focus()}

const rpBtn=document.getElementById('exportReport');
if(rpBtn)rpBtn.onclick=()=>{$('exportMenu').open=false;rpOpenReport()};
}

/* ---------- boot ---------- */
buildPalettes();
let loaded=false;try{const raw=localStorage.getItem(projectStorageKey);if(raw){S=normalize(JSON.parse(raw));loaded=true}}catch(e){loaded=false;S=blank()}
if(!loaded)S=makeTemplate(TEMPLATES[0].def);
if(!loaded)setTimeout(()=>{if(!cloud)pristineHash=hashText(cloudSnapshot())},0);
syncUI();init3D();setView('3d');renderPanels();commit();
if(FROM_SUBMISSION)setTimeout(openSubmission,0);// after the starter design is marked untouched
async function openSubmission(){
 history.replaceState(null,'',location.pathname);// a reload should not open it again
 if(!okToReplace())return;
 try{const r=await fetch('project-download.php?id='+FROM_SUBMISSION.id,{credentials:'same-origin'});if(!r.ok)throw Error('HTTP '+r.status);
  if(!loadState(await r.json()))return;
  reviewTarget=FROM_SUBMISSION.editable?{...FROM_SUBMISSION,initialPlanKind:S.site.kind}:null;
  toast('Opened submission “'+FROM_SUBMISSION.name+'”. '+(reviewTarget?'To change it, edit and choose Review → Submit for review.':'A reviewer has it, so changes go in as a new submission.'))}
 catch(e){toast('Could not open that submission')}}
window.__archi={get S(){return S},select,rebuild,addRoom,addObject,setView,loadState,TEMPLATES,makeTemplate};
})();
</script>
<dialog id="studioGuide"><div class="guide-heading"><h2>A clearer perspective, from the first plan.</h2><button id="closeStudioGuide" aria-label="Close guide">×</button></div><ol><li><b>Import blueprint:</b> choose house or lot files, select PDF pages, and calibrate a known distance.</li><li><b>Design site:</b> use Build for rooms and objects, Site for terrain and rivers. Switch between 2D and 3D in the toolbar.</li><li><b>Simulate:</b> set time, weather and flood level, then run the scenario.</li><li><b>Review readiness:</b> review the screening report and suggested improvements.</li></ol><p>Save stores this project in your browser and uploads blueprint images to your account. Export a project file for backup or transfer. This is concept planning, not structural certification.</p><div class="guide-tour"><button type="button" class="primary" id="startTour">Take the studio tour</button><span>About a minute: where to add rooms, place the lot, check hazards, save and export.</span></div></dialog>
</body>
</html>
