<?php
require_once __DIR__ . '/../../compat.inc.php';
/**
 * Vegas background slideshow configuration for Anggrek theme
 * Dynamically loads slides managed via Admin -> System -> Theme
 */

if (empty($sysconf['template']['classic_library_disableslide'])):
    include_once __DIR__ . '/../../helpers.php';
    $anggrekSlides = anggrekGetSlides();
    if (count($anggrekSlides) > 0):
        $vegasSlides = array_map(function ($s) { return ['src' => SWB . $s['url']]; }, $anggrekSlides);
?>
<script>
  if (typeof $.fn.vegas === 'function') {
    $('.c-header, .vegas-slide').vegas({
        delay: <?= max(1500, (int)($sysconf['template']['classic_slide_delay'] ?? 6000)); ?>,
        timer: false,
        transition: '<?= addslashes((string)($sysconf['template']['classic_slide_transition'] ?? 'fade')); ?>',
        animation: '<?= addslashes((string)($sysconf['template']['classic_slide_animation'] ?? 'kenburns')); ?>',
        slides: <?= json_encode($vegasSlides, JSON_UNESCAPED_SLASHES) ?>
    });
  }
</script>
<?php
    endif;
endif;
