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
 * Dark Orchid Footer for Anggrek Public Template
 */
$tplConf = $sysconf['template'] ?? [];
$searchEnabled = anggrekIsSearchEnabled($tplConf);
?>
<footer class="anggrek-footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4 mb-md-0">
                <div class="d-flex align-items-center mb-3">
                    <div class="anggrek-brand-logo mr-3">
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
                        <div class="font-weight-bold text-white"><?php echo htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="small" style="color: rgba(221,214,254,0.75);"><?php echo htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>
                <ul class="anggrek-footer-links mt-3">
                    <?php if (anggrekRouteEnabled('libinfo', $tplConf)) : ?>
                        <li><a href="index.php?p=libinfo"><?= __('Information'); ?></a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('news', $tplConf)) : ?>
                        <li><a href="index.php?p=news"><?= __('News'); ?></a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('help', $tplConf)) : ?>
                        <li><a href="index.php?p=help"><?= __('Help'); ?></a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('librarian', $tplConf)) : ?>
                        <li><a href="index.php?p=librarian"><?= __('Librarian'); ?></a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('pengunjung', $tplConf)) : ?>
                        <li><a href="index.php?p=pengunjung">Laporan Pengunjung</a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('member', $tplConf)) : ?>
                        <li><a href="index.php?p=member"><?= __('Member Area'); ?></a></li>
                    <?php endif; ?>
                    <?php if (anggrekRouteEnabled('visitor', $tplConf)) : ?>
                        <li><a href="index.php?p=visitor"><?= __('Visitor Counter'); ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="col-md-4 mb-4 mb-md-0">
                <h4><?= __('About Us'); ?></h4>
                <div class="small" style="line-height: 1.7; color: rgba(237,233,254,0.78);">
                    <?= $tplConf['classic_footer_about_us'] ?? ''; ?>
                </div>
            </div>

            <div class="col-md-4">
                <?php if ($searchEnabled) : ?>
                    <h4><?= __('Search'); ?></h4>
                    <p class="small mb-2" style="color: rgba(237,233,254,0.78);">
                        <?= __('start it by typing one or more keywords for title, author or subject'); ?>
                    </p>
                    <form action="index.php">
                        <input type="hidden" ref="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <div class="input-group mb-3">
                            <input name="keywords" type="text" class="form-control border-0"
                                   style="border-radius: 10px 0 0 10px;"
                                   placeholder="<?= __('Enter keywords'); ?>"
                                   aria-label="Enter keywords">
                            <div class="input-group-append">
                                <button class="btn btn-warning font-weight-bold" type="submit" value="search" name="search"
                                        style="border-radius: 0 10px 10px 0;">
                                    <?= __('Find'); ?>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <hr class="anggrek-footer-divider">
        <div class="d-flex flex-wrap justify-content-between align-items-center small" style="color: rgba(221,214,254,0.65);">
            <span>&copy; <?php echo date('Y'); ?> &mdash; <?php echo htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?>)</span>
            <span><?= __('Powered by '); ?><code class="text-warning">SLiMS</code></span>
        </div>
    </div>
</footer>

<?php if (!empty($sysconf['chat_system']['enabled']) && !empty($sysconf['chat_system']['opac'])) : ?>
    <div id="show-pchat2" style="position: fixed; bottom: 16px; right: 16px; z-index: 99;" class="shadow rounded">
        <button title="Chat" class="btn btn-primary"><i class="fas fa-comments mr-2"></i><?= __('Chat'); ?></button>
    </div>
<?php endif; ?>

<?php include LIB . "contents/chat.php"; ?>

<!-- Modals -->
<?php include __DIR__ . "/_modal_topic.php"; ?>
<?php include __DIR__ . "/_modal_advanced.php"; ?>
<?php include __DIR__ . "/_modal_social_media.php"; ?>

<!-- Highlight & App Scripts -->
<script src="<?= JWB; ?>highlight.js"></script>
<?php if (isset($engine) && isset($opac) && $searchableInJsArray = $opac->generateKeywords($engine->searchable_fields)) : ?>
<script>
  $('.card-body > *').highlight(<?= $searchableInJsArray ?>);
</script>
<?php endif; ?>

<script src="<?php echo assets('js/app.js'); ?>"></script>
<script src="<?php echo assets('js/app_jquery.js'); ?>"></script>
<?php include __DIR__ . "/../assets/js/vegas.js.php"; ?>

<?php if (!empty($sysconf['chat_system']['enabled']) && !empty($sysconf['chat_system']['opac'])) : ?>
<script>
    $('#show-pchat').click(() => {
        $('.s-chat').hide();
        $('#show-pchat2').show();
    });
    $('#show-pchat2').click(() => {
        $('.s-chat').show(300, () => {
            $('#show-pchat2').hide();
        });
    });
</script>
<?php endif; ?>
</body>
</html>
