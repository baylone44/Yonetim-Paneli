<?php
/**
 * Oyuncu & Karakter Yonetim Merkezi yardimcilari
 * (Oyuncu controller'inda helper('Oyuncu') ile yuklenir)
 */

/** Sinif ikonu (inline SVG, Tabler cizgi stili) */
function OyuncuSinifIkon($job, $size = 22)
{
  $paths = [
    'sword' => '<path d="M20 4v5l-9 7l-4 4l-3 -3l4 -4l7 -9z"/><path d="M6.5 11.5l6 6"/>',
    'bow'   => '<path d="M12 12m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M12 7a5 5 0 1 0 5 5"/><path d="M13 3.055a9 9 0 1 0 7.941 7.945"/><path d="M15 6v3h3l3 -3h-3v-3z"/><path d="M15 9l-3 3"/>',
    'flame' => '<path d="M12 12c2 -2.96 0 -7 -1 -8c0 3.038 -1.773 4.741 -3 6c-1.226 1.26 -2 3.24 -2 5a6 6 0 1 0 12 0c0 -1.532 -1.056 -3.94 -2 -5c-1.786 3 -2.791 3 -4 2z"/>',
    'wand'  => '<path d="M6 21l15 -15l-3 -3l-15 15l3 3"/><path d="M15 6l3 3"/><path d="M9 3a2 2 0 0 0 2 2a2 2 0 0 0 -2 2a2 2 0 0 0 -2 -2a2 2 0 0 0 2 -2"/><path d="M19 13a2 2 0 0 0 2 2a2 2 0 0 0 -2 2a2 2 0 0 0 -2 -2a2 2 0 0 0 2 -2"/>',
    'paw'   => '<path d="M14.7 13.5c-1.1 -2 -1.441 -2.5 -2.7 -2.5c-1.259 0 -1.736 .755 -2.836 2.747c-.942 1.703 -2.846 1.845 -3.321 3.291c-.097 .265 -.145 .677 -.143 .962c0 1.176 .787 2 1.8 2c1.259 0 3 -1 4.5 -1s3.241 1 4.5 1c1.013 0 1.8 -.823 1.8 -2c0 -.285 -.049 -.697 -.146 -.962c-.475 -1.451 -2.512 -1.835 -3.454 -3.538z"/><path d="M5 7m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0"/><path d="M19 7m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0"/><path d="M9 4m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0"/><path d="M15 4m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0"/>',
  ];
  // job: 0 savasci(E) 1 ninja(K) 2 sura(E) 3 saman(K) 4 savasci(K) 5 ninja(E) 6 sura(K) 7 saman(E) 8 lycan
  $map = [0 => 'sword', 4 => 'sword', 1 => 'bow', 5 => 'bow', 2 => 'flame', 6 => 'flame', 3 => 'wand', 7 => 'wand', 8 => 'paw'];
  $key = $map[(int)$job] ?? 'sword';
  // sinif rengi ve cinsiyet (job: 0,2,5,7 erkek; 1,3,4,6 kadin; 8 lycan -> rozet yok)
  $renk = ['sword' => '#d63939', 'bow' => '#2fb344', 'flame' => '#ae3ec9', 'wand' => '#4299e1', 'paw' => '#f76707'][$key];
  $j = (int)$job;
  $cins = in_array($j, [0, 2, 5, 7], true) ? 'e' : (in_array($j, [1, 3, 4, 6], true) ? 'k' : '');
  // gercek karakter yuzu: assets/img/icon/face/<sinif>_<m|w>.png (job: 0 w_m 1 a_w 2 s_m 3 sa_w 4 w_w 5 a_m 6 s_w 7 sa_m 8 wolfman_m)
  $yuz = [0 => 'warrior_m', 1 => 'assassin_w', 2 => 'sura_m', 3 => 'shaman_w', 4 => 'warrior_w', 5 => 'assassin_m', 6 => 'sura_w', 7 => 'shaman_m', 8 => 'wolfman_m'][(int)$job] ?? 'warrior_m';
  $svg = '<img class="op-sinif op-yuz" src="'.base_url('assets/img/icon/face/'.$yuz.'.png').'" width="'.$size.'" height="'.$size.'" alt="" style="width:'.$size.'px;height:'.$size.'px;border-radius:'.(int)round($size*0.22).'px;box-shadow:0 0 0 2px '.$renk.';object-fit:cover">';
  $rozet = '';
  if ($cins !== '') {
    $r = max(10, (int)round($size * 0.5));
    $c = $cins === 'e' ? '#206bc4' : '#d6336c';
    $yol = $cins === 'e'
      ? '<circle cx="10" cy="14" r="5"/><path d="M19 5l-5.4 5.4"/><path d="M15 5h4v4"/>'
      : '<circle cx="12" cy="9" r="5"/><path d="M12 14v7"/><path d="M9 18h6"/>';
    $rozet = '<span style="position:absolute;right:-'.(int)round($r*0.3).'px;bottom:-'.(int)round($r*0.3).'px;width:'.$r.'px;height:'.$r.'px;border-radius:50%;background:#fff;box-shadow:0 0 0 1px '.$c.';display:flex;align-items:center;justify-content:center;color:'.$c.'">'
      .'<svg xmlns="http://www.w3.org/2000/svg" width="'.($r-2).'" height="'.($r-2).'" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">'.$yol.'</svg></span>';
  }
  $baslik = function_exists('KarakterTipi') ? htmlspecialchars((string)KarakterTipi($j), ENT_QUOTES, 'UTF-8') : '';
  return '<span class="op-ikon" title="'.$baslik.'" style="position:relative;display:inline-flex;vertical-align:middle;line-height:0">'.$svg.$rozet.'</span>';
}

/** Tahmini cevrimici durumu: son kayit zamani son $dk dakika icindeyse */
function OyuncuCevrimici($sonOyun, $dk = 10)
{
  if (empty($sonOyun) || strpos((string)$sonOyun,'0000-00-00')===0) {
    return false;
  }
  $t = strtotime($sonOyun);
  return $t && (time() - $t) <= $dk * 60 && (time() - $t) >= -3600;
}

/** Ekipman yuvasi eslemesi: pos => anahtar */
function OyuncuEkipmanYuvalari()
{
  return [
    4  => 'silah',
    0  => 'govde',
    1  => 'kask',
    10 => 'kalkan',
    5  => 'kolye',
    6  => 'kupe',
    2  => 'ayakkabi',
    3  => 'bilezik',
    7  => 'unique1',
    8  => 'unique2',
    9  => 'ok',
    // bu derlemede: 21 kostum govde, 22 kostum sac, 23 kostum sash, 24 kostum silah, 25 binek, 26/27 yuzuk, 28 kemer, 29 evcil
    21 => 'kgovde',
    22 => 'ksac',
    23 => 'ksash',
    24 => 'ksilah',
    25 => 'kbinek',
    26 => 'yuzuk1',
    27 => 'yuzuk2',
    28 => 'kemer',
    29 => 'evcil',
  ];
}

function OyuncuH($s)
{
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function OyuncuEsyaAdi($ham, $vnum)
{
  $ad = trim((string)mb_convert_encoding((string)$ham, 'UTF-8', 'ISO-8859-9'));
  return $ad !== '' ? $ad : 'Bilinmeyen Eşya ('.(int)$vnum.')';
}

/**
 * Oyun ici tooltip HTML'i.
 * $efsun: [id => ad], $tasAdlari: [vnum => ham locale_name]
 */
function OyuncuTooltip($r, $efsun, $tasAdlari)
{
  $ad   = OyuncuEsyaAdi($r->locale_name, $r->vnum);
  $html = '<div class="ot-baslik">'.OyuncuH($ad).($r->count > 1 ? ' <span class="ot-adet">x'.(int)$r->count.'</span>' : '').'</div>';

  $tip = (int)($r->p_type ?? 0);
  $alt = (int)($r->p_subtype ?? 0);
  $v   = [];
  for ($i = 0; $i <= 5; $i++) { $k = 'p_v'.$i; $v[$i] = (int)($r->$k ?? 0); }

  // seviye siniri
  foreach ([0, 1] as $i) {
    $lt = 'p_lt'.$i; $lv = 'p_lv'.$i;
    if ((int)($r->$lt ?? 0) === 1 && (int)($r->$lv ?? 0) > 0 && (int)$r->$lv < 200) {
      $html .= '<div class="ot-limit">Seviye: '.(int)$r->$lv.'</div>';
    }
  }

  // temel degerler
  if ($tip === 1 && ($v[3] || $v[4])) {
    $html .= '<div class="ot-temel">Saldırı Değeri: '.($v[3] + $v[5]).' - '.($v[4] + $v[5]).'</div>';
    if ($v[1] || $v[2]) {
      $html .= '<div class="ot-temel">Büyülü Saldırı Değeri: '.($v[1] + $v[5]).' - '.($v[2] + $v[5]).'</div>';
    }
  } elseif ($tip === 2 && in_array($alt, [0, 1, 2, 4], true) && $v[1] > 0) {
    $html .= '<div class="ot-temel">Defans: '.($v[1] + $v[5] * 2).'</div>';
  }

  // esyanin kendi (proto) bonuslari
  for ($i = 0; $i <= 3; $i++) {
    $t = 'p_at'.$i; $d = 'p_av'.$i;
    if ((int)($r->$t ?? 0) > 0) {
      $id   = (int)$r->$t;
      $html .= '<div class="ot-bonus">'.OyuncuH($efsun[$id] ?? ('Bonus #'.$id)).': '.(int)$r->$d.'</div>';
    }
  }

  // efsunlar (ilk 5 normal, 6-7 nadir)
  for ($i = 0; $i <= 6; $i++) {
    $t = 'attrtype'.$i; $d = 'attrvalue'.$i;
    if ((int)($r->$t ?? 0) > 0) {
      $id   = (int)$r->$t;
      $val  = (int)$r->$d;
      $html .= '<div class="'.($i >= 5 ? 'ot-nadir' : 'ot-efsun').'">'.OyuncuH($efsun[$id] ?? ('Efsun #'.$id)).' '.($val >= 0 ? '+' : '').$val.'</div>';
    }
  }

  // soketler / taslar / sure
  for ($i = 0; $i <= 5; $i++) {
    $s = 'socket'.$i;
    $deger = (int)($r->$s ?? 0);
    if ($deger <= 0) { continue; }
    if ($i === 0 && $deger > 1000000000) {
      $html .= '<div class="ot-sure">Bitiş: '.date('d.m.Y H:i', $deger).'</div>';
    } elseif ($deger > 1 && isset($tasAdlari[$deger])) {
      $html .= '<div class="ot-tas">◆ '.OyuncuH(OyuncuEsyaAdi($tasAdlari[$deger], $deger)).'</div>';
    }
  }

  $html .= '<div class="ot-alt">ID '.(int)$r->id.' · Vnum '.(int)$r->vnum.' · Slot '.(int)$r->pos.'</div>';
  return $html;
}

/**
 * Satirlari JSON'a uygun esya dizisine cevirir.
 * Donus: [ ['id','vnum','pos','window','count','size','icon','name','tip','efsun'=>bool], ... ]
 */
function OyuncuEsyaListesi(array $rows, $oyuncuModel, $db)
{
  if (!$rows) { return []; }
  $vnums = [];
  $tas   = [];
  foreach ($rows as $r) {
    $vnums[] = (int)$r->vnum;
    for ($i = 0; $i <= 5; $i++) {
      $s = 'socket'.$i;
      $d = (int)($r->$s ?? 0);
      if ($d > 1 && $d <= 1000000000) { $tas[] = $d; }
    }
  }
  $ikonlar  = $oyuncuModel->IkonlarToplu($vnums);
  $tasAdlari = $oyuncuModel->EsyaAdlari($tas, $db);
  $efsun = [];
  foreach ($oyuncuModel->EfsunlarID() as $e) { $efsun[(int)$e->id] = $e->name; }

  $out = [];
  foreach ($rows as $r) {
    $adetEfsun = 0;
    for ($i = 0; $i <= 6; $i++) { $t = 'attrtype'.$i; if ((int)($r->$t ?? 0) > 0) { $adetEfsun++; } }
    $out[] = [
      'id'     => (int)$r->id,
      'vnum'   => (int)$r->vnum,
      'pos'    => (int)$r->pos,
      'window' => $r->window,
      'count'  => (int)$r->count,
      'size'   => max(1, min(3, (int)($r->p_size ?? 1))),
      'icon'   => $ikonlar[(int)$r->vnum] ?? '60001.png',
      'name'   => OyuncuEsyaAdi($r->locale_name, $r->vnum),
      'tip'    => OyuncuTooltip($r, $efsun, $tasAdlari),
      'efsun'  => $adetEfsun,
    ];
  }
  return $out;
}
