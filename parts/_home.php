<?php
/**
 * Homepage Layout for Anggrek Public Template
 */
$tplConf = $sysconf['template'] ?? [];
$showStats = !empty($tplConf['anggrek_show_stats']);
$stats = $showStats ? getLibraryStats($dbs) : [];
$showTopics = !empty($tplConf['anggrek_show_topics']) && anggrekIsSearchEnabled($tplConf);
$showNews = !empty($tplConf['anggrek_show_news']) && anggrekRouteEnabled('news', $tplConf);
$newsList = $showNews ? getLatestNews($dbs, 3) : [];
$searchEnabled = anggrekIsSearchEnabled($tplConf);
$todayVisitors = getTodayVisitors($dbs);
?>

<section id="section1" class="anggrek-hero-wrap">
    <header class="c-header anggrek-header anggrek-header--home" <?= !$searchEnabled ? 'style="padding-bottom: 48px;"' : '' ?>>
        <div class="mask"></div>
        <div class="anggrek-header-inner">
            <?php include '_navbar.php'; ?>

            <div class="container anggrek-hero-content">
                <?php if (!empty($tplConf['anggrek_hero_badge'])) : ?>
                    <div class="anggrek-hero-badge">
                        <span class="dot"></span>
                        <span><?= htmlspecialchars($tplConf['anggrek_hero_badge'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <h2 class="anggrek-hero-title anggrek-serif">
                    <?= htmlspecialchars($tplConf['anggrek_hero_title'] ?? $sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?>
                </h2>

                <?php if (!empty($tplConf['anggrek_hero_subtitle'])) : ?>
                    <p class="anggrek-hero-subtitle">
                        <?= htmlspecialchars($tplConf['anggrek_hero_subtitle'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <?php if ($showStats) : ?>
                    <div class="anggrek-stats-strip">
                        <div class="anggrek-stat-pill">
                            <span class="anggrek-stat-num"><?= number_format($stats['titles']); ?></span>
                            <span class="anggrek-stat-label">Judul Koleksi</span>
                        </div>
                        <div class="anggrek-stat-pill">
                            <span class="anggrek-stat-num"><?= number_format($stats['items']); ?></span>
                            <span class="anggrek-stat-label">Eksemplar Buku</span>
                        </div>
                        <div class="anggrek-stat-pill">
                            <span class="anggrek-stat-num"><?= number_format($stats['members']); ?></span>
                            <span class="anggrek-stat-label">Anggota Aktif</span>
                        </div>
                        <a href="index.php?p=pengunjung" class="anggrek-stat-pill anggrek-stat-pill--link" title="Lihat laporan pengunjung">
                            <span class="anggrek-stat-num"><?= number_format($stats['visitors']); ?></span>
                            <span class="anggrek-stat-label">Tercatat Berkunjung</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php if ($searchEnabled) include '_search-form.php'; ?>
</section>

<div id="slims-home">
    <?php if ($showTopics) : ?>
    <section class="anggrek-section">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Eksplorasi Katalog</span>
                    <h3 class="anggrek-section-title"><?php echo __('Select the topic you are interested in'); ?></h3>
                </div>
            </div>
            <ul class="anggrek-topic-grid">
                <li class="anggrek-topic-card">
                    <a href="index.php?callnumber=8&search=search">
                        <div class="anggrek-topic-icon"><img src="<?php echo assets('images/8-books.png'); ?>" alt="Literature"/></div>
                        <span><?php echo __('Literature'); ?></span>
                    </a>
                </li>
                <li class="anggrek-topic-card">
                    <a href="index.php?callnumber=3&search=search">
                        <div class="anggrek-topic-icon"><img src="<?php echo assets('images/3-diploma.png'); ?>" alt="Social Sciences"/></div>
                        <span><?php echo __('Social Sciences'); ?></span>
                    </a>
                </li>
                <li class="anggrek-topic-card">
                    <a href="index.php?callnumber=6&search=search">
                        <div class="anggrek-topic-icon"><img src="<?php echo assets('images/6-blackboard.png'); ?>" alt="Applied Sciences"/></div>
                        <span><?php echo __('Applied Sciences'); ?></span>
                    </a>
                </li>
                <li class="anggrek-topic-card">
                    <a href="index.php?callnumber=7&search=search">
                        <div class="anggrek-topic-icon"><img src="<?php echo assets('images/7-quill.png'); ?>" alt="Art & Recreation"/></div>
                        <span><?php echo __('Art & Recreation'); ?></span>
                    </a>
                </li>
                <li class="anggrek-topic-card">
                    <a href="javascript:void(0)" data-toggle="modal" data-target="#exampleModal">
                        <div class="anggrek-topic-icon"><img src="<?php echo assets('images/icon/grid_icon.png'); ?>" alt="More Topics"/></div>
                        <span><?php echo __('see more..'); ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($tplConf['classic_popular_collection'])) : ?>
    <section class="anggrek-section anggrek-section--surface">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Favorit Pemustaka</span>
                    <h3 class="anggrek-section-title"><?php echo __('Popular among our collections'); ?></h3>
                    <p class="anggrek-section-sub"><?php echo __('Our library\'s line of collection that have been favoured by our users were shown here. Look for them. Borrow them. Hope you also like them'); ?></p>
                </div>
            </div>
            <slims-group-subject url="index.php?p=api/subject/popular"></slims-group-subject>
            <slims-collection url="index.php?p=api/biblio/popular"></slims-collection>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($tplConf['classic_new_collection'])) : ?>
    <section class="anggrek-section">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Koleksi Mutakhir</span>
                    <h3 class="anggrek-section-title"><?php echo __('New collections + updated'); ?></h3>
                    <p class="anggrek-section-sub"><?php echo __('These are new collections list. Hope you like them. Maybe not all of them are new. But in term of time, we make sure that these are fresh from our processing oven'); ?></p>
                </div>
            </div>
            <slims-group-subject url="index.php?p=api/subject/latest"></slims-group-subject>
            <slims-collection url="index.php?p=api/biblio/latest"></slims-collection>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($tplConf['classic_top_reader'])) : ?>
    <section class="anggrek-section anggrek-section--surface">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Apresiasi Literasi</span>
                    <h3 class="anggrek-section-title"><?php echo __('Top reader of the year'); ?></h3>
                    <p class="anggrek-section-sub"><?php echo __('Our best users, readers, so far. Continue to read if you want your name being mentioned here'); ?></p>
                </div>
            </div>
            <slims-group-member url="index.php?p=api/member/top"></slims-group-member>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($showNews && count($newsList) > 0) : ?>
    <section class="anggrek-section">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Warta Perpustakaan</span>
                    <h3 class="anggrek-section-title"><?= __('News & Announcements'); ?></h3>
                </div>
                <a href="index.php?p=news" class="btn btn-outline-primary btn-sm rounded-pill px-3"><?= __('View All'); ?> &rarr;</a>
            </div>
            <div class="row">
                <?php foreach ($newsList as $news) : ?>
                    <div class="col-md-4 mb-4">
                        <div class="anggrek-news-card">
                            <div>
                                <div class="small text-muted mb-2">
                                    <i class="far fa-calendar-alt mr-1"></i>
                                    <?= htmlspecialchars($news['pub_date'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <h5 class="font-weight-bold mb-2"><?= htmlspecialchars($news['content_title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                <p class="small text-muted mb-3"><?= htmlspecialchars(truncate($news['content_desc'], 140), ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <a href="index.php?p=<?= urlencode($news['content_path']); ?>" class="font-weight-bold small text-decoration-none">
                                <?= __('Read More'); ?> &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="anggrek-section anggrek-section--surface">
        <div class="container">
            <div class="anggrek-section-head">
                <div>
                    <span class="anggrek-eyebrow">Buku Tamu</span>
                    <h3 class="anggrek-section-title">Pengunjung Hari Ini</h3>
                    <p class="anggrek-section-sub">Daftar nama pengunjung dan jumlah kunjungan hari ini, <?= date('d-m-Y'); ?>.</p>
                </div>
                <a href="index.php?p=pengunjung" class="btn btn-outline-primary btn-sm rounded-pill px-3">Lihat Laporan Pengunjung &rarr;</a>
            </div>
            <div class="anggrek-today-card">
                <div class="anggrek-today-count">
                    <span class="anggrek-today-num"><?= number_format($todayVisitors['total']); ?></span>
                    <span class="anggrek-today-label">Kunjungan Hari Ini</span>
                </div>
                <div class="anggrek-today-names">
                    <?php if (!empty($todayVisitors['names'])) : ?>
                        <div class="anggrek-today-chips">
                            <?php foreach ($todayVisitors['names'] as $visitorName) : ?>
                                <span class="anggrek-today-chip">
                                    <i class="far fa-user"></i> <?= htmlspecialchars($visitorName, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($todayVisitors['total'] > count($todayVisitors['names'])) : ?>
                            <p class="anggrek-today-more">Dan <?= number_format($todayVisitors['total'] - count($todayVisitors['names'])); ?> kunjungan lainnya.</p>
                        <?php endif; ?>
                    <?php else : ?>
                        <p class="anggrek-today-empty">Belum ada pengunjung yang tercatat hari ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php if (!empty($tplConf['classic_map'])) : ?>
    <section class="anggrek-section">
        <div class="container">
            <div class="anggrek-map-shell">
                <div class="row no-gutters align-items-stretch">
                    <div class="col-lg-6">
                        <iframe class="anggrek-map-frame"
                                src="<?= htmlspecialchars($tplConf['classic_map_link'], ENT_QUOTES, 'UTF-8'); ?>"
                                loading="lazy" allowfullscreen></iframe>
                    </div>
                    <div class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-center">
                        <span class="anggrek-eyebrow">Lokasi &amp; Layanan</span>
                        <h3 class="anggrek-section-title mb-3"><?= htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?></h3>

                        <?php if (!empty($tplConf['anggrek_open_hours'])) : ?>
                            <div class="anggrek-hours-pill">
                                <i class="far fa-clock"></i>
                                <span><?= htmlspecialchars($tplConf['anggrek_open_hours'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="text-muted mb-4" style="line-height: 1.7;">
                            <?= $tplConf['classic_map_desc'] ?? ''; ?>
                        </div>

                        <div class="d-flex flex-wrap" style="gap: 10px;">
                            <?php if (!empty($tplConf['classic_fb_link'])) : ?>
                                <a target="_blank" href="<?= htmlspecialchars($tplConf['classic_fb_link'], ENT_QUOTES, 'UTF-8'); ?>" class="anggrek-social-btn" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($tplConf['classic_twitter_link'])) : ?>
                                <a target="_blank" href="<?= htmlspecialchars($tplConf['classic_twitter_link'], ENT_QUOTES, 'UTF-8'); ?>" class="anggrek-social-btn" title="Twitter / X"><i class="fab fa-twitter"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($tplConf['classic_youtube_link'])) : ?>
                                <a target="_blank" href="<?= htmlspecialchars($tplConf['classic_youtube_link'], ENT_QUOTES, 'UTF-8'); ?>" class="anggrek-social-btn" title="YouTube"><i class="fab fa-youtube"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($tplConf['classic_instagram_link'])) : ?>
                                <a target="_blank" href="<?= htmlspecialchars($tplConf['classic_instagram_link'], ENT_QUOTES, 'UTF-8'); ?>" class="anggrek-social-btn" title="Instagram"><i class="fab fa-instagram"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>
