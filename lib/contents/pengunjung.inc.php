<?php
/**
 * Rute cadangan halaman Pengunjung (index.php?p=pengunjung).
 * File ini dibaca langsung oleh SLiMS (Opac::loadFileContent) sebelum API,
 * sehingga halaman tetap terbuka walau pendaftaran menu plugin tidak aktif.
 *
 * Unggah ke: lib/contents/pengunjung.inc.php
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

$anggrekTheme = $sysconf['template']['theme'] ?? '';
$anggrekPage = SB . 'template/' . $anggrekTheme . '/pages/pengunjung.php';

if ($anggrekTheme !== '' && is_file($anggrekPage)) {
    include $anggrekPage;
} else {
    echo '<div class="container py-4"><div class="alert alert-warning">Halaman laporan pengunjung tidak ditemukan.</div></div>';
}
