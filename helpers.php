<?php
/**
 * Helper functions for Anggrek Public Template
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

if (!defined('CURRENT_TEMPLATE_DIR')) {
    define('CURRENT_TEMPLATE_DIR', $sysconf['template']['dir'] . '/' . $sysconf['template']['theme'] . '/');
}

if (!function_exists('assets')) {
    function assets($path = '')
    {
        return CURRENT_TEMPLATE_DIR . 'assets/' . $path;
    }
}

require_once __DIR__ . '/compat.inc.php';

if (!function_exists('anggrekSafeColor')) {
    function anggrekSafeColor($color, $fallback)
    {
        $color = trim((string)$color);
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) {
            return $color;
        }
        return $fallback;
    }
}

if (!function_exists('anggrekHexToRgb')) {
    function anggrekHexToRgb($hex, $fallback = '38, 20, 71')
    {
        $hex = ltrim(trim((string)$hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) === 6 && ctype_xdigit($hex)) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
            return "{$r}, {$g}, {$b}";
        }
        return $fallback;
    }
}

if (!function_exists('anggrekRouteEnabled')) {
    function anggrekRouteEnabled($routeKey, $conf = null)
    {
        $tpl = $conf ?? ($GLOBALS['sysconf']['template'] ?? []);
        return (int)($tpl['anggrek_route_' . $routeKey] ?? 1) === 1;
    }
}

if (!function_exists('anggrekIsSearchEnabled')) {
    function anggrekIsSearchEnabled($conf = null)
    {
        return anggrekRouteEnabled('search_list', $conf) || anggrekRouteEnabled('search_grid', $conf);
    }
}

if (!function_exists('anggrekSlideFilesInDir')) {
    function anggrekSlideFilesInDir($dir)
    {
        $found = [];
        if (!is_dir($dir)) {
            return $found;
        }
        $files = @scandir($dir);
        if (!$files) {
            return $found;
        }
        natsort($files);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || substr($file, 0, 1) === '.') {
                continue;
            }
            if (!is_file($dir . '/' . $file)) {
                continue;
            }
            if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $file)) {
                continue;
            }
            $found[] = $file;
        }
        return $found;
    }
}

if (!function_exists('anggrekEnsureSlidesDir')) {
    function anggrekEnsureSlidesDir()
    {
        $slideDir = SB . 'images/anggrek_slides';
        if (!is_dir($slideDir)) {
            @mkdir($slideDir, 0775, true);
        }
        $initMarker = $slideDir . '/.initialized';
        if (is_dir($slideDir) && !file_exists($initMarker)) {
            $seedSource = __DIR__ . '/assets/images';
            for ($i = 1; $i <= 4; $i++) {
                $src = $seedSource . '/slide' . $i . '.jpg';
                $dst = $slideDir . '/slide' . $i . '.jpg';
                if (file_exists($src) && !file_exists($dst)) {
                    @copy($src, $dst);
                }
            }
            @file_put_contents($initMarker, date('Y-m-d H:i:s'));
        }
        return $slideDir;
    }
}

if (!function_exists('anggrekSlideFolder')) {
    /**
     * Folder slide aktif, relatif terhadap root SLiMS (contoh: images/anggrek_slides).
     * Nilai diisi lewat plugin Anggrek Slides (Admin -> System -> Slide Anggrek)
     * atau pengaturan tema anggrek_slide_folder.
     */
    function anggrekSlideFolder()
    {
        $default = 'images/anggrek_slides';
        $picked = trim((string)($GLOBALS['sysconf']['template']['anggrek_slide_folder'] ?? $default));
        $picked = trim(str_replace('\\', '/', $picked), '/');
        if ($picked === '' || $picked === $default) {
            return $default;
        }
        if (strpos($picked, '..') !== false || !preg_match('#^images(/[A-Za-z0-9_\-. ]+)+$#', $picked)) {
            return $default;
        }
        $realRoot = realpath(rtrim(SB, '/\\') . '/images');
        $realDir = realpath(rtrim(SB, '/\\') . '/' . $picked);
        if ($realRoot === false || $realDir === false || !is_dir($realDir)) {
            return $default;
        }
        if (strpos($realDir . DIRECTORY_SEPARATOR, $realRoot . DIRECTORY_SEPARATOR) !== 0) {
            return $default;
        }
        if (count(anggrekSlideFilesInDir($realDir)) === 0) {
            return $default;
        }
        return $picked;
    }
}

if (!function_exists('anggrekGetSlides')) {
    function anggrekGetSlides()
    {
        $folder = anggrekSlideFolder();
        if ($folder === 'images/anggrek_slides') {
            anggrekEnsureSlidesDir();
        }
        $slideDir = rtrim(SB, '/\\') . '/' . $folder;
        $slides = [];
        foreach (anggrekSlideFilesInDir($slideDir) as $file) {
            $full = $slideDir . '/' . $file;
            $urlFolder = implode('/', array_map('rawurlencode', explode('/', $folder)));
            $slides[] = [
                'name' => $file,
                'url' => $urlFolder . '/' . rawurlencode($file) . '?v=' . @filemtime($full),
                'size' => @filesize($full) ?: 0,
            ];
        }
        return $slides;
    }
}

if (!function_exists('getLibraryStats')) {
    function getLibraryStats($dbs)
    {
        $stats = [
            'titles' => 0,
            'items' => 0,
            'members' => 0,
            'visitors' => 0,
        ];
        if (!$dbs) return $stats;

        try {
            $q1 = @$dbs->query("SELECT COUNT(*) FROM biblio WHERE opac_hide < 1");
            if ($q1 && ($r = $q1->fetch_row())) $stats['titles'] = (int)$r[0];
        } catch (\Throwable $e) {}

        try {
            $q2 = @$dbs->query("SELECT COUNT(*) FROM item");
            if ($q2 && ($r = $q2->fetch_row())) $stats['items'] = (int)$r[0];
        } catch (\Throwable $e) {}

        try {
            $q3 = @$dbs->query("SELECT COUNT(*) FROM member");
            if ($q3 && ($r = $q3->fetch_row())) $stats['members'] = (int)$r[0];
        } catch (\Throwable $e) {}

        try {
            $q4 = @$dbs->query("SELECT COUNT(*) FROM visitor_count");
            if ($q4 && ($r = $q4->fetch_row())) $stats['visitors'] = (int)$r[0];
        } catch (\Throwable $e) {}

        return $stats;
    }
}

if (!function_exists('getTodayVisitors')) {
    function getTodayVisitors($dbs, $limit = 60)
    {
        $result = [
            'date' => date('Y-m-d'),
            'total' => 0,
            'names' => [],
        ];
        if (!$dbs) return $result;
        $limit = max(1, (int)$limit);

        try {
            $q = @$dbs->query("SELECT COUNT(*) FROM visitor_count WHERE DATE(checkin_date) = CURDATE()");
            if ($q && ($r = $q->fetch_row())) $result['total'] = (int)$r[0];
        } catch (\Throwable $e) {}

        try {
            $q = @$dbs->query("SELECT member_name FROM visitor_count
                WHERE DATE(checkin_date) = CURDATE()
                ORDER BY visitor_id DESC
                LIMIT {$limit}");
            if ($q) {
                while ($row = $q->fetch_assoc()) {
                    $name = trim((string)($row['member_name'] ?? ''));
                    if ($name !== '') {
                        $result['names'][] = $name;
                    }
                }
            }
        } catch (\Throwable $e) {}

        return $result;
    }
}

if (!function_exists('getLatestNews')) {
    function getLatestNews($dbs, $limit = 3)
    {
        $news = [];
        if (!$dbs) return $news;
        $limit = max(1, (int)$limit);
        $q = false;
        try {
            $sql = "SELECT content_id, content_title, content_path, content_desc, COALESCE(publish_date, DATE(last_update)) AS pub_date
                    FROM content
                    WHERE is_news = 1 AND (is_draft IS NULL OR is_draft = 0)
                    ORDER BY COALESCE(publish_date, last_update) DESC
                    LIMIT {$limit}";
            $q = @$dbs->query($sql);
        } catch (\Throwable $e) {
            $q = false;
        }
        if (!$q) {
            try {
                $sqlFallback = "SELECT content_id, content_title, content_path, content_desc, DATE(last_update) AS pub_date
                                FROM content
                                WHERE is_news = 1
                                ORDER BY last_update DESC
                                LIMIT {$limit}";
                $q = @$dbs->query($sqlFallback);
            } catch (\Throwable $e) {
                $q = false;
            }
        }
        if ($q) {
            while ($row = $q->fetch_assoc()) {
                $news[] = $row;
            }
        }
        return $news;
    }
}

if (!function_exists('anggrekLibinfoInline')) {
    function anggrekLibinfoInline($text)
    {
        $escaped = htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
        return preg_replace_callback('#(https?://[^\s<]+)#i', function ($m) {
            return '<a href="' . $m[1] . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
        }, $escaped);
    }
}

if (!function_exists('anggrekLibinfoFlushList')) {
    function anggrekLibinfoFlushList(&$out, &$items, &$tag)
    {
        if (!$items) {
            return;
        }
        $tag = $tag ?: 'ul';
        $out[] = '<' . $tag . ' class="anggrek-libinfo-list">';
        foreach ($items as $item) {
            $out[] = '<li>' . anggrekLibinfoInline($item) . '</li>';
        }
        $out[] = '</' . $tag . '>';
        $items = [];
        $tag = null;
    }
}

if (!function_exists('anggrekFormatLibinfo')) {
    function anggrekFormatLibinfo($html)
    {
        $html = preg_replace('#<tt>|</tt>#i', '', (string)$html);
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</h[1-6]>|</li>#i', "\n", $html);
        $html = preg_replace('#<[^>]+>#', '', $html);
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = str_replace("\xC2\xA0", ' ', $html);

        $lines = preg_split('/\r\n|\r|\n/', $html);
        $lines = array_values(array_filter(array_map('trim', $lines), function ($line) {
            return $line !== '';
        }));

        $out = [];
        $heroOpen = false;
        $contactOpen = false;
        $sectionOpen = false;
        $section = '';
        $pendingLabel = null;
        $listItems = [];
        $listTag = null;
        $knownHeadings = ['sosial media', 'jam kunjung', 'jam layanan', 'koleksi', 'layanan perpustakaan', 'layanan', 'kontak', 'profil'];

        foreach ($lines as $i => $line) {
            $next = $lines[$i + 1] ?? '';

            $isNumbered = preg_match('/^(\d+)[\.\)]\s+(.*)$/u', $line, $mNum);
            $isBullet = !$isNumbered && preg_match('/^[-•*]\s+(.*)$/u', $line, $mBul);
            if ($isNumbered || $isBullet) {
                $tag = $isNumbered ? 'ol' : 'ul';
                if ($listTag && $listTag !== $tag) {
                    anggrekLibinfoFlushList($out, $listItems, $listTag);
                }
                $listTag = $tag;
                $listItems[] = $isNumbered ? $mNum[2] : $mBul[1];
                continue;
            }

            $lower = mb_strtolower(rtrim($line, " :"), 'UTF-8');
            $isAllCaps = mb_strtoupper($line, 'UTF-8') === $line
                && preg_match('/[A-Z]/', $line)
                && mb_strlen($line, 'UTF-8') >= 4
                && strpos($line, ':') === false;
            $isKnown = in_array($lower, $knownHeadings, true) || mb_strpos($lower, 'visi dan misi') === 0;
            if ($isAllCaps || $isKnown) {
                anggrekLibinfoFlushList($out, $listItems, $listTag);
                $isLibraryName = !$heroOpen && preg_match('/^(perpustakaan|perpus|library)\b/i', $line);
                if ($contactOpen) {
                    $out[] = '</div>';
                    $contactOpen = false;
                }
                if ($sectionOpen) {
                    $out[] = '</section>';
                    $sectionOpen = false;
                }
                if ($isLibraryName) {
                    $out[] = '<div class="anggrek-libinfo-hero">';
                    $out[] = '<h3 class="anggrek-libinfo-name">' . anggrekLibinfoInline(ucwords(mb_strtolower($line, 'UTF-8'))) . '</h3>';
                    $heroOpen = true;
                } else {
                    if ($heroOpen) {
                        $out[] = '</div>';
                        $heroOpen = false;
                    }
                    $out[] = '<section class="anggrek-libinfo-section">';
                    $out[] = '<h4>' . anggrekLibinfoInline(rtrim($line, " :")) . '</h4>';
                    $sectionOpen = true;
                    $section = $lower;
                }
                continue;
            }

            $isUrl = preg_match('#^https?://#i', $line);
            if (!$isUrl && $sectionOpen && mb_strpos($section, 'layanan') !== false) {
                $listTag = 'ul';
                $listItems[] = $line;
                continue;
            }
            anggrekLibinfoFlushList($out, $listItems, $listTag);

            if (!$isUrl && preg_match('/^([^:]{1,40}?)\s*:\s*(.*)$/u', $line, $mL)) {
                $label = trim($mL[1]);
                $value = trim($mL[2]);
                $labelLower = mb_strtolower($label, 'UTF-8');
                if ($value === '' && in_array($labelLower, ['visi', 'misi', 'tujuan', 'moto', 'slogan'], true)) {
                    if ($contactOpen) {
                        $out[] = '</div>';
                        $contactOpen = false;
                    }
                    $out[] = '<h5 class="anggrek-libinfo-subhead">' . anggrekLibinfoInline($label) . '</h5>';
                    continue;
                }
                if ($value === '') {
                    if (preg_match('/^([^:]{1,40}?)\s*:/u', $next) || in_array(mb_strtolower(rtrim($next, " :")), $knownHeadings, true)) {
                        $out[] = '<h5 class="anggrek-libinfo-subhead">' . anggrekLibinfoInline($label) . '</h5>';
                    } else {
                        $pendingLabel = $label;
                    }
                    continue;
                }
                if (!$sectionOpen && !$contactOpen) {
                    $out[] = '<div class="anggrek-libinfo-contact">';
                    $contactOpen = true;
                }
                $out[] = '<div class="anggrek-libinfo-row"><span class="anggrek-libinfo-label">' . anggrekLibinfoInline($label) . '</span><span class="anggrek-libinfo-value">' . anggrekLibinfoInline($value) . '</span></div>';
                continue;
            }

            if ($pendingLabel !== null) {
                if (!$sectionOpen && !$contactOpen) {
                    $out[] = '<div class="anggrek-libinfo-contact">';
                    $contactOpen = true;
                }
                $out[] = '<div class="anggrek-libinfo-row"><span class="anggrek-libinfo-label">' . anggrekLibinfoInline($pendingLabel) . '</span><span class="anggrek-libinfo-value">' . anggrekLibinfoInline($line) . '</span></div>';
                $pendingLabel = null;
                continue;
            }

            if ($sectionOpen) {
                $out[] = '<p>' . anggrekLibinfoInline($line) . '</p>';
            } else {
                $out[] = '<p class="anggrek-libinfo-lead">' . anggrekLibinfoInline($line) . '</p>';
            }
        }

        anggrekLibinfoFlushList($out, $listItems, $listTag);
        if ($contactOpen) {
            $out[] = '</div>';
        }
        if ($sectionOpen) {
            $out[] = '</section>';
        }
        if ($heroOpen) {
            $out[] = '</div>';
        }

        return '<div class="anggrek-libinfo-body">' . implode("\n", $out) . '</div>';
    }
}

if (!function_exists('anggrekFormatHelp')) {
    function anggrekFormatHelp($html)
    {
        $html = preg_replace('#<li[^>]*>#i', "- ", (string)$html);
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</h[1-6]>|</li>|</tr>#i', "\n", $html);
        $html = preg_replace('#<[^>]+>#', '', $html);
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = str_replace("\xC2\xA0", ' ', $html);

        $raw = preg_split('/\r\n|\r|\n/', $html);
        $lines = array_map(function ($line) {
            return trim(preg_replace('/\s+/u', ' ', $line));
        }, $raw);

        $isHeading = function ($line) use ($lines, &$i) {
            if ($line === '' || mb_strlen($line, 'UTF-8') > 64) {
                return false;
            }
            if (preg_match('/[.,;:!?]$/u', $line)) {
                return false;
            }
            if (preg_match('/^(https?:\/\/|[-•*]\s|\d+[\.\)]\s)/i', $line)) {
                return false;
            }
            for ($j = $i + 1, $n = count($lines); $j < $n; $j++) {
                if ($lines[$j] === '') {
                    continue;
                }
                return mb_strlen($lines[$j], 'UTF-8') > 80;
            }
            return false;
        };

        $out = [];
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];
            if ($line === '') {
                continue;
            }
            if ($isHeading($line)) {
                $out[] = '<h3 class="anggrek-help-heading">' . anggrekLibinfoInline($line) . '</h3>';
                continue;
            }
            $para = [$line];
            while ($i + 1 < $count && $lines[$i + 1] !== '' && !$isHeading($lines[$i + 1])) {
                $i++;
                $para[] = $lines[$i];
            }
            $text = implode(' ', $para);
            if (preg_match('/^[-•*]\s+/u', $text)) {
                $out[] = '<p class="anggrek-help-listline">' . anggrekLibinfoInline(preg_replace('/^[-•*]\s+/u', '• ', $text)) . '</p>';
                continue;
            }
            $formatted = anggrekLibinfoInline($text);
            $formatted = preg_replace_callback('#\b[A-Z]{3,}(?:\s+[A-Z]{2,})*(?:\s*\([A-Z][A-Z\s]*\))?#u', function ($m) {
                return '<strong class="anggrek-help-term">' . $m[0] . '</strong>';
            }, $formatted);
            $out[] = '<p>' . $formatted . '</p>';
        }

        return '<div class="anggrek-help-body">' . implode("\n", $out) . '</div>';
    }
}

if (!function_exists('anggrekFormatAbout')) {
    function anggrekFormatAbout($html)
    {
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</h[1-6]>|</li>#i', "\n", (string)$html);
        $html = preg_replace('#<[^>]+>#', '', $html);
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = str_replace("\xC2\xA0", ' ', $html);

        $raw = preg_split('/\r\n|\r|\n/', $html);
        $lines = [];
        foreach ($raw as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        $mainHeadings = ['asal mula', 'mengembangkan senayan', 'model pengembangan senayan', 'fitur senayan', 'roadmap pengembangan senayan'];

        $out = [];
        $sectionOpen = false;
        $listItems = [];
        $listTag = null;
        $listStart = 1;
        $flushList = function () use (&$out, &$listItems, &$listTag, &$listStart) {
            if (!$listItems) {
                $listTag = null;
                $listStart = 1;
                return;
            }
            $startAttr = ($listTag === 'ol' && $listStart > 1) ? ' start="' . (int)$listStart . '"' : '';
            $out[] = '<' . $listTag . ' class="anggrek-about-list"' . $startAttr . '>';
            foreach ($listItems as $item) {
                $out[] = '<li>' . anggrekLibinfoInline($item) . '</li>';
            }
            $out[] = '</' . $listTag . '>';
            $listItems = [];
            $listTag = null;
            $listStart = 1;
        };

        foreach ($lines as $i => $line) {
            $lower = mb_strtolower(rtrim($line, " :"), 'UTF-8');
            $isMain = in_array($lower, $mainHeadings, true);
            $isModule = !$isMain && preg_match('/^Modul\s+/u', $line) && mb_strlen($line, 'UTF-8') <= 90;
            $isSubhead = !$isMain && !$isModule && preg_match('/^Pengembangan\b.*:$/u', $line) && mb_strlen($line, 'UTF-8') <= 80;

            if ($isMain || $isModule || $isSubhead) {
                $flushList();
                if ($isMain) {
                    if ($sectionOpen) {
                        $out[] = '</section>';
                    }
                    $out[] = '<section class="anggrek-about-section">';
                    $out[] = '<h3>' . anggrekLibinfoInline(rtrim($line, " :")) . '</h3>';
                    $sectionOpen = true;
                } elseif ($isSubhead) {
                    $out[] = '<h4 class="anggrek-about-subhead">' . anggrekLibinfoInline(rtrim($line, " :")) . '</h4>';
                } else {
                    $out[] = '<h4 class="anggrek-about-module">' . anggrekLibinfoInline($line) . '</h4>';
                }
                continue;
            }

            if (preg_match('/^[\x{2022}\-*]\s*(.+)$/u', $line, $mBul)) {
                if ($listTag && $listTag !== 'ul') {
                    $flushList();
                }
                $listTag = 'ul';
                $listItems[] = $mBul[1];
                continue;
            }
            if (preg_match('/^(\d+)[.)]\s+(.*)$/u', $line, $mNum)) {
                if ($listTag && $listTag !== 'ol') {
                    $flushList();
                }
                if (!$listTag) {
                    $listStart = (int)$mNum[1];
                }
                $listTag = 'ol';
                $listItems[] = $mNum[2];
                continue;
            }

            $flushList();
            if (!$sectionOpen && $i === 0) {
                $out[] = '<p class="anggrek-about-lead">' . anggrekLibinfoInline($line) . '</p>';
            } else {
                $out[] = '<p>' . anggrekLibinfoInline($line) . '</p>';
            }
        }

        $flushList();
        if ($sectionOpen) {
            $out[] = '</section>';
        }

        return '<div class="anggrek-about-body">' . implode("\n", $out) . '</div>';
    }
}

if (!function_exists('anggrekRenderCitation')) {
    /**
     * Render halaman sitasi (?p=cite) dari template citation milik tema.
     * Dipakai untuk menambal bug core SLiMS 9.4.x/9.5.x pada lib/contents/cite.inc.php
     * yang berisi baris debug `die($name);` (halaman berhenti di nama belakang penulis).
     */
    function anggrekRenderCitation($dbs, $biblioId, $sysconf)
    {
        $biblioId = (int)$biblioId;
        $theme = $sysconf['template']['theme'] ?? 'anggrekV6';
        $style = '<style>'
            . 'body{margin:0;padding:18px 20px;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;font-size:14px;line-height:1.6;color:#1f2937;background:#fff;}'
            . '.citation{margin:0 0 16px;padding:0 0 14px;border-bottom:1px solid #e5e7eb;}'
            . '.citation:last-child{margin-bottom:0;padding-bottom:0;border-bottom:0;}'
            . '.citation h3{margin:0 0 6px;font-size:14px;font-weight:700;color:#261447;}'
            . '.spacer{display:none;}'
            . '</style>';
        $empty = $style;

        if ($biblioId <= 0 || !is_object($dbs) || !class_exists('Biblio')) {
            return $empty . '<div class="alert alert-warning mb-0">' . htmlspecialchars(__('Sorry, citation is not available for this record.'), ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $biblio = new Biblio($dbs, $biblioId);
        $detail = $biblio->detail();
        if (empty($detail) || !is_array($detail)) {
            return $empty . '<div class="alert alert-warning mb-0">' . htmlspecialchars(__('Sorry, citation is not available for this record.'), ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $authors = (isset($detail['authors']) && is_array($detail['authors'])) ? $detail['authors'] : [];
        $title = (string)($detail['title'] ?? '');
        $publish_year = (string)($detail['publish_year'] ?? '');
        $edition = (string)($detail['edition'] ?? '');
        $publish_place = (string)($detail['publish_place'] ?? '');
        $publisher_name = (string)($detail['publisher_name'] ?? '');
        $gmd_name = (string)($detail['gmd_name'] ?? '');

        $author_list = [];
        foreach ($authors as $author) {
            $name = trim((string)($author['author_name'] ?? ''));
            if ($name !== '' && !in_array($name, $author_list, true)) {
                $author_list[] = $name;
            }
        }
        $authors_string = implode(', ', $author_list);

        $dir = SB . 'template' . DS . $theme . DS . 'citation';
        $files = glob($dir . DS . '*_style_template.php');
        if (!$files) {
            $dir = SB . 'template' . DS . 'default' . DS . 'citation';
            $files = glob($dir . DS . '*_style_template.php');
        }
        if (!$files) {
            return $empty . '<div class="alert alert-warning mb-0">' . htmlspecialchars(__('Sorry, no cite template available.'), ENT_QUOTES, 'UTF-8') . '</div>';
        }
        sort($files);

        $out = '';
        foreach ($files as $file) {
            ob_start();
            include $file;
            $out .= ob_get_clean();
        }
        if (trim($out) === '') {
            return $empty . '<div class="alert alert-warning mb-0">' . htmlspecialchars(__('Sorry, no cite template available.'), ENT_QUOTES, 'UTF-8') . '</div>';
        }

        return $style
            . '<div class="anggrek-citation">' . $out . '</div>'
            . '<p class="spacer">&nbsp;</p>';
    }
}

if (!function_exists('getImagePath')) {
    function getImagePath($sysconf, $image, $path = 'docs')
    {
        $image = urlencode((string)$image);
        $images_loc = 'images/' . $path . '/' . $image;
        $img_status = pathinfo('images/' . $path . '/' . $image);
        if (isset($img_status['extension'])) {
            return './lib/minigalnano/createthumb.php?filename=' . urlencode($images_loc) . '&width=120';
        }
        return './lib/minigalnano/createthumb.php?filename=images/default/image.png&width=120';
    }
}

if (!function_exists('truncate')) {
    function truncate($text, $length)
    {
        $length = abs((int)$length);
        $text = strip_tags((string)$text);
        if (mb_strlen($text, 'UTF-8') > $length) {
            $cut = mb_substr($text, 0, $length, 'UTF-8');
            $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($lastSpace !== false) {
                $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
            }
            return $cut . '...';
        }
        return $text;
    }
}

if (!function_exists('getQuery')) {
    function getQuery($key, $optional = '')
    {
        return isset($_GET[$key]) ? utility::filterData($key, 'get', true, true, true) : $optional;
    }
}

$is_login = utility::isMemberLogin();
$member_image_name = isset($_SESSION['m_image']) ? $_SESSION['m_image'] : 'person.png';
$member_image_path = getImagePath($sysconf, $member_image_name, 'persons');
