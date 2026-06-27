<?php
session_start();
$config = json_decode(file_get_contents(__DIR__.'/config.json'), true);
$db = $config['DB'];
$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4",
    $db['user'], $db['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

$user = $_SESSION['steam_user'] ?? null;
$steamid = $user['steamid'] ?? null;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['equip_id'])) {
    header('Content-Type: application/json');
    if (!$steamid) { echo json_encode(['error'=>'Та эхлээд Steam-ээр нэвтэрнэ үү']); exit; }
    $stmt = $pdo->prepare("SELECT skins_data FROM wp_collections WHERE id=?");
    $stmt->execute([(int)$_POST['equip_id']]);
    $row = $stmt->fetch();
    if (!$row) { echo json_encode(['error'=>'Collection олдсонгүй']); exit; }
    $items = json_decode($row['skins_data'], true);
    $ins = $pdo->prepare("INSERT INTO wp_player_skins (steamid, weapon_team, weapon_defindex, weapon_paint_id, weapon_wear, weapon_seed)
        VALUES (:sid,:team,:wid,:pid,0.01,0)
        ON DUPLICATE KEY UPDATE weapon_paint_id=VALUES(weapon_paint_id), weapon_wear=VALUES(weapon_wear)");
    $count=0;
    foreach ($items as $it) {
        foreach ([2,3] as $team) {
            $ins->execute(['sid'=>$steamid,'team'=>$team,'wid'=>$it['defindex'],'pid'=>$it['paint']]);
            $count++;
        }
    }
    $pdo->prepare("UPDATE wp_collections SET downloads=downloads+1 WHERE id=?")->execute([(int)$_POST['equip_id']]);
    echo json_encode(['success'=>true,'applied'=>$count]); exit;
}

$collections = $pdo->query("SELECT * FROM wp_collections WHERE is_public=1 ORDER BY downloads DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="mn"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Collections - Bidniih Skins</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',Arial,sans-serif;background:#0a0e14;color:#e6edf3;padding:24px;}
.wrap{max-width:1200px;margin:0 auto;}
.nav{margin-bottom:20px;}
.nav a{color:#58a6ff;text-decoration:none;margin-right:18px;font-size:0.95rem;}
.nav a:hover{text-decoration:underline;}
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:26px;flex-wrap:wrap;gap:12px;}
h1{font-size:1.9rem;background:linear-gradient(90deg,#58a6ff,#bc8cff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.user{font-size:0.9rem;color:#8b949e;}
.user b{color:#e6edf3;}
.login{background:#1f6feb;color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:0.9rem;}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;}
.card{background:linear-gradient(160deg,#161b22,#0d1117);border:1px solid #21262d;border-radius:16px;padding:20px;transition:.25s;position:relative;overflow:hidden;}
.card:hover{transform:translateY(-4px);border-color:#388bfd;box-shadow:0 8px 30px rgba(56,139,253,.15);}
.card.red{border-top:3px solid #eb4b4b;}
.card.blue{border-top:3px solid #4b69ff;}
.card.pink{border-top:3px solid #bc8cff;}
.chead{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;}
.card h3{font-size:1.3rem;margin-bottom:3px;}
.card .desc{color:#8b949e;font-size:0.82rem;}
.dl{color:#6e7681;font-size:0.78rem;background:#161b22;padding:3px 10px;border-radius:20px;}
.skins-preview{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px;}
.skin-thumb{background:#0d1117;border:1px solid #21262d;border-radius:8px;padding:6px;height:60px;display:flex;align-items:center;justify-content:center;}
.skin-thumb img{max-width:100%;max-height:100%;object-fit:contain;}
.equip{width:100%;background:#238636;color:#fff;border:none;padding:13px;border-radius:10px;font-size:0.95rem;cursor:pointer;font-weight:600;transition:.2s;}
.equip:hover{background:#2ea043;}
.equip:disabled{background:#21262d;color:#6e7681;cursor:not-allowed;}
.msg{padding:14px;border-radius:10px;margin-bottom:20px;display:none;font-weight:500;}
.msg.ok{background:linear-gradient(90deg,#238636,#2ea043);display:block;}
.msg.err{background:#da3633;display:block;}
</style></head><body><div class="wrap">
<div class="nav"><a href="/">← Нүүр</a><a href="/en/skins">Skins</a><a href="/collections.php">Collections</a></div>
<div class="top">
<h1>🎨 Skin Collections</h1>
<div>
<?php if ($user): ?><span class="user">Нэвтэрсэн: <b><?=htmlspecialchars($user['displayName'])?></b></span>
<?php else: ?><a class="login" href="/api/auth/steam">Steam-ээр нэвтрэх</a><?php endif; ?>
</div></div>
<div class="msg" id="msg"></div>
<div class="grid">
<?php foreach ($collections as $c):
  $cls = stripos($c['name'],'red')!==false?'red':(stripos($c['name'],'blue')!==false?'blue':'pink');
  $items = json_decode($c['skins_data'], true);
  $preview = array_slice($items, 0, 6);
?>
<div class="card <?=$cls?>">
<div class="chead">
<div><h3><?=htmlspecialchars($c['name'])?></h3><div class="desc"><?=htmlspecialchars($c['description'])?></div></div>
<span class="dl">⬇ <?=$c['downloads']?></span>
</div>
<div class="skins-preview">
<?php foreach ($preview as $p): ?>
<div class="skin-thumb"><?php if(!empty($p['image'])): ?><img src="<?=htmlspecialchars($p['image'])?>" alt="" loading="lazy"><?php endif; ?></div>
<?php endforeach; ?>
</div>
<button class="equip" data-id="<?=$c['id']?>" <?=!$steamid?'disabled':''?>>
<?=!$steamid?'Нэвтэрнэ үү':'Энэ багцыг авах'?>
</button>
</div>
<?php endforeach; ?>
</div></div>
<script>
document.querySelectorAll('.equip').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const id=btn.dataset.id;
    btn.disabled=true; const orig=btn.textContent; btn.textContent='Уншиж байна...';
    const msg=document.getElementById('msg');
    try{
      const fd=new FormData(); fd.append('equip_id',id);
      const r=await fetch('/collections.php',{method:'POST',body:fd});
      const j=await r.json();
      if(j.success){
        msg.className='msg ok'; msg.textContent='✓ Багц амжилттай авлаа! Тоглоомд reconnect хийгээд харна уу.';
        btn.textContent='✓ Авсан';
      }else{
        msg.className='msg err'; msg.textContent='✗ '+(j.error||'Алдаа'); btn.disabled=false; btn.textContent=orig;
      }
    }catch(e){ msg.className='msg err'; msg.textContent='✗ Сүлжээний алдаа'; btn.disabled=false; btn.textContent=orig; }
    window.scrollTo({top:0,behavior:'smooth'});
  });
});
</script>
</body></html>
