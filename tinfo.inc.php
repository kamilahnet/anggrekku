<?php
/**
 * Theme Info & Customization Config
 * Theme Name : Anggrek (Dark-Light Hybrid Elegan)
 * Designed for Perpus Anggrek Bulan - SMP 2 Pajangan
 */

// Lapisan kompatibilitas (SLiMS lama / PHP 7.4).
if (file_exists(__DIR__ . '/compat.inc.php')) {
    require_once __DIR__ . '/compat.inc.php';
}

$sysconf['template']['base'] = 'php';

// General & OPAC route defaults (compatible with PHP 7.0 - 8.3+)
$anggrekDefaults = [
    'anggrek_enabled' => 1,
    'anggrek_responsive' => 1,
    'anggrek_primary_color' => '#261447',
    'anggrek_accent_color' => '#f59e0b',
    'anggrek_hero_badge' => 'Perpustakaan Digital Sekolah',
    'anggrek_hero_title' => 'Jelajahi Dunia Pengetahuan di Perpus Anggrek Bulan',
    'anggrek_hero_subtitle' => 'Temukan koleksi buku pelajaran, bacaan fiksi, karya referensi, dan sumber belajar SMP 2 Pajangan secara cepat dan nyaman.',
    'anggrek_show_stats' => 1,
    'anggrek_show_topics' => 1,
    'anggrek_show_news' => 1,
    'anggrek_open_hours' => 'Senin - Kamis: 07.00 - 14.30 WIB | Jumat: 07.00 - 11.30 WIB',
    'anggrek_route_home' => 1,
    'anggrek_route_search_list' => 1,
    'anggrek_route_search_grid' => 1,
    'anggrek_route_detail' => 1,
    'anggrek_route_cite' => 1,
    'anggrek_route_libinfo' => 1,
    'anggrek_route_news' => 1,
    'anggrek_route_help' => 1,
    'anggrek_route_librarian' => 1,
    'anggrek_route_pengunjung' => 1,
    'anggrek_route_member' => 1,
    'anggrek_route_login' => 1,
    'anggrek_route_visitor' => 1,
    'classic_library_subname' => 1,
    'classic_library_disableslide' => 0,
    'classic_slide_transition' => 'fade',
    'classic_slide_animation' => 'kenburns',
    'classic_slide_delay' => 6000,
    'anggrek_slide_folder' => 'images/anggrek_slides',
    'classic_popular_collection' => 1,
    'classic_popular_collection_item' => 6,
    'classic_new_collection' => 1,
    'classic_new_collection_item' => 6,
    'classic_top_reader' => 1,
    'classic_suggestion' => 1,
    'classic_map' => 1,
    'classic_map_link' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d988.0856652924758!2d110.26563591437487!3d-7.859161891705919!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7af919ec8e952f%3A0x131771bb07e6de8a!2sSMP%20Negeri%202%20Pajangan!5e0!3m2!1sid!2sid!4v1732090593792!5m2!1sid!2sid',
    'classic_map_desc' => 'Perpustakaan Anggrek Bulan adalah Perpustakaan Sekolah yang dikelola oleh SMPN 2 Pajangan.<br />Telp. (0274) 917xxxx<br />Fax. (021) 917xxxx',
    'classic_fb_link' => 'https://www.facebook.com/groups/senayan.slims',
    'classic_twitter_link' => 'https://twitter.com/slims_official',
    'classic_youtube_link' => 'https://youtube.com',
    'classic_instagram_link' => 'https://instagram.com/slims.sdc',
    'visitor_log_voice' => 1,
    'classic_footer_about_us' => '<p>Perpustakaan Anggrek Bulan SMP Negeri 2 Pajangan menyediakan layanan peminjaman koleksi cetak, referensi belajar, dan katalog daring (OPAC) bagi seluruh warga sekolah.</p>',
];
foreach ($anggrekDefaults as $k => $v) {
    if (!isset($sysconf['template'][$k])) {
        $sysconf['template'][$k] = $v;
    }
}

// Sanitize positive numeric limits used by API controllers
$sysconf['template']['classic_popular_collection_item'] = max(1, (int)($sysconf['template']['classic_popular_collection_item'] ?? 6));
$sysconf['template']['classic_new_collection_item'] = max(1, (int)($sysconf['template']['classic_new_collection_item'] ?? 6));

// Mobile responsive mode sync
$sysconf['template']['responsive'] = (bool)((int)($sysconf['template']['anggrek_responsive'] ?? 1));

$isAdminContext = defined('ADMIN_AREA') || (isset($_SERVER['PHP_SELF']) && stripos($_SERVER['PHP_SELF'], '/admin') !== false);
if (!$isAdminContext && (int)($sysconf['template']['anggrek_enabled'] ?? 1) === 0) {
    $sysconf['template']['responsive'] = false;
}

// Register public OPAC routes ("Pengunjung") and route Enable/Disable enforcement hook
// PENTING (kompatibilitas): hook & menu hanya didaftarkan bila API-nya benar-benar ada.
// Di SLiMS 9.5+, nama hook adalah string 'before_content_load' (tidak ada konstanta).
$anggrekHasHookConst = class_exists('\SLiMS\Plugins') && method_exists('\SLiMS\Plugins', 'hook');
$anggrekHookValue = 'before_content_load';

if (!$isAdminContext && !defined('ANGGREK_HOOKS_REGISTERED') && class_exists('\SLiMS\Plugins')) {
    define('ANGGREK_HOOKS_REGISTERED', true);

    if ((int)($sysconf['template']['anggrek_enabled'] ?? 1) === 1 && method_exists('\SLiMS\Plugins', 'menu')) {
        try {
            \SLiMS\Plugins::menu('opac', 'Pengunjung', __DIR__ . '/pages/pengunjung.php');
        } catch (\Throwable $e) {
            // menu opsional: abaikan bila API tidak kompatibel
        }
    }
}

if (!$isAdminContext && $anggrekHasHookConst && method_exists('\SLiMS\Plugins', 'hook')) {
    try {
    \SLiMS\Plugins::hook($anggrekHookValue, function ($opac) {
        $tpl = $GLOBALS['sysconf']['template'] ?? [];
        if ((int)($tpl['anggrek_enabled'] ?? 1) === 0) {
            return;
        }

        $isRouteOn = function (string $key) use ($tpl): bool {
            return (int)($tpl['anggrek_route_' . $key] ?? 1) === 1;
        };

        $p = isset($_GET['p']) ? anggrekFilterPath((string)$_GET['p']) : null;

        // Perbaikan halaman sitasi (?p=cite): core SLiMS 9.4.x/9.5.x punya
        // baris debug `die($name);` di lib/contents/cite.inc.php sehingga
        // halaman hanya menampilkan nama belakang penulis pertama.
        if ($p === 'cite' && $isRouteOn('cite')) {
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            $sysconf = $GLOBALS['sysconf'] ?? [];
            include_once __DIR__ . '/helpers.php';
            $anggrekCiteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            echo anggrekRenderCitation($GLOBALS['dbs'] ?? null, $anggrekCiteId, $sysconf);
            exit;
        }

        // Pastikan rute Pengunjung terdaftar tepat sebelum OPAC memproses URL.
        // Ini cadangan bila pendaftaran di atas (saat sysconfig) tidak terbaca.
        if ($p === 'pengunjung' && $isRouteOn('pengunjung') && class_exists('\\SLiMS\\Plugins')) {
            try {
                $opacMenus = \SLiMS\Plugins::getInstance()->getMenus('opac');
                if (empty($opacMenus['pengunjung']) && method_exists('\\SLiMS\\Plugins', 'menu')) {
                    \SLiMS\Plugins::menu('opac', 'Pengunjung', __DIR__ . '/pages/pengunjung.php');
                }
            } catch (\Throwable $e) {
                // abaikan bila API tidak kompatibel
            }
        }

        $isSearch = isset($_GET['search']);
        $searchQueries = array_intersect(['keywords', 'page', 'title', 'author', 'subject', 'location', 'callnumber'], array_keys($_GET));
        $disabled = null;

        if ($p === null && !$isSearch && empty($searchQueries)) {
            if (!$isRouteOn('home')) {
                $disabled = [
                    'Beranda OPAC Dinonaktifkan',
                    'Halaman Beranda OPAC saat ini dinonaktifkan oleh administrator melalui pengaturan tema.'
                ];
            }
        } elseif ($isSearch) {
            $listOn = $isRouteOn('search_list');
            $gridOn = $isRouteOn('search_grid');
            if (!$listOn && !$gridOn) {
                $disabled = [
                    'Pencarian Koleksi Dinonaktifkan',
                    'Fitur pencarian OPAC (tampilan List maupun Grid) saat ini dinonaktifkan oleh administrator.'
                ];
            } elseif (!$gridOn) {
                $_SESSION['LIST_VIEW'] = 'list';
                $_POST['view'] = 'list';
            } elseif (!$listOn) {
                $_SESSION['LIST_VIEW'] = 'grid';
                $_POST['view'] = 'grid';
            }
        } elseif ($p !== null && $p !== '') {
            $routeMap = [
                'show_detail' => ['detail', 'Detail Buku Dinonaktifkan', 'Rute detail informasi koleksi (?p=show_detail) saat ini dinonaktifkan oleh administrator.'],
                'cite'        => ['cite', 'Fitur Sitasi Dinonaktifkan', 'Rute sitasi bibliografi (?p=cite) saat ini dinonaktifkan oleh administrator.'],
                'libinfo'     => ['libinfo', 'Halaman Informasi Dinonaktifkan', 'Rute informasi perpustakaan (?p=libinfo) saat ini dinonaktifkan oleh administrator.'],
                'news'        => ['news', 'Halaman Berita Dinonaktifkan', 'Rute berita perpustakaan (?p=news) saat ini dinonaktifkan oleh administrator.'],
                'help'        => ['help', 'Halaman Bantuan Dinonaktifkan', 'Rute panduan bantuan (?p=help) saat ini dinonaktifkan oleh administrator.'],
                'librarian'   => ['librarian', 'Halaman Pustakawan Dinonaktifkan', 'Rute profil pustakawan (?p=librarian) saat ini dinonaktifkan oleh administrator.'],
                'pengunjung'  => ['pengunjung', 'Laporan Pengunjung Dinonaktifkan', 'Menu & Laporan Pengunjung berdasarkan Hari (?p=pengunjung) saat ini dinonaktifkan oleh administrator.'],
                'member'      => ['member', 'Area Anggota Dinonaktifkan', 'Rute area anggota / Member Area (?p=member) saat ini dinonaktifkan oleh administrator.'],
                'login'       => ['login', 'Login Pustakawan Dinonaktifkan', 'Rute login pustakawan melalui OPAC (?p=login) saat ini dinonaktifkan oleh administrator.'],
                'visitor'     => ['visitor', 'Visitor Counter Dinonaktifkan', 'Rute buku tamu / Visitor Counter (?p=visitor) saat ini dinonaktifkan oleh administrator.'],
            ];

            if (isset($routeMap[$p])) {
                if (!$isRouteOn($routeMap[$p][0])) {
                    $disabled = [$routeMap[$p][1], $routeMap[$p][2]];
                }
            } elseif (strpos($p, 'api') !== 0 && !file_exists(LIB . 'contents/' . $p . '.inc.php') && !$isRouteOn('news')) {
                $dbsObj = $GLOBALS['dbs'] ?? null;
                if ($dbsObj) {
                    try {
                        $stmt = @$dbsObj->prepare('SELECT is_news FROM content WHERE content_path = ? LIMIT 1');
                        if ($stmt) {
                            $stmt->bind_param('s', $p);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            if ($res && ($row = $res->fetch_assoc()) && (int)$row['is_news'] === 1) {
                                $disabled = [
                                    'Artikel Berita Dinonaktifkan',
                                    'Rute berita perpustakaan saat ini dinonaktifkan oleh administrator.'
                                ];
                            }
                            $stmt->close();
                        }
                    } catch (\Throwable $e) {
                        // ignore query errors on incompatible schemas
                    }
                }
            }
        }

        if ($disabled !== null) {
            list($disabledTitle, $disabledMessage) = $disabled;
            $headers = function_exists('getallheaders') ? getallheaders() : [];
            $isJson = (isset($headers['X-Response-With']) && $headers['X-Response-With'] === 'application/json')
                || (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
                || (($_POST['callback'] ?? '') === 'json');

            http_response_code(403);
            if ($isJson) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => false, 'message' => $disabledMessage]);
                exit;
            }

            if ($p === 'cite') {
                echo '<link href="' . SWB . 'css/bootstrap.min.css" rel="stylesheet"/>';
                echo '<div class="container py-4"><div class="alert alert-warning mb-0"><strong>'
                    . htmlspecialchars($disabledTitle, ENT_QUOTES, 'UTF-8') . '</strong><br>'
                    . htmlspecialchars($disabledMessage, ENT_QUOTES, 'UTF-8') . '</div></div>';
                exit;
            }

            $sysconf = $GLOBALS['sysconf'];
            $dbs = $GLOBALS['dbs'];
            $available_languages = $opac->available_languages ?? [];
            $metadata = $opac->metadata ?? '';
            $js = $opac->js ?? '';
            $page_title = $disabledTitle . ' | ' . $sysconf['library_name'];
            $imagesDisk = anggrekImages();

            include_once __DIR__ . '/helpers.php';
            require_once LIB . 'contents/common.inc.php';
            include __DIR__ . '/parts/header.php';
            include __DIR__ . '/parts/_disabled.php';
            include __DIR__ . '/parts/footer.php';
            exit;
        }
    });
    } catch (\Throwable $e) {
        // Registrasi hook gagal -> jangan jatuhkan seluruh situs.
    }
}

// Customize form definition for Admin -> System -> Theme
$anggrekThemeKey = $sysconf['template']['theme'] ?? basename(__DIR__);
$sysconf['template']['option'][$anggrekThemeKey] = [
    'anggrek_enabled' => [
        'dbfield' => 'anggrek_enabled',
        'label' => 'Status Template Publik Anggrek',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [
            [1, 'Aktif — Tampilan Dark-Light Hybrid Elegan'],
            [0, 'Nonaktif — Fallback ke Tampilan Default Klasik']
        ]
    ],
    'anggrek_responsive' => [
        'dbfield' => 'anggrek_responsive',
        'label' => __('Enable this theme for mobile?'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [
            [1, __('Yes, please!')],
            [0, __('No, I want use lighweight theme')]
        ]
    ],

    // --- OPAC ROUTE ENABLE / DISABLE CONTROLS ---
    'anggrek_route_home' => [
        'dbfield' => 'anggrek_route_home',
        'label' => '[Rute OPAC] Beranda (index.php)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_search_list' => [
        'dbfield' => 'anggrek_route_search_list',
        'label' => '[Rute OPAC] Pencarian — Tampilan List',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_search_grid' => [
        'dbfield' => 'anggrek_route_search_grid',
        'label' => '[Rute OPAC] Pencarian — Tampilan Grid',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_detail' => [
        'dbfield' => 'anggrek_route_detail',
        'label' => '[Rute OPAC] Detail Buku (?p=show_detail)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_cite' => [
        'dbfield' => 'anggrek_route_cite',
        'label' => '[Rute OPAC] Sitasi (?p=cite)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_libinfo' => [
        'dbfield' => 'anggrek_route_libinfo',
        'label' => '[Rute OPAC] Informasi (?p=libinfo)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_news' => [
        'dbfield' => 'anggrek_route_news',
        'label' => '[Rute OPAC] Berita (?p=news)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_help' => [
        'dbfield' => 'anggrek_route_help',
        'label' => '[Rute OPAC] Bantuan (?p=help)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_librarian' => [
        'dbfield' => 'anggrek_route_librarian',
        'label' => '[Rute OPAC] Pustakawan (?p=librarian)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_pengunjung' => [
        'dbfield' => 'anggrek_route_pengunjung',
        'label' => '[Rute OPAC] Menu Pengunjung — Laporan Harian (?p=pengunjung)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_member' => [
        'dbfield' => 'anggrek_route_member',
        'label' => '[Rute OPAC] Anggota / Member Area (?p=member)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_login' => [
        'dbfield' => 'anggrek_route_login',
        'label' => '[Rute OPAC] Login Pustakawan (?p=login) — Catatan: menonaktifkan ini memblokir form login Admin',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
    'anggrek_route_visitor' => [
        'dbfield' => 'anggrek_route_visitor',
        'label' => '[Rute OPAC] Visitor Counter / Buku Tamu (?p=visitor)',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],

    // --- THEME APPEARANCE & CONTENT CUSTOMIZATION ---
    'anggrek_primary_color' => [
        'dbfield' => 'anggrek_primary_color',
        'label' => 'Warna Dasar Gelap (Header/Footer)',
        'type' => 'text',
        'class' => 'colorpicker',
        'width' => '30',
        'max' => 20,
        'default' => '#261447'
    ],
    'anggrek_accent_color' => [
        'dbfield' => 'anggrek_accent_color',
        'label' => 'Warna Aksen Sorotan',
        'type' => 'text',
        'class' => 'colorpicker',
        'width' => '30',
        'max' => 20,
        'default' => '#f59e0b'
    ],
    'subtitle' => [
        'dbfield' => 'classic_library_subname',
        'label' => __('Library Sub Name'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'anggrek_hero_badge' => [
        'dbfield' => 'anggrek_hero_badge',
        'label' => 'Label Badge Hero',
        'type' => 'text',
        'width' => '80',
        'max' => 100,
        'default' => 'Perpustakaan Digital Sekolah'
    ],
    'anggrek_hero_title' => [
        'dbfield' => 'anggrek_hero_title',
        'label' => 'Judul Utama Hero',
        'type' => 'text',
        'width' => '100',
        'max' => 200,
        'default' => 'Jelajahi Dunia Pengetahuan di Perpus Anggrek Bulan'
    ],
    'anggrek_hero_subtitle' => [
        'dbfield' => 'anggrek_hero_subtitle',
        'label' => 'Subjudul / Deskripsi Hero',
        'type' => 'longtext',
        'width' => '100',
        'max' => 400,
        'default' => 'Temukan koleksi buku pelajaran, bacaan fiksi, karya referensi, dan sumber belajar SMP 2 Pajangan secara cepat dan nyaman.'
    ],
    'anggrek_show_stats' => [
        'dbfield' => 'anggrek_show_stats',
        'label' => 'Statistik Perpustakaan di Hero',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'disableslide' => [
        'dbfield' => 'classic_library_disableslide',
        'label' => __('Disable Slide'),
        'type' => 'dropdown',
        'default' => 0,
        'data' => [[0, __('No')], [1, __('Yes')]]
    ],
    'transition' => [
        'dbfield' => 'classic_slide_transition',
        'label' => __('Slide Transition'),
        'type' => 'dropdown',
        'default' => 'fade',
        'data' => [
            ['fade', __('Fade')],
            ['slideLeft', __('Slide Left')],
            ['slideRight', __('Slide Right')],
            ['slideUp', __('Slide Up')],
            ['slideDown', __('Slide Down')],
            ['zoomIn', __('Zoom In')],
            ['burn', __('Burn')],
            ['flash', __('Flash')]
        ]
    ],
    'animation' => [
        'dbfield' => 'classic_slide_animation',
        'label' => __('Slide Animation'),
        'type' => 'dropdown',
        'default' => 'kenburns',
        'data' => [
            ['none', __('None')],
            ['kenburns', 'Kenburns'],
            ['kenburnsUp', 'Kenburns Up'],
            ['kenburnsDown', 'Kenburns Down'],
            ['kenburnsLeft', 'Kenburns Left'],
            ['kenburnsRight', 'Kenburns Right'],
            ['kenburnsUpLeft', 'Kenburns Up-Left'],
            ['kenburnsUpRight', 'Kenburns Up-Right'],
            ['kenburnsDownLeft', 'Kenburns Down-Left'],
            ['kenburnsDownRight', 'Kenburns Down-Right'],
        ]
    ],
    'delay' => [
        'dbfield' => 'classic_slide_delay',
        'label' => __('Delay'),
        'type' => 'text',
        'default' => 6000
    ],
    'anggrek_slide_folder' => [
        'dbfield' => 'anggrek_slide_folder',
        'label' => 'Folder Slide (relatif dari root SLiMS, misal images/anggrek_slides). Gunakan menu System → Slide Anggrek untuk memilih folder.',
        'type' => 'text',
        'width' => '60',
        'max' => 120,
        'default' => 'images/anggrek_slides'
    ],
    'anggrek_show_topics' => [
        'dbfield' => 'anggrek_show_topics',
        'label' => 'Bagian Topik / Kategori DDC',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'popular-collection' => [
        'dbfield' => 'classic_popular_collection',
        'label' => __('Popular Collection'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'popular-collection-item' => [
        'dbfield' => 'classic_popular_collection_item',
        'label' => __('Popular Items'),
        'type' => 'text',
        'default' => 6
    ],
    'new-collection' => [
        'dbfield' => 'classic_new_collection',
        'label' => __('New Collection'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'new-collection-item' => [
        'dbfield' => 'classic_new_collection_item',
        'label' => __('New Items'),
        'type' => 'text',
        'default' => 6
    ],
    'top-reader' => [
        'dbfield' => 'classic_top_reader',
        'label' => __('Top Reader'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'anggrek_show_news' => [
        'dbfield' => 'anggrek_show_news',
        'label' => 'Berita & Pengumuman Terbaru di Beranda',
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'map' => [
        'dbfield' => 'classic_map',
        'label' => __('Map'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]]
    ],
    'anggrek_open_hours' => [
        'dbfield' => 'anggrek_open_hours',
        'label' => 'Jam Layanan Perpustakaan',
        'type' => 'text',
        'width' => '100',
        'max' => 200,
        'default' => 'Senin - Kamis: 07.00 - 14.30 WIB | Jumat: 07.00 - 11.30 WIB'
    ],
    'map-link' => [
        'dbfield' => 'classic_map_link',
        'label' => __('Map URL'),
        'type' => 'longtext',
        'default' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d988.0856652924758!2d110.26563591437487!3d-7.859161891705919!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7af919ec8e952f%3A0x131771bb07e6de8a!2sSMP%20Negeri%202%20Pajangan!5e0!3m2!1sid!2sid!4v1732090593792!5m2!1sid!2sid',
        'width' => '100',
        'max' => 1000
    ],
    'map-desc' => [
        'dbfield' => 'classic_map_desc',
        'label' => __('Map Description'),
        'type' => 'ckeditor',
        'default' => 'Perpustakaan Anggrek Bulan adalah Perpustakaan Sekolah yang dikelola oleh SMPN 2 Pajangan.<br />Telp. (0274) 917xxxx<br />Fax. (021) 917xxxx',
    ],
    'fb-link' => [
        'dbfield' => 'classic_fb_link',
        'label' => __('Facebook URL'),
        'type' => 'longtext',
        'default' => 'https://www.facebook.com/groups/senayan.slims',
        'width' => '100',
        'max' => 1000
    ],
    'twitter-link' => [
        'dbfield' => 'classic_twitter_link',
        'label' => __('Twitter URL'),
        'type' => 'longtext',
        'default' => 'https://twitter.com/slims_official',
        'width' => '100',
        'max' => 1000
    ],
    'youtube-link' => [
        'dbfield' => 'classic_youtube_link',
        'label' => __('Youtube URL'),
        'type' => 'longtext',
        'default' => 'https://youtube.com',
        'width' => '100',
        'max' => 1000
    ],
    'instagram-link' => [
        'dbfield' => 'classic_instagram_link',
        'label' => __('Instagram URL'),
        'type' => 'longtext',
        'default' => 'https://instagram.com/slims.sdc',
        'width' => '100',
        'max' => 1000
    ],
    'footer_about_us' => [
        'dbfield' => 'classic_footer_about_us',
        'label' => __('Footer About Us'),
        'type' => 'ckeditor',
        'default' => '<p>Perpustakaan Anggrek Bulan SMP Negeri 2 Pajangan menyediakan layanan peminjaman koleksi cetak, referensi belajar, dan katalog daring (OPAC) bagi seluruh warga sekolah.</p>',
    ],
    'visitor_voice' => [
        'dbfield' => 'visitor_log_voice',
        'label' => __('Visitor log voice'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Enable')], [0, __('Disable')]]
    ],
];
