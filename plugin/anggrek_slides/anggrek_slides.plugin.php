<?php
/**
 * Plugin Name: Anggrek Slides
 * Plugin URI: local
 * Description: Memilih folder gambar di dalam folder images/ sebagai sumber slide tema Anggrek (Admin -> System -> Slide Anggrek).
 * Version: 1.0.0
 * Author: Local
 */

if (!defined('INDEX_AUTH')) {
    die('Direct access not allowed!');
}

use SLiMS\Plugins;

$plugin = Plugins::getInstance();

// Menu pengaturan di panel Admin: System -> Slide Anggrek
$plugin->registerMenu('system', 'Slide Anggrek', __DIR__ . '/admin.php');
