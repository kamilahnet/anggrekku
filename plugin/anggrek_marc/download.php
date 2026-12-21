<?php
/**
 * Unduh data MARC (.mrc) satu judul untuk OPAC.
 * Diakses lewat: index.php?p=marc-download&id=NOMOR
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

$marcId = (int)($_GET['id'] ?? 0);

// Buang buffer halaman dari index.php supaya yang keluar hanya file MARC.
while (ob_get_level() > 0) {
    ob_end_clean();
}

function anggrek_marc_fail($code, $message)
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $message;
    exit();
}

if ($marcId < 1) {
    anggrek_marc_fail(400, 'ID judul tidak valid.');
}

$dbs = $GLOBALS['dbs'] ?? null;
if (!is_object($dbs)) {
    anggrek_marc_fail(500, 'Koneksi database tidak tersedia.');
}

// Pastikan judul ada dan tidak disembunyikan dari OPAC.
$cek = $dbs->query('SELECT biblio_id FROM biblio WHERE biblio_id = ' . $marcId . ' AND opac_hide = 0 LIMIT 1');
if (!$cek || $cek->num_rows < 1) {
    anggrek_marc_fail(404, 'Data judul tidak ditemukan.');
}

// Muat library File_MARC bawaan SLiMS.
// Tambahkan include_path agar cocok dengan SLiMS 9.4.x dan 9.5+.
if (!class_exists('File_MARC_Record', false)) {
    $marcLib = MDLBS . 'bibliography/File/MARC.php';
    if (!is_file($marcLib)) {
        anggrek_marc_fail(500, 'Library MARC bawaan SLiMS tidak ditemukan.');
    }

    $paths = array();
    if (!class_exists('PEAR_Exception', false) && @stream_resolve_include_path('PEAR/Exception.php') === false) {
        $paths[] = __DIR__ . '/compat';
    }
    $paths[] = rtrim(MDLBS, '/\\') . '/bibliography';
    $paths[] = rtrim(MDLBS, '/\\') . '/bibliography/File';
    set_include_path(implode(PATH_SEPARATOR, $paths) . PATH_SEPARATOR . get_include_path());

    require_once $marcLib;
}

if (!class_exists('File_MARC_Record')) {
    anggrek_marc_fail(500, 'Library MARC gagal dimuat.');
}

try {
    $biblio = new Biblio($dbs, null);
    $marc = (string)$biblio->marc_export($marcId);
} catch (\Throwable $e) {
    anggrek_marc_fail(500, 'Gagal membuat data MARC.');
}

if (trim($marc) === '') {
    anggrek_marc_fail(404, 'Data MARC untuk judul ini tidak tersedia.');
}

header('Content-Type: application/marc');
header('Content-Disposition: attachment; filename="biblio-detail-' . $marcId . '.mrc"');
header('Content-Length: ' . strlen($marc));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

echo $marc;
exit();
