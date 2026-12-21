<?php
defined('INDEX_AUTH') or die('Direct access not allowed!');
defined('SB') or die('Direct access not allowed!');

use SLiMS\DB;

require_once SB . 'admin/default/session.inc.php';
require_once SB . 'admin/default/session_check.inc.php';
require_once __DIR__ . '/lib.php';

$isRootAdmin = isset($_SESSION['uid']) && (int)$_SESSION['uid'] === 1;
if (!$isRootAdmin && !utility::havePrivilege('system', 'r')) {
    die('<div class="errorBox">Anda tidak memiliki hak akses modul System.</div>');
}

$msg = '';
$err = '';
$cfg = xiaozhi_mcp_load_config();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['save_xiaozhi_mcp'])) {
    if (!$isRootAdmin && !utility::havePrivilege('system', 'w')) {
        $err = 'Anda tidak memiliki hak akses ubah (write) pada modul System.';
    } else {
        $newKey = trim((string)($_POST['api_key'] ?? ''));
        if (!empty($_POST['regen_key'])) {
            $newKey = bin2hex(random_bytes(16));
        }
        $newCfg = [
            'enabled' => !empty($_POST['enabled']),
            'api_key' => $newKey,
            'allow_member_loan_check' => !empty($_POST['allow_member_loan_check']),
            'allow_visitor_checkin' => !empty($_POST['allow_visitor_checkin']),
            'max_results' => (int)($_POST['max_results'] ?? 5),
        ];
        if (xiaozhi_mcp_save_config($newCfg)) {
            $cfg = xiaozhi_mcp_load_config();
            $msg = 'Pengaturan Xiaozhi MCP API berhasil disimpan.';
        } else {
            $err = 'Gagal menulis file konfigurasi. Pastikan folder plugin xiaozhi_mcp_api dapat ditulisi web server.';
        }
    }
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')), '/');
$endpointUrl = $scheme . '://' . $host . $scriptDir . '/index.php?p=xiaozhi-mcp-api';

$testOutput = null;
if (!empty($_GET['test_q'])) {
    try {
        $testOutput = xiaozhi_mcp_search_books(DB::getInstance(), (string)$_GET['test_q'], (int)$cfg['max_results']);
    } catch (\Throwable $e) {
        $err = 'Error uji pencarian: ' . $e->getMessage();
    }
}
?>
<div class="menuBox">
  <div class="menuBoxInner systemIcon">
    <div class="per_title">
      <h2>Xiaozhi AI — MCP API (Read &amp; Write Absensi)</h2>
    </div>
    <div class="infoBox">
      Endpoint JSON ini dipakai oleh bridge Python <code>slims_mcp_bridge.py</code> agar asisten suara Xiaozhi dapat mencari buku, melihat pinjaman, membaca rekap absensi, dan mencatat absensi pengunjung/siswa (<code>visitor_count</code>) maksimal 1 kali per hari.
    </div>
  </div>
</div>

<?php if ($msg): ?>
  <div class="infoBox" style="background:#dcfce7;border:1px solid #22c55e;color:#14532d;padding:10px;margin:10px 0;">
    <?= htmlspecialchars($msg) ?>
  </div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="errorBox" style="padding:10px;margin:10px 0;">
    <?= htmlspecialchars($err) ?>
  </div>
<?php endif; ?>

<div style="padding:12px;">
  <p><strong>URL Endpoint API SLiMS:</strong><br>
    <code><?= htmlspecialchars($endpointUrl) ?></code>
  </p>

  <form method="post" action="<?= htmlspecialchars(($_SERVER['PHP_SELF'] ?? '') . '?' . ($_SERVER['QUERY_STRING'] ?? '')) ?>">
    <input type="hidden" name="save_xiaozhi_mcp" value="1">
    <table class="table table-bordered" style="max-width:720px;">
      <tr>
        <th style="width:240px;">Aktifkan API</th>
        <td><label><input type="checkbox" name="enabled" value="1" <?= $cfg['enabled'] ? 'checked' : '' ?>> Aktif (endpoint dapat diakses bridge MCP)</label></td>
      </tr>
      <tr>
        <th>API Key (Header <code>X-API-Key</code>)</th>
        <td>
          <input type="text" name="api_key" value="<?= htmlspecialchars($cfg['api_key']) ?>" class="form-control" placeholder="Kosongkan jika intranet tertutup, atau isi token rahasia">
          <label style="margin-top:6px;display:block;"><input type="checkbox" name="regen_key" value="1"> Buat API Key acak baru saat menyimpan</label>
        </td>
      </tr>
      <tr>
        <th>Cek Pinjaman Anggota</th>
        <td><label><input type="checkbox" name="allow_member_loan_check" value="1" <?= $cfg['allow_member_loan_check'] ? 'checked' : '' ?>> Izinkan endpoint <code>check_member_loans</code> (berdasarkan <code>member_id</code>)</label></td>
      </tr>
      <tr>
        <th>Absensi Siswa (Read &amp; Write)</th>
        <td>
          <label><input type="checkbox" name="allow_visitor_checkin" value="1" <?= !empty($cfg['allow_visitor_checkin']) ? 'checked' : '' ?>> Izinkan catat absensi (<code>POST checkin_visitor</code>, maks 1x/hari), cari anggota (<code>search_members</code>), dan rekap absensi (<code>attendance_report</code>)</label>
          <?php if (!empty($cfg['allow_visitor_checkin']) && $cfg['api_key'] === ''): ?>
            <div style="color:#b45309;font-size:12px;margin-top:4px;">Disarankan mengisi API Key jika server SLiMS dapat diakses dari luar localhost.</div>
          <?php endif; ?>
        </td>
      </tr>
      <tr>
        <th>Maksimal Hasil Pencarian</th>
        <td><input type="number" name="max_results" min="1" max="10" value="<?= (int)$cfg['max_results'] ?>" class="form-control" style="width:120px;"></td>
      </tr>
    </table>
    <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
  </form>

  <hr style="margin:20px 0;">
  <h4>Uji Query Katalog SLiMS</h4>
  <form method="get" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] ?? '') ?>" class="form-inline">
    <?php foreach ($_GET as $k => $v): if ($k === 'test_q' || !is_scalar($v)) continue; ?>
      <input type="hidden" name="<?= htmlspecialchars((string)$k) ?>" value="<?= htmlspecialchars((string)$v) ?>">
    <?php endforeach; ?>
    <input type="text" name="test_q" value="<?= htmlspecialchars((string)($_GET['test_q'] ?? '')) ?>" placeholder="Kata kunci judul/pengarang..." class="form-control">
    <button type="submit" class="btn btn-default">Uji Cari</button>
  </form>

  <?php if ($testOutput !== null): ?>
    <pre style="margin-top:12px;background:#f8fafc;border:1px solid #cbd5e1;padding:10px;max-height:320px;overflow:auto;"><?= htmlspecialchars(json_encode($testOutput, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
  <?php endif; ?>
</div>
