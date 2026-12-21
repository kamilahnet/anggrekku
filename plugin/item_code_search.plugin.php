<?php
/**
 * Plugin Name: Pencarian Kode Eksemplar
 * Plugin URI: local
 * Description: Mengarahkan pencarian kode eksemplar langsung ke detail bibliografi.
 * Version: 1.0.0
 * Author: Local
 */

if (!isset($_GET['search'])) {
    return;
}

$itemCode = $_GET['item_code'] ?? $_GET['itemcode'] ?? $_GET['keywords'] ?? null;

if (!is_string($itemCode)) {
    return;
}

$itemCode = trim(strip_tags($itemCode));
if ($itemCode === '') {
    return;
}

if (!isset($GLOBALS['dbs']) || !($GLOBALS['dbs'] instanceof mysqli)) {
    return;
}

$dbs = $GLOBALS['dbs'];

try {
    $stmt = $dbs->prepare('SELECT biblio_id FROM item WHERE item_code = ? LIMIT 1');
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('s', $itemCode);
    $stmt->execute();

    $result = $stmt->get_result();
    $record = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!empty($record['biblio_id'])) {
        header('Location: index.php?p=show_detail&id=' . (int)$record['biblio_id']);
        exit;
    }
} catch (Throwable $e) {
    return;
}
