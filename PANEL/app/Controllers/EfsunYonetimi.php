<?php
namespace App\Controllers;

use App\Libraries\OyunKomut;
use App\Libraries\Tur2;
use App\Libraries\Tur3;

/**
 * Efsun Yonetimi (player.item_attr): kademe degerleri (lv1-lv5) ve esya turlerine gore gelme sanslari.
 * Hazir sablon (Emek / Orta / Vslik) ve her islem oncesi otomatik yedek + "eski oranlara don".
 * Oyuna yansima: yazimdan sonra RELOAD p gonderilir (rebootsuz; yeni basilan/efsunlanan esyalarda gecerli).
 */
class EfsunYonetimi extends Tur2Base
{
  protected $yetkiGor = 'efsunYonetimiGorebilsin';
  protected $yetkiDuz = 'efsunYonetimiDuzenleyebilsin';

  private function yenile(): string
  {
    try {
      $r = (new OyunKomut())->Reload('p');
      return !empty($r['ok']) ? 'RELOAD p gönderildi' : 'RELOAD p gönderilemedi (' . ($r['msg'] ?? '?') . ')';
    } catch (\Throwable $e) {
      return 'RELOAD p gönderilemedi';
    }
  }

  public function Index()
  {
    if ($r = $this->sayfaKapisi()) { return $r; }
    return $this->sayfa('EfsunYonetimi', ['canEdit' => $this->duzenleyebilir(), 'slotlar' => Tur3::EFSUN_SLOTLAR, 'sablonlar' => Tur3::efsunSablonlar()]);
  }

  public function Liste()
  {
    if ($r = $this->ajaxKapisi(false, false)) { return $r; }
    try {
      $rows = Tur3::efsunSatirlar();
      $ad = [];
      foreach (model('Efsun_model')->Efsunlar() as $e) { $ad[(string) $e->id] = (string) $e->name; }
      $yedek = Tur3::efsunYedekDurumu();
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına erişilemedi: ' . $e->getMessage(), 500);
    }
    foreach ($rows as &$r) { $r['ad'] = Tur3::EFSUN_TR[$r['apply']] ?? ($ad[$r['apply']] ?? $r['apply']); }
    unset($r);
    return $this->js(['ok' => true, 'liste' => $rows, 'yedek' => $yedek]);
  }

  public function Kaydet()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $apply = (string) $this->request->getPost('apply');
    $alanlar = array_merge(['prob'], Tur3::EFSUN_KADEME, array_keys(Tur3::EFSUN_SLOTLAR));
    $set = [];
    foreach ($alanlar as $a) {
      $v = $this->request->getPost($a);
      if ($v === null) { continue; }
      $v = trim((string) $v);
      if ($v !== '' && !preg_match('/^-?\d{1,9}$/', $v)) { return $this->hata('Geçersiz değer (' . $a . '): yalnız tam sayı girin'); }
      $set[$a] = $v;
    }
    if (!$set) { return $this->hata('Değişiklik yok'); }
    $db = Tur2::oyunDb();
    $var = $db->query('SELECT COUNT(*) n FROM player.item_attr WHERE `apply` = ?', [$apply])->getRow();
    if (!$var || !(int) $var->n) { return $this->hata('Efsun bulunamadı', 404); }
    Tur3::efsunYedekAl($db);
    $db->table('player.item_attr')->where('apply', $apply)->update($set);
    LogAdd('Efsun oranı güncellendi: ' . $apply, 'EfsunYonetimi', session('user_id'));
    return $this->js(['ok' => true, 'mesaj' => 'Kaydedildi (önceki oranlar yedeklendi) · ' . $this->yenile()]);
  }

  /** POST anahtar=emek|orta|vslik, onizle=1 ise yalniz hesaplanan satirlar doner */
  public function Sablon()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $anahtar = (string) $this->request->getPost('anahtar');
    if (!isset(Tur3::efsunSablonlar()[$anahtar])) { return $this->hata('Geçersiz şablon'); }
    try {
      if ($this->request->getPost('onizle') === '1') {
        return $this->js(['ok' => true, 'liste' => Tur3::efsunSablonHesapla($anahtar)]);
      }
      $s = Tur3::efsunSablonUygula($anahtar);
    } catch (\Throwable $e) {
      return $this->hata('Şablon uygulanamadı: ' . $e->getMessage(), 500);
    }
    if ($s['ok']) { $s['mesaj'] .= ' · ' . $this->yenile(); }
    LogAdd('Efsun şablonu: ' . $anahtar, 'EfsunYonetimi', session('user_id'));
    return $this->js($s);
  }

  public function GeriAl()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    try { $s = Tur3::efsunGeriAl(); } catch (\Throwable $e) { return $this->hata('Geri alınamadı: ' . $e->getMessage(), 500); }
    if ($s['ok']) { $s['mesaj'] .= ' · ' . $this->yenile(); }
    LogAdd('Efsun oranları eski haline döndürüldü', 'EfsunYonetimi', session('user_id'));
    return $this->js($s);
  }
}
