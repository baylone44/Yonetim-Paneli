<?php /** Ana sayfa: $haberler, $ayar */
$link = function ($u) { $u = trim((string) $u); return preg_match('~^(https?://|/)~i', $u) ? esc($u) : '#'; };
$img = function ($n) { return base_url('assets/portal/hira/assets/images/news-img-' . $n . '.jpg'); };
?>
<div class="news-block"><div class="news-top-block">
  <div class="top-news" style="background-image:url(<?= $img(1) ?>);">
    <div class="top-news-title"><a href="<?= $link($ayar['tanitim']) ?>">Oyun Rehberi</a></div>
    <div class="top-news-info">Serverimize yeni mi başlıyorsun? Oyun rehberi ile özellikleri görüntüleyebilirsin.</div>
    <div class="top-news-read-more"><i class="nav-icon"></i><a href="<?= $link($ayar['tanitim']) ?>" target="_blank" rel="noopener">Rehbere git</a></div>
  </div>
  <div class="top-news" style="background-image:url(<?= $img(2) ?>);">
    <div class="top-news-title"><a href="<?= $link($ayar['youtube']) ?>">Tanıtım Videoları</a></div>
    <div class="top-news-info">Serverimiz hakkında bilgi edinmek için videolarımızı izleyebilirsin.</div>
    <div class="top-news-read-more"><i class="nav-icon"></i><a href="<?= $link($ayar['youtube']) ?>" target="_blank" rel="noopener">Videolara Gözat</a></div>
  </div>
  <div class="top-news" style="background-image:url(<?= $img(3) ?>);">
    <div class="top-news-title"><a href="<?= $link($ayar['facebook']) ?>">Sosyal Medya</a></div>
    <div class="top-news-info">Güncellemeler ve etkinlikler için takipte kalın.</div>
    <div class="top-news-read-more"><i class="nav-icon"></i><a href="<?= $link($ayar['facebook']) ?>" target="_blank" rel="noopener">Takip Et</a></div>
  </div>
</div></div>
<div class="news-tab-area">
  <div class="tbas-title-warp"><div class="tabs-title"><h4>Haberler</h4></div></div>
  <br>
<?php if (!$haberler): ?>
  <p style="padding:10px">Henüz haber yok.</p>
<?php endif; ?>
<?php foreach ($haberler as $h): ?>
  <div class="tab-text"><div class="tabcontent" style="display:block"><div class="last-news-content"><div class="last-news-warpp">
    <div class="sngle-news-itm">
      <div class="news-itm-title"><div class="t-txt"><h4><?= esc($h['title']) ?></h4><p><small><?= esc(substr((string) $h['tarih'], 0, 16)) ?></small></p></div></div>
      <div class="news-item-content"><div class="news-warp-txt">
<?php if (!empty($h['image'])): ?>
        <div class="news-left"><img src="<?= esc(preg_match('~^https?://~i', $h['image']) ? $h['image'] : base_url(ltrim($h['image'], '/'))) ?>" alt=""></div>
<?php endif; ?>
        <div class="news-right"><p><?= esc($h['content2']) ?></p><p><a href="<?= base_url('portal/haber/' . (int) $h['id']) ?>">Devamı..</a></p></div>
      </div></div>
    </div>
  </div></div></div></div>
<?php endforeach; ?>
</div>
