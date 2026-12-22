<?php
/**
 * Main Layout Router for Anggrek Public Template
 */

// Lapisan kompatibilitas: harus dimuat sebelum anggrekImages() dipakai.
require_once __DIR__ . '/compat.inc.php';

// Auto-detect ISBN yang diketik/scan di kolom keywords, lalu arahkan ke
// pencarian ISBN (keywords tidak mencakup ISBN di SLiMS).
if (isset($_GET['keywords']) && !isset($_GET['isbn']) && !isset($_GET['author'])
    && !isset($_GET['subject']) && !isset($_GET['title']) && !isset($_GET['item_code'])) {
    $kw = trim((string)$_GET['keywords']);
    $digits = preg_replace('/[\s-]/', '', $kw);
    if (preg_match('/^\d{9}[\dXx]$/', $digits) || preg_match('/^\d{13}$/', $digits)) {
        $qs = $_GET;
        unset($qs['keywords']);
        $qs['isbn'] = $kw;
        header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php') . '?' . http_build_query($qs));
        exit;
    }
}

if ((int)($sysconf['template']['anggrek_enabled'] ?? $GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    $savedTpl = $sysconf['template'] ?? $GLOBALS['sysconf']['template'];
    $defaultTinfo = SB . 'template/default/tinfo.inc.php';
    if (file_exists($defaultTinfo)) {
        require $defaultTinfo;
        $sysconf['template'] = array_merge($sysconf['template'], $savedTpl);
    }
    $sysconf['template']['theme'] = 'default';
    $sysconf['template']['css'] = $sysconf['template']['dir'] . '/default/style.css';
    $GLOBALS['sysconf']['template'] = $sysconf['template'];
    require SB . 'template/default/index_template.inc.php';
    return;
}

$imagesDisk = anggrekImages();

// Setup list view mode respecting enabled search views
$allowList = (int)($sysconf['template']['anggrek_route_search_list'] ?? 1) === 1;
$allowGrid = (int)($sysconf['template']['anggrek_route_search_grid'] ?? 1) === 1;
if ($allowList && !$allowGrid) {
    $_SESSION['LIST_VIEW'] = 'list';
} elseif (!$allowList && $allowGrid) {
    $_SESSION['LIST_VIEW'] = 'grid';
} else {
    $_SESSION['LIST_VIEW'] = $_POST['view'] ?? $_SESSION['LIST_VIEW'] ?? 'list';
}

// Load helper functions
include_once __DIR__ . '/helpers.php';

// Judul halaman laporan pengunjung
if (isset($_GET['p']) && $_GET['p'] === 'pengunjung') {
    $page_title = 'Laporan Pengunjung Berdasarkan Hari';
}

// Load HTML <head> and opening <body>
include __DIR__ . '/parts/header.php';

// Route content
if (isset($_GET['p']) || isset($_GET['search'])) {
    if (isset($_GET['search'])) {
        include __DIR__ . '/parts/_result-search.php';
    } else {
        if ($_GET['p'] == 'member') {
            include __DIR__ . '/parts/_member.php';
        } else {
            include __DIR__ . '/parts/_other.php';
        }
    }
} else {
    include __DIR__ . '/parts/_home.php';
}

// Load footer and scripts
include __DIR__ . '/parts/footer.php';
