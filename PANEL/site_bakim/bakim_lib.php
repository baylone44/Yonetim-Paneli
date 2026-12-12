<?php
require_once __DIR__ . '/bakim_config.php';

function bakim_ip() {
    if (BAKIM_IP_BASLIK !== '' && !empty($_SERVER[BAKIM_IP_BASLIK])) {
        return trim(explode(',', $_SERVER[BAKIM_IP_BASLIK])[0]);
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
}

/** Panelden bakim durumunu ceker (kisa sure onbellekli). Hata: null */
function bakim_durum($ip = '') {
    $cache = rtrim(sys_get_temp_dir(), '/\\') . '/bakim_' . md5(BAKIM_PANEL_URL . '|' . $ip) . '.json';
    if (is_file($cache) && time() - filemtime($cache) < 8) {
        $j = json_decode((string)@file_get_contents($cache), true);
        if (is_array($j)) return $j;
    }
    $url = BAKIM_PANEL_URL . (strpos(BAKIM_PANEL_URL, '?') === false ? '?' : '&');
    if ($ip !== '') $url .= 'ip=' . rawurlencode($ip) . '&key=' . rawurlencode(BAKIM_SITE_KEY);
    $ctx = stream_context_create(array('http' => array('timeout' => 3, 'ignore_errors' => true)));
    $raw = @file_get_contents($url, false, $ctx);
    $j = $raw ? json_decode($raw, true) : null;
    if (!is_array($j) || !isset($j['aktif'])) return is_file($cache) ? json_decode((string)@file_get_contents($cache), true) : null;
    @file_put_contents($cache, json_encode($j), LOCK_EX);
    return $j;
}

/** true => bu ziyaretci icin bakim ekrani gosterilmeli */
function bakim_engelli($d, $ip) {
    if ($d === null) return BAKIM_PANEL_YOKSA_KAPAT;
    if (empty($d['aktif'])) return false;
    return empty($d['izinli']);
}
