<?php
/**
 * Login / Visitor layout switch for Anggrek Public Template
 */

// Lapisan kompatibilitas: harus dimuat sebelum anggrekImages() dipakai.
require_once __DIR__ . '/compat.inc.php';

if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    $sysconf['template']['theme'] = 'default';
    $sysconf['template']['css'] = $sysconf['template']['dir'] . '/default/style.css';
    $GLOBALS['sysconf']['template'] = $sysconf['template'];
    require SB . 'template/default/login_template.inc.php';
    return;
}

if (isset($_GET['p']) && $_GET['p'] === 'visitor') {
    $imagesDisk = anggrekImages();
    include __DIR__ . '/helpers.php';
    include __DIR__ . '/parts/header.php';
    echo $main_content;
    include __DIR__ . '/assets/js/vegas.js.php';
    echo '</body></html>';
} else {
    include __DIR__ . '/index_template.inc.php';
}
