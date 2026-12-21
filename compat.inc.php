<?php
/**
 * Berkas kompatibilitas tema Anggrek.
 * Dimuat PALING AWAL (sebelum pemakaian API SLiMS 9.6+) agar
 * tema tetap jalan di SLiMS versi lama / PHP 7.4.
 * Aman diakses langsung: hanya mendefinisikan fungsi & kelas.
 */

/**
 * ============================================================
 *  LAPISAN KOMPATIBILITAS (untuk SLiMS versi lama / PHP 7.4)
 * ============================================================
 *  Tema anggrek aslinya memakai API SLiMS 9.6+:
 *    \SLiMS\Filesystems\Storage::images()  -> melempar Exception
 *                                             bila disk "images" tidak
 *                                             terdaftar di config/filesystem.php
 *    \SLiMS\Opac::filterPath()
 *    \SLiMS\Plugins::CONTENT_BEFORE_LOAD
 *  Shim di bawah membuat tema tetap jalan di instalasi lama.
 */

// Polyfill PHP 8.0 untuk PHP 7.4
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        $needle = (string)$needle;
        return $needle === '' || strncmp((string)$haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        $needle = (string)$needle;
        if ($needle === '') return true;
        $haystack = (string)$haystack;
        return substr($haystack, -strlen($needle)) === $needle;
    }
}
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        $needle = (string)$needle;
        return $needle === '' || strpos((string)$haystack, $needle) !== false;
    }
}
if (!function_exists('v')) {
    function v($path)
    {
        return $path;
    }
}

/**
 * Objek pengganti $imagesDisk->isExists() ala Storage::images().
 * Menjawab berdasarkan berkas nyata di folder images/.
 */
if (!class_exists('AnggrekImagesFallback')) {
    class AnggrekImagesFallback
    {
        public function isExists($path = '')
        {
            $path = ltrim((string)$path, '/');
            $root = defined('SB') ? SB : dirname(__DIR__, 2) . '/';
            if ($path !== '' && is_file($root . 'images/' . $path)) {
                return true;
            }
            // coba relatif terhadap direktori aplikasi
            if ($path !== '' && is_file(rtrim($root, '/') . '/' . $path)) {
                return true;
            }
            return false;
        }

        public function __call($name, $args)
        {
            return false;
        }
    }
}

/**
 * Kembalikan objek images: pakai Storage asli bila tersedia & tidak melempar,
 * selain itu jatuh ke fallback. TIDAK pernah melempar Exception.
 */
if (!function_exists('anggrekImages')) {
    function anggrekImages()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        // Coba API resmi SLiMS 9.6+
        if (class_exists('\SLiMS\Filesystems\Storage')) {
            try {
                $disk = \SLiMS\Filesystems\Storage::images();
                if (is_object($disk) && method_exists($disk, 'isExists')) {
                    $cached = $disk;
                    return $cached;
                }
            } catch (\Throwable $e) {
                // disk belum terdaftar -> pakai fallback
            }
        }
        $cached = new AnggrekImagesFallback();
        return $cached;
    }
}

/**
 * Pengganti \SLiMS\Opac::filterPath() untuk versi lama.
 */
if (!function_exists('anggrekFilterPath')) {
    function anggrekFilterPath($path)
    {
        $path = (string)$path;
        if (class_exists('\SLiMS\Opac') && method_exists('\SLiMS\Opac', 'filterPath')) {
            return \SLiMS\Opac::filterPath($path);
        }
        // Fallback: bersihkan agar aman dipakai di perbandingan/filename
        return preg_replace('/[^A-Za-z0-9_\-]/', '', $path);
    }
}

/**
 * Polyfill __() bila gettext/helper SLiMS belum tersedia saat tinfo dimuat.
 * (Di instalasi normal fungsi ini sudah ada; ini hanya jaring pengaman.)
 */
if (!function_exists('__')) {
    function __($text)
    {
        return $text;
    }
}
