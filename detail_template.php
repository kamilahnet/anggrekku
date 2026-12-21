<?php
/**
 * Bibliographic Detail Template for Anggrek Public Template
 */
if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    require SB . 'template/default/detail_template.php';
    return;
}
$memberOn = (int)($GLOBALS['sysconf']['template']['anggrek_route_member'] ?? 1) === 1;
$citeOn = (int)($GLOBALS['sysconf']['template']['anggrek_route_cite'] ?? 1) === 1;
$kw = urlencode($_GET['keywords'] ?? '');
$cite_url = SWB . 'index.php?p=cite&id=' . $biblio_id . '&keywords=' . $kw;
$marc_url = SWB . 'index.php?p=marc-download&id=' . $biblio_id;
$setBookmarked = trim(isset($_SESSION['bookmark'][$biblio_id]) ? 'bg-success text-white rounded-pill px-3 py-1' : 'btn btn-outline-secondary btn-sm rounded-pill px-3');
?>
<div class="anggrek-content-card">
    <div class="row">
        <div class="col-md-4 col-lg-3 mb-4 mb-md-0">
            <div class="p-4 rounded text-center" style="background: var(--anggrek-bg); border: 1px solid var(--anggrek-border); border-radius: 18px !important;">
                <div class="shadow-sm rounded overflow-hidden d-inline-block">
                    <?= $image; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-center my-3" style="gap: 8px;">
                <?php if ($memberOn) : ?>
                <a href="#" data-id="<?= $biblio_id ?>" data-detail="true" class="bookMarkBook text-decoration-none <?= $setBookmarked ?> font-weight-bold small">
                    <i class="far fa-bookmark mr-1"></i>
                    <?= in_array($biblio_id, $_SESSION['bookmark'] ?? []) ? __('Bookmarked') : __('Bookmark') ?>
                </a>
                <?php endif; ?>
                <a href="javascript:void(0)" data-toggle="modal" data-id="<?= $biblio_id ?>" data-title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" data-target="#mediaSocialModal" class="btn btn-outline-secondary btn-sm rounded-pill px-3 font-weight-bold small">
                    <i class="fas fa-share-alt mr-1"></i> <?= __('Share') ?>
                </a>
                <?php if ($citeOn) : ?>
                <a href="<?= htmlspecialchars($cite_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 font-weight-bold small openPopUp citationLink" target="_blank" title="<?= htmlspecialchars(str_replace('{title}', substr($title, 0, 50), __('Citation for: {title}')), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fas fa-quote-right mr-1"></i> <?= __('Cite') ?>
                </a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($marc_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 font-weight-bold small" target="_blank" title="Download detail data in MARC">
                    <i class="fas fa-download mr-1"></i> <?= __('MARC Download') ?>
                </a>
            </div>
        </div>

        <div class="col-md-8 col-lg-9">
            <span class="badge badge-pill px-3 py-2 mb-2" style="background: var(--anggrek-violet-soft); color: var(--anggrek-dark);">
                <i class="fas fa-bookmark mr-1"></i> <?= $gmd_name; ?>
            </span>

            <h2 class="anggrek-serif font-weight-bold mb-2" style="font-size: 1.85rem; color: var(--anggrek-ink);">
                <?= stripslashes($title); ?>
            </h2>
            <p class="text-muted font-weight-medium mb-3">
                <i class="fas fa-user-edit mr-1"></i> <?= str_replace("<br />", '; ', $authors); ?>
            </p>

            <hr>
            <div class="text-muted mb-4" style="line-height: 1.75;">
                <?= $notes ? $notes : '<i>' . __('Description Not Available') . '</i>'; ?>
            </div>

            <h5 class="font-weight-bold mt-4 mb-2"><?= __('Availability'); ?></h5>
            <div class="mb-4">
                <?= ($availability) ? $availability : '<p class="text-muted">' . __('No copy data') . '</p>'; ?>
            </div>

            <h5 class="font-weight-bold mt-4 mb-3"><?= __('Detail Information'); ?></h5>
            <dl class="row bg-light rounded p-3 mx-0" style="border-radius: 14px !important;">
                <dt class="col-sm-4 text-muted"><?= __('Series Title'); ?></dt>
                <dd class="col-sm-8"><div itemprop="alternativeHeadline" property="alternativeHeadline"><?php echo ($series_title) ? $series_title : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Call Number'); ?></dt>
                <dd class="col-sm-8"><div><?php echo ($call_number) ? $call_number : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Publisher'); ?></dt>
                <dd class="col-sm-8">
                    <span itemprop="publisher" property="publisher" itemtype="http://schema.org/Organization" itemscope><?php echo $publish_place ?></span> :
                    <span itemprop="publisher" property="publisher"><?php echo $publisher_name ?></span>.,
                    <span itemprop="datePublished" property="datePublished"><?php echo $publish_year ?></span>
                </dd>

                <dt class="col-sm-4 text-muted"><?= __('Collation'); ?></dt>
                <dd class="col-sm-8"><div itemprop="numberOfPages" property="numberOfPages"><?php echo ($collation) ? $collation : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Language'); ?></dt>
                <dd class="col-sm-8"><div><meta itemprop="inLanguage" property="inLanguage" content="<?php echo $language_name ?>"/><?php echo $language_name ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('ISBN/ISSN'); ?></dt>
                <dd class="col-sm-8"><div itemprop="isbn" property="isbn"><?php echo ($isbn_issn) ? $isbn_issn : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Classification'); ?></dt>
                <dd class="col-sm-8"><div><?php echo ($classification) ? $classification : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Content Type'); ?></dt>
                <dd class="col-sm-8"><div itemprop="bookFormat" property="bookFormat"><?php echo ($content_type) ? $content_type : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Media Type'); ?></dt>
                <dd class="col-sm-8"><div itemprop="bookFormat" property="bookFormat"><?php echo ($media_type) ? $media_type : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Carrier Type'); ?></dt>
                <dd class="col-sm-8"><div itemprop="bookFormat" property="bookFormat"><?php echo ($carrier_type) ? $carrier_type : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Edition'); ?></dt>
                <dd class="col-sm-8"><div itemprop="bookEdition" property="bookEdition"><?php echo ($edition) ? $edition : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Subject(s)'); ?></dt>
                <dd class="col-sm-8"><div class="s-subject" itemprop="keywords" property="keywords"><?php echo ($subjects) ? $subjects : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Specific Detail Info'); ?></dt>
                <dd class="col-sm-8"><div><?php echo ($spec_detail_info) ? $spec_detail_info : '-'; ?></div></dd>

                <dt class="col-sm-4 text-muted"><?= __('Statement of Responsibility'); ?></dt>
                <dd class="col-sm-8"><div itemprop="author" property="author"><?php echo ($sor) ? $sor : '-'; ?></div></dd>
            </dl>

            <?php if (count($biblio_custom) > 0) : ?>
                <h5 class="font-weight-bold mt-4 mb-2"><?= __('Other Information'); ?></h5>
                <dl class="row bg-light rounded p-3 mx-0">
                    <?php foreach ($biblio_custom as $item) : ?>
                        <dt class="col-sm-4 text-muted"><?= $item['label']; ?></dt>
                        <dd class="col-sm-8"><div><?php echo ($item['value']) ? $item['value'] : '-'; ?></div></dd>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>

            <h5 class="font-weight-bold mt-4 mb-2"><?= __('Other version/related'); ?></h5>
            <div class="mb-4">
                <?php echo ($related) ? $related : '<p class="text-muted">' . __('No other version available') . '</p>'; ?>
            </div>

            <h5 id="attachment" class="font-weight-bold mt-4 mb-2"><?= __('File Attachment'); ?></h5>
            <div itemprop="associatedMedia" class="mb-4">
                <?= !$file_att ? '<i class="text-muted">' . __('No Data') . '</i>' : $file_att; ?>
            </div>

            <h5 id="comment" class="font-weight-bold mt-4 mb-2"><?= __('Comments'); ?></h5>
            <?php echo showComment($biblio_id); ?>
            <?php if ($memberOn && !isset($_SESSION['mid']) && $sysconf['comment']['enable']) : ?>
                <hr>
                <a href="index.php?p=member" class="btn btn-outline-primary rounded-pill px-4"><?= __('You must be logged in to post a comment'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
