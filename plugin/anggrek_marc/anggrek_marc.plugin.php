<?php
/**
 * Plugin Name: Anggrek MARC Download
 * Plugin URI: local
 * Description: Menyediakan unduhan file MARC (.mrc) per judul di OPAC lewat index.php?p=marc-download&id=NOMOR.
 * Version: 1.0.0
 * Author: Local
 */

if (!defined('INDEX_AUTH')) {
    die('Direct access not allowed!');
}

use SLiMS\Plugins;

$plugin = Plugins::getInstance();

// Halaman OPAC: index.php?p=marc-download&id=NOMOR
$plugin->registerMenu('opac', 'marc-download', __DIR__ . '/download.php');
