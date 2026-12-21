<?php
/**
 * Cadangan minimal untuk PEAR_Exception bila paket PEAR tidak terpasang di server.
 * Hanya dipakai jika PEAR/Exception.php tidak ditemukan.
 */

if (!class_exists('PEAR_Exception', false)) {
    class PEAR_Exception extends Exception
    {
        public function __construct($message = '', $code = 0, $previous = null)
        {
            if (is_object($code) && $code instanceof Throwable) {
                $previous = $code;
                $code = 0;
            }
            parent::__construct(
                is_string($message) ? $message : '',
                (int)$code,
                ($previous instanceof Throwable) ? $previous : null
            );
        }
    }
}
