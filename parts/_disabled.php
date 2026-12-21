<?php
/**
 * Disabled OPAC Route View for Anggrek Public Template
 */
$disabledTitle = $disabledTitle ?? 'Fitur Dinonaktifkan';
$disabledMessage = $disabledMessage ?? 'Halaman atau rute OPAC ini sedang dinonaktifkan oleh administrator perpustakaan melalui pengaturan tema.';
?>
<div class="result-search pb-5">
    <section id="section1" class="anggrek-hero-wrap">
        <header class="c-header anggrek-header anggrek-header--compact">
            <div class="mask"></div>
            <div class="anggrek-header-inner">
                <?php include __DIR__ . '/_navbar.php'; ?>
            </div>
        </header>
        <?php if (anggrekIsSearchEnabled($sysconf['template'] ?? [])) : ?>
            <?php include __DIR__ . '/_search-form.php'; ?>
        <?php endif; ?>
    </section>

    <section class="container mt-5">
        <div class="anggrek-content-card text-center py-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                 style="width: 72px; height: 72px; background: var(--anggrek-violet-soft); color: var(--anggrek-dark); font-size: 1.75rem;">
                <i class="fas fa-lock"></i>
            </div>
            <h3 class="anggrek-serif font-weight-bold mb-2"><?= htmlspecialchars($disabledTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
            <p class="text-muted mx-auto mb-4" style="max-width: 540px;">
                <?= htmlspecialchars($disabledMessage, ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <?php if (anggrekRouteEnabled('home', $sysconf['template'] ?? [])) : ?>
                <a href="index.php" class="anggrek-search-submit text-decoration-none d-inline-block">
                    <i class="fas fa-home mr-1"></i> <?= __('Home'); ?>
                </a>
            <?php endif; ?>
        </div>
    </section>
</div>
