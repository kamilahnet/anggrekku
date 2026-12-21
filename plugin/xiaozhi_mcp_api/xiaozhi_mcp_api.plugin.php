<?php
/**
 * Plugin Name: Xiaozhi MCP API
 * Plugin URI: https://github.com/slims/slims9_bulian
 * Description: Endpoint JSON read & write untuk menghubungkan katalog, sirkulasi, dan absensi pengunjung/siswa SLiMS 9 ke server MCP Xiaozhi AI.
 * Version: 1.1.0
 * Author: CLOVA Xiaozhi Integration
 */

if (!defined('INDEX_AUTH')) {
    die('Direct access not allowed!');
}

use SLiMS\Plugins;

$plugin = Plugins::getInstance();

// Endpoint JSON (read & write terbatas via POST) diakses lewat: /index.php?p=xiaozhi-mcp-api
$plugin->registerMenu('opac', 'xiaozhi-mcp-api', __DIR__ . '/api.php');

// Menu pengaturan & pengujian di panel Admin: System -> Xiaozhi MCP API
$plugin->registerMenu('system', 'Xiaozhi MCP API', __DIR__ . '/admin.php');
