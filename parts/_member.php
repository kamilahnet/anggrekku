<?php
/**
 * Member Area Layout for Anggrek Public Template
 */
$searchEnabled = anggrekIsSearchEnabled($sysconf['template'] ?? []);
?>
<?php if ($is_login) : ?>
    <div class="member-area">
        <section id="section1" class="anggrek-hero-wrap">
            <header class="c-header anggrek-header anggrek-header--member">
                <div class="mask"></div>
                <div class="anggrek-header-inner">
                    <?php include '_navbar.php'; ?>
                </div>
            </header>
        </section>

        <div class="container py-4">
            <div class="anggrek-content-card">
                <?php echo $main_content; ?>
            </div>
        </div>
    </div>
<?php else : ?>
    <div class="result-search page-member-area">
        <section id="section1" class="anggrek-hero-wrap">
            <header class="c-header anggrek-header anggrek-header--compact" <?= !$searchEnabled ? 'style="min-height: 110px; padding-bottom: 24px;"' : '' ?>>
                <div class="mask"></div>
                <div class="anggrek-header-inner">
                    <?php include '_navbar.php'; ?>
                </div>
            </header>
            <?php if ($searchEnabled) include '_search-form.php'; ?>
        </section>

        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="anggrek-content-card">
                        <?php echo $main_content; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
