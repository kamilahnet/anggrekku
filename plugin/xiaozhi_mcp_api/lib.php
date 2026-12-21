<?php
defined('INDEX_AUTH') or die('Direct access not allowed!');

use SLiMS\DB;

function xiaozhi_mcp_default_config(): array
{
    return [
        'enabled' => true,
        'api_key' => '',
        'allow_member_loan_check' => false,
        'allow_visitor_checkin' => true,
        'max_results' => 5,
    ];
}

function xiaozhi_mcp_config_path(): string
{
    return __DIR__ . '/config.data.php';
}

function xiaozhi_mcp_load_config(): array
{
    $defaults = xiaozhi_mcp_default_config();
    $path = xiaozhi_mcp_config_path();
    if (is_file($path)) {
        $loaded = @include $path;
        if (is_array($loaded)) {
            return array_merge($defaults, $loaded);
        }
    }
    return $defaults;
}

function xiaozhi_mcp_save_config(array $cfg): bool
{
    $clean = [
        'enabled' => !empty($cfg['enabled']),
        'api_key' => trim((string)($cfg['api_key'] ?? '')),
        'allow_member_loan_check' => !empty($cfg['allow_member_loan_check']),
        'allow_visitor_checkin' => !empty($cfg['allow_visitor_checkin']),
        'max_results' => max(1, min(10, (int)($cfg['max_results'] ?? 5))),
    ];
    $php = "<?php\ndefined('INDEX_AUTH') or die('Direct access not allowed!');\nreturn " . var_export($clean, true) . ";\n";
    return @file_put_contents(xiaozhi_mcp_config_path(), $php, LOCK_EX) !== false;
}

function xiaozhi_mcp_search_books(\PDO $pdo, string $query, int $limit = 5): array
{
    $q = trim($query);
    if ($q === '') {
        return [];
    }
    $limit = max(1, min(10, $limit));
    $like = '%' . $q . '%';

    $sql = "
        SELECT DISTINCT
            b.biblio_id,
            b.title,
            b.edition,
            b.isbn_issn,
            b.publish_year,
            b.call_number,
            b.classification,
            p.publisher_name
        FROM biblio AS b
        LEFT JOIN mst_publisher AS p ON p.publisher_id = b.publisher_id
        WHERE COALESCE(b.opac_hide, 0) = 0
          AND (
            b.title LIKE :q1
            OR b.isbn_issn LIKE :q2
            OR b.call_number LIKE :q3
            OR EXISTS (
                SELECT 1
                FROM biblio_author AS ba
                INNER JOIN mst_author AS a ON a.author_id = ba.author_id
                WHERE ba.biblio_id = b.biblio_id AND a.author_name LIKE :q4
            )
            OR EXISTS (
                SELECT 1
                FROM biblio_topic AS bt
                INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id
                WHERE bt.biblio_id = b.biblio_id AND t.topic LIKE :q5
            )
          )
        ORDER BY
            CASE WHEN b.title LIKE :q6 THEN 0 ELSE 1 END,
            b.biblio_id DESC
        LIMIT :lim
    ";

    $stmt = $pdo->prepare($sql);
    for ($i = 1; $i <= 6; $i++) {
        $stmt->bindValue(':q' . $i, $like, \PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
    if (!$rows) {
        return [];
    }

    $authorStmt = $pdo->prepare("
        SELECT a.author_name
        FROM biblio_author AS ba
        INNER JOIN mst_author AS a ON a.author_id = ba.author_id
        WHERE ba.biblio_id = :bid
        ORDER BY ba.level ASC, a.author_name ASC
    ");

    $itemStmt = $pdo->prepare("
        SELECT
            i.item_code,
            i.call_number,
            i.site,
            l.location_name,
            s.item_status_name,
            COALESCE(s.no_loan, 0) AS no_loan,
            ln.due_date AS active_due_date
        FROM item AS i
        LEFT JOIN mst_location AS l ON l.location_id = i.location_id
        LEFT JOIN mst_item_status AS s ON s.item_status_id = i.item_status_id
        LEFT JOIN loan AS ln ON ln.item_code = i.item_code AND ln.is_lent = 1 AND ln.is_return = 0
        WHERE i.biblio_id = :bid
        ORDER BY i.item_id ASC
    ");

    $results = [];
    foreach ($rows as $row) {
        $bid = (int)$row['biblio_id'];

        $authorStmt->execute([':bid' => $bid]);
        $authors = $authorStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];

        $itemStmt->execute([':bid' => $bid]);
        $items = $itemStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $total = count($items);
        $available = 0;
        $borrowed = 0;
        $locations = [];
        $callNumbers = [];
        if (!empty($row['call_number'])) {
            $callNumbers[$row['call_number']] = true;
        }

        foreach ($items as $it) {
            if (!empty($it['call_number'])) {
                $callNumbers[$it['call_number']] = true;
            }
            $locParts = [];
            if (!empty($it['location_name'])) {
                $locParts[] = $it['location_name'];
            }
            if (!empty($it['site'])) {
                $locParts[] = 'Rak/Site ' . $it['site'];
            }
            if ($locParts) {
                $locations[implode(' - ', $locParts)] = true;
            }

            if (!empty($it['active_due_date'])) {
                $borrowed++;
            } elseif ((int)$it['no_loan'] === 0) {
                $available++;
            }
        }

        $results[] = [
            'biblio_id' => $bid,
            'title' => (string)$row['title'],
            'authors' => array_values($authors),
            'publisher' => (string)($row['publisher_name'] ?? ''),
            'publish_year' => (string)($row['publish_year'] ?? ''),
            'isbn_issn' => (string)($row['isbn_issn'] ?? ''),
            'call_numbers' => array_keys($callNumbers),
            'locations' => array_keys($locations),
            'total_copies' => $total,
            'available_copies' => $available,
            'borrowed_copies' => $borrowed,
        ];
    }

    return $results;
}

function xiaozhi_mcp_book_detail(\PDO $pdo, int $biblioId = 0, string $itemCode = ''): ?array
{
    if ($biblioId <= 0 && trim($itemCode) !== '') {
        $st = $pdo->prepare('SELECT biblio_id FROM item WHERE item_code = :code LIMIT 1');
        $st->execute([':code' => trim($itemCode)]);
        $biblioId = (int)$st->fetchColumn();
    }
    if ($biblioId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            b.biblio_id,
            b.title,
            b.sor,
            b.edition,
            b.isbn_issn,
            b.publish_year,
            b.collation,
            b.call_number,
            b.classification,
            b.notes,
            p.publisher_name
        FROM biblio AS b
        LEFT JOIN mst_publisher AS p ON p.publisher_id = b.publisher_id
        WHERE b.biblio_id = :bid AND COALESCE(b.opac_hide, 0) = 0
        LIMIT 1
    ");
    $stmt->execute([':bid' => $biblioId]);
    $b = $stmt->fetch(\PDO::FETCH_ASSOC);
    if (!$b) {
        return null;
    }

    $aStmt = $pdo->prepare("
        SELECT a.author_name
        FROM biblio_author AS ba
        INNER JOIN mst_author AS a ON a.author_id = ba.author_id
        WHERE ba.biblio_id = :bid
        ORDER BY ba.level ASC
    ");
    $aStmt->execute([':bid' => $biblioId]);

    $tStmt = $pdo->prepare("
        SELECT t.topic
        FROM biblio_topic AS bt
        INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id
        WHERE bt.biblio_id = :bid
        ORDER BY bt.level ASC
    ");
    $tStmt->execute([':bid' => $biblioId]);

    $iStmt = $pdo->prepare("
        SELECT
            i.item_code,
            i.call_number,
            i.site,
            l.location_name,
            s.item_status_name,
            COALESCE(s.no_loan, 0) AS no_loan,
            ln.due_date
        FROM item AS i
        LEFT JOIN mst_location AS l ON l.location_id = i.location_id
        LEFT JOIN mst_item_status AS s ON s.item_status_id = i.item_status_id
        LEFT JOIN loan AS ln ON ln.item_code = i.item_code AND ln.is_lent = 1 AND ln.is_return = 0
        WHERE i.biblio_id = :bid
        ORDER BY i.item_id ASC
        LIMIT 25
    ");
    $iStmt->execute([':bid' => $biblioId]);
    $rawItems = $iStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

    $items = [];
    foreach ($rawItems as $it) {
        if (!empty($it['due_date'])) {
            $status = 'Dipinjam (jatuh tempo ' . $it['due_date'] . ')';
        } elseif ((int)$it['no_loan'] === 1) {
            $status = !empty($it['item_status_name']) ? $it['item_status_name'] : 'Baca di tempat / tidak dipinjamkan';
        } else {
            $status = 'Tersedia';
        }
        $items[] = [
            'item_code' => (string)$it['item_code'],
            'call_number' => (string)($it['call_number'] ?: $b['call_number']),
            'location' => (string)($it['location_name'] ?? ''),
            'site' => (string)($it['site'] ?? ''),
            'status' => $status,
        ];
    }

    return [
        'biblio_id' => (int)$b['biblio_id'],
        'title' => (string)$b['title'],
        'authors' => $aStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [],
        'topics' => $tStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [],
        'publisher' => (string)($b['publisher_name'] ?? ''),
        'publish_year' => (string)($b['publish_year'] ?? ''),
        'edition' => (string)($b['edition'] ?? ''),
        'isbn_issn' => (string)($b['isbn_issn'] ?? ''),
        'call_number' => (string)($b['call_number'] ?? ''),
        'collation' => (string)($b['collation'] ?? ''),
        'notes' => mb_substr(strip_tags((string)($b['notes'] ?? '')), 0, 300),
        'items' => $items,
    ];
}

function xiaozhi_mcp_member_loans(\PDO $pdo, string $memberId): ?array
{
    $mid = trim($memberId);
    if ($mid === '') {
        return null;
    }

    $mStmt = $pdo->prepare('SELECT member_id, member_name, expire_date, is_pending FROM member WHERE member_id = :mid LIMIT 1');
    $mStmt->execute([':mid' => $mid]);
    $member = $mStmt->fetch(\PDO::FETCH_ASSOC);
    if (!$member) {
        return null;
    }

    $lStmt = $pdo->prepare("
        SELECT
            ln.item_code,
            ln.loan_date,
            ln.due_date,
            ln.renewed,
            b.title
        FROM loan AS ln
        LEFT JOIN item AS i ON i.item_code = ln.item_code
        LEFT JOIN biblio AS b ON b.biblio_id = i.biblio_id
        WHERE ln.member_id = :mid AND ln.is_lent = 1 AND ln.is_return = 0
        ORDER BY ln.due_date ASC
    ");
    $lStmt->execute([':mid' => $mid]);
    $loans = $lStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

    $today = date('Y-m-d');
    $outLoans = [];
    foreach ($loans as $ln) {
        $overdueDays = 0;
        if (!empty($ln['due_date']) && $ln['due_date'] < $today) {
            $overdueDays = (int)floor((strtotime($today) - strtotime($ln['due_date'])) / 86400);
        }
        $outLoans[] = [
            'item_code' => (string)$ln['item_code'],
            'title' => (string)($ln['title'] ?? '-'),
            'loan_date' => (string)$ln['loan_date'],
            'due_date' => (string)$ln['due_date'],
            'overdue_days' => $overdueDays,
        ];
    }

    return [
        'member_id' => (string)$member['member_id'],
        'member_name' => (string)$member['member_name'],
        'expire_date' => (string)$member['expire_date'],
        'is_pending' => (int)$member['is_pending'] === 1,
        'active_loan_count' => count($outLoans),
        'loans' => $outLoans,
    ];
}

function xiaozhi_mcp_library_summary(\PDO $pdo): array
{
    $totalTitles = (int)$pdo->query('SELECT COUNT(*) FROM biblio WHERE COALESCE(opac_hide, 0) = 0')->fetchColumn();
    $totalItems = (int)$pdo->query('SELECT COUNT(*) FROM item')->fetchColumn();
    $activeLoans = (int)$pdo->query('SELECT COUNT(*) FROM loan WHERE is_lent = 1 AND is_return = 0')->fetchColumn();
    $locations = $pdo->query('SELECT location_name FROM mst_location ORDER BY location_name ASC')->fetchAll(\PDO::FETCH_COLUMN) ?: [];
    $newest = $pdo->query('SELECT biblio_id, title, publish_year FROM biblio WHERE COALESCE(opac_hide, 0) = 0 ORDER BY input_date DESC, biblio_id DESC LIMIT 5')->fetchAll(\PDO::FETCH_ASSOC) ?: [];

    return [
        'total_titles' => $totalTitles,
        'total_copies' => $totalItems,
        'currently_borrowed' => $activeLoans,
        'locations' => $locations,
        'newest_titles' => $newest,
    ];
}

function xiaozhi_mcp_is_valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function xiaozhi_mcp_day_bounds(string $date = ''): array
{
    $d = trim($date);
    if ($d === '' || !xiaozhi_mcp_is_valid_date($d)) {
        $d = date('Y-m-d');
    }
    $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
    $next = $dt->modify('+1 day');
    return [
        'date' => $d,
        'start' => $d . ' 00:00:00',
        'end' => $next->format('Y-m-d') . ' 00:00:00',
    ];
}

function xiaozhi_mcp_find_today_checkin(\PDO $pdo, ?string $memberId, string $memberName, array $bounds): ?array
{
    if ($memberId !== null && $memberId !== '') {
        $stmt = $pdo->prepare("
            SELECT visitor_id, member_id, member_name, institution, checkin_date
            FROM visitor_count
            WHERE member_id = :mid AND checkin_date >= :start AND checkin_date < :end
            ORDER BY checkin_date ASC, visitor_id ASC
            LIMIT 1
        ");
        $stmt->execute([
            ':mid' => $memberId,
            ':start' => $bounds['start'],
            ':end' => $bounds['end'],
        ]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    $stmt = $pdo->prepare("
        SELECT visitor_id, member_id, member_name, institution, checkin_date
        FROM visitor_count
        WHERE (member_id IS NULL OR member_id = '')
          AND LOWER(member_name) = LOWER(:mname)
          AND checkin_date >= :start AND checkin_date < :end
        ORDER BY checkin_date ASC, visitor_id ASC
        LIMIT 1
    ");
    $stmt->execute([
        ':mname' => $memberName,
        ':start' => $bounds['start'],
        ':end' => $bounds['end'],
    ]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
    return $row ?: null;
}

function xiaozhi_mcp_search_members(\PDO $pdo, string $query, int $limit = 5): array
{
    $q = trim($query);
    if ($q === '') {
        return [];
    }
    $limit = max(1, min(20, $limit));
    $like = '%' . $q . '%';
    $bounds = xiaozhi_mcp_day_bounds();

    $sql = "
        SELECT
            m.member_id,
            m.member_name,
            m.inst_name,
            m.expire_date,
            m.is_pending,
            mt.member_type_name,
            (
                SELECT vc.checkin_date
                FROM visitor_count AS vc
                WHERE vc.member_id = m.member_id
                  AND vc.checkin_date >= :dstart
                  AND vc.checkin_date < :dend
                ORDER BY vc.checkin_date ASC, vc.visitor_id ASC
                LIMIT 1
            ) AS today_checkin_date
        FROM member AS m
        LEFT JOIN mst_member_type AS mt ON mt.member_type_id = m.member_type_id
        WHERE m.member_id = :exact_id
           OR m.member_id LIKE :q1
           OR m.member_name LIKE :q2
           OR m.inst_name LIKE :q3
        ORDER BY
            CASE
                WHEN m.member_id = :ord_id THEN 0
                WHEN LOWER(m.member_name) = LOWER(:ord_name) THEN 1
                WHEN m.member_name LIKE :ord_prefix THEN 2
                ELSE 3
            END,
            m.member_name ASC
        LIMIT :lim
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':dstart', $bounds['start'], \PDO::PARAM_STR);
    $stmt->bindValue(':dend', $bounds['end'], \PDO::PARAM_STR);
    $stmt->bindValue(':exact_id', $q, \PDO::PARAM_STR);
    $stmt->bindValue(':q1', $like, \PDO::PARAM_STR);
    $stmt->bindValue(':q2', $like, \PDO::PARAM_STR);
    $stmt->bindValue(':q3', $like, \PDO::PARAM_STR);
    $stmt->bindValue(':ord_id', $q, \PDO::PARAM_STR);
    $stmt->bindValue(':ord_name', $q, \PDO::PARAM_STR);
    $stmt->bindValue(':ord_prefix', $q . '%', \PDO::PARAM_STR);
    $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    $today = $bounds['date'];
    $out = [];
    foreach ($rows as $r) {
        $expireDate = (string)($r['expire_date'] ?? '');
        $todayDt = (string)($r['today_checkin_date'] ?? '');
        $out[] = [
            'member_id' => (string)$r['member_id'],
            'member_name' => (string)$r['member_name'],
            'member_type' => (string)($r['member_type_name'] ?? ''),
            'institution' => (string)($r['inst_name'] ?? ''),
            'expire_date' => $expireDate,
            'is_expired' => ($expireDate !== '' && $expireDate < $today),
            'is_pending' => (int)($r['is_pending'] ?? 0) === 1,
            'checked_in_today' => $todayDt !== '',
            'today_checkin_time' => $todayDt !== '' ? substr($todayDt, 11, 5) : '',
        ];
    }
    return $out;
}

function xiaozhi_mcp_checkin_visitor(\PDO $pdo, array $input): array
{
    $memberId = trim((string)($input['member_id'] ?? ''));
    $name = trim((string)($input['name'] ?? ''));
    $institution = trim((string)($input['institution'] ?? ''));
    $allowGuest = !empty($input['allow_guest']);

    if ($memberId === '' && $name === '') {
        return [
            'ok' => false,
            'code' => 'missing_input',
            'error' => 'Sebutkan member_id/NIS atau nama siswa untuk mencatat absensi.',
        ];
    }

    $bounds = xiaozhi_mcp_day_bounds();
    $today = $bounds['date'];
    $resolvedMember = null;

    if ($memberId !== '') {
        $st = $pdo->prepare("
            SELECT m.member_id, m.member_name, m.inst_name, m.expire_date, m.is_pending, mt.member_type_name
            FROM member AS m
            LEFT JOIN mst_member_type AS mt ON mt.member_type_id = m.member_type_id
            WHERE m.member_id = :mid
            LIMIT 1
        ");
        $st->execute([':mid' => $memberId]);
        $resolvedMember = $st->fetch(\PDO::FETCH_ASSOC) ?: null;

        if (!$resolvedMember && !$allowGuest) {
            $suggestions = xiaozhi_mcp_search_members($pdo, $name !== '' ? $name : $memberId, 5);
            return [
                'ok' => false,
                'code' => 'member_not_found',
                'error' => "Anggota/siswa dengan ID '$memberId' tidak ditemukan di SLiMS.",
                'suggestions' => $suggestions,
            ];
        }
    } else {
        $matches = xiaozhi_mcp_search_members($pdo, $name, 10);
        $exactMatches = [];
        $nameLower = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        foreach ($matches as $cand) {
            $candLower = function_exists('mb_strtolower') ? mb_strtolower($cand['member_name'], 'UTF-8') : strtolower($cand['member_name']);
            if ($candLower === $nameLower) {
                $exactMatches[] = $cand;
            }
        }

        if (count($exactMatches) === 1) {
            $picked = $exactMatches[0];
        } elseif (count($matches) === 1) {
            $picked = $matches[0];
        } elseif (count($matches) > 1) {
            $cands = count($exactMatches) > 1 ? $exactMatches : array_slice($matches, 0, 5);
            return [
                'ok' => false,
                'code' => 'ambiguous_member',
                'needs_disambiguation' => true,
                'query' => $name,
                'candidates' => $cands,
                'error' => "Ditemukan " . count($cands) . " anggota dengan nama mirip '$name'. Mohon konfirmasi NIS/member_id atau nama lengkapnya.",
            ];
        } else {
            $picked = null;
        }

        if ($picked !== null) {
            $resolvedMember = [
                'member_id' => $picked['member_id'],
                'member_name' => $picked['member_name'],
                'inst_name' => $picked['institution'],
                'expire_date' => $picked['expire_date'],
                'is_pending' => $picked['is_pending'] ? 1 : 0,
                'member_type_name' => $picked['member_type'],
            ];
        } elseif (!$allowGuest) {
            return [
                'ok' => false,
                'code' => 'member_not_found',
                'error' => "Siswa/anggota bernama '$name' tidak ditemukan di SLiMS. Coba sebutkan NIS/member_id atau ejaan lain.",
            ];
        }
    }

    if ($resolvedMember === null) {
        if ($name === '') {
            $name = $memberId;
        }
        if ($institution === '') {
            return [
                'ok' => false,
                'code' => 'institution_required',
                'error' => 'Untuk absensi tamu non-anggota, isi parameter institusi/kelas.',
            ];
        }
    }

    $inTx = false;
    try {
        $inTx = $pdo->beginTransaction();
    } catch (\Throwable $ignored) {
        $inTx = false;
    }

    try {
        if ($resolvedMember !== null) {
            $mid = (string)$resolvedMember['member_id'];
            $mname = (string)$resolvedMember['member_name'];
            $instVal = trim((string)($resolvedMember['inst_name'] ?? ''));
            $instDb = $instVal !== '' ? $instVal : null;
            $expireDate = (string)($resolvedMember['expire_date'] ?? '');
            $isExpired = ($expireDate !== '' && $expireDate < $today);
            $isPending = (int)($resolvedMember['is_pending'] ?? 0) === 1;
            $mtype = (string)($resolvedMember['member_type_name'] ?? '');

            $existing = xiaozhi_mcp_find_today_checkin($pdo, $mid, $mname, $bounds);
            if ($existing) {
                if ($inTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }
                $cDate = (string)$existing['checkin_date'];
                $cTime = substr($cDate, 11, 5);
                return [
                    'ok' => true,
                    'recorded' => false,
                    'already_checked_in' => true,
                    'date' => $today,
                    'visitor_id' => (int)$existing['visitor_id'],
                    'checkin_date' => $cDate,
                    'checkin_time' => $cTime,
                    'is_guest' => false,
                    'member_id' => $mid,
                    'member_name' => $mname,
                    'member_type' => $mtype,
                    'institution' => (string)($instDb ?? ''),
                    'is_expired' => $isExpired,
                    'is_pending' => $isPending,
                    'message' => "$mname sudah absen hari ini pada pukul $cTime.",
                ];
            }

            $nowStr = date('Y-m-d H:i:s');
            $ins = $pdo->prepare("
                INSERT INTO visitor_count (member_id, member_name, institution, room_code, checkin_date)
                VALUES (:mid, :mname, :inst, NULL, :dt)
            ");
            $ins->execute([
                ':mid' => $mid,
                ':mname' => $mname,
                ':inst' => $instDb,
                ':dt' => $nowStr,
            ]);
            $vid = (int)$pdo->lastInsertId();
            if ($inTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            $cTime = substr($nowStr, 11, 5);
            return [
                'ok' => true,
                'recorded' => true,
                'already_checked_in' => false,
                'date' => $today,
                'visitor_id' => $vid,
                'checkin_date' => $nowStr,
                'checkin_time' => $cTime,
                'is_guest' => false,
                'member_id' => $mid,
                'member_name' => $mname,
                'member_type' => $mtype,
                'institution' => (string)($instDb ?? ''),
                'is_expired' => $isExpired,
                'is_pending' => $isPending,
                'message' => "Absensi $mname (ID $mid) berhasil dicatat pada pukul $cTime.",
            ];
        }

        $existingGuest = xiaozhi_mcp_find_today_checkin($pdo, null, $name, $bounds);
        if ($existingGuest) {
            if ($inTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
            $cDate = (string)$existingGuest['checkin_date'];
            $cTime = substr($cDate, 11, 5);
            return [
                'ok' => true,
                'recorded' => false,
                'already_checked_in' => true,
                'date' => $today,
                'visitor_id' => (int)$existingGuest['visitor_id'],
                'checkin_date' => $cDate,
                'checkin_time' => $cTime,
                'is_guest' => true,
                'member_id' => '',
                'member_name' => (string)$existingGuest['member_name'],
                'member_type' => 'Tamu',
                'institution' => (string)($existingGuest['institution'] ?? ''),
                'is_expired' => false,
                'is_pending' => false,
                'message' => "Tamu {$existingGuest['member_name']} sudah absen hari ini pada pukul $cTime.",
            ];
        }

        $nowStr = date('Y-m-d H:i:s');
        $ins = $pdo->prepare("
            INSERT INTO visitor_count (member_id, member_name, institution, room_code, checkin_date)
            VALUES (NULL, :mname, :inst, NULL, :dt)
        ");
        $ins->execute([
            ':mname' => $name,
            ':inst' => $institution,
            ':dt' => $nowStr,
        ]);
        $vid = (int)$pdo->lastInsertId();
        if ($inTx && $pdo->inTransaction()) {
            $pdo->commit();
        }
        $cTime = substr($nowStr, 11, 5);
        return [
            'ok' => true,
            'recorded' => true,
            'already_checked_in' => false,
            'date' => $today,
            'visitor_id' => $vid,
            'checkin_date' => $nowStr,
            'checkin_time' => $cTime,
            'is_guest' => true,
            'member_id' => '',
            'member_name' => $name,
            'member_type' => 'Tamu',
            'institution' => $institution,
            'is_expired' => false,
            'is_pending' => false,
            'message' => "Absensi tamu $name ($institution) berhasil dicatat pada pukul $cTime.",
        ];
    } catch (\Throwable $e) {
        if ($inTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function xiaozhi_mcp_attendance_report(\PDO $pdo, string $date = '', string $query = '', int $limit = 15): array
{
    $bounds = xiaozhi_mcp_day_bounds($date);
    $q = trim($query);
    $limit = max(1, min(50, $limit));

    $sumStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_visits,
            COUNT(DISTINCT NULLIF(member_id, '')) AS unique_members,
            SUM(CASE WHEN member_id IS NULL OR member_id = '' THEN 1 ELSE 0 END) AS guest_visits
        FROM visitor_count
        WHERE checkin_date >= :start AND checkin_date < :end
    ");
    $sumStmt->execute([':start' => $bounds['start'], ':end' => $bounds['end']]);
    $sum = $sumStmt->fetch(\PDO::FETCH_ASSOC) ?: [];

    $typeStmt = $pdo->prepare("
        SELECT
            COALESCE(NULLIF(mt.member_type_name, ''), CASE WHEN vc.member_id IS NULL OR vc.member_id = '' THEN 'Tamu' ELSE 'Anggota' END) AS member_type,
            COUNT(*) AS total
        FROM visitor_count AS vc
        LEFT JOIN member AS m ON m.member_id = vc.member_id
        LEFT JOIN mst_member_type AS mt ON mt.member_type_id = m.member_type_id
        WHERE vc.checkin_date >= :start AND vc.checkin_date < :end
        GROUP BY member_type
        ORDER BY total DESC, member_type ASC
    ");
    $typeStmt->execute([':start' => $bounds['start'], ':end' => $bounds['end']]);
    $byType = [];
    foreach ($typeStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $tr) {
        $byType[] = [
            'member_type' => (string)$tr['member_type'],
            'count' => (int)$tr['total'],
        ];
    }

    $whereExtra = '';
    if ($q !== '') {
        $whereExtra = ' AND (vc.member_id = :q_id OR vc.member_id LIKE :q1 OR vc.member_name LIKE :q2 OR vc.institution LIKE :q3)';
    }
    $listSql = "
        SELECT
            vc.visitor_id,
            vc.member_id,
            vc.member_name,
            vc.institution,
            vc.checkin_date,
            mt.member_type_name
        FROM visitor_count AS vc
        LEFT JOIN member AS m ON m.member_id = vc.member_id
        LEFT JOIN mst_member_type AS mt ON mt.member_type_id = m.member_type_id
        WHERE vc.checkin_date >= :start AND vc.checkin_date < :end
        $whereExtra
        ORDER BY vc.checkin_date DESC, vc.visitor_id DESC
        LIMIT :lim
    ";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->bindValue(':start', $bounds['start'], \PDO::PARAM_STR);
    $listStmt->bindValue(':end', $bounds['end'], \PDO::PARAM_STR);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $listStmt->bindValue(':q_id', $q, \PDO::PARAM_STR);
        $listStmt->bindValue(':q1', $like, \PDO::PARAM_STR);
        $listStmt->bindValue(':q2', $like, \PDO::PARAM_STR);
        $listStmt->bindValue(':q3', $like, \PDO::PARAM_STR);
    }
    $listStmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
    $listStmt->execute();

    $records = [];
    foreach ($listStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $r) {
        $dtStr = (string)$r['checkin_date'];
        $records[] = [
            'visitor_id' => (int)$r['visitor_id'],
            'member_id' => (string)($r['member_id'] ?? ''),
            'member_name' => (string)$r['member_name'],
            'member_type' => (string)($r['member_type_name'] ?? (($r['member_id'] ?? '') === '' ? 'Tamu' : '')),
            'institution' => (string)($r['institution'] ?? ''),
            'checkin_date' => $dtStr,
            'checkin_time' => substr($dtStr, 11, 5),
        ];
    }

    return [
        'date' => $bounds['date'],
        'query' => $q,
        'total_visits' => (int)($sum['total_visits'] ?? 0),
        'unique_members' => (int)($sum['unique_members'] ?? 0),
        'guest_visits' => (int)($sum['guest_visits'] ?? 0),
        'by_type' => $byType,
        'returned_count' => count($records),
        'records' => $records,
    ];
}
