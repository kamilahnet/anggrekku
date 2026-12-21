<?php
defined('INDEX_AUTH') or die('Direct access not allowed!');

use SLiMS\DB;

require_once __DIR__ . '/lib.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$cfg = xiaozhi_mcp_load_config();
if (empty($cfg['enabled'])) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => 'Plugin Xiaozhi MCP API sedang dinonaktifkan di SLiMS.',
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$expectedKey = trim((string)($cfg['api_key'] ?? ''));
if ($expectedKey !== '') {
    $provided = '';
    if (!empty($_SERVER['HTTP_X_API_KEY'])) {
        $provided = trim((string)$_SERVER['HTTP_X_API_KEY']);
    } elseif (!empty($_GET['api_key'])) {
        $provided = trim((string)$_GET['api_key']);
    }
    if ($provided === '' || !hash_equals($expectedKey, $provided)) {
        http_response_code(401);
        echo json_encode([
            'ok' => false,
            'error' => 'API key tidak valid atau belum dikirim.',
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

$action = trim((string)($_GET['action'] ?? 'library_summary'));

try {
    $pdo = DB::getInstance();
    if ($pdo instanceof \PDO) {
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    }

    switch ($action) {
        case 'search_books':
            $q = trim((string)($_GET['q'] ?? ''));
            $limit = (int)($_GET['limit'] ?? ($cfg['max_results'] ?? 5));
            $limit = max(1, min((int)($cfg['max_results'] ?? 5), $limit));
            if ($q === '') {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Parameter q (kata kunci buku) wajib diisi.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $books = xiaozhi_mcp_search_books($pdo, $q, $limit);
            echo json_encode([
                'ok' => true,
                'query' => $q,
                'count' => count($books),
                'books' => $books,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'book_detail':
            $bid = (int)($_GET['biblio_id'] ?? 0);
            $code = trim((string)($_GET['item_code'] ?? ''));
            $detail = xiaozhi_mcp_book_detail($pdo, $bid, $code);
            if (!$detail) {
                http_response_code(404);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Buku tidak ditemukan.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            echo json_encode([
                'ok' => true,
                'book' => $detail,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'check_member_loans':
            if (empty($cfg['allow_member_loan_check'])) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Pengecekan pinjaman anggota dimatikan di pengaturan plugin Xiaozhi MCP API.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $mid = trim((string)($_GET['member_id'] ?? ''));
            if ($mid === '') {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Parameter member_id wajib diisi.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $info = xiaozhi_mcp_member_loans($pdo, $mid);
            if (!$info) {
                http_response_code(404);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Anggota dengan ID tersebut tidak ditemukan.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            echo json_encode([
                'ok' => true,
                'member' => $info,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'library_summary':
            $summary = xiaozhi_mcp_library_summary($pdo);
            echo json_encode([
                'ok' => true,
                'summary' => $summary,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'search_members':
            if (empty($cfg['allow_visitor_checkin'])) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Fitur absensi & pencarian anggota dimatikan di pengaturan plugin Xiaozhi MCP API.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $q = trim((string)($_GET['q'] ?? ''));
            $limit = (int)($_GET['limit'] ?? ($cfg['max_results'] ?? 5));
            $limit = max(1, min(20, $limit));
            if ($q === '') {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Parameter q (nama atau ID anggota) wajib diisi.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $members = xiaozhi_mcp_search_members($pdo, $q, $limit);
            echo json_encode([
                'ok' => true,
                'query' => $q,
                'count' => count($members),
                'members' => $members,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'attendance_report':
            if (empty($cfg['allow_visitor_checkin'])) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Fitur absensi pengunjung dimatikan di pengaturan plugin Xiaozhi MCP API.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $date = trim((string)($_GET['date'] ?? ''));
            if ($date !== '' && !xiaozhi_mcp_is_valid_date($date)) {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Parameter date harus berformat YYYY-MM-DD.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $q = trim((string)($_GET['q'] ?? ''));
            $limit = max(1, min(50, (int)($_GET['limit'] ?? 15)));
            $report = xiaozhi_mcp_attendance_report($pdo, $date, $q, $limit);
            echo json_encode([
                'ok' => true,
                'report' => $report,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'checkin_visitor':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                http_response_code(405);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Endpoint checkin_visitor wajib menggunakan metode HTTP POST.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            if (empty($cfg['allow_visitor_checkin'])) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Fitur tulis absensi siswa dimatikan di pengaturan plugin Xiaozhi MCP API.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $rawBody = file_get_contents('php://input');
            $jsonBody = is_string($rawBody) && trim($rawBody) !== '' ? json_decode($rawBody, true) : null;
            $payload = is_array($jsonBody) ? array_merge($_POST, $jsonBody) : $_POST;
            $input = [
                'member_id' => $payload['member_id'] ?? '',
                'name' => $payload['name'] ?? ($payload['nama'] ?? ''),
                'institution' => $payload['institution'] ?? ($payload['institusi'] ?? ''),
                'allow_guest' => !empty($payload['allow_guest']) || !empty($payload['konfirmasi_tamu']),
            ];
            $res = xiaozhi_mcp_checkin_visitor($pdo, $input);
            if (empty($res['ok'])) {
                $code = (string)($res['code'] ?? '');
                if ($code === 'member_not_found') {
                    http_response_code(404);
                } elseif ($code === 'ambiguous_member') {
                    http_response_code(409);
                } else {
                    http_response_code(400);
                }
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => 'Action tidak dikenal.',
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Kesalahan query database SLiMS: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}

exit();
