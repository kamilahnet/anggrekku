<?php
require_once __DIR__ . '/../compat.inc.php';
/**
 * Search Results Layout for Anggrek Public Template
 */
$tplConf = $sysconf['template'] ?? [];
$allowList = anggrekRouteEnabled('search_list', $tplConf);
$allowGrid = anggrekRouteEnabled('search_grid', $tplConf);
$searchEnabled = $allowList || $allowGrid;
?>
<div class="result-search">
    <section id="section1" class="anggrek-hero-wrap">
        <header class="c-header anggrek-header anggrek-header--compact">
            <div class="mask"></div>
            <div class="anggrek-header-inner">
                <?php include '_navbar.php'; ?>
            </div>
        </header>
        <?php if ($searchEnabled) include '_search-form.php'; ?>
    </section>

    <section class="container mt-5 pb-4">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="anggrek-filter-panel">
                    <h5 class="font-weight-bold mb-3">
                        <i class="fas fa-filter mr-2 text-primary"></i><?= __('Filter by') ?>
                    </h5>
                    <?php
                    if (isset($engine) && is_object($engine) && method_exists($engine, 'getFilter') && isset($opac)) {
                        echo $engine->getFilter($opac, true);
                    } elseif (!empty($sysconf['enable_search_clustering']) && !empty($sysconf['index']['engine']['enable']) && isset($biblio_list) && is_object($biblio_list) && method_exists($biblio_list, 'getClustering')) {
                        echo '<div class="cluster">' . $biblio_list->getClustering() . '</div>';
                    } elseif (!empty($search_result_info)) {
                        echo '<div class="small text-muted">' . $search_result_info . '</div>';
                    } else {
                        echo '<p class="small text-muted mb-0">' . __('Use specific search to narrow results.') . '</p>';
                    }
                    ?>
                </div>
            </div>
            <div class="col-lg-9">
                <div class="d-flex flex-wrap justify-content-between align-items-center bg-white border rounded-lg px-3 py-2 mb-4 shadow-sm" style="border-radius: 14px !important;">
                    <div class="small text-muted py-1">
                        <?php
                        $kwRaw = (string)($keywords ?? ($_GET['keywords'] ?? ($_GET['author'] ?? ($_GET['subject'] ?? ($_GET['title'] ?? '')))));
                        $kwShort = (strlen($kwRaw) > 30) ? substr($kwRaw, 0, 30) . '...' : $kwRaw;
                        $keywords_info = '<span class="search-keyword-info" title="' . htmlspecialchars($kwRaw, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($kwShort, ENT_QUOTES, 'UTF-8') . '</span>';
                        if (isset($engine) && is_object($engine) && method_exists($engine, 'getNumRows')) {
                            $numRows = $engine->getNumRows();
                            $infoHtml = '<div class="search-found-info">';
                            $infoHtml .= __('Found <strong>{biblio_list->num_rows}</strong> from your keywords') . ': <strong class="search-found-info-keywords text-dark">' . $keywords_info . '</strong>';
                            $infoHtml .= '</div>';
                            echo str_replace('{biblio_list->num_rows}', $numRows, $infoHtml);
                        } elseif (!empty($search_result_info)) {
                            echo '<div class="search-found-info">' . $search_result_info . '</div>';
                        } elseif (isset($biblio_list) && is_object($biblio_list) && isset($biblio_list->num_rows)) {
                            $infoHtml = '<div class="search-found-info">';
                            $infoHtml .= __('Found <strong>{biblio_list->num_rows}</strong> from your keywords') . ': <strong class="search-found-info-keywords text-dark">' . $keywords_info . '</strong>';
                            $infoHtml .= '</div>';
                            echo str_replace('{biblio_list->num_rows}', (int)$biblio_list->num_rows, $infoHtml);
                        }
                        ?>
                    </div>
                    <div class="form-inline py-1">
                        <?php if (!empty($sort_select)) : ?>
                        <label class="mr-2 small font-weight-bold text-muted" for="search-order"><?= __('Sort by') ?></label>
                        <select class="custom-select custom-select-sm" id="search-order"><?= $sort_select ?></select>
                        <?php endif; ?>
                        <?php if ($allowList && $allowGrid) : ?>
                        <?php $csrfVal = (isset($opac) && is_object($opac) && method_exists($opac, 'getCsrf')) ? $opac->getCsrf() : ($_SESSION['csrf_token'] ?? ''); ?>
                        <form class="ml-2" method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_filter($_GET, function ($key) { return $key !== 'csrf_token'; }, ARRAY_FILTER_USE_KEY)), ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (($_SESSION['LIST_VIEW'] ?? 'list') === 'list'): ?>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfVal, ENT_QUOTES, 'UTF-8') ?>"/>
                                <input type="hidden" name="view" value="grid"/>
                                <button type="submit" class="btn btn-sm btn-outline-secondary d-flex align-items-center py-1 px-2" title="Grid View">
                                    <i class="fas fa-th"></i>
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="view" value="list"/>
                                <button type="submit" class="btn btn-sm btn-outline-secondary d-flex align-items-center py-1 px-2" title="List View">
                                    <i class="fas fa-list"></i>
                                </button>
                            <?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="wrapper">
                    <?php
                    if (defined('ENVIRONMENT') && ENVIRONMENT == 'development' && isset($engine) && is_object($engine) && method_exists($engine, 'getError') && !empty($engine->getError())) {
                        echo '<div class="alert alert-danger mt-2 text-center">' . $engine->getError() . '</div>';
                    }
                    if (trim(strip_tags($main_content)) === '') {
                        echo '<div class="anggrek-content-card text-center py-5">
                                <img src="' . assets('images/empty.svg') . '" class="mx-auto mb-3" style="max-width: 180px;"/>
                                <h5 class="font-weight-bold text-danger">' . __('No Result') . '</h5>
                                <p class="text-muted mb-0">' . __('Please try again') . '</p>
                              </div>';
                    } else {
                        echo $main_content;
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if (($_SESSION['LIST_VIEW'] ?? 'list') === 'grid'): ?>
<script>
    $(document).ready(function () {
        let imagesLoaded = 0;
        let totalImages = $(".grid-item .img-thumbnail").length;
        if (totalImages === 0) {
            $('.biblioResult').addClass('row').masonry({ itemSelector: '.grid-item', columnWidth: '.grid-item' });
            return;
        }
        $(".grid-item .img-thumbnail").each(function (idx, img) {
            $("<img>").on("load error", imageLoaded).attr("src", $(img).attr("src"));
        });
        function imageLoaded() {
            imagesLoaded++;
            if (imagesLoaded >= totalImages) {
                $('.biblioResult').addClass('row').masonry({ itemSelector: '.grid-item', columnWidth: '.grid-item' });
                $('.dropdown-toggle').dropdown();
            }
        }
    });
</script>
<?php endif; ?>
