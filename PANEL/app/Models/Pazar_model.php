<?php
namespace App\Models;

/**
 * Oyuncu Pazari yonetimi (oyun/pazar). Tablolar site veritabaninda (webshop grubu):
 * pz_items, pz_wallet, pz_withdraw, pz_log ve settings(pazar_*).
 */
class Pazar_model
{
  const SETTINGS = [
    'pazar_aktif' => ['Pazar açık', 'bool'],
    'pazar_ad' => ['Pazar adı', 'text'],
    'pazar_komisyon' => ['Satış komisyonu (%)', 'num'],
    'pazar_kur' => ['Kur: 1 PP kaç EP', 'num'],
    'pazar_donusum' => ['EP ⇄ PP dönüşümü açık', 'bool'],
    'pazar_min_fiyat' => ['En düşük ilan fiyatı (PP)', 'num'],
    'pazar_max_fiyat' => ['En yüksek ilan fiyatı (PP)', 'num'],
    'pazar_max_ilan' => ['Oyuncu başına en fazla aktif ilan', 'num'],
    'pazar_cekim_aktif' => ['Çekim talepleri açık', 'bool'],
    'pazar_min_cekim' => ['En düşük çekim tutarı (PP)', 'num'],
    'pazar_cekim_komisyon' => ['Çekim komisyonu (%)', 'num'],
    'pazar_ilan_gun' => ['İlan süresi (gün, 0 = süresiz; dolunca eşya depoya döner, karakter satıcıya iade edilebilir)', 'num'],
    'pazar_teklif_aktif' => ['Teklif / pazarlık açık', 'bool'],
    'pazar_teklif_min' => ['En düşük teklif (ilan fiyatının %\'si)', 'num'],
    'pazar_teklif_saat' => ['Teklifin satıcı yanıtı için geçerlilik süresi (saat)', 'num'],
    'pazar_one_aktif' => ['İlan öne çıkarma satışı açık', 'bool'],
    'pazar_one_fiyat' => ['Öne çıkarma ücreti (PP)', 'num'],
    'pazar_one_gun' => ['Öne çıkarma süresi (gün)', 'num'],
    'pazar_kar_aktif' => ['Karakter satışı açık (oyuncu satış sırasında oyundan atılır)', 'bool'],
    'pazar_kar_one_fiyat' => ['Karakter ilanı öne çıkarma ücreti (PP)', 'num'],
    'pazar_kar_kaydet' => ['Oyundan atıldıktan sonra karakter verisi kaydı için bekleme (sn, önerilen 180)', 'num'],
    'pazar_kar_bekleme' => ['Karakter işlemi için son oynamadan beri en az (dk, 0 = kapalı)', 'num'],
    'pazar_kar_min_fiyat' => ['Karakter en düşük fiyat (PP)', 'num'],
    'pazar_kar_komisyon' => ['Karakter satış komisyonu (%)', 'num'],
    'pazar_kar_min_seviye' => ['Satılabilir en düşük karakter seviyesi', 'num'],
    'pazar_pin' => ['Girişte PIN (karakter silme kodu) iste', 'bool'],
    'pazar_web_aktar' => ['⚠ Web üzerinden Nesne Market eşyası aktarmaya izin ver (ÖNERİLMEZ: oyuncu pencereyi açık tutup eşyayı iki kez alabilir)', 'bool'],
  ];

  public function Ready($db): bool
  {
    foreach (['pz_items', 'pz_wallet', 'pz_withdraw', 'pz_log'] as $t) {
      if (!$db->tableExists($t)) {
        return false;
      }
    }
    return true;
  }

  public function Stats($db): array
  {
    $r = $db->query("SELECT
      (SELECT COUNT(*) FROM pz_items WHERE status = 1) AS aktif,
      (SELECT COALESCE(SUM(price),0) FROM pz_items WHERE status = 1) AS aktif_tutar,
      (SELECT COUNT(*) FROM pz_items WHERE status = 2) AS satilan,
      (SELECT COALESCE(SUM(price),0) FROM pz_items WHERE status = 2) AS ciro,
      (SELECT COUNT(*) FROM pz_withdraw WHERE status = 0) AS bekleyen,
      (SELECT COALESCE(SUM(net),0) FROM pz_withdraw WHERE status = 0) AS bekleyen_tutar,
      (SELECT COALESCE(SUM(lp),0) FROM pz_wallet) AS toplam_bakiye,
      (SELECT COALESCE(-SUM(amount),0) FROM pz_log WHERE type = 'one_cikar') AS one_gelir")->getRowArray();
    return $r ?: [];
  }

  /* ---------------------------------------------------------------- yasakli / fiyat sinirli esyalar */

  private function Latin($s): string
  {
    return (string) @mb_convert_encoding((string) $s, 'UTF-8', 'ISO-8859-9');
  }

  public function Rules($db): array
  {
    if (!$db->tableExists('pz_rules')) {
      return [];
    }
    $rows = $db->query('SELECT * FROM pz_rules ORDER BY created DESC')->getResultArray();
    if ($rows) {
      try {
        $g = \Config\Database::connect('metin2');
        $names = [];
        foreach ($g->table('player.item_proto')->select('vnum, locale_name')->whereIn('vnum', array_map('intval', array_column($rows, 'vnum')))->get()->getResult() as $r) {
          $names[(int) $r->vnum] = $this->Latin($r->locale_name);
        }
        foreach ($rows as &$r) {
          $r['name'] = $names[(int) $r['vnum']] ?? '';
        }
        unset($r);
      } catch (\Throwable $e) {
      }
    }
    return $rows;
  }

  public function ItemSearch(string $q): array
  {
    $q = trim($q);
    if ($q === '') {
      return [];
    }
    $g = \Config\Database::connect('metin2');
    $b = $g->table('player.item_proto')->select('vnum, locale_name');
    if (ctype_digit($q)) {
      $b->where('vnum', (int) $q);
    } else {
      $b->like('locale_name', mb_convert_encoding($q, 'ISO-8859-9', 'UTF-8'));
    }
    $out = [];
    foreach ($b->limit(15)->get()->getResult() as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'name' => $this->Latin($r->locale_name)];
    }
    return $out;
  }

  /** Kural ekle/guncelle. $unlist: yasaksa o esyanin yayindaki ilanlarini da kaldirir. */
  public function RuleSave(int $vnum, string $mode, ?float $max, string $note, bool $unlist, $db): array
  {
    if ($vnum < 1) {
      return ['ok' => false, 'msg' => 'Geçerli bir eşya numarası girin.'];
    }
    $mode = $mode === 'cap' ? 'cap' : 'ban';
    if ($mode === 'cap' && ($max === null || $max <= 0)) {
      return ['ok' => false, 'msg' => 'Fiyat sınırı için 0\'dan büyük bir tutar girin.'];
    }
    $db->query('INSERT INTO pz_rules (vnum, mode, max_price, note, created) VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE mode = VALUES(mode), max_price = VALUES(max_price), note = VALUES(note)',
      [$vnum, $mode, $mode === 'cap' ? $max : null, mb_substr($note, 0, 190)]);
    $n = 0;
    if ($mode === 'ban' && $unlist) {
      $n = $this->UnlistWhere('vnum = ?', [$vnum], 'Bu eşya pazarda satışa kapatıldı', $db);
    } elseif ($mode === 'cap') {
      $n = $this->UnlistWhere('vnum = ? AND price > ?', [$vnum, $max], 'İlan fiyatı yeni üst sınırı aştığı için kaldırıldı (en çok ' . number_format((float) $max, 2, ',', '.') . ' PP)', $db);
    }
    return ['ok' => true, 'msg' => 'Kural kaydedildi.' . ($n > 0 ? ' ' . $n . ' ilan yayından kaldırıldı.' : '')];
  }

  public function RuleDelete(int $vnum, $db): bool
  {
    $db->query('DELETE FROM pz_rules WHERE vnum = ?', [$vnum]);
    return $db->affectedRows() > 0;
  }

  /* ---------------------------------------------------------------- toplu kaldirma */

  /** Verilen kosulla yayindaki esya ilanlarini kaldirir, satici bildirim alir. */
  private function UnlistWhere(string $cond, array $args, string $why, $db): int
  {
    $rows = $db->query("SELECT id, owner_id, name FROM pz_items WHERE status = 1 AND $cond", $args)->getResultArray();
    $n = 0;
    foreach ($rows as $r) {
      if ($this->Unlist((int) $r['id'], $db)) {
        $n++;
        $this->Notify((int) $r['owner_id'], '"' . $r['name'] . '" ilanınız yöneticiler tarafından kaldırıldı: ' . $why . '. Eşya pazar deponuzda.', '?s=esyalarim', $db);
      }
    }
    return $n;
  }

  private function Notify(int $acc, string $msg, string $link, $db): void
  {
    if ($db->tableExists('pz_notif')) {
      $db->query('INSERT INTO pz_notif (account_id, msg, link, created) VALUES (?,?,?,NOW())', [$acc, mb_substr($msg, 0, 250), $link]);
    }
  }

  public function UnlistMany(array $ids, $db): int
  {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
      return 0;
    }
    return $this->UnlistWhere('id IN (' . implode(',', $ids) . ')', [], 'toplu işlem', $db);
  }

  public function UnlistSeller(string $login, $db): int
  {
    $login = trim($login);
    return $login === '' ? 0 : $this->UnlistWhere('owner_login = ?', [$login], 'satıcının tüm ilanları kaldırıldı', $db);
  }

  /* ---------------------------------------------------------------- sikayetler */

  public function Reports($db): array
  {
    if (!$db->tableExists('pz_reports')) {
      return [];
    }
    return $db->query('SELECT * FROM pz_reports ORDER BY status ASC, id DESC LIMIT 300')->getResultArray();
  }

  public function ReportClose(int $id, string $note, string $admin, $db): array
  {
    $r = $db->query('SELECT * FROM pz_reports WHERE id = ? AND status = 0', [$id])->getRowArray();
    if (!$r) {
      return ['ok' => false, 'msg' => 'Bildirim bulunamadı ya da zaten kapatıldı.'];
    }
    $db->query('UPDATE pz_reports SET status = 1, admin_note = ?, closed_at = NOW() WHERE id = ? AND status = 0', [mb_substr($note, 0, 255), $id]);
    $this->Notify((int) $r['account_id'], '"' . $r['title'] . '" bildiriminiz incelendi.' . ($note !== '' ? ' Yanıt: ' . mb_substr($note, 0, 150) : ''), '?s=aldiklarim', $db);
    return ['ok' => true, 'msg' => 'Bildirim kapatıldı, oyuncuya haber verildi.'];
  }

  /* ---------------------------------------------------------------- disa aktarma */

  public function Export(string $type, $db): array
  {
    switch ($type) {
      case 'satis':
        return [['Tarih', 'Tür', 'Ürün', 'Satıcı', 'Alıcı', 'Fiyat (PP)', 'Komisyon (PP)', 'Satıcıya net (PP)'],
          array_map(function ($r) {
            return [$r['sold_at'], $r['tur'], $r['name'], $r['satici'], $r['alici'], $r['price'], $r['fee'], round((float) $r['price'] - (float) $r['fee'], 2)];
          }, $db->query("SELECT * FROM (SELECT 'Eşya' AS tur, name, owner_login AS satici, buyer_login AS alici, price, fee, sold_at FROM pz_items WHERE status = 2 AND sold_at IS NOT NULL
            UNION ALL SELECT 'Karakter', name, seller_login, buyer_login, price, fee, sold_at FROM pz_chars WHERE status = 2 AND sold_at IS NOT NULL) t ORDER BY sold_at DESC LIMIT 20000")->getResultArray())];
      case 'hareket':
        return [['Tarih', 'Hesap', 'Tür', 'Açıklama', 'Tutar', 'IP'],
          array_map(function ($r) {
            return [$r['created'], $r['login'], $r['type'], $r['message'], $r['amount'], $r['ip']];
          }, $db->query('SELECT created, login, type, message, amount, ip FROM pz_log ORDER BY id DESC LIMIT 20000')->getResultArray())];
      case 'cekim':
        return [['Tarih', 'Hesap', 'Tutar (PP)', 'Komisyon', 'Net (TL)', 'Hesap sahibi', 'IBAN', 'Durum', 'İşlem tarihi', 'Not'],
          array_map(function ($r) {
            return [$r['created'], $r['login'], $r['amount'], $r['fee'], $r['net'], $r['holder'], $r['iban'], ['Bekliyor', 'Ödendi', 'Reddedildi'][(int) $r['status']] ?? '', $r['processed'], $r['note']];
          }, $db->query('SELECT * FROM pz_withdraw ORDER BY id DESC LIMIT 20000')->getResultArray())];
    }
    return [[], []];
  }

  /** Satis raporu: donem ozetleri, gunluk seri, en cok satanlar. */
  public function Report($db): array
  {
    if (!$db->tableExists('pz_chars') || !$db->fieldExists('fee', 'pz_items')) {
      return ['ready' => false];
    }
    $union = "SELECT 'Eşya' AS tur, name, owner_login AS satici, buyer_login AS alici, price, fee, sold_at FROM pz_items WHERE status = 2 AND sold_at IS NOT NULL
      UNION ALL SELECT 'Karakter', name, seller_login, buyer_login, price, fee, sold_at FROM pz_chars WHERE status = 2 AND sold_at IS NOT NULL";
    $periods = [];
    foreach (['bugun' => 'sold_at >= CURDATE()', 'hafta' => 'sold_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)', 'ay' => 'sold_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)', 'tum' => '1=1'] as $k => $w) {
      $periods[$k] = $db->query("SELECT COUNT(*) AS adet, COALESCE(SUM(price),0) AS ciro, COALESCE(SUM(fee),0) AS komisyon FROM ($union) t WHERE $w")->getRowArray();
    }
    $daily = $db->query("SELECT DATE(sold_at) AS gun, COUNT(*) AS adet, COALESCE(SUM(price),0) AS ciro, COALESCE(SUM(fee),0) AS komisyon FROM ($union) t WHERE sold_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(sold_at) ORDER BY gun")->getResultArray();
    $byDay = [];
    foreach ($daily as $d) {
      $byDay[$d['gun']] = $d;
    }
    $series = [];
    for ($i = 13; $i >= 0; $i--) {
      $g = date('Y-m-d', strtotime("-$i day"));
      $series[] = $byDay[$g] ?? ['gun' => $g, 'adet' => 0, 'ciro' => 0, 'komisyon' => 0];
    }
    $top = $db->query("SELECT tur, name, COUNT(*) AS adet, SUM(price) AS ciro, MAX(price) AS en_yuksek FROM ($union) t GROUP BY tur, name ORDER BY adet DESC, ciro DESC LIMIT 10")->getResultArray();
    $sellers = $db->query("SELECT satici, COUNT(*) AS adet, SUM(price) AS ciro FROM ($union) t GROUP BY satici ORDER BY ciro DESC LIMIT 10")->getResultArray();
    $feat = $db->query("SELECT COALESCE(-SUM(amount),0) AS gelir, COUNT(*) AS adet FROM pz_log WHERE type = 'one_cikar'")->getRowArray();
    $offers = $db->tableExists('pz_offers') ? $db->query("SELECT COUNT(*) AS toplam, SUM(status = 4) AS tamam, SUM(status IN (1,4)) AS kabul FROM pz_offers")->getRowArray() : [];
    return ['ready' => true, 'periods' => $periods, 'series' => $series, 'top' => $top, 'sellers' => $sellers, 'feat' => $feat, 'offers' => $offers];
  }

  public function Listings($db): array
  {
    return $db->query('SELECT * FROM pz_items WHERE status = 1 ORDER BY listed_at DESC LIMIT 500')->getResultArray();
  }

  public function Chars($db): array
  {
    if (!$db->tableExists('pz_chars')) {
      return [];
    }
    return $db->query('SELECT id, seller_login, name, level, job, empire, price, status, listed_at, sold_at, buyer_login FROM pz_chars ORDER BY status ASC, id DESC LIMIT 300')->getResultArray();
  }

  public function Sales($db): array
  {
    return $db->query('SELECT * FROM pz_items WHERE status = 2 ORDER BY sold_at DESC LIMIT 200')->getResultArray();
  }

  public function Withdrawals($db): array
  {
    return $db->query('SELECT * FROM pz_withdraw ORDER BY status ASC, id DESC LIMIT 300')->getResultArray();
  }

  public function Wallets($db, string $q = ''): array
  {
    if ($q !== '') {
      return $db->query('SELECT * FROM pz_wallet WHERE login LIKE ? ORDER BY lp DESC LIMIT 300', ['%' . $q . '%'])->getResultArray();
    }
    return $db->query('SELECT * FROM pz_wallet ORDER BY lp DESC LIMIT 300')->getResultArray();
  }

  public function Logs($db): array
  {
    return $db->query('SELECT * FROM pz_log ORDER BY id DESC LIMIT 300')->getResultArray();
  }

  public function Settings($db): array
  {
    $defaults = ['pazar_aktif' => '1', 'pazar_ad' => 'Oyuncu Pazarı', 'pazar_komisyon' => '5', 'pazar_kur' => '1', 'pazar_donusum' => '1',
      'pazar_min_fiyat' => '1', 'pazar_max_fiyat' => '100000', 'pazar_max_ilan' => '20', 'pazar_cekim_aktif' => '1',
      'pazar_min_cekim' => '100', 'pazar_cekim_komisyon' => '0', 'pazar_pin' => '1', 'pazar_web_aktar' => '0', 'pazar_ilan_gun' => '30', 'pazar_teklif_aktif' => '1', 'pazar_teklif_min' => '50', 'pazar_teklif_saat' => '48', 'pazar_kar_aktif' => '0', 'pazar_kar_one_fiyat' => '50', 'pazar_kar_kaydet' => '180', 'pazar_kar_bekleme' => '30', 'pazar_kar_min_fiyat' => '100', 'pazar_kar_komisyon' => '10', 'pazar_kar_min_seviye' => '30', 'pazar_one_aktif' => '1', 'pazar_one_fiyat' => '20', 'pazar_one_gun' => '3'];
    foreach ($db->query("SELECT anahtar, deger FROM settings WHERE anahtar LIKE 'pazar\\_%'")->getResultArray() as $r) {
      $defaults[$r['anahtar']] = (string) $r['deger'];
    }
    return $defaults;
  }

  public function SaveSettings(array $in, $db): int
  {
    $n = 0;
    foreach (self::SETTINGS as $key => $def) {
      $type = $def[1];
      if ($type === 'bool') {
        $val = empty($in[$key]) ? '0' : '1';
      } elseif ($type === 'num') {
        if (!isset($in[$key]) || !is_numeric(str_replace(',', '.', (string) $in[$key]))) {
          continue;
        }
        $val = (string) max(0, (float) str_replace(',', '.', (string) $in[$key]));
        if ($key === 'pazar_komisyon' || $key === 'pazar_cekim_komisyon' || $key === 'pazar_kar_komisyon') {
          $val = (string) min(90, (float) $val);
        }
        if ($key === 'pazar_kur') {
          $val = (string) max(0.01, (float) $val);
        }
      } else {
        $val = mb_substr(trim(strip_tags((string) ($in[$key] ?? ''))), 0, 60);
        if ($val === '') {
          continue;
        }
      }
      $db->query('INSERT INTO settings (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)', [$key, $val]);
      $n++;
    }
    return $n;
  }

  /** Yayindaki ilani kaldir (esya sahibinin pazar deposuna doner). */
  public function Unlist(int $id, $db): bool
  {
    $db->query('UPDATE pz_items SET status = 0, price = 0, listed_at = NULL, featured_until = NULL WHERE id = ? AND status = 1', [$id]);
    return $db->affectedRows() > 0;
  }

  /** Cekim talebi: 1 odendi, 2 reddedildi (bakiye iade). */
  public function ProcessWithdraw(int $id, int $status, string $note, string $admin, $db): array
  {
    $db->transStart();
    $w = $db->query('SELECT * FROM pz_withdraw WHERE id = ? AND status = 0 FOR UPDATE', [$id])->getRowArray();
    if (!$w) {
      $db->transComplete();
      return ['ok' => false, 'msg' => 'Talep bulunamadı ya da zaten işlendi.'];
    }
    $db->query('UPDATE pz_withdraw SET status = ?, note = ?, processed = NOW() WHERE id = ? AND status = 0', [$status === 1 ? 1 : 2, mb_substr($note, 0, 255), $id]);
    if ($status !== 1) {
      $db->query('INSERT INTO pz_wallet (account_id, login, lp, earn, updated) VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE lp = lp + VALUES(lp), earn = earn + VALUES(earn), updated = NOW()', [(int) $w['account_id'], $w['login'], (float) $w['amount'], (float) $w['amount']]);
    }
    if ($db->tableExists('pz_notif')) {
      $db->query('INSERT INTO pz_notif (account_id, msg, link, created) VALUES (?,?,?,NOW())', [(int) $w['account_id'], $status === 1
        ? 'Çekim talebiniz (#' . $id . ') ödendi: ' . number_format((float) $w['net'], 2, ',', '.') . ' ₺ aktarıldı.'
        : 'Çekim talebiniz (#' . $id . ') reddedildi, ' . number_format((float) $w['amount'], 2, ',', '.') . ' PP bakiyenize iade edildi.' . ($note !== '' ? ' Not: ' . mb_substr($note, 0, 120) : ''), '?s=cekim']);
    }
    $db->query('INSERT INTO pz_log (account_id, login, type, message, amount, ip, created) VALUES (?,?,?,?,?,?,NOW())', [
      (int) $w['account_id'], $w['login'], $status === 1 ? 'cekim_odendi' : 'cekim_red', 'Çekim #' . $id . ' (' . $admin . ')', $status === 1 ? 0 : (float) $w['amount'], 'admin',
    ]);
    $db->transComplete();
    return $db->transStatus() ? ['ok' => true, 'msg' => $status === 1 ? 'Ödendi olarak işaretlendi.' : 'Reddedildi, tutar oyuncuya iade edildi.'] : ['ok' => false, 'msg' => 'İşlem kaydedilemedi.'];
  }

  /** Yonetici bakiye duzeltmesi (+/-). */
  public function AdjustWallet(int $accountId, float $amount, string $note, string $admin, $db): array
  {
    $amount = round($amount, 2);
    if ($amount == 0.0) {
      return ['ok' => false, 'msg' => 'Tutar sıfır olamaz.'];
    }
    $w = $db->query('SELECT * FROM pz_wallet WHERE account_id = ?', [$accountId])->getRowArray();
    if (!$w) {
      return ['ok' => false, 'msg' => 'Oyuncunun pazar cüzdanı yok.'];
    }
    // eksi duzeltmede once cekilemez kisim, sonra kazanc kisminden dusulur; arti duzeltme cekilemez bakiyeye eklenir
    $db->query('UPDATE pz_wallet SET earn = GREATEST(0, earn - GREATEST(0, ? - (lp - earn))), lp = lp + ?, updated = NOW() WHERE account_id = ? AND lp + ? >= 0', [max(0, -$amount), $amount, $accountId, $amount]);
    if ($db->affectedRows() < 1) {
      return ['ok' => false, 'msg' => 'Bakiye eksiye düşemez.'];
    }
    $db->query('INSERT INTO pz_log (account_id, login, type, message, amount, ip, created) VALUES (?,?,?,?,?,?,NOW())', [
      $accountId, $w['login'], 'yonetici', 'Bakiye düzeltme: ' . mb_substr($note, 0, 150) . ' (' . $admin . ')', $amount, 'admin',
    ]);
    return ['ok' => true, 'msg' => 'Bakiye güncellendi.'];
  }

  /** Yonetici: yayindaki ilani ucretsiz one cikar ($days > 0) ya da one cikarmayi kaldir ($days = 0). */
  public function Feature(int $id, int $days, string $admin, $db): array
  {
    $it = $db->query('SELECT id, name, owner_id, owner_login FROM pz_items WHERE id = ? AND status = 1', [$id])->getRowArray();
    if (!$it) {
      return ['ok' => false, 'msg' => 'Yayında ilan bulunamadı.'];
    }
    if ($days > 0) {
      $days = min($days, 365);
      $db->query('UPDATE pz_items SET featured_until = DATE_ADD(GREATEST(NOW(), COALESCE(featured_until, NOW())), INTERVAL ? DAY) WHERE id = ?', [$days, $id]);
    } else {
      $db->query('UPDATE pz_items SET featured_until = NULL WHERE id = ?', [$id]);
    }
    $db->query('INSERT INTO pz_log (account_id, login, type, message, amount, ip, created) VALUES (?,?,?,?,0,?,NOW())', [
      (int) $it['owner_id'], $it['owner_login'], 'yonetici', $it['name'] . ($days > 0 ? " $days gün öne çıkarıldı" : ' öne çıkarma kaldırıldı') . " (#$id, $admin)", 'admin',
    ]);
    return ['ok' => true, 'msg' => $days > 0 ? 'İlan ' . $days . ' gün öne çıkarıldı.' : 'Öne çıkarma kaldırıldı.'];
  }
}
