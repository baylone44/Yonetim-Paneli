<?php
// P2P sabitleri writable/server_config.php dosyasindan gelir (Ayarlar > P2P ve Kurulum sihirbazi yazar).
$__p2p = ServerConfig::load();
define('p2pStatus',      (int) $__p2p['p2pStatus']);
define('p2pHost',        $__p2p['p2pHost']);
define('p2pPassword',    $__p2p['p2pPassword']);
define('p2pPorts',       array_values((array) $__p2p['p2pPorts']));
define('p2pStatistics',  (int) $__p2p['p2pStatistics']);
define('p2pChannel',     array_values((array) $__p2p['p2pChannel']));
