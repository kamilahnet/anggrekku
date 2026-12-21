<?php
/**
 * Standard Inner Page Layout (Detail, Info, News, Help, Librarian, Login, Pengunjung)
 */
$searchEnabled = anggrekIsSearchEnabled($sysconf['template'] ?? []);
$isLibinfo = (($_GET['p'] ?? '') === 'libinfo');
$isHelp = (($_GET['p'] ?? '') === 'help');
$isAbout = (($_GET['p'] ?? '') === 'about_slims');
?>
<div class="result-search pb-5">
    <section id="section1" class="anggrek-hero-wrap">
        <header class="c-header anggrek-header anggrek-header--compact" <?= !$searchEnabled ? 'style="min-height: 110px; padding-bottom: 24px;"' : '' ?>>
            <div class="mask"></div>
            <div class="anggrek-header-inner">
                <?php include '_navbar.php'; ?>
            </div>
        </header>
        <?php if ($searchEnabled) include '_search-form.php'; ?>
    </section>

    <section class="container mt-5">
        <?php if ($_GET['p'] !== 'show_detail') : ?>
            <div class="anggrek-content-card<?= $isLibinfo ? ' anggrek-libinfo' : '' ?><?= $isHelp ? ' anggrek-help' : '' ?><?= $isAbout ? ' anggrek-about' : '' ?>">
                <h2 class="anggrek-section-title mb-3"><?= $page_title ?></h2>
                <hr class="mb-4">
                <?php
                if ($_GET['p'] === 'librarian') {
                    echo '<div class="row">' . $main_content . '</div>';
                } elseif ($isLibinfo) {
                    echo anggrekFormatLibinfo($main_content);
                } elseif ($isHelp) {
                    echo anggrekFormatHelp($main_content);
                } elseif ($isAbout) {
                    echo anggrekFormatAbout($main_content);
                } else {
                    echo $main_content;
                }
                ?>
            </div>
        <?php else : ?>
            <?= $main_content ?>
        <?php endif; ?>
    </section>
</div>
