<?php
/**
 * Main Layout Router for Anggrek Public Template
 */

// Lapisan kompatibilitas: harus dimuat sebelum anggrekImages() dipakai.
require_once __DIR__ . '/compat.inc.php';

// Auto-detect ISBN yang diketik/scan, lalu cari dengan mengabaikan tanda '-'
// dan spasi yang mungkin tersimpan di database (isbn_issn).
$isbnCandidate = null;
if (isset($_GET['isbn'])) {
    $isbnCandidate = trim((string)$_GET['isbn']);
} elseif (isset($_GET['keywords']) && !isset($_GET['author']) && !isset($_GET['subject'])
    && !isset($_GET['title']) && !isset($_GET['item_code'])) {
    $kw = trim((string)$_GET['keywords']);
    $d = preg_replace('/[\s-]/', '', $kw);
    if (preg_match('/^\d{9}[\dXx]$/', $d) || preg_match('/^\d{13}$/', $d)) {
        $isbnCandidate = $kw;
    }
}
if ($isbnCandidate !== null) {
    $digits = strtoupper(preg_replace('/[\s-]/', '', $isbnCandidate));
    if (preg_match('/^\d{9}[\dX]$/', $digits) || preg_match('/^\d{13}$/', $digits)) {
        // Cari biblio dengan mengabaikan '-' dan spasi di DB.
        $dbs = $GLOBALS['dbs'] ?? null;
        $foundId = 0;
        if (is_object($dbs)) {
            $queries = array(
            "SELECT biblio_id FROM biblio WHERE UPPER(REPLACE(REPLACE(isbn_issn,'-',''),' ','')) = ? AND opac_hide = 0 LIMIT 1",
            "SELECT biblio_id FROM biblio WHERE UPPER(REPLACE(REPLACE(isbn_issn,'-',''),' ','')) = ? LIMIT 1",
        );
        foreach ($queries as $q) {
            $stmt = @$dbs->prepare($q);
            if (!$stmt) {
                continue;
            }
            $stmt->bind_param('s', $digits);
            if (@$stmt->execute()) {
                $res = $stmt->get_result();
                if ($row = ($res ? $res->fetch_assoc() : null)) {
                    $foundId = (int)($row['biblio_id'] ?? 0);
                }
                $stmt->close();
                break;
            }
            $stmt->close();
            // Jika gagal karena kolom opac_hide tidak ada, coba query berikutnya.
        }
        }
        if ($foundId > 0) {
            header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php') . '?p=show_detail&id=' . $foundId);
            exit;
        }
        // Fallback: arahkan keywords -> isbn agar SLiMS tetap mencoba.
        if (isset($_GET['keywords']) && !isset($_GET['isbn'])) {
            $qs = $_GET;
            unset($qs['keywords']);
            $qs['isbn'] = $isbnCandidate;
            header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php') . '?' . http_build_query($qs));
            exit;
        }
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
