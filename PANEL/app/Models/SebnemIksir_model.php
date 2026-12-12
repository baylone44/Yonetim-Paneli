<?php

namespace App\Models;

use App\Libraries\ControlApi;
use App\Libraries\EsyaPro;
use CodeIgniter\Model;

/**
 * Sebnem & Iksir Yonetimi.
 *
 * Degerlerin nerede tutuldugu (oyun cekirdegi char_item.cpp / blend_item.cpp ile birebir):
 *   - Sureli sebnem (item_proto.type=27)  : blend.txt, 5 kademe deger + 5 kademe sure.
 *                                           Deger esya uretilirken socket0/1/2'ye yazilir.
 *   - Sureli iksir (type=3, subtype=8)    : value1=efsun, value2=deger, value3=sure(sn)
 *   - Yesil/Mor iksir (type=3, subtype=7) : value0=efsun, value1=sure(sn), value2=deger
 *   - Sinirsiz (+) (type=3, subtype=10)   : value0=efsun, value1=deger, sure yok (ac/kapa)
 *   NPC'nin sattigi fiyat item_proto.gold, NPC'ye geri satis shop_buy_price.
 */
class SebnemIksir_model extends Model
{
  const MALL_COLS = 5;
  const MALL_ROWS = 9;
  const SEVIYE    = 5;

  /** grup => [etiket, vnum listesi] */
  public static function gruplar(): array
  {
    return [
      'sebnem'  => ['Şebnemler', [50821, 50822, 50823, 50824, 50825, 50826, 50827, 50828, 50829,
                                   71510, 71511, 71512, 71513, 71514, 71515, 71528, 71529, 71530]],
      'ejderha' => ['Ejderha Tanrı', [71027, 71028, 71029, 71030, 39017, 39018, 39019, 39020, 71518, 71519, 71523, 71524]],
      'kritik'  => ['Kritik / Delici', [71044, 71045, 39024, 39025, 71516, 71517]],
      'iksir'   => ['Yeşil / Mor İksir', [27100, 27101, 27102, 27103, 27104, 27105, 71526, 71527]],
    ];
  }

  /** "Tam set" icerikleri */
  public static function setler(): array
  {
    $sureli   = [50821, 50822, 50823, 50824, 50825, 50826, 50827, 50828, 50829, 71027, 71028, 71029, 71030, 71044, 71045, 27102, 27105];
    $sinirsiz = [71510, 71511, 71512, 71513, 71514, 71515, 71528, 71529, 71530, 71518, 71519, 71523, 71524, 71516, 71517, 71526, 71527];
    return [
      'sureli'   => ['Süreli set (tüketilir)', $sureli],
      'sinirsiz' => ['Sınırsız set (aç / kapa)', $sinirsiz],
      'hepsi'    => ['Süreli + Sınırsız', array_merge($sureli, $sinirsiz)],
    ];
  }

  /** core APPLY numarasi (common/length.h) => blend.txt apply_type adi (game/src/constants.cpp) */
  const APPLY = [
    1 => 'MAX_HP', 2 => 'MAX_SP', 3 => 'CON', 4 => 'INT', 5 => 'STR', 6 => 'DEX', 7 => 'ATTACK_SPEED',
    8 => 'MOVE_SPEED', 9 => 'CAST_SPEED', 10 => 'HP_REGEN', 11 => 'SP_REGEN', 12 => 'POISON_PCT', 13 => 'STUN_PCT',
    14 => 'SLOW', 15 => 'CRITICAL_PCT', 16 => 'PENETRATE_PCT', 17 => 'ATTBONUS_HUMAN', 18 => 'ATTBONUS_ANIMAL',
    21 => 'ATTBONUS_UNDEAD', 22 => 'ATTBONUS_DEVIL', 23 => 'STEAL_HP', 24 => 'STEAL_SP', 25 => 'MANA_BURN_PCT',
    27 => 'BLOCK', 28 => 'DODGE', 29 => 'RESIST_SWORD', 30 => 'RESIST_TWOHAND', 31 => 'RESIST_DAGGER',
    32 => 'RESIST_BELL', 33 => 'RESIST_FAN', 34 => 'RESIST_BOW', 35 => 'RESIST_FIRE', 36 => 'RESIST_ELEC',
    37 => 'RESIST_MAGIC', 38 => 'RESIST_WIND', 39 => 'REFLECT_MELEE', 40 => 'REFLECT_CURSE', 41 => 'POISON_REDUCE',
    42 => 'KILL_SP_RECOVER', 43 => 'EXP_DOUBLE_BONUS', 44 => 'GOLD_DOUBLE_BONUS', 45 => 'ITEM_DROP_BONUS',
    47 => 'KILL_HP_RECOVER', 52 => 'ADD_BOW_DISTANCE', 53 => 'ATT_BONUS', 54 => 'DEF_BONUS', 55 => 'MAGIC_ATT_GRADE',
    56 => 'MAGIC_DEF_GRADE', 58 => 'MAX_STAMINA', 59 => 'ATT_BONUS_TO_WARRIOR', 60 => 'ATT_BONUS_TO_ASSASSIN',
    61 => 'ATT_BONUS_TO_SURA', 62 => 'ATT_BONUS_TO_SHAMAN', 63 => 'ATT_BONUS_TO_MONSTER', 64 => 'MALL_ATTBONUS',
    65 => 'MALL_DEFBONUS', 66 => 'MALL_EXPBONUS', 67 => 'MALL_ITEMBONUS', 68 => 'MALL_GOLDBONUS', 69 => 'MAX_HP_PCT',
    70 => 'MAX_SP_PCT', 71 => 'SKILL_DAMAGE_BONUS', 72 => 'NORMAL_HIT_DAMAGE_BONUS', 73 => 'SKILL_DEFEND_BONUS',
    74 => 'NORMAL_HIT_DEFEND_BONUS', 75 => 'PCBANG_EXP_BONUS', 76 => 'PCBANG_DROP_BONUS', 78 => 'RESIST_WARRIOR',
    79 => 'RESIST_ASSASSIN', 80 => 'RESIST_SURA', 81 => 'RESIST_SHAMAN', 82 => 'ENERGY', 84 => 'COSTUME_ATTR_BONUS',
    85 => 'MAGIC_ATTBONUS_PER', 86 => 'MELEE_MAGIC_ATTBONUS_PER', 87 => 'RESIST_ICE', 88 => 'RESIST_EARTH',
    89 => 'RESIST_DARK', 90 => 'RESIST_CRITICAL', 91 => 'RESIST_PENETRATE', 92 => 'ATT_BONUS_TO_WOLFMAN',
    93 => 'RESIST_WOLFMAN', 94 => 'RESIST_CLAW', 95 => 'ANTI_RESIST_MAGIC', 96 => 'ATTBONUS_METIN',
    97 => 'RESIST_MONSTER', 98 => 'ATTBONUS_ELEC', 99 => 'ATTBONUS_FIRE', 100 => 'ATTBONUS_ICE', 101 => 'ATTBONUS_WIND',
    102 => 'ATTBONUS_EARTH', 103 => 'ATTBONUS_DARK', 104 => 'ANTI_SWORD', 105 => 'ANTI_TWOHAND', 106 => 'ANTI_DAGGER',
    107 => 'ANTI_BELL', 108 => 'ANTI_FAN', 109 => 'ANTI_BOW', 110 => 'ANTI_HUMAN', 111 => 'ATT_MONSTER_NEW',
    112 => 'ATT_BOSS', 113 => 'ATTBONUS_ELEMENT', 114 => 'PVM_NORM_HIT_BONUS',
  ];
  /** Sureli Yesil/Mor tipi iksirlerde (USE_ABILITY_UP) cekirdegin isledigi efsunlar; digerleri hicbir sey yapmaz */
  const ABILITY_APPLY = [8, 7, 5, 6, 3, 4, 9, 53, 54];

  public static function applyId(string $ad): int
  {
    $ad = strtoupper($ad);
    $es = ['CRITICAL' => 15, 'PENETRATE' => 16, 'ATT_BONUS_TO_MOB' => 63];
    return $es[$ad] ?? (int) array_search($ad, self::APPLY, true);
  }

  /** APPLY numarasi => Turkce etiket */
  public static function efsunAdlari(): array
  {
    // nesne market efsunlarinin EsyaPro'da Turkce karsiligi yok
    return [64 => 'Saldırı Değeri %', 65 => 'Savunma %', 66 => 'Tecrübe (EXP) %', 67 => 'Eşya Düşme %', 68 => 'Yang Düşme %',
            69 => 'Maksimum HP %', 70 => 'Maksimum SP %'] + EsyaPro::applyTypes();
  }

  /** item_proto'da efsun turunu tutan sutun */
  private static function efsunSutunu(string $mod): string
  {
    return $mod === 'affect' ? 'value1' : 'value0';
  }

  /** Seviye siniri: [deger, limit yuvasi veya null (bos yuva yok)] */
  private static function seviye($r): array
  {
    foreach ([0, 1] as $i) {
      if ((int) $r->{"limittype$i"} === 1) { return [(int) $r->{"limitvalue$i"}, $i]; }
    }
    foreach ([0, 1] as $i) {
      if ((int) $r->{"limittype$i"} === 0) { return [0, $i]; }
    }
    return [0, null];
  }

  /** vnum => su an ACIK olan sinirsiz esya adedi (socket0 = 1) */
  private function acikAdet(array $vnums): array
  {
    $out = [];
    $in = implode(',', array_map('intval', $vnums));
    foreach ($this->oyun()->query("SELECT vnum, COUNT(*) c FROM player.item WHERE vnum IN ($in) AND socket0 = 1 GROUP BY vnum")->getResult() as $r) {
      $out[(int) $r->vnum] = (int) $r->c;
    }
    return $out;
  }

  private function oyun()
  {
    return \Config\Database::connect('metin2');
  }

  public static function mod(int $type, int $subtype): string
  {
    if ($type === 27) { return 'blend'; }
    if ($type === 3 && $subtype === 8) { return 'affect'; }
    if ($type === 3 && $subtype === 7) { return 'ability'; }
    if ($type === 3 && $subtype === 10) { return 'sinirsiz'; }
    return '';
  }

  /** [vnum => blend bolumu] ; hata metni ikinci elemanda */
  public function blend(): array
  {
    $r = (new ControlApi())->Get('/blend_get', 10);
    if (empty($r['ok'])) {
      return [[], (string) ($r['error'] ?? 'kontrol API yanıt vermedi')];
    }
    $out = [];
    foreach ($r['items'] ?? [] as $x) {
      $out[(int) $x['vnum']] = $x;
    }
    return [$out, null];
  }

  public function satir(int $vnum)
  {
    return $this->oyun()->query('SELECT * FROM item_proto WHERE vnum = ?', [$vnum])->getRow();
  }

  public static function katalogdaMi(int $vnum): bool
  {
    foreach (self::gruplar() as $g) {
      if (in_array($vnum, $g[1], true)) { return true; }
    }
    return false;
  }

  /** Ekran listesi */
  public function liste(): array
  {
    $grup = [];
    foreach (self::gruplar() as $k => $g) {
      foreach ($g[1] as $v) { $grup[$v] = $k; }
    }
    $db   = $this->oyun();
    $in   = implode(',', array_map('intval', array_keys($grup)));
    $rows = $db->query("SELECT vnum, locale_name, type, subtype, flag, gold, shop_buy_price,
                          value0, value1, value2, value3,
                          limittype0, limitvalue0, limittype1, limitvalue1 FROM item_proto WHERE vnum IN ($in)")->getResult();
    $dukkan = [];
    foreach ($db->query("SELECT DISTINCT shop_vnum, item_vnum FROM shop_item WHERE item_vnum IN ($in)")->getResult() as $s) {
      $dukkan[(int) $s->item_vnum][] = (int) $s->shop_vnum;
    }
    [$blend, $blendHata] = $this->blend();
    // "kirmizi+.png" gibi adlarda base_url "+" isaretini bosluga (%20) ceviriyor
    $icons   = array_map(function ($u) { return str_replace('%20', '%2B', $u); }, EsyaPro::iconMap(array_keys($grup)));
    $applies = self::efsunAdlari();
    $acik    = $this->acikAdet(array_keys($grup));

    $out = [];
    foreach ($rows as $r) {
      $vnum = (int) $r->vnum;
      $mod  = self::mod((int) $r->type, (int) $r->subtype);
      if ($mod === '') { continue; }
      $x = [
        'vnum' => $vnum, 'ad' => EsyaPro::fromDb($r->locale_name), 'grup' => $grup[$vnum], 'mod' => $mod,
        'ikon' => $icons[$vnum] ?? '', 'sinirsiz' => $mod === 'sinirsiz', 'gold' => (int) $r->gold,
        'geri' => (int) $r->shop_buy_price, 'dukkan' => $dukkan[$vnum] ?? [], 'yigin' => (bool) ((int) $r->flag & 4),
        'seviye' => self::seviye($r)[0], 'acik' => $mod === 'sinirsiz' ? ($acik[$vnum] ?? 0) : 0,
        'apply' => 0, 'efsun' => '', 'deger' => null, 'sure' => null, 'degerler' => [], 'sureler' => [],
      ];
      if ($mod === 'affect') {
        $x['apply'] = (int) $r->value1; $x['deger'] = (int) $r->value2; $x['sure'] = (int) $r->value3;
      } elseif ($mod === 'ability') {
        $x['apply'] = (int) $r->value0; $x['sure'] = (int) $r->value1; $x['deger'] = (int) $r->value2;
      } elseif ($mod === 'sinirsiz') {
        $x['apply'] = (int) $r->value0; $x['deger'] = (int) $r->value1;
      } elseif (isset($blend[$vnum])) {
        $b = $blend[$vnum];
        $x['apply'] = self::applyId((string) $b['apply']);
        $x['degerler'] = $b['values']; $x['sureler'] = $b['durations'];
        if (!$x['apply']) { $x['efsun'] = (string) $b['apply']; }
      }
      if ($x['efsun'] === '') { $x['efsun'] = $x['apply'] ? ($applies[$x['apply']] ?? ('#' . $x['apply'])) : '—'; }
      $out[] = $x;
    }
    $sira = array_flip(array_keys($grup));
    usort($out, function ($a, $b) use ($sira) { return $sira[$a['vnum']] <=> $sira[$b['vnum']]; });
    $secenek = [];
    foreach (array_keys(self::APPLY) as $i) { $secenek[] = [$i, $applies[$i] ?? self::APPLY[$i]]; }
    usort($secenek, function ($a, $b) { return strcoll($a[1], $b[1]); });
    return ['liste' => $out, 'efsunlar' => $secenek, 'abilityIzin' => self::ABILITY_APPLY, 'blendHata' => $blendHata, 'bekleyen' => EsyaPro::dirtyCount($db)];
  }

  /**
   * Bir esyanin efsun degeri / suresi / fiyatini kaydeder.
   * $in: ad, seviye, efsun (APPLY no), deger, sure, gold, geri ; blend icin degerler[5], sureler[5]
   * @return array{ok:bool,mesaj:string}
   */
  public function kaydet(int $vnum, array $in): array
  {
    if (!self::katalogdaMi($vnum) || !($cur = $this->satir($vnum))) {
      return ['ok' => false, 'mesaj' => 'Eşya bu listede değil veya item_proto\'da yok.'];
    }
    $mod = self::mod((int) $cur->type, (int) $cur->subtype);
    if ($mod === '') {
      return ['ok' => false, 'mesaj' => 'Bu eşyanın türü desteklenmiyor.'];
    }
    $sayi = function (string $ad, $v, int $min, int $max) {
      $v = trim((string) $v);
      if (!preg_match('/^\d{1,10}$/', $v) || (int) $v < $min || (int) $v > $max) {
        throw new \InvalidArgumentException("$ad $min ile $max arasında tam sayı olmalı.");
      }
      return (int) $v;
    };

    try {
      $yeni = [
        'gold'           => $sayi('NPC satış fiyatı', $in['gold'] ?? '', 0, 2000000000),
        'shop_buy_price' => $sayi('NPC\'ye geri satış fiyatı', $in['geri'] ?? '', 0, 2000000000),
      ];
      $blendRow = null;
      if ($mod === 'blend') {
        $blendRow = ['vnum' => $vnum, 'values' => [], 'durations' => []];
        for ($i = 0; $i < self::SEVIYE; $i++) {
          $blendRow['values'][]    = $sayi(($i + 1) . '. kademe değeri', $in['degerler'][$i] ?? '', 0, 1000000);
          $blendRow['durations'][] = $sayi(($i + 1) . '. kademe süresi', $in['sureler'][$i] ?? '', 1, 31536000);
        }
      } else {
        $deger = $sayi('Efsun değeri', $in['deger'] ?? '', 0, 1000000);
        if ($mod === 'affect') { $yeni['value2'] = $deger; $yeni['value3'] = $sayi('Süre (saniye)', $in['sure'] ?? '', 1, 31536000); }
        if ($mod === 'ability') { $yeni['value2'] = $deger; $yeni['value1'] = $sayi('Süre (saniye)', $in['sure'] ?? '', 1, 31536000); }
        if ($mod === 'sinirsiz') { $yeni['value1'] = $deger; }
      }

      [$seviye, $yuva] = self::seviye($cur);
      if (isset($in['seviye'])) {
        $s = $sayi('Seviye sınırı', $in['seviye'], 0, 250);
        if ($s !== $seviye) {
          if ($yuva === null) { throw new \InvalidArgumentException('Bu eşyada boş sınır yuvası yok, seviye sınırı eklenemiyor.'); }
          $yeni["limittype$yuva"]  = $s > 0 ? 1 : 0;
          $yeni["limitvalue$yuva"] = $s;
        }
      }
      $efsun = (int) ($in['efsun'] ?? 0);   // 0 = degistirme
      if ($efsun && !isset(self::APPLY[$efsun])) { throw new \InvalidArgumentException('Geçersiz efsun türü.'); }
      if ($efsun && $mod !== 'blend') {
        $sutun = self::efsunSutunu($mod);
        if ($efsun !== (int) $cur->$sutun) {
          if ($mod === 'ability' && !in_array($efsun, self::ABILITY_APPLY, true)) {
            throw new \InvalidArgumentException('Bu iksir türünde oyun seçilen efsunu desteklemiyor.');
          }
          $yeni[$sutun] = $efsun;
        }
      }
      $ad = isset($in['ad']) ? trim((string) $in['ad']) : null;
      if ($ad !== null && $ad !== EsyaPro::fromDb($cur->locale_name)) {
        if ($h = EsyaPro::nameError($ad)) { throw new \InvalidArgumentException($h); }
      } else {
        $ad = null;
      }
    } catch (\InvalidArgumentException $e) {
      return ['ok' => false, 'mesaj' => $e->getMessage()];
    }

    $fark = [];
    foreach ($yeni as $k => $v) {
      if ((int) $cur->$k !== $v) { $fark[$k] = $v; }
    }
    // Acik sinirsiz esyanin turu/degeri degisirse cekirdek eski efsunu bulamaz: oyuncuda kalici takilir ve ustune yenisi eklenir
    if ($mod === 'sinirsiz' && (isset($fark['value0']) || isset($fark['value1']))) {
      $n = $this->acikAdet([$vnum])[$vnum] ?? 0;
      if ($n > 0) {
        return ['ok' => false, 'mesaj' => "Efsun türü/değeri kaydedilmedi: bu eşya şu an $n oyuncuda AÇIK. Değiştirilirse eski efsun karakterde kalıcı olarak takılı kalır. Önce oyuncular eşyayı kapatmalı (yeni kapatıldıysa birkaç dakika bekleyin)."];
      }
    }
    if ($ad !== null) { $fark['locale_name'] = $ad; }

    $mesaj = [];
    $blendDegisti = false;
    if ($blendRow) {
      [$blend, $hata] = $this->blend();
      if ($hata !== null || !isset($blend[$vnum])) {
        return ['ok' => false, 'mesaj' => 'blend.txt okunamadı: ' . ($hata ?? "$vnum bölümü yok")];
      }
      if ($efsun && $efsun !== self::applyId((string) $blend[$vnum]['apply'])) { $blendRow['apply'] = self::APPLY[$efsun]; }
      $blendDegisti = isset($blendRow['apply']) || $blend[$vnum]['values'] !== $blendRow['values'] || $blend[$vnum]['durations'] !== $blendRow['durations'];
      if ($blendDegisti) {
        $r = (new ControlApi())->Post('/blend_apply', ['rows' => [$blendRow]], 20);
        if (empty($r['ok'])) {
          return ['ok' => false, 'mesaj' => 'blend.txt yazılamadı: ' . ($r['error'] ?? '?')];
        }
        $mesaj[] = 'blend.txt güncellendi (yedek alındı). Yeni değerler kanallar yeniden başlatıldıktan sonra ÜRETİLEN şebnemlerde geçerli olur; mevcut eşyalar eski değerini korur.';
      }
    }

    if (!$fark && !$blendDegisti) {
      return ['ok' => true, 'mesaj' => 'Değişiklik yok.'];
    }
    if ($fark) {
      $db = $this->oyun();
      $onceki = EsyaPro::dirtyCount($db);
      $sql = $fark;
      if (isset($sql['locale_name'])) { $sql['locale_name'] = EsyaPro::toDb($sql['locale_name']); }
      $db->table('item_proto')->where('vnum', $vnum)->update($sql);
      EsyaPro::markDirty($db, [$vnum => $fark]);
      $push = EsyaPro::push($db);   // item_proto.txt + RELOAD p
      $mesaj[] = 'item_proto kaydedildi. ' . $push['msg'];
      if ($onceki > 0) { $mesaj[] = "(Eşya Yönetimi'nde bekleyen $onceki değişiklik de aynı gönderime dahil edildi.)"; }
      if (!$push['ok']) {
        return ['ok' => false, 'mesaj' => implode(' ', $mesaj)];
      }
      if (isset($fark['locale_name'])) { $mesaj[] = 'Not: oyun istemcisi eşya adını kendi paketinden gösterir; oyuncuların yeni adı görmesi için istemci güncellemesi gerekir.'; }
    }
    return ['ok' => true, 'mesaj' => implode(' ', $mesaj)];
  }

  /**
   * Seti karakterin HESAP deposuna yazar (MALL = Nesne Market deposu, SAFEBOX = Depo).
   * Envantere dogrudan yazilmaz: oyun sunucusu envanteri bellekte tuttugu icin satir ezilir/kaybolur.
   */
  public function setGonder(string $karakter, string $set, string $hedef, int $kademe, int $adet): array
  {
    $setler = self::setler();
    if (!isset($setler[$set]) || !in_array($hedef, ['MALL', 'SAFEBOX'], true)) {
      return ['ok' => false, 'mesaj' => 'Geçersiz set veya hedef.'];
    }
    $kademe = max(1, min(self::SEVIYE, $kademe));
    $adet   = max(1, min(200, $adet));
    $db = $this->oyun();
    $oyuncu = $db->query('SELECT p.name, p.account_id, a.login FROM player.player p
                            JOIN account.account a ON a.id = p.account_id WHERE p.name = ? LIMIT 1',
                         [EsyaPro::toDb($karakter)])->getRow();
    if (!$oyuncu) {
      return ['ok' => false, 'mesaj' => 'Karakter bulunamadı: ' . $karakter];
    }
    $aid = (int) $oyuncu->account_id;

    $vnums = $setler[$set][1];
    $protos = [];
    foreach ($db->query('SELECT vnum, type, subtype, flag, size FROM item_proto WHERE vnum IN (' . implode(',', array_map('intval', $vnums)) . ')')->getResult() as $p) {
      $protos[(int) $p->vnum] = $p;
    }
    [$blend, $blendHata] = $this->blend();

    $satirlar = [];
    $atlanan  = [];
    foreach ($vnums as $v) {
      if (!isset($protos[$v])) { $atlanan[] = $v; continue; }
      $p = $protos[$v];
      $s = ['vnum' => $v, 'count' => 1, 'socket' => [0, 0, 0]];
      if ((int) $p->type === 27) {
        $b = $blend[$v] ?? null;
        $apply = $b ? self::applyId((string) $b['apply']) : 0;
        if (!$apply || !isset($b['values'][$kademe - 1], $b['durations'][$kademe - 1])) { $atlanan[] = $v; continue; }
        $s['socket'] = [$apply, (int) $b['values'][$kademe - 1], (int) $b['durations'][$kademe - 1]];
      } elseif ((int) $p->flag & 4) {
        $s['count'] = $adet;
      }
      $satirlar[] = $s;
    }
    if (!$satirlar) {
      return ['ok' => false, 'mesaj' => 'Gönderilecek eşya yok.' . ($blendHata ? ' blend.txt okunamadı: ' . $blendHata : '')];
    }

    // Nesne Market ile ayni kilit adi: depo yerlesimi sirayla yurur
    $kilit = 'portal_market_' . $aid;
    $got = $db->query('SELECT GET_LOCK(?, 8) AS l', [$kilit])->getRow();
    if (!$got || (int) $got->l !== 1) {
      return ['ok' => false, 'mesaj' => 'İşlem sırası dolu, birkaç saniye sonra tekrar deneyin.'];
    }
    try {
      $dolu = [];
      $rows = $db->query('SELECT i.pos, COALESCE(p.size, 1) AS size FROM player.item i LEFT JOIN player.item_proto p ON p.vnum = i.vnum
                            WHERE i.owner_id = ? AND i.window = ?', [$aid, $hedef])->getResult();
      foreach ($rows as $r) {
        for ($k = 0; $k < max(1, (int) $r->size); $k++) { $dolu[(int) $r->pos + $k * self::MALL_COLS] = true; }
      }
      $bos = [];
      for ($pos = 0; $pos < self::MALL_COLS * self::MALL_ROWS && count($bos) < count($satirlar); $pos++) {
        if (empty($dolu[$pos])) { $bos[] = $pos; }
      }
      if (count($bos) < count($satirlar)) {
        return ['ok' => false, 'mesaj' => 'Depoda yeterli boş yer yok: ' . count($satirlar) . ' göz gerekli, ' . count($bos) . ' boş.'];
      }
      foreach ($satirlar as $i => $s) {
        $db->query('INSERT INTO player.item (owner_id, `window`, pos, `count`, vnum, socket0, socket1, socket2) VALUES (?,?,?,?,?,?,?,?)',
                   [$aid, $hedef, $bos[$i], $s['count'], $s['vnum'], $s['socket'][0], $s['socket'][1], $s['socket'][2]]);
      }
    } finally {
      $db->query('SELECT RELEASE_LOCK(?)', [$kilit]);
    }

    $hedefAd = $hedef === 'MALL' ? 'Nesne Market deposuna' : 'depoya';
    $mesaj = count($satirlar) . ' eşya ' . $karakter . ' karakterinin hesabındaki ' . $hedefAd
           . ' eklendi. Depo penceresi açıksa kapatıp yeniden açılmalı.';
    if ($atlanan) { $mesaj .= ' Atlanan: ' . implode(', ', $atlanan) . '.'; }
    LogAdd("Şebnem/İksir seti ($set) gönderildi: $karakter [{$oyuncu->login}] $hedef, " . count($satirlar) . ' eşya', 'SebnemIksir/Index', session('user_id'));
    return ['ok' => true, 'mesaj' => $mesaj];
  }

  public function karakterAra(string $q): array
  {
    $like = addcslashes(EsyaPro::toDb($q), '%_\\') . '%';
    $out = [];
    foreach ($this->oyun()->query('SELECT name, level FROM player.player WHERE name LIKE ? ORDER BY name LIMIT 12', [$like])->getResult() as $r) {
      $out[] = ['ad' => EsyaPro::fromDb($r->name), 'seviye' => (int) $r->level];
    }
    return $out;
  }
}
