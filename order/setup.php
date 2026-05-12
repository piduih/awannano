<?php
/**
 * setup.php — Semak & betulkan keperluan sistem pesanan QR
 * Buka halaman ini di browser selepas upload ke server
 * Padam fail ini selepas setup selesai!
 */

$checks = [];
$allOk  = true;

// ── 1. PHP VERSION ──
$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
$checks[] = [
    'label' => 'Versi PHP (7.4+)',
    'value' => PHP_VERSION,
    'ok'    => $phpOk,
    'fix'   => 'Hubungi hosting untuk naik taraf PHP.',
];
if(!$phpOk) $allOk = false;

// ── 2. PDO SQLite ──
$pdoOk = extension_loaded('pdo_sqlite');
$checks[] = [
    'label' => 'PDO SQLite',
    'value' => $pdoOk ? 'Tersedia' : 'Tidak dijumpai',
    'ok'    => $pdoOk,
    'fix'   => 'Dayakan extension pdo_sqlite dalam php.ini atau hubungi hosting.',
];
if(!$pdoOk) $allOk = false;

// ── 3. FOLDER db/ ──
$dbDir = __DIR__ . '/db';

// Cuba buat folder jika tiada
if (!is_dir($dbDir)) {
    @mkdir($dbDir, 0777, true);
}

// Cuba chmod
if (is_dir($dbDir)) {
    @chmod($dbDir, 0777);
}

$dirExists   = is_dir($dbDir);
$dirWritable = is_writable($dbDir);
$dirPerm     = $dirExists ? substr(sprintf('%o', fileperms($dbDir)), -4) : '—';

$checks[] = [
    'label' => 'Folder order/db/ wujud',
    'value' => $dirExists ? 'Ya ('.$dirPerm.')' : 'Tiada',
    'ok'    => $dirExists,
    'fix'   => 'Buat folder "db" secara manual dalam folder "order" melalui cPanel File Manager.',
];
if(!$dirExists) $allOk = false;

$checks[] = [
    'label' => 'Folder order/db/ boleh ditulis',
    'value' => $dirWritable ? 'Ya (chmod '.$dirPerm.')' : 'Tidak ('.$dirPerm.')',
    'ok'    => $dirWritable,
    'fix'   => 'Dalam cPanel → File Manager → klik kanan folder "db" → Permissions → set 777.',
];
if(!$dirWritable) $allOk = false;

// ── 4. BUAT & TULIS fail DB ──
$dbFile  = $dbDir . '/orders.db';
$dbWrite = false;
if ($dirWritable) {
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("PRAGMA journal_mode=WAL;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id TEXT PRIMARY KEY, table_no TEXT, items TEXT,
            note TEXT DEFAULT '', total REAL DEFAULT 0,
            status TEXT DEFAULT 'new', created_at TEXT, updated_at TEXT
        );");
        $pdo->exec("CREATE TABLE IF NOT EXISTS events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            type TEXT, payload TEXT, created_at TEXT
        );");
        $dbWrite = true;
    } catch(Exception $e) {
        $checks[] = [
            'label' => 'SQLite DB boleh dibuat',
            'value' => 'Ralat: ' . $e->getMessage(),
            'ok'    => false,
            'fix'   => 'Pastikan PDO SQLite didayakan dan folder boleh ditulis.',
        ];
        $allOk = false;
    }
}

if ($dbWrite) {
    $dbSize = file_exists($dbFile) ? round(filesize($dbFile)/1024, 1).' KB' : '0 KB';
    $checks[] = [
        'label' => 'SQLite DB berjaya dibuat',
        'value' => 'orders.db ('.$dbSize.')',
        'ok'    => true,
        'fix'   => '',
    ];
}

// ── 5. HTACCESS ──
$htFile = $dbDir . '/.htaccess';
if ($dirWritable && !file_exists($htFile)) {
    file_put_contents($htFile, "Deny from all\n");
}
$htOk = file_exists($htFile);
$checks[] = [
    'label' => 'Proteksi .htaccess dalam db/',
    'value' => $htOk ? 'Aktif' : 'Tiada',
    'ok'    => $htOk,
    'fix'   => 'Buat fail ".htaccess" dalam folder db/ dengan kandungan: Deny from all',
];

// ── 6. API TEST ──
$apiFile = __DIR__ . '/api.php';
$apiOk   = file_exists($apiFile);
$checks[] = [
    'label' => 'api.php wujud',
    'value' => $apiOk ? 'Ya' : 'Tiada',
    'ok'    => $apiOk,
    'fix'   => 'Upload fail api.php ke folder order/',
];
if(!$apiOk) $allOk = false;

?><!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup | Awan Nano Order System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',system-ui,sans-serif;background:#0F0E0C;color:#F0EAD6;min-height:100vh;display:flex;align-items:flex-start;justify-content:center;padding:2rem 1rem;}
.wrap{width:100%;max-width:640px;}
.logo{display:flex;align-items:center;gap:.8rem;margin-bottom:2rem;}
.logo i{color:#C9A84C;font-size:1.8rem;}
.logo h1{font-size:1.4rem;font-weight:800;}
.logo span{color:#C9A84C;}
.hero{background:linear-gradient(135deg,rgba(201,168,76,.12),rgba(201,168,76,.03));border:1px solid rgba(201,168,76,.2);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;text-align:center;}
.hero h2{font-size:1.2rem;margin-bottom:.5rem;}
.hero p{color:#8A8070;font-size:.88rem;}
.status-banner{border-radius:12px;padding:1rem 1.4rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;font-weight:700;}
.status-banner.ok{background:rgba(46,204,113,.1);border:1px solid rgba(46,204,113,.3);color:#2ECC71;}
.status-banner.fail{background:rgba(231,76,60,.1);border:1px solid rgba(231,76,60,.3);color:#E74C3C;}
.status-banner i{font-size:1.5rem;}
.checks{display:flex;flex-direction:column;gap:.7rem;margin-bottom:1.5rem;}
.check{background:#1A1814;border:1px solid rgba(201,168,76,.1);border-radius:10px;padding:1rem 1.2rem;display:flex;align-items:flex-start;gap:1rem;}
.check.pass{border-left:3px solid #2ECC71;}
.check.fail{border-left:3px solid #E74C3C;}
.check-icon{font-size:1.1rem;margin-top:.1rem;}
.check.pass .check-icon{color:#2ECC71;}
.check.fail .check-icon{color:#E74C3C;}
.check-body{flex:1;}
.check-label{font-size:.88rem;font-weight:600;margin-bottom:.2rem;}
.check-value{font-size:.8rem;color:#8A8070;}
.check-fix{font-size:.78rem;color:#F39C12;margin-top:.4rem;display:flex;align-items:flex-start;gap:.4rem;}
.check-fix i{margin-top:.1rem;flex-shrink:0;}
.actions{display:flex;gap:.8rem;flex-wrap:wrap;}
.btn{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1.4rem;border-radius:10px;font-size:.88rem;font-weight:600;text-decoration:none;cursor:pointer;border:none;transition:all .2s;}
.btn-gold{background:#C9A84C;color:#0F0E0C;}
.btn-gold:hover{background:#E8C97A;}
.btn-outline{background:transparent;border:1px solid rgba(201,168,76,.2);color:#F0EAD6;}
.btn-outline:hover{border-color:#C9A84C;color:#C9A84C;}
.warning{background:rgba(231,76,60,.08);border:1px solid rgba(231,76,60,.2);border-radius:10px;padding:1rem 1.2rem;margin-top:1.5rem;font-size:.82rem;color:#E74C3C;line-height:1.6;}
.warning strong{display:block;margin-bottom:.3rem;}
</style>
</head>
<body>
<div class="wrap">

  <div class="logo">
    <i class="fa-solid fa-qrcode"></i>
    <h1>Awan Nano <span>Order System</span></h1>
  </div>

  <div class="hero">
    <h2>🔧 Halaman Semakan Setup</h2>
    <p>Semak dan betulkan semua keperluan sistem sebelum digunakan untuk demo live.</p>
  </div>

  <!-- STATUS BANNER -->
  <?php if($allOk): ?>
  <div class="status-banner ok">
    <i class="fa-solid fa-circle-check"></i>
    <div>Semua sistem OK! Sistem pesanan sedia digunakan.</div>
  </div>
  <?php else: ?>
  <div class="status-banner fail">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <div>Terdapat isu yang perlu diselesaikan. Semak senarai di bawah.</div>
  </div>
  <?php endif; ?>

  <!-- CHECKS -->
  <div class="checks">
    <?php foreach($checks as $c): ?>
    <div class="check <?= $c['ok'] ? 'pass' : 'fail' ?>">
      <div class="check-icon">
        <i class="fa-solid <?= $c['ok'] ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
      </div>
      <div class="check-body">
        <div class="check-label"><?= htmlspecialchars($c['label']) ?></div>
        <div class="check-value"><?= htmlspecialchars($c['value']) ?></div>
        <?php if(!$c['ok'] && $c['fix']): ?>
        <div class="check-fix">
          <i class="fa-solid fa-wrench"></i>
          <span><?= htmlspecialchars($c['fix']) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ACTIONS -->
  <div class="actions">
    <a href="setup.php" class="btn btn-outline">
      <i class="fa-solid fa-rotate"></i> Semak Semula
    </a>
    <?php if($allOk): ?>
    <a href="menu.html?table=1" class="btn btn-gold">
      <i class="fa-solid fa-utensils"></i> Buka Menu (Demo Meja 1)
    </a>
    <a href="kitchen.html" class="btn btn-gold">
      <i class="fa-solid fa-fire-flame-curved"></i> Buka Papan Dapur
    </a>
    <a href="qr-generator.html" class="btn btn-outline">
      <i class="fa-solid fa-qrcode"></i> Jana QR Meja
    </a>
    <?php endif; ?>
  </div>

  <div class="warning">
    <strong><i class="fa-solid fa-shield-halved"></i> Keselamatan — Penting!</strong>
    Padam atau namakan semula fail <strong>setup.php</strong> selepas setup selesai untuk mengelakkan akses orang luar ke maklumat konfigurasi server anda.
  </div>

</div>
</body>
</html>
