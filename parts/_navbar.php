<?php
/**
 * Glassmorphic Dark Navigation Bar for Anggrek Public Template
 */

$tplConf = $sysconf['template'] ?? [];
$main_menus = [];

if (anggrekRouteEnabled('home', $tplConf)) {
    $main_menus['home'] = [
        'text' => __('Home'),
        'url' => 'index.php'
    ];
}
if (anggrekRouteEnabled('libinfo', $tplConf)) {
    $main_menus['libinfo'] = [
        'text' => __('Information'),
        'url' => 'index.php?p=libinfo'
    ];
}
if (anggrekRouteEnabled('news', $tplConf)) {
    $main_menus['news'] = [
        'text' => __('News'),
        'url' => 'index.php?p=news'
    ];
}
if (anggrekRouteEnabled('help', $tplConf)) {
    $main_menus['help'] = [
        'text' => __('Help'),
        'url' => 'index.php?p=help'
    ];
}
if (anggrekRouteEnabled('librarian', $tplConf)) {
    $main_menus['librarian'] = [
        'text' => __('Librarian'),
        'url' => 'index.php?p=librarian'
    ];
}
if (anggrekRouteEnabled('visitor', $tplConf)) {
    $main_menus['visitor'] = [
        'text' => 'Pengunjung',
        'url' => 'index.php?p=visitor'
    ];
}
?>
<nav class="navbar navbar-expand-lg navbar-dark anggrek-navbar">
    <div class="container">
        <a class="anggrek-brand" href="index.php">
            <div class="anggrek-brand-logo">
                <?php
                if (isset($sysconf['logo_image']) && $sysconf['logo_image'] != '' && $imagesDisk->isExists($path = 'default/' . $sysconf['logo_image'])) {
                    echo '<img src="' . SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $path . '&width=350" alt="Logo">';
                } elseif (file_exists(__DIR__ . '/../assets/images/logo.png')) {
                    echo '<img src="' . assets('images/logo.png') . '" alt="Logo">';
                } else {
                    echo '<img src="' . assets('images/logo-big.png') . '" alt="Logo">';
                }
                ?>
            </div>
            <div>
                <h1 class="anggrek-brand-title"><?php echo htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php if (!empty($sysconf['template']['classic_library_subname'])) : ?>
                    <h2 class="anggrek-brand-sub"><?php echo htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <?php endif; ?>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ml-auto align-items-lg-center">
                <?php
                foreach ($main_menus as $key => $main_menu) {
                    $active = '';
                    if (isset($_GET['p'])) {
                        if ($key === $_GET['p']) $active = 'active';
                    } elseif ($key === 'home' && !isset($_GET['search'])) {
                        $active = 'active';
                    }
                    echo '<li class="nav-item ' . $active . '"><a class="nav-link" href="' . $main_menu['url'] . '">' . $main_menu['text'] . '</a></li>';
                }
                ?>

                <?php if (anggrekRouteEnabled('member', $tplConf)) : ?>
                    <?php
                    $menu_member_active = isset($_GET['p']) && $_GET['p'] === 'member' ? 'active' : '';
                    if ($is_login) {
                        $count_basket = count($_SESSION['m_mark_biblio'] ?? []);
                        ?>
                        <li class="nav-item <?= $menu_member_active; ?>">
                            <a class="nav-link" href="index.php?p=member&sec=title_basket" title="<?= __('Title Basket') ?>">
                                <i class="fas fa-shopping-basket"></i>
                                <sup id="count-basket" class="badge badge-warning text-dark ml-1"><?php echo $count_basket; ?></sup>
                            </a>
                        </li>
                        <li class="nav-item dropdown <?= $menu_member_active; ?>">
                            <a class="nav-link dropdown-toggle d-inline-flex align-items-center" href="#" id="navbarDropdown" role="button" data-toggle="dropdown"
                               aria-haspopup="true" aria-expanded="false">
                                <img class="w-6 h-6 rounded-full mr-2 object-cover" src="<?php echo $member_image_path; ?>" alt="Avatar">
                                <span><?php echo htmlspecialchars($_SESSION['m_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="index.php?p=member"><i class="fas fa-user-circle mr-2"></i> <?= __('Profile'); ?></a>
                                <a class="dropdown-item" href="index.php?p=member&sec=bookmark"><i class="fas fa-bookmark mr-2"></i> <?= __('Bookmark'); ?></a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="index.php?p=member&logout=1"><i class="fas fa-sign-out-alt mr-2"></i> <?= __('Logout'); ?></a>
                            </div>
                        </li>
                    <?php } else { ?>
                        <li class="nav-item ml-lg-2 my-2 my-lg-0 <?= $menu_member_active; ?>">
                            <a class="nav-link anggrek-member-pill" href="index.php?p=member">
                                <i class="fas fa-user mr-1"></i> <?= __('Member Area') ?>
                            </a>
                        </li>
                    <?php } ?>
                <?php endif; ?>

                <li class="nav-item dropdown ml-lg-2">
                    <?php
                    $langstr = '';
                    $current_lang = ['name' => 'Indonesia', 'code' => 'id'];
                    $cookieLang = isset($_COOKIE['select_lang']) ? trim(strip_tags((string)$_COOKIE['select_lang'])) : '';
                    $select_lang = preg_match('/^[a-zA-Z]{2}(_[a-zA-Z]{2})?$/', $cookieLang) ? $cookieLang : $sysconf['default_lang'];
                    foreach ($available_languages ?? [] as $lang_index) {
                        $lang_code = $lang_index[0];
                        $lang_name = $lang_index[1];
                        $code_arr = explode('_', $lang_code);
                        $code_flag = strtolower($code_arr[1] ?? 'id');
                        if ($lang_code == $select_lang) {
                            $current_lang = [
                                'name' => $lang_name,
                                'code' => $code_flag
                            ];
                        }
                        $langstr .= '<a class="dropdown-item" href="index.php?select_lang=' . $lang_code . '">'
                                  . '<span class="flag-icon flag-icon-' . $code_flag . ' mr-2" style="border-radius: 2px;"></span> ' . $lang_name . '</a>';
                    }
                    ?>
                    <a class="nav-link dropdown-toggle cursor-pointer" id="languageMenuButton"
                       data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="flag-icon flag-icon-<?= $current_lang['code'] ?>" style="border-radius: 2px;"></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="languageMenuButton">
                        <h6 class="dropdown-header"><?= __('Select Language'); ?></h6>
                        <?= $langstr; ?>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>
