<?php
// Guard kompatibilitas: pastikan shim & helper tersedia walau berkas ini
// di-include dari konteks lain (mis. login_template / visitor_template).
if (!function_exists('anggrekImages')) {
    if (file_exists(__DIR__ . '/../compat.inc.php')) {
        require_once __DIR__ . '/../compat.inc.php';
    }
}
if (!function_exists('anggrekSafeColor')) {
    if (file_exists(__DIR__ . '/../helpers.php')) {
        include_once __DIR__ . '/../helpers.php';
    }
}

/**
 * HTML Document Header for Anggrek Public Template
 */
$request_uri = urlencode(strip_tags(urldecode($_SERVER['REQUEST_URI'])));
$primaryHex = anggrekSafeColor($sysconf['template']['anggrek_primary_color'] ?? '#261447', '#261447');
$accentHex = anggrekSafeColor($sysconf['template']['anggrek_accent_color'] ?? '#f59e0b', '#f59e0b');
?>
<!DOCTYPE html>
<html lang="<?= str_replace('_', '-', $sysconf['default_lang'] ?? 'id-ID'); ?>">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars((string)($page_title ?? ''), ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, post-check=0, pre-check=0"/>
    <meta http-equiv="Expires" content="Sat, 26 Jul 1997 05:00:00 GMT"/>
    <?php echo $metadata; ?>
    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
        <meta name="description" content="<?php echo htmlspecialchars(substr(strip_tags($notes ?? ''), 0, 152) . '...', ENT_QUOTES, 'UTF-8'); ?>">
        <meta name="keywords" content="<?php echo htmlspecialchars($subject ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    <?php else: ?>
        <meta name="description" content="<?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?>">
        <meta name="keywords" content="<?php echo htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta name="generator" content="<?php echo SENAYAN_VERSION ?>">
    <meta name="theme-color" content="<?= $primaryHex; ?>">

    <meta property="og:locale" content="<?php echo str_replace('-', '_', $sysconf['default_lang']); ?>"/>
    <meta property="og:type" content="book"/>
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?>"/>
    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
        <meta property="og:description" content="<?php echo htmlspecialchars(substr(strip_tags($notes ?? ''), 0, 152) . '...', ENT_QUOTES, 'UTF-8'); ?>"/>
    <?php else: ?>
        <meta property="og:description" content="<?php echo htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?>"/>
    <?php endif; ?>
    <meta property="og:url" content="//<?php echo $_SERVER["SERVER_NAME"] . $request_uri; ?>"/>
    <meta property="og:site_name" content="<?php echo htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?>"/>
    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
        <meta property="og:image" content="//<?php echo $_SERVER["SERVER_NAME"] . SWB . ($image_src ?? ''); ?>"/>
    <?php else: ?>
        <meta property="og:image" content="//<?php echo $_SERVER["SERVER_NAME"] . SWB . assets('images/logo-big.png'); ?>"/>
    <?php endif; ?>

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vendor & Core CSS -->
    <link rel="stylesheet" href="<?php echo assets('css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo assets('plugin/font-awesome/css/fontawesome-all.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo assets('css/tailwind.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo assets('plugin/vegas/vegas.min.css'); ?>">
    <link href="<?php echo JWB; ?>toastr/toastr.min.css?<?php echo date('this') ?>" rel="stylesheet" type="text/css"/>
    <link rel="stylesheet" href="<?= JWB; ?>ckeditor5/ckeditor5.css">
    <link rel="stylesheet" href="<?= JWB; ?>colorbox/colorbox.css">
    <link rel="stylesheet" href="<?= JWB; ?>ion.rangeSlider/css/ion.rangeSlider.min.css">
    <link rel="stylesheet" href="<?php echo assets('css/flag-icon.min.css'); ?>">

    <!-- Anggrek Custom CSS -->
    <link rel="stylesheet" href="<?php echo assets('css/anggrek.css?v=' . date('Ymd-his')); ?>">

    <!-- Dynamic Theme Customizer Variables -->
    <style>
        :root {
            --anggrek-dark: <?= $primaryHex ?>;
            --anggrek-accent: <?= $accentHex ?>;
        }
    </style>

    <?php
    $icon = SWB . 'webicon.ico';
    if (isset($sysconf['webicon']) && !empty($sysconf['webicon']) && $imagesDisk->isExists($path = 'default/' . $sysconf['webicon'])) {
        $icon = SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $path . '&width=130';
    }
    ?>
    <link rel="shortcut icon" href="<?= $icon ?>" type="image/x-icon"/>

    <!-- Core Scripts -->
    <script src="<?php echo assets('js/vue.min.js'); ?>"></script>
    <script src="<?php echo assets('js/jquery.min.js'); ?>"></script>
    <script src="<?php echo assets('js/masonry.pkgd.min.js'); ?>"></script>
    <script src="<?php echo assets('js/bootstrap.bundle.min.js'); ?>"></script>
    <script src="<?php echo assets('plugin/vegas/vegas.min.js'); ?>"></script>
    <script src="<?php echo JWB; ?>toastr/toastr.min.js"></script>
    <script src="<?php echo JWB; ?>colorbox/jquery.colorbox-min.js"></script>
    <script src="<?php echo JWB; ?>gui.js"></script>
    <script src="<?php echo JWB; ?>fancywebsocket.js"></script>
    <script src="<?php echo JWB; ?>ion.rangeSlider/js/ion.rangeSlider.min.js"></script>
    <?php
    if (isset($js)) {
        echo $js;
    }
    ?>
</head>
<body class="anggrek-body">
