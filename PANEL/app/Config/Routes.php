<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php'))
{
	require SYSTEMPATH . 'Config/Routes.php';
}

/**
* --------------------------------------------------------------------
* Router Setup
* --------------------------------------------------------------------
*/
$routes->setDefaultNamespace('App\Controllers');

$routes->setDefaultController('GirisYap');
$routes->setDefaultMethod('Index');
$routes->setTranslateURIDashes(false);
$routes->set404Override('App\Controllers\Yonlendir::Index');
$routes->setAutoRoute(true);
/* PANEL_ESYA_ACIKLAMA_ROUTES */
$routes->match(['get', 'post'], 'Esya/AciklamaGet', 'Esya::AciklamaGet');
$routes->match(['get', 'post'], 'Esya/AciklamaKaydet', 'Esya::AciklamaKaydet');
$routes->match(['get', 'post'], 'Esya/AciklamaCek', 'Esya::AciklamaCek');
$routes->match(['get', 'post'], 'esya/AciklamaGet', 'Esya::AciklamaGet');
$routes->match(['get', 'post'], 'esya/AciklamaKaydet', 'Esya::AciklamaKaydet');
$routes->match(['get', 'post'], 'esya/AciklamaCek', 'Esya::AciklamaCek');
/* /PANEL_ESYA_ACIKLAMA_ROUTES */


/*
* --------------------------------------------------------------------
* Route Definitions
* --------------------------------------------------------------------
*/

// We get a performance increase by specifying the default
// route since we don't have to scan directories.
// 
// cursor explicit routes
$routes->match(['get','post'], 'SandikIcerik', 'SandikIcerik::Index');
$routes->match(['get','post'], 'SandikIcerik/Index', 'SandikIcerik::Index');
$routes->match(['get','post'], 'SandikIcerik/index', 'SandikIcerik::Index');
$routes->get('SandikIcerik/Liste', 'SandikIcerik::Liste');
$routes->get('SandikIcerik/Icerik', 'SandikIcerik::Icerik');
$routes->get('SandikIcerik/ItemAra', 'SandikIcerik::ItemAra');
$routes->post('SandikIcerik/Kaydet', 'SandikIcerik::Kaydet');
// Harita Yonetimi
$routes->match(['get','post'], 'HaritaYonetimi', 'HaritaYonetimi::Index');
$routes->match(['get','post'], 'HaritaYonetimi/Index', 'HaritaYonetimi::Index');
$routes->match(['get','post'], 'HaritaYonetimi/index', 'HaritaYonetimi::Index');
$routes->get('HaritaYonetimi/Liste', 'HaritaYonetimi::Liste');
$routes->get('HaritaYonetimi/Harita', 'HaritaYonetimi::Harita');
$routes->get('HaritaYonetimi/Ara', 'HaritaYonetimi::Ara');
$routes->get('HaritaYonetimi/Durum', 'HaritaYonetimi::Durum');
$routes->post('HaritaYonetimi/Ekle', 'HaritaYonetimi::Ekle');
$routes->post('HaritaYonetimi/Sil', 'HaritaYonetimi::Sil');
$routes->post('HaritaYonetimi/Guncelle', 'HaritaYonetimi::Guncelle');
$routes->post('HaritaYonetimi/Toplu', 'HaritaYonetimi::Toplu');
$routes->post('HaritaYonetimi/Kopyala', 'HaritaYonetimi::Kopyala');
$routes->post('HaritaYonetimi/GeriAl', 'HaritaYonetimi::GeriAl');
$routes->post('HaritaYonetimi/Yurunebilir', 'HaritaYonetimi::Yurunebilir');

// Oyuncu sitesi artik zip paketinin kendisidir (htdocs/oyun); eski /portal adresi oraya yonlendirilir.
// Eski Portal controller'i (app/Controllers/Portal.php) kullanimda degildir, yedek olarak duruyor.
$routes->addRedirect('portal', 'oyun/');
$routes->addRedirect('portal/market', 'oyun/shop');
$routes->addRedirect('portal/giris', 'oyun/');
$routes->addRedirect('portal/kayit', 'oyun/register');
$routes->post('HaritaYonetimi/YenidenBaslat', 'HaritaYonetimi::YenidenBaslat');
$routes->match(['get','post'], 'FreebsdTerminal', 'FreebsdTerminal::Index');
$routes->match(['get','post'], 'FreebsdTerminal/Index', 'FreebsdTerminal::Index');
$routes->match(['get','post'], 'FreebsdTerminal/index', 'FreebsdTerminal::Index');
$routes->match(['get','post'], 'FreebsdTerminal/Health', 'FreebsdTerminal::Health');
$routes->match(['get','post'], 'FreebsdTerminal/Stats', 'FreebsdTerminal::Stats');
$routes->post('FreebsdTerminal/QuestYenile', 'FreebsdTerminal::QuestYenile');
$routes->post('FreebsdTerminal/OyunYeniden', 'FreebsdTerminal::OyunYeniden');
$routes->match(['get','post'], 'FreebsdTerminal/Open', 'FreebsdTerminal::Open');
$routes->match(['get','post'], 'FreebsdTerminal/In', 'FreebsdTerminal::In');
$routes->match(['get','post'], 'FreebsdTerminal/Out', 'FreebsdTerminal::Out');
$routes->match(['get','post'], 'FreebsdTerminal/Resize', 'FreebsdTerminal::Resize');
$routes->match(['get','post'], 'FreebsdTerminal/Close', 'FreebsdTerminal::Close');
// cursor explicit routes end
$routes->add('/',				 						'GirisYap::Index');
$routes->get('GirisYap', 'GirisYap::Index');
$routes->get('GirisYap/Index', 'GirisYap::Index');
$routes->add('CikisYap', 						'GirisYap::CikisYap');
$routes->add('OnBellekleriTemizle',	'Anasayfa::OnBellekleriTemizle');
$routes->add('KaranlikTema/(:any)',	'Anasayfa::KaranlikTema/$1');
$routes->add('Hata', 								'Yonlendir::Hata');
$routes->add('YetkisizErisim',			'Yonlendir::YetkisizErisim');

/*
* --------------------------------------------------------------------
* Additional Routing
* --------------------------------------------------------------------
*
* There will often be times that you need additional routing and you
* need it to be able to override any defaults in this file. Environment
* based routes is one such time. require() additional route files here
* to make that happen.
*
* You will have access to the $routes object within that file without
* needing to reload it.
*/
if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php'))
{
	require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}

// Oto Yama (Otopack)
$routes->get('Otopack', 'Otopack::Index');
$routes->get('Otopack/Index', 'Otopack::Index');
$routes->get('Otopack/Veri', 'Otopack::Veri');
$routes->get('Otopack/Gecmis', 'Otopack::Gecmis');
$routes->get('Otopack/Istemci', 'Otopack::Istemci');
foreach (['Yukle', 'Sil', 'GeriAl', 'Ayar', 'Torrent', 'Duyuru', 'Yenile'] as $otopackUc) {
    $routes->post('Otopack/' . $otopackUc, 'Otopack::' . $otopackUc);
}
$routes->get('Otopack/Durum', 'OtopackApi::Durum');
$routes->get('Otopack/Indir/(:any)', 'OtopackApi::Indir/$1');
// kucuk harfli /otopack/... adresleri de giris sayfasina yonlenmesin
$routes->get('otopack/Durum', 'OtopackApi::Durum');
$routes->get('otopack/Indir/(:any)', 'OtopackApi::Indir/$1');

$routes->get('SunucuKontrol/Status', 'SunucuKontrol::Status');
$routes->post('SunucuKontrol/Action', 'SunucuKontrol::Action');
// Anasayfa komuta merkezi
foreach (['Ozet', 'Sunucu', 'Syserr', 'Radar', 'Yedekler', 'DosyaYedekler'] as $anasayfaUc) {
    $routes->get('Anasayfa/' . $anasayfaUc, 'Anasayfa::' . $anasayfaUc);
}
foreach (['Komut', 'GuvenliReboot', 'RebootIptal', 'CokmeOnay', 'Duyuru', 'Yenile', 'Yedek', 'DosyaYedek', 'SyserrTemizle'] as $anasayfaUc) {
    $routes->post('Anasayfa/' . $anasayfaUc, 'Anasayfa::' . $anasayfaUc);
}
$routes->get('DashboardApi/Data', 'DashboardApi::Data');
// Merkezi bekleyen islemler kuyrugu
$routes->get('Bekleyen/Liste', 'Bekleyen::Liste');
$routes->get('Bekleyen/Sayi', 'Bekleyen::Sayi');
$routes->post('Bekleyen/Gonder', 'Bekleyen::Gonder');
$routes->post('Bekleyen/Cikar', 'Bekleyen::Cikar');

// cursor menu routes
$routes->match(['get','post'], 'Ayarlar', 'Ayarlar::Index');
$routes->match(['get','post'], 'Bakim', 'Bakim::Index');
// Otopilot & Hata Merkezi (Sunucu menusu)
$routes->get('OtopilotMerkezi', 'OtopilotMerkezi::Index');
$routes->get('OtopilotMerkezi/Index', 'OtopilotMerkezi::Index');
$routes->get('OtopilotMerkezi/Durum', 'OtopilotMerkezi::Durum');
$routes->get('OtopilotMerkezi/Syserr', 'OtopilotMerkezi::Syserr');
$routes->post('OtopilotMerkezi/Toggle', 'OtopilotMerkezi::Toggle');
$routes->post('OtopilotMerkezi/GecmisTemizle', 'OtopilotMerkezi::GecmisTemizle');
$routes->post('OtopilotMerkezi/SyserrTemizle', 'OtopilotMerkezi::SyserrTemizle');
$routes->match(['get','post'], 'Balikcilik', 'Balikcilik::Index');
$routes->match(['get','post'], 'Baslangic', 'Baslangic::Index');
$routes->match(['get','post'], 'Biyolog', 'Biyolog::Index');
$routes->match(['get','post'], 'Biyolog/Index', 'Biyolog::Index');
$routes->get('Biyolog/Liste', 'Biyolog::Liste');
$routes->get('Biyolog/Detay/(:num)', 'Biyolog::Detay/$1');
$routes->post('Biyolog/Kaydet', 'Biyolog::Kaydet');
$routes->post('Biyolog/Sil', 'Biyolog::Sil');
$routes->get('Biyolog/AyarGetir', 'Biyolog::AyarGetir');
$routes->post('Biyolog/AyarKaydet', 'Biyolog::AyarKaydet');
$routes->get('Biyolog/EsyaAra', 'Biyolog::EsyaAra');
$routes->get('Biyolog/ItemIcon/(:num)', 'Biyolog::ItemIcon/$1');
$routes->get('Biyolog/Oyuncular', 'Biyolog::Oyuncular');
$routes->post('Biyolog/OyuncuIslem', 'Biyolog::OyuncuIslem');
$routes->post('Biyolog/SunucuyaGonder', 'Biyolog::SunucuyaGonder');
$routes->match(['get','post'], 'Canavar', 'Canavar::Index');
$routes->match(['get','post'], 'Cark', 'Cark::Index');
$routes->match(['get','post'], 'Duyuru', 'Duyuru::Index');
$routes->match(['get','post'], 'Duyuru/Index', 'Duyuru::Index');
$routes->get('Duyuru/Veri', 'Duyuru::Veri');
$routes->get('Duyuru/KanalDurum', 'Duyuru::KanalDurum');
$routes->post('Duyuru/Ekle', 'Duyuru::Ekle');
$routes->post('Duyuru/Guncelle', 'Duyuru::Guncelle');
$routes->post('Duyuru/AnlikGonder', 'Duyuru::AnlikGonder');
$routes->post('Duyuru/Sil', 'Duyuru::Sil');
$routes->post('Duyuru/Toggle', 'Duyuru::Toggle');
$routes->post('Duyuru/OtoMaster', 'Duyuru::OtoMaster');
$routes->post('Duyuru/Tick', 'Duyuru::Tick');
$routes->match(['get','post'], 'Duyuru/CronTick', 'Duyuru::CronTick');
$routes->post('Duyuru/LogTemizle', 'Duyuru::LogTemizle');
$routes->match(['get','post'], 'Efsun', 'Efsun::Index');
$routes->match(['get','post'], 'Esya', 'Esya::Index');
$routes->match(['get','post'], 'EtkinlikKontrol', 'EtkinlikKontrol::Index');
$routes->match(['get','post'], 'VarMisin', 'VarMisin::Index');
$routes->match(['get','post'], 'VarMisin/Index', 'VarMisin::Index');
$routes->post('VarMisin/Kaydet', 'VarMisin::Kaydet');
$routes->match(['get','post'], 'GenelAyarlar', 'GenelAyarlar::Index');
$routes->match(['get','post'], 'GM', 'GM::Index');
$routes->match(['get','post'], 'GM/Index', 'GM::Index');
$routes->get('GM/Veri', 'GM::Veri');
$routes->get('GM/KarakterAra', 'GM::KarakterAra');
$routes->get('GM/KomutGecmisi', 'GM::KomutGecmisi');
$routes->get('GM/Detay/(:num)', 'GM::Detay/$1');
$routes->post('GM/Ajax', 'GM::Ajax');
$routes->post('GM/Ekle', 'GM::Ekle');
$routes->post('GM/Duzenle', 'GM::Duzenle');
$routes->post('GM/YetkiDurum', 'GM::YetkiDurum');
$routes->post('GM/Sil', 'GM::Sil');
$routes->post('GM/SunucuyaGonder', 'GM::SunucuyaGonder');
$routes->post('GM/HostEkle', 'GM::HostEkle');
$routes->post('GM/HostSil', 'GM::HostSil');
$routes->match(['get','post'], 'HesapKayit', 'HesapKayit::Index');
$routes->match(['get','post'], 'IsinlanmaYuzugu', 'IsinlanmaYuzugu::Index');
$routes->match(['get','post'], 'Kayitlar', 'Kayitlar::Index');
$routes->match(['get','post'], 'Kullanicilar', 'Kullanicilar::Index');
$routes->match(['get','post'], 'NesneMarket', 'NesneMarket::Index');
$routes->match(['get','post'], 'NPC', 'NPC::Index');
$routes->match(['get','post'], 'VeriIslemleri', 'VeriIslemleri::Index');
$routes->match(['get','post'], 'Yasaklar', 'Yasaklar::Index');
$routes->match(['get','post'], 'Yukseltme', 'Yukseltme::Index');
// PANEL_NPC_ROUTES_BEGIN
$routes->match(['get','post'], 'NPC/NpcEsyaListe', 'NPC::NpcEsyaListe');
$routes->match(['get','post'], 'NPC/NpcKartlar', 'NPC::NpcKartlar');
$routes->match(['get','post'], 'NPC/ItemIkon', 'NPC::ItemIkon');
$routes->match(['get','post'], 'NPC/ItemFiyat', 'NPC::ItemFiyat');
$routes->match(['get','post'], 'NPC/EsyaEkle', 'NPC::EsyaEkle');
$routes->match(['get','post'], 'NPC/EsyaGuncelle', 'NPC::EsyaGuncelle');
$routes->match(['get','post'], 'NPC/EsyaSil', 'NPC::EsyaSil');
$routes->match(['get','post'], 'NPC/SunucuyaGonder', 'NPC::SunucuyaGonder');
$routes->match(['get','post'], 'NPC/ItemIkon/(:num)', 'NPC::ItemIkon/$1');
$routes->match(['get','post'], 'NPC/ItemFiyat/(:num)', 'NPC::ItemFiyat/$1');
// PANEL_NPC_ROUTES_END

// ---- 2. tur: Oyun Temizligi, K Envanteri, Loading Ipuclari, Boss Boyut / Duyuru ----
$routes->get('OyunTemizligi', 'OyunTemizligi::Index');
$routes->get('OyunTemizligi/Index', 'OyunTemizligi::Index');
foreach (['Onizle', 'Yedek', 'Calistir'] as $t2Uc) { $routes->post('OyunTemizligi/' . $t2Uc, 'OyunTemizligi::' . $t2Uc); }
$routes->get('BossDuyuru', 'BossDuyuru::Index');
$routes->get('BossDuyuru/Index', 'BossDuyuru::Index');
$routes->get('BossDuyuru/Liste', 'BossDuyuru::Liste');
$routes->get('BossDuyuru/Indir', 'BossDuyuru::Indir');
foreach (['Kaydet', 'Sil', 'Test', 'Uygula'] as $t2Uc) { $routes->post('BossDuyuru/' . $t2Uc, 'BossDuyuru::' . $t2Uc); }

// ---- 3. tur: Metin Yonetimi, Balik Etkinligi / Oranlari, Gorev Kitaplari, Efsun Yonetimi ----
foreach (['MetinYonetimi', 'EfsunYonetimi'] as $t3C) {
  $routes->get($t3C, $t3C . '::Index');
  $routes->get($t3C . '/Index', $t3C . '::Index');
}
$routes->get('MetinYonetimi/Veri', 'MetinYonetimi::Veri');
foreach (['Kaydet', 'Uygula', 'GeriAl'] as $t3Uc) { $routes->post('MetinYonetimi/' . $t3Uc, 'MetinYonetimi::' . $t3Uc); }
$routes->get('EfsunYonetimi/Liste', 'EfsunYonetimi::Liste');
foreach (['Kaydet', 'Sablon', 'GeriAl'] as $t3Uc) { $routes->post('EfsunYonetimi/' . $t3Uc, 'EfsunYonetimi::' . $t3Uc); }

// ---- Oyun Yapisi & Akilli Drop Donusturucu (1-99 / 1-105 / 1-120 / Ozel) ----
$routes->get('OyunKonsepti', 'OyunKonsepti::Index');
$routes->get('OyunKonsepti/Index', 'OyunKonsepti::Index');
$routes->get('OyunKonsepti/Veri', 'OyunKonsepti::Veri');
foreach (['Onizle', 'Uygula', 'GeriDon', 'OzelKaydet'] as $okUc) { $routes->post('OyunKonsepti/' . $okUc, 'OyunKonsepti::' . $okUc); }

// ---- Sebnem & Iksir Yonetimi ----
$routes->get('SebnemIksir', 'SebnemIksir::Index');
$routes->get('SebnemIksir/Index', 'SebnemIksir::Index');
$routes->get('SebnemIksir/Liste', 'SebnemIksir::Liste');
$routes->get('SebnemIksir/KarakterAra', 'SebnemIksir::KarakterAra');
$routes->post('SebnemIksir/Kaydet', 'SebnemIksir::Kaydet');
$routes->post('SebnemIksir/SetGonder', 'SebnemIksir::SetGonder');
