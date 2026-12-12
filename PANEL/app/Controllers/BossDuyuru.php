<?php
namespace App\Controllers;

use App\Libraries\OyunKomut;
use App\Libraries\Tur2;

/**
 * Boss Duyuru Yonetimi: boss dogdugunda / kesildiginde gececek duyuru sablonlari.
 * Sablon yer tutucular: {boss} {oyuncu} {harita} {kanal}. vnum 0 = tum bosslar icin varsayilan sablon.
 * Sablonlar panelde saklanir, "boss_notice.txt" olarak disa aktarilir; "Test gonder" dugmesi canli duyuru atar.
 */
class BossDuyuru extends Tur2Base
{
  protected $yetkiGor = 'bossDuyuruGorebilsin';
  protected $yetkiDuz = 'bossDuyuruDuzenleyebilsin';

  public function Index()
  {
    if ($r = $this->sayfaKapisi()) { return $r; }
    return $this->sayfa('BossDuyuru', ['canEdit' => $this->duzenleyebilir()]);
  }

  public function Liste()
  {
    if ($r = $this->ajaxKapisi(false, false)) { return $r; }
    $db = Tur2::panelDb();
    $varsayilan = $db->table('panel_boss_duyuru')->where('vnum', 0)->get()->getRowArray();
    $ozel = [];
    foreach ($db->table('panel_boss_duyuru')->where('vnum >', 0)->get()->getResultArray() as $k) {
      $ozel[(int) $k['vnum']] = $k;
    }
    try {
      $bosslar = Tur2::bossListe((string) $this->request->getGet('q'));
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına erişilemedi: ' . $e->getMessage(), 500);
    }
    foreach ($bosslar as &$b) {
      $b['ikon'] = Tur2::ikonUrl($b['vnum']);
      $b['sablon'] = $ozel[$b['vnum']] ?? null;
    }
    unset($b);
    return $this->js(['ok' => true, 'varsayilan' => $varsayilan, 'liste' => $bosslar]);
  }

  private function temizle($s): string
  {
    return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $s)), 0, 120);
  }

  public function Kaydet()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $vnum = (int) $this->request->getPost('vnum');
    $dogma = $this->temizle($this->request->getPost('dogma_msg'));
    $olum = $this->temizle($this->request->getPost('olum_msg'));
    $tip = (string) $this->request->getPost('tip') === 'big' ? 'big' : 'notice';
    $da = $this->request->getPost('dogma_aktif') ? 1 : 0;
    $oa = $this->request->getPost('olum_aktif') ? 1 : 0;
    $ad = 'Varsayılan';
    if ($vnum > 0) {
      $bilinen = array_column(Tur2::bossListe(), 'ad', 'vnum');
      if (!isset($bilinen[$vnum])) { return $this->hata('Geçersiz boss'); }
      $ad = mb_substr($bilinen[$vnum], 0, 64);
    }
    if (($da && $dogma === '') || ($oa && $olum === '')) { return $this->hata('Etkin duyurunun metni boş olamaz'); }
    Tur2::panelDb()->query('INSERT INTO panel_boss_duyuru (vnum,ad,dogma_msg,olum_msg,tip,dogma_aktif,olum_aktif,guncelleme) VALUES (?,?,?,?,?,?,?,NOW())
      ON DUPLICATE KEY UPDATE ad=VALUES(ad),dogma_msg=VALUES(dogma_msg),olum_msg=VALUES(olum_msg),tip=VALUES(tip),dogma_aktif=VALUES(dogma_aktif),olum_aktif=VALUES(olum_aktif),guncelleme=NOW()',
      [$vnum, $ad, $dogma, $olum, $tip, $da, $oa]);
    LogAdd('Boss duyurusu kaydedildi vnum=' . $vnum, 'BossDuyuru', session('user_id'));
    return $this->js(['ok' => true, 'mesaj' => 'Duyuru şablonu kaydedildi']);
  }

  public function Sil()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $v = (int) $this->request->getPost('vnum');
    if ($v <= 0) { return $this->hata('Varsayılan şablon silinemez'); }
    Tur2::panelDb()->table('panel_boss_duyuru')->where('vnum', $v)->delete();
    LogAdd('Boss duyurusu silindi vnum=' . $v, 'BossDuyuru', session('user_id'));
    return $this->js(['ok' => true, 'mesaj' => 'Özel şablon silindi, varsayılan geçerli olacak']);
  }

  /** POST: metin (onizleme icin ornek veri ile doldurulur). gonder=1 ise oyuna gercek duyuru atar. */
  public function Test()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $metin = $this->temizle($this->request->getPost('metin'));
    if ($metin === '') { return $this->hata('Metin boş'); }
    $ornek = Tur2::sablonDoldur($metin, ['boss' => (string) ($this->request->getPost('boss') ?: 'Örnek Boss'), 'oyuncu' => 'OrnekOyuncu', 'harita' => 'Örnek Harita', 'kanal' => 'CH1']);
    if (!$this->request->getPost('gonder')) {
      return $this->js(['ok' => true, 'onizleme' => $ornek]);
    }
    $big = (string) $this->request->getPost('tip') === 'big';
    $res = (new OyunKomut())->Notice('[TEST] ' . Tur2::latin5($ornek), $big);
    LogAdd('Boss duyuru test gönderimi: ' . mb_substr($ornek, 0, 60), 'BossDuyuru', session('user_id'));
    return $this->js(['ok' => !empty($res['ok']), 'onizleme' => $ornek, 'mesaj' => !empty($res['ok']) ? 'Test duyurusu oyuna gönderildi' : (string) ($res['msg'] ?? 'Gönderilemedi')]);
  }

  private function icerik(): string
  {
    $o = "# boss_notice.txt - vnum<TAB>tip<TAB>dogma_aktif<TAB>dogma_mesaji<TAB>olum_aktif<TAB>olum_mesaji (vnum 0 = varsayilan)\r\n";
    foreach (Tur2::panelDb()->query('SELECT * FROM panel_boss_duyuru ORDER BY vnum')->getResult() as $r) {
      $o .= $r->vnum . "\t" . $r->tip . "\t" . $r->dogma_aktif . "\t" . $r->dogma_msg . "\t" . $r->olum_aktif . "\t" . $r->olum_msg . "\r\n";
    }
    return $o;
  }

  public function Uygula()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    return $this->sunucuyaYaz(['boss_notice.txt' => Tur2::latin5($this->icerik())], 'BossDuyuru');
  }

  public function Indir()
  {
    if (!$this->gorebilir()) { return redirect()->to(base_url('YetkisizErisim')); }
    $ham = Tur2::dosyaYaz('boss_notice.txt', $this->icerik());
    LogAdd('boss_notice.txt dışa aktarıldı', 'BossDuyuru', session('user_id'));
    return $this->dosyaIndir('boss_notice.txt', $ham);
  }
}
