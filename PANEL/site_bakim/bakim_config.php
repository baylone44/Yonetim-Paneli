<?php
/**
 * Bakim Komuta Merkezi - OYUNCU SITESI ayarlari.
 * Bu 4 dosyayi sitenin ana dizinine (index.php'nin yanina) kopyalayin.
 */
// Admin panelinin herkese acik durum adresi (panel > Bakim sayfasindaki "Durum adresi")
define('BAKIM_PANEL_URL', 'http://localhost/BakimApi/Durum');
// Panel > Bakim > "Site anahtari" (beyaz listedeki IP'lerin siteyi gorebilmesi icin)
define('BAKIM_SITE_KEY', 'PANELDEKI_SITE_ANAHTARINI_YAPISTIRIN');
// Site adi / logo (bakim ekraninda gorunur)
define('BAKIM_SITE_ADI', 'Makan 2');
// Cloudflare/proxy arkasindaysaniz gercek IP basligi, ornegin 'HTTP_CF_CONNECTING_IP'. Bos = REMOTE_ADDR
define('BAKIM_IP_BASLIK', '');
// Panel ulasilamazsa: false = site normal acik kalir (onerilen), true = bakim ekrani gosterilir
define('BAKIM_PANEL_YOKSA_KAPAT', false);
