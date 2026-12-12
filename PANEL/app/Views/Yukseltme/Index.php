<?=view('Static/Header')?>
<link rel="stylesheet" href="<?= base_url('assets/css/esya-pro.css') ?>?v=<?= @filemtime(FCPATH.'assets/css/esya-pro.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/yukseltme-pro.css') ?>?v=<?= @filemtime(FCPATH.'assets/css/yukseltme-pro.css') ?>">

<div class="container-xl ep-page ye-page">
  <div class="page-header d-print-none">
    <div class="row align-items-center g-2">
      <div class="col">
        <ol class="breadcrumb breadcrumb-alternate mb-1" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>">Eşya Yönetimi</a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Yukseltme/Index')?>"><?=lang('Yukseltme.sayfa.yukseltme')?></a></li>
        </ol>
        <h2 class="page-title ep-title">Yükseltme (Refine) Yönetim Merkezi</h2>
      </div>
      <div class="col-auto ep-actions">
        <?php if ($can['duzenle']): ?>
        <button type="button" class="btn ep-btn-ghost" id="btnToplu">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>
          Toplu Güncelleme Sihirbazı
        </button>
        <?php endif; ?>
        <?php if ($can['ekle']): ?>
        <button type="button" class="btn ep-btn-ghost" id="btnYeni">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Yeni Yükseltme Kuralı
        </button>
        <?php endif; ?>
        <?php if ($can['gonder']): ?>
        <button type="button" class="btn btn-primary ep-send" id="btnGonder">
          <svg class="ep-ic" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="8" rx="3"/><path d="M12 20h-6a3 3 0 0 1 -3 -3v-2a3 3 0 0 1 3 -3h10.5M7 8v.01M7 16v.01M18 14v7M15 18l3 3 3-3"/></svg>
          <?=lang('Genel.sunucuyaGonder')?> <span class="ep-count ep-count-light" id="gonderSayi" style="display:none">0</span>
        </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'yukseltme',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Eşya yükseltme (refine) tablolarını düzenleyin.',
  'nkAdimlar' => ['Yükseltme satırını düzenleyin.', 'Kayıt sonrası **RELOAD p** gönderilir.'],
])?>

  <div class="ye-stats">
    <div class="ye-stat"><small>Toplam yükseltme kuralı</small><b id="sToplam">—</b></div>
    <div class="ye-stat"><small>ID aralığı</small><b id="sAralik">—</b></div>
    <div class="ye-stat" id="sYetimBox"><small>Yetim set (yükseltme kuralı yok)</small><b id="sYetim">—</b></div>
    <div class="ye-stat"><small>Gönderilmeyi bekleyen</small><b id="sBekleyen">0</b></div>
  </div>

  <div class="ep-card ep-filters">
    <div class="row g-2 align-items-end">
      <div class="col-lg-3 col-md-6">
        <label class="ep-lbl">Eşya adı / VNUM <span class="ep-hint">(kullandığı yükseltme kuralları)</span></label>
        <div class="ep-search">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6-6"/></svg>
          <input type="text" id="fQ" class="form-control" placeholder="Örn: kılıç, zırh, 11200 ..." autocomplete="off">
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <label class="ep-lbl">İstenen malzeme <span class="ep-hint">(ad / VNUM)</span></label>
        <div class="ep-search">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6-6"/></svg>
          <input type="text" id="fMat" class="form-control" placeholder="Örn: beyaz inci, 27992 ..." autocomplete="off">
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Yükseltme Kuralı ID aralığı</label>
        <div class="input-group">
          <input type="number" id="fIdMin" class="form-control" placeholder="Min" min="0">
          <span class="input-group-text">–</span>
          <input type="number" id="fIdMax" class="form-control" placeholder="Max" min="0">
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Şans aralığı %</label>
        <div class="input-group">
          <input type="number" id="fPMin" class="form-control" placeholder="Min" min="0" max="100">
          <span class="input-group-text">–</span>
          <input type="number" id="fPMax" class="form-control" placeholder="Max" min="0" max="100">
        </div>
      </div>
      <div class="col-lg-2 col-md-12 d-flex gap-1">
        <select id="fKul" class="form-select" title="Kullanım durumu">
          <option value="">Tümü</option>
          <option value="var">Kullanılan</option>
          <option value="yok">Kullanılmayan</option>
        </select>
        <button type="button" class="btn ep-btn-ghost" id="fReset" title="Filtreleri temizle">Sıfırla</button>
      </div>
    </div>
    <div class="ep-meta">
      <div><b id="mToplam">0</b> yükseltme kuralı bulundu <span class="ep-sel" id="mSecili" style="display:none"></span></div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <select id="fSort" class="form-select form-select-sm" style="width:auto">
          <option value="id:asc">ID (artan)</option>
          <option value="id:desc">ID (azalan)</option>
          <option value="prob:desc">Şans (yüksek)</option>
          <option value="prob:asc">Şans (düşük)</option>
          <option value="cost:desc">Yang (yüksek)</option>
          <option value="cost:asc">Yang (düşük)</option>
        </select>
        <select id="fLen" class="form-select form-select-sm" style="width:auto">
          <option value="12">12</option><option value="24" selected>24</option><option value="48">48</option><option value="100">100</option>
        </select>
        <div class="ye-seg" id="viewSeg">
          <button type="button" data-v="kart" class="on" title="Detaylı kart görünümü">▦ Kart</button>
          <button type="button" data-v="tablo" title="Kompakt tablo görünümü">☰ Tablo</button>
        </div>
      </div>
    </div>
  </div>

  <div id="yeList"><div class="ye-empty">Yükleniyor…</div></div>

  <div class="ep-card"><div class="ep-pager">
    <div class="ep-pinfo" id="pInfo"></div>
    <div class="ep-pbtns" id="pBtns"></div>
  </div></div>
</div>

<?php if ($can['duzenle'] || $can['ekle']): ?>
<!-- ======================= YÜKSELTME KURALI DÜZENLE / YENİ ======================= -->
<div class="modal modal-blur fade ep-modal ye-modal" id="receteModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <form id="receteForm" autocomplete="off" onsubmit="return false">
        <div class="ep-mhead">
          <div class="ep-hero">
            <div class="ep-bigicon" id="mIkon"><span>⚒</span></div>
            <div class="ep-hinfo">
              <div class="ep-hname" id="mBaslik">Yükseltme Kuralı</div>
              <div class="ep-hbadges"><span class="ep-badge ep-b-vnum" id="mId">ID</span><span class="ep-badge ep-b-type" id="mKul" style="display:none"></span></div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
        </div>
        <div class="modal-body ep-mbody">
          <ul class="nav ep-tabs" role="tablist">
            <li class="nav-item"><a href="#" class="nav-link active" data-ep-tab="tGenel">Genel &amp; Malzemeler</a></li>
            <li class="nav-item"><a href="#" class="nav-link" data-ep-tab="tKul">Bu Yükseltme Kuralını Kullanan Eşyalar <span class="ep-count" id="tKulSayi">0</span></a></li>
          </ul>
          <div class="ep-pane active" id="tGenel">
            <div class="row g-3">
              <div class="col-lg-7">
                <div class="ye-sect">Malzemeler (Eşya 1–5)</div>
                <div id="slots"></div>
              </div>
              <div class="col-lg-5">
                <div class="ep-box mb-3">
                  <div class="ep-boxh">Yükseltme Kuralı ID</div>
                  <input type="number" name="id" id="fId" class="form-control" min="1" placeholder="Boş bırakırsan otomatik">
                  <div class="ep-hint mt-1" id="idHint"></div>
                </div>
                <div class="ep-box mb-3">
                  <div class="ep-boxh">Yang ücreti</div>
                  <input type="number" name="cost" id="fCost" class="form-control form-control-lg" min="0" value="0">
                  <div class="ep-hint mt-1" id="costHint"></div>
                </div>
                <div class="ep-box" id="probBox">
                  <div class="ep-boxh">Başarı şansı <span class="ye-big-prob ye-pc" id="probBig">100%</span></div>
                  <div class="ye-probbox">
                    <div>
                      <input type="range" class="ye-range" id="probRange" min="0" max="100" step="1" value="100">
                      <div class="ep-rangeticks"><span>0</span><span>25</span><span>50</span><span>75</span><span>100</span></div>
                    </div>
                    <input type="number" name="prob" id="fProb" class="form-control" min="0" max="100" value="100">
                  </div>
                  <div class="ye-bar"><i id="probBar" style="width:100%"></i></div>
                </div>
              </div>
            </div>
          </div>
          <div class="ep-pane" id="tKul">
            <div class="ep-note" id="kulNot"></div>
            <?php if ($can['duzenle']): ?>
            <div class="ep-box mb-3" id="bagla" style="display:none">
              <div class="ep-boxh">Eşyayı bu kurala bağla (yükseltme / dönüşüm)</div>
              <div class="ep-hint mb-2">Kaynak eşya basıldığında hedef eşyaya dönüşür. Örn: kaynak Kılıç+9, hedef bir üst kılıcın +0’ı. Kaydedince txt’ye yazılır ve RELOAD p gönderilir.</div>
              <div id="baglaSlots"></div>
              <button type="button" class="btn btn-primary mt-2" id="btnBagla">Bağla</button>
            </div>
            <?php endif; ?>
            <div class="ye-uwrap" id="kulList"></div>
          </div>
        </div>
        <div class="modal-footer ep-mfoot">
          <button type="button" class="btn ep-btn-ghost me-auto" id="mKopyala" style="display:none">⧉ Kopyala (yeni ID)</button>
          <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
          <button type="submit" class="btn btn-primary" id="mKaydet">Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($can['duzenle']): ?>
<!-- ======================= TOPLU GÜNCELLEME SİHİRBAZI ======================= -->
<div class="modal modal-blur fade ep-modal ye-modal" id="topluModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="modal-header">
        <div><h5 class="modal-title">Toplu Güncelleme Sihirbazı</h5><div class="ep-hint">Önce önizleyin; uygularken <code>refine_proto</code> tablosunun yedek kopyası otomatik alınır (<code>player.refine_proto_bak_…</code>)</div></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <div class="ye-wiz-grid">
          <div class="ep-box">
            <div class="ep-boxh">1 · Kapsam</div>
            <label class="ep-tick mb-2"><input type="radio" name="tKapsam" value="aralik" checked> ID aralığı</label>
            <div class="input-group mb-2"><input type="number" id="tIdMin" class="form-control" placeholder="Başlangıç ID" min="0"><span class="input-group-text">–</span><input type="number" id="tIdMax" class="form-control" placeholder="Bitiş ID" min="0"></div>
            <label class="ep-tick mb-2"><input type="radio" name="tKapsam" value="esya"> Eşya seti <span class="ep-hint">(ad / VNUM → kullandığı yükseltme kuralları)</span></label>
            <input type="text" id="tQ" class="form-control mb-2" placeholder="Örn: Uzun Kılıç, 11200">
            <label class="ep-tick"><input type="radio" name="tKapsam" value="secili"> Listede seçtiklerim <span class="ep-hint" id="tSeciliSayi">(0)</span></label>
          </div>
          <div class="ep-box">
            <div class="ep-boxh">2 · İşlem</div>
            <label class="ep-lbl">Başarı şansı</label>
            <div class="input-group mb-2">
              <select id="tProbMod" class="form-select" style="max-width:190px"><option value="yok">Değiştirme</option><option value="yuzde">Yüzde (±%)</option><option value="puan">Puan (±)</option><option value="sabit">Sabit değer</option></select>
              <input type="number" id="tProbVal" class="form-control" placeholder="Örn: 10 veya -10" step="any">
            </div>
            <label class="ep-lbl">Yang ücreti</label>
            <div class="input-group mb-2">
              <select id="tCostMod" class="form-select" style="max-width:190px"><option value="yok">Değiştirme</option><option value="yuzde">Yüzde (±%)</option><option value="sabit">Sabit değer</option></select>
              <input type="number" id="tCostVal" class="form-control" placeholder="Örn: 20 veya -20" step="any">
            </div>
            <div class="ep-hint">Şans 0–100 arasında sınırlanır, değerler tam sayıya yuvarlanır. Yüzde: yeni = eski × (1 + %/100).</div>
          </div>
        </div>
        <div class="mt-3" id="tOnizleme"></div>
      </div>
      <div class="modal-footer ep-mfoot">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
        <button type="button" class="btn ep-btn-ghost" id="tOnizle">Önizle</button>
        <button type="button" class="btn btn-primary" id="tUygula" disabled>Uygula</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
window.YeCSRF = {name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?>};
window.YeCan = <?= json_encode($can) ?>;
</script>
<?=view('Static/Footer')?>
