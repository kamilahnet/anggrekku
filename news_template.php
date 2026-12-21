<?php
/**
 * News item list template for Anggrek Public Template
 */
if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    require_once SB . 'template/default/news_template.php';
    return;
}

function news_list_tpl($title, $path, $date, $summary)
{
    global $sysconf;
    if (isset($_COOKIE['select_lang'])) {
        $cookieLang = trim(strip_tags((string)$_COOKIE['select_lang']));
        if (preg_match('/^[a-zA-Z]{2}(_[a-zA-Z]{2})?$/', $cookieLang)) {
            $sysconf['default_lang'] = $cookieLang;
        }
    }
    ?>
    <div class="card border shadow-sm mb-3" style="border-radius: 16px;">
        <div class="card-body p-4">
            <div class="small text-muted mb-2">
                <i class="far fa-clock mr-1"></i>
                <?php
                if (class_exists('\Carbon\Carbon')) {
                    echo \Carbon\Carbon::parse($date)->locale($sysconf['default_lang'] ?? 'id_ID')->isoFormat('dddd, LL');
                } else {
                    $ts = strtotime((string)$date);
                    echo $ts ? date('d M Y', $ts) : htmlspecialchars((string)$date, ENT_QUOTES, 'UTF-8');
                }
                ?>
            </div>
            <h4 class="font-weight-bold mb-2"><?php echo $title ?></h4>
            <p class="text-muted mb-3"><?php echo $summary ?>...</p>
            <div class="d-flex justify-content-end">
                <a class="btn btn-sm btn-outline-primary rounded-pill px-3 font-weight-bold" href="<?php echo SWB . 'index.php?p=' . $path ?>">
                    <?php echo __('Read More') ?> &rarr;
                </a>
            </div>
        </div>
    </div>
    <?php
}
