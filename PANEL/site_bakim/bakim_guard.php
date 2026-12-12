<?php
/**
 * Sitenin HER sayfasinin en basina ekleyin (index.php'nin ilk satirlarina):
 *     require __DIR__ . '/bakim_guard.php';
 * Bakim acikken beyaz listede olmayan ziyaretciler bakim ekranini (HTTP 503) gorur.
 */
require_once __DIR__ . '/bakim_lib.php';
(function () {
    $ip = bakim_ip();
    $d = bakim_durum($ip);
    if (bakim_engelli($d, $ip)) {
        $GLOBALS['BAKIM_DURUM'] = $d;
        require __DIR__ . '/bakim.php';
        exit;
    }
})();
