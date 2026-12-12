<?=view('Static/Header')?>
<?php
  /** @var bool $canEdit */
  /** @var array $bpTypes */
  /** @var array $bpApply */
  /** @var array $bpRows */
  /** @var array $bpFinal */
  /** @var array $bpSet */
  /** @var int $bpEnabled */
  $canEdit = !empty($canEdit);
  $dis = $canEdit ? '' : 'disabled';
  $aylar = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
?>
<style>
  .bp-card{border:1px solid #e6e8ec;border-radius:12px;background:#fff;margin-bottom:1rem;overflow:hidden}
  .bp-head{padding:12px 18px;border-bottom:1px solid #eef0f3;background:linear-gradient(180deg,#fbfcfd,#f3f5f8);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
  .bp-head h3{margin:0;font-size:1rem;font-weight:700;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
  .bp-body{padding:16px 18px}
  .bp-badge{display:inline-block;font-size:.72rem;padding:.15rem .55rem;border-radius:999px;font-weight:700}
  .bp-badge.on{background:#dcfce7;color:#166534}
  .bp-badge.off{background:#fee2e2;color:#991b1b}
  .bp-tog{position:relative;width:56px;height:30px;flex-shrink:0;display:inline-block}
  .bp-tog input{opacity:0;width:0;height:0}
  .bp-tog span{position:absolute;inset:0;background:#cbd5e1;border-radius:30px;cursor:pointer;transition:.2s}
  .bp-tog span:before{content:"";position:absolute;width:24px;height:24px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.2)}
  .bp-tog input:checked + span{background:#2fb344}
  .bp-tog input:checked + span:before{transform:translateX(26px)}
  .bp-tog input:disabled + span{opacity:.5;cursor:not-allowed}
  .bp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.8rem;margin-bottom:.8rem}
  .bp-grid label,.bp-lbl{display:block;font-size:.76rem;color:#6b7280;margin-bottom:.2rem;font-weight:600}
  .bp-grid input,.bp-grid select,.bp-in{width:100%;padding:.4rem .55rem;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:#111827;font:inherit}
  .bp-note{font-size:.82rem;color:#6b7280;margin:.2rem 0 .8rem}
  .bp-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
  .bp-msg{font-size:.85rem;color:#6b7280}
  .bp-msg.ok{color:#166534}.bp-msg.err{color:#b91c1c}
  .bp-table{width:100%;border-collapse:collapse;font-size:.85rem}
  .bp-table th,.bp-table td{border-bottom:1px solid #eef0f3;padding:.5rem .4rem;text-align:left;vertical-align:middle}
  .bp-table th{color:#6b7280;font-weight:600;white-space:nowrap}
  .bp-it{display:inline-flex;align-items:center;gap:.35rem;margin:0 .5rem .2rem 0}
  .bp-it img,.bp-ico{width:32px;height:32px;object-fit:contain;image-rendering:pixelated;background:#f3f4f6;border-radius:4px}
  .bp-it small{color:#6b7280}
  .bp-rew{display:grid;grid-template-columns:1fr 110px;gap:.6rem;margin-bottom:.5rem}
  .bp-prog{height:8px;background:#e5e7eb;border-radius:999px;overflow:hidden;min-width:90px}
  .bp-prog i{display:block;height:100%;background:#2fb344}
  .bp-form{display:none;border-style:dashed}
  .bp-form.open{display:block}
  .bp-sel-item{display:flex;align-items:center;gap:.4rem}
  .bp-sel-item img{width:24px;height:24px;object-fit:contain}
  body.theme-dark .bp-card{background:#111a26;border-color:#1f2a37}
  body.theme-dark .bp-head{background:#0f1722;border-color:#1f2a37}
  body.theme-dark .bp-grid input,body.theme-dark .bp-grid select,body.theme-dark .bp-in{background:#0b121c;border-color:#26364a;color:#e6edf3}
  body.theme-dark .bp-table th,body.theme-dark .bp-table td{border-color:#1f2a37}
</style>

<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Etkinlik Yönetimi</div>
        <h1 class="page-title">Battle Pass</h1>
      </div>
      <div class="col-auto">
        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('EtkinlikKontrol/Index') ?>">Diğer Etkinlikler</a>
      </div>
    </div>
  </div>

<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'battlepass',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Savaş bileti görevlerini ve ödüllerini düzenleyin; tek tıkla oyuna uygulayın.',
  'nkAdimlar' => [
    '**Görevler** tablosundan görev ekleyin / düzenleyin: tür, hedef (canavar veya eşya), hedef adet ve görev tamamlanınca verilecek **3 ödül eşyası** ile isteğe bağlı **efsun** belirleyin.',
    '**Final Ödülü**, tüm görevler bittiğinde oyuncunun alacağı 3 eşyadır. **Sezon ayı** oyunun config dosyasındaki MONTH_SEASON değeridir (0 = Ocak).',
    '**Kaydet ve Oyuna Uygula** önce config dosyasını sunucuya yazar (yedekli), oyuncu dosyalarını görev sayısına eşitler, sonra açık tüm kanallara anında yenileme gönderir. Oyun yeniden başlatılmaz.',
    'Yeni sezon başlatırken **Oyuncu İlerlemesi** bölümünden tüm oyuncuları tek tıkla sıfırlayın ya da tek tek sıfırlayın.',
    'Üstteki **Aktif / Pasif** anahtarı oyundaki Battle Pass düğmesini açıp kapatır.',
  ],
  'nkIpucu'   => 'Görev sırası, oyuncu ilerlemesinin sırasıdır. Ortadan görev silmek veya sırayı değiştirmek ilerlemeleri kaydırır; böyle bir değişiklikten sonra oyuncu ilerlemesini sıfırlayın.',
])?>

<?php if (!empty($bpUyari)): ?>
  <div class="alert alert-warning">Sunucudaki config okunamadı: <?= esc($bpUyari) ?></div>
<?php endif; ?>

  <!-- Sistem + Sezon + Final -->
  <div class="bp-card">
    <div class="bp-head">
      <h3>Sezon ve Genel Ayarlar <span class="bp-badge <?= $bpEnabled ? 'on' : 'off' ?>" id="bpEnBadge"><?= $bpEnabled ? 'AKTİF' : 'PASİF' ?></span></h3>
      <div class="bp-tog-wrap d-flex align-items-center gap-2">
        <span class="small fw-bold" id="bpEnLabel"><?= $bpEnabled ? 'Sistem açık' : 'Sistem kapalı' ?></span>
        <label class="bp-tog"><input type="checkbox" id="bpEnable" <?= $bpEnabled ? 'checked' : '' ?> <?= $dis ?>><span></span></label>
      </div>
    </div>
    <div class="bp-body">
      <div class="bp-grid">
        <div><label>Sezon adı <small>(panel kaydı)</small></label><input type="text" id="sSeasonName" maxlength="80" value="<?= esc($bpSet['season_name'] ?? '') ?>" <?= $dis ?>></div>
        <div><label>Sezon ayı <small>(oyun config: MONTH_SEASON)</small></label>
          <select id="sMonth" <?= $dis ?>>
            <?php foreach ($aylar as $i => $a): ?><option value="<?= $i ?>" <?= (int)($bpSet['season_month'] ?? 0) === $i ? 'selected' : '' ?>><?= $i ?> - <?= $a ?></option><?php endforeach; ?>
          </select></div>
        <div><label>Başlangıç tarihi <small>(panel kaydı)</small></label><input type="date" id="sStart" value="<?= esc($bpSet['start_date'] ?? '') ?>" <?= $dis ?>></div>
        <div><label>Bitiş tarihi <small>(panel kaydı)</small></label><input type="date" id="sEnd" value="<?= esc($bpSet['end_date'] ?? '') ?>" <?= $dis ?>></div>
      </div>
      <div class="bp-lbl mt-2">Final ödülü (tüm görevler bitince)</div>
      <?php foreach ($bpFinal as $i => $f): $n = $i + 1; ?>
        <div class="bp-rew">
          <div><select class="bp-item" id="sF<?= $n ?>" data-vnum="<?= (int)$f['vnum'] ?>" data-name="<?= esc($f['name']) ?>" data-icon="<?= esc($f['icon']) ?>" <?= $dis ?>></select></div>
          <div><input type="number" class="bp-in" id="sF<?= $n ?>c" min="0" max="65535" value="<?= (int)$f['count'] ?>" placeholder="Adet" <?= $dis ?>></div>
        </div>
      <?php endforeach; ?>
      <div class="bp-note">Sezon adı ve tarihler yalnızca panel kaydıdır; oyun çekirdeği tarih kontrolü yapmaz. Sezonu bitirmek için ilerlemeyi sıfırlayın veya sistemi pasife alın.</div>
      <?php if ($canEdit): ?>
      <div class="bp-actions">
        <button type="button" class="btn btn-primary" id="bpApply">Kaydet ve Oyuna Uygula</button>
        <button type="button" class="btn btn-outline-secondary" id="bpSaveOnly">Yalnızca Panele Kaydet</button>
        <button type="button" class="btn btn-outline-secondary" id="bpImport" title="Sunucudaki config dosyasını panele geri alır">Sunucudan Yeniden Al</button>
        <span class="bp-msg" id="bpMsg"></span>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Görevler -->
  <div class="bp-card">
    <div class="bp-head">
      <h3>Görevler ve Ödüller <span class="bp-badge on"><?= count($bpRows) ?> görev</span></h3>
      <?php if ($canEdit): ?><button type="button" class="btn btn-primary btn-sm" id="bpNew">Yeni Görev Ekle</button><?php endif; ?>
    </div>
    <div class="bp-body" style="overflow-x:auto">
      <table class="bp-table" id="bpTable">
        <thead><tr><th>#</th><th>Görev</th><th>Tür / Hedef</th><th>Ödüller</th><th>Efsun</th><?php if ($canEdit): ?><th style="text-align:right">İşlem</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (!$bpRows): ?>
          <tr><td colspan="6" class="text-muted">Görev yok. "Yeni Görev Ekle" ile başlayın.</td></tr>
        <?php else: foreach ($bpRows as $i => $r): ?>
          <tr data-id="<?= (int)$r['id'] ?>">
            <td><?= $i + 1 ?></td>
            <td><strong><?= esc($r['name']) ?></strong></td>
            <td>
              <?= esc($r['type_label']) ?><br>
              <?php if ((int)$r['target_vnum'] > 0): ?>
                <span class="bp-it"><?php if ($r['target_icon'] !== ''): ?><img src="<?= esc($r['target_icon']) ?>" alt=""><?php endif; ?><small><?= (int)$r['target_vnum'] ?> <?= esc($r['target_name']) ?></small></span>
              <?php endif; ?>
              <small>× <?= number_format((int)$r['target_count'], 0, ',', '.') ?></small>
            </td>
            <td>
              <?php for ($n = 1; $n <= 3; $n++): if ((int)$r['i'.$n.'_vnum'] > 0): ?>
                <span class="bp-it"><?php if ($r['i'.$n.'_icon'] !== ''): ?><img src="<?= esc($r['i'.$n.'_icon']) ?>" alt=""><?php endif; ?><small><?= (int)$r['i'.$n.'_vnum'] ?> <?= esc($r['i'.$n.'_name']) ?> ×<?= (int)$r['i'.$n.'_count'] ?></small></span>
              <?php endif; endfor; ?>
            </td>
            <td><?php if ((int)$r['efsun_type'] > 0): ?><?= esc($r['efsun_label']) ?> +<?= (int)$r['efsun_value'] ?><br><small class="text-muted"><?= esc($r['efsun_text']) ?></small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
            <?php if ($canEdit): ?>
            <td style="text-align:right;white-space:nowrap">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-act="up" title="Yukarı">↑</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" data-act="down" title="Aşağı">↓</button>
              <button type="button" class="btn btn-sm btn-outline-primary" data-act="edit">Düzenle</button>
              <button type="button" class="btn btn-sm btn-outline-danger" data-act="del">Sil</button>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>

      <?php if ($canEdit): ?>
      <form id="bpForm" class="bp-card bp-form mt-3" onsubmit="return false">
        <div class="bp-head"><h3 id="bpFormTitle">Yeni Görev</h3><button type="button" class="btn btn-sm btn-outline-secondary" id="bpFormClose">Kapat</button></div>
        <div class="bp-body">
          <input type="hidden" id="fId" value="0">
          <div class="bp-grid">
            <div><label>Görev türü</label>
              <select id="fType"><?php foreach ($bpTypes as $k => $t): ?><option value="<?= (int)$k ?>" data-kind="<?= esc($t[1]) ?>" data-cl="<?= esc($t[2]) ?>"><?= esc($t[0]) ?></option><?php endforeach; ?></select></div>
            <div><label id="fCountLbl">Hedef adet</label><input type="number" id="fCount" min="1" value="1"></div>
          </div>
          <div class="mb-2" id="fTargetWrap"><label class="bp-lbl" id="fTargetLbl">Hedef (isim veya vnum ara)</label><select id="fTarget" style="width:100%"></select></div>
          <div class="mb-2"><label class="bp-lbl">Görev açıklaması <small>(oyunda görünen ad; ASCII'ye çevrilir)</small></label><input type="text" id="fName" class="bp-in" maxlength="60" placeholder="ör. Lusifer Maglup Et"></div>
          <div class="bp-lbl">Görev ödülü (en fazla 3 eşya)</div>
          <?php for ($n = 1; $n <= 3; $n++): ?>
            <div class="bp-rew"><div><select class="bp-item" id="fI<?= $n ?>" style="width:100%"></select></div><div><input type="number" class="bp-in" id="fI<?= $n ?>c" min="0" max="65535" value="<?= $n === 1 ? 1 : 0 ?>" placeholder="Adet"></div></div>
          <?php endfor; ?>
          <div class="bp-grid mt-2">
            <div><label>Efsun türü <small>(Yok = efsunsuz)</small></label><select id="fEfT" style="width:100%"></select></div>
            <div><label>Efsun değeri</label><input type="number" id="fEfV" min="0" value="0"></div>
            <div><label>Efsun oyun metni</label><input type="text" id="fEfX" maxlength="60" placeholder="ör. Canavarlara Karsi Guc +%5"></div>
            <div><label>Affect no <small>(config: genelde 545)</small></label><input type="number" id="fAff" min="1" value="545"></div>
          </div>
          <div class="bp-actions"><button type="button" class="btn btn-primary" id="fSave">Görevi Kaydet</button><button type="button" class="btn btn-outline-secondary" id="fCancel">İptal</button><span class="bp-msg" id="fMsg"></span></div>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- Oyuncu ilerlemesi -->
  <div class="bp-card">
    <div class="bp-head">
      <h3>Oyuncu İlerlemesi <span class="bp-badge on" id="plCount">-</span></h3>
      <div class="bp-actions">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="plRefresh">Yenile</button>
        <?php if ($canEdit): ?><button type="button" class="btn btn-danger btn-sm" id="plResetAll">Yeni Sezon: Tüm İlerlemeyi Sıfırla</button><?php endif; ?>
      </div>
    </div>
    <div class="bp-body" style="overflow-x:auto">
      <div class="bp-actions mb-2"><input type="search" id="plSearch" class="bp-in" style="max-width:260px" placeholder="Oyuncu ara..."><span class="bp-msg" id="plMsg"></span></div>
      <table class="bp-table"><thead><tr><th>Oyuncu</th><th>İlerleme</th><th>Tamamlanan</th><th>Final ödülü</th><th>Son değişiklik</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
        <tbody id="plBody"><tr><td colspan="6" class="text-muted">Yükleniyor...</td></tr></tbody></table>
    </div>
  </div>
</div>

<script>
(function(){
  var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>;
  var CSRF_NAME = '<?= csrf_token() ?>', CSRF_HASH = '<?= csrf_hash() ?>';
  var ROWS = <?= json_encode($bpRows, JSON_UNESCAPED_UNICODE) ?>;
  var APPLY = <?= json_encode($bpApply, JSON_UNESCAPED_UNICODE) ?>;
  var U = {
    save:'<?= base_url('EtkinlikKontrol/BpKaydet') ?>', del:'<?= base_url('EtkinlikKontrol/BpSil') ?>', move:'<?= base_url('EtkinlikKontrol/BpTasi') ?>',
    sezon:'<?= base_url('EtkinlikKontrol/BpSezonKaydet') ?>', apply:'<?= base_url('EtkinlikKontrol/BpReload') ?>', imp:'<?= base_url('EtkinlikKontrol/BpSunucudanAl') ?>',
    players:'<?= base_url('EtkinlikKontrol/BpOyuncular') ?>', reset:'<?= base_url('EtkinlikKontrol/BpSifirla') ?>', toggle:'<?= base_url('EtkinlikKontrol/Kaydet') ?>',
    item:'<?= base_url('EtkinlikKontrol/ItemAra') ?>', mob:'<?= base_url('EtkinlikKontrol/MobAra') ?>'
  };
  var $ = null;
  function post(url, data){
    data = data || {}; data[CSRF_NAME] = CSRF_HASH;
    return $.ajax({url:url, type:'POST', data:data, dataType:'json'}).always(function(x){ if (x && x.csrf) CSRF_HASH = x.csrf; });
  }
  function say(id, t, ok){ var m = document.getElementById(id); if (m){ m.textContent = t; m.className = 'bp-msg ' + (ok ? 'ok' : 'err'); } }
  function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }
  function fmtItem(o){
    if (!o.id && o.id !== 0) return o.text;
    var ic = o.icon ? '<img src="'+esc(o.icon)+'" alt="">' : '';
    return $('<span class="bp-sel-item">'+ic+'<span>'+esc(o.text)+'</span></span>');
  }
  function initSel($el, url, nullable){
    if (!$el.length) return;
    $el.select2({placeholder:'Isim veya vnum ara...', allowClear:false, width:'100%', minimumInputLength:0, templateResult:fmtItem, templateSelection:fmtItem,
      ajax:{url:url, dataType:'json', delay:250, data:function(p){return {q:p.term||''};},
        processResults:function(d){ var r=(d&&d.results)?d.results.slice():[]; if(nullable) r.unshift({id:0,text:'Yok',icon:''}); return {results:r}; }}});
  }
  function setSel($el, vnum, name, icon){
    vnum = parseInt(vnum,10)||0;
    var text = vnum>0 ? (vnum + (name?(' - '+name):'')) : 'Yok';
    $el.empty().append(new Option(text, vnum, true, true)).trigger('change');
    var d = $el.select2('data'); if (d && d[0]){ d[0].icon = icon||''; $el.trigger('change'); }
  }
  function find(id){ for (var i=0;i<ROWS.length;i++) if (+ROWS[i].id===+id) return ROWS[i]; return null; }

  function form(open){ var f=document.getElementById('bpForm'); if(f) f.classList.toggle('open', open); if(open) f.scrollIntoView({behavior:'smooth',block:'center'}); }
  function typeUi(){
    var o = document.getElementById('fType').selectedOptions[0], kind = o.getAttribute('data-kind');
    document.getElementById('fCountLbl').textContent = o.getAttribute('data-cl') || 'Hedef adet';
    var w = document.getElementById('fTargetWrap'); w.style.display = kind==='none' ? 'none' : 'block';
    document.getElementById('fTargetLbl').textContent = kind==='mob' ? 'Hedef canavar / boss / metin (isim veya vnum ara)' : 'Hedef eşya (isim veya vnum ara)';
    var $t = $('#fTarget'); if ($t.hasClass('select2-hidden-accessible')) $t.select2('destroy');
    initSel($t, kind==='mob' ? U.mob : U.item, false);
    return kind;
  }
  function fill(r){
    document.getElementById('fId').value = r ? r.id : 0;
    document.getElementById('bpFormTitle').textContent = r ? ('Görevi Düzenle #'+r.id) : 'Yeni Görev';
    document.getElementById('fType').value = r ? r.mtype : 2;
    var kind = typeUi();
    document.getElementById('fCount').value = r ? r.target_count : 1;
    document.getElementById('fName').value = r ? r.name : '';
    if (kind !== 'none') setSel($('#fTarget'), r ? r.target_vnum : 0, r ? r.target_name : '', r ? r.target_icon : '');
    for (var n=1;n<=3;n++){ setSel($('#fI'+n), r ? r['i'+n+'_vnum'] : 0, r ? r['i'+n+'_name'] : '', r ? r['i'+n+'_icon'] : '');
      document.getElementById('fI'+n+'c').value = r ? r['i'+n+'_count'] : (n===1?1:0); }
    $('#fEfT').val(String(r ? r.efsun_type : 0)).trigger('change');
    document.getElementById('fEfV').value = r ? r.efsun_value : 0;
    document.getElementById('fEfX').value = r ? (r.efsun_type>0 ? r.efsun_text : '') : '';
    document.getElementById('fAff').value = r ? r.affect_id : 545;
    say('fMsg','',true);
  }
  function applyTypes(){
    var s = document.getElementById('fEfT'), h = '<option value="0">Yok</option>';
    Object.keys(APPLY).forEach(function(k){ h += '<option value="'+k+'">'+esc(APPLY[k])+' ('+k+')</option>'; });
    s.innerHTML = h; $(s).select2({width:'100%'});
  }
  function sezonData(){
    var d = {season_month:$('#sMonth').val(), season_name:$('#sSeasonName').val(), start_date:$('#sStart').val(), end_date:$('#sEnd').val()};
    for (var n=1;n<=3;n++){ d['f'+n+'_vnum'] = $('#sF'+n).val()||0; d['f'+n+'_count'] = $('#sF'+n+'c').val()||0; }
    return d;
  }

  function loadPlayers(){
    $.getJSON(U.players).done(function(j){
      var b = document.getElementById('plBody');
      if (!j || !j.ok){ b.innerHTML = '<tr><td colspan="6" class="text-muted">'+esc((j&&j.msg)||'Liste alınamadı (sunucu kontrol API güncel mi?)')+'</td></tr>'; document.getElementById('plCount').textContent='-'; return; }
      document.getElementById('plCount').textContent = j.players.length + ' oyuncu';
      if (!j.players.length){ b.innerHTML = '<tr><td colspan="6" class="text-muted">Henüz ilerleme kaydı yok.</td></tr>'; return; }
      b.innerHTML = j.players.map(function(p){
        var pc = p.total ? Math.round(p.done*100/p.total) : 0, d = new Date(p.mtime*1000).toLocaleString('tr-TR');
        return '<tr data-name="'+esc(p.name)+'"><td><strong>'+esc(p.name)+'</strong></td><td><div class="bp-prog"><i style="width:'+pc+'%"></i></div></td><td>'+p.done+' / '+p.total+'</td><td>'+(p.final?'Alındı':'-')+'</td><td>'+d+'</td>'
          + (CAN_EDIT ? '<td style="text-align:right"><button type="button" class="btn btn-sm btn-outline-danger" data-act="reset">Sıfırla</button></td>' : '') + '</tr>';
      }).join('');
      filterPlayers();
    }).fail(function(){ document.getElementById('plBody').innerHTML = '<tr><td colspan="6" class="text-muted">Liste alınamadı.</td></tr>'; });
  }
  function filterPlayers(){
    var q = (document.getElementById('plSearch').value||'').toLowerCase();
    document.querySelectorAll('#plBody tr[data-name]').forEach(function(tr){ tr.style.display = tr.getAttribute('data-name').toLowerCase().indexOf(q)>=0 ? '' : 'none'; });
  }

  function boot(){
    if (!window.jQuery || !jQuery.fn.select2){ setTimeout(boot, 80); return; }
    $ = jQuery;
    $('.bp-item').each(function(){ var $e=$(this); initSel($e, U.item, true); setSel($e, $e.data('vnum')||0, $e.data('name')||'', $e.data('icon')||''); });
    loadPlayers();
    document.getElementById('plRefresh').addEventListener('click', loadPlayers);
    document.getElementById('plSearch').addEventListener('input', filterPlayers);
    if (!CAN_EDIT) return;
    applyTypes();
    $('#bpForm .bp-item').each(function(){ initSel($(this), U.item, true); });
    document.getElementById('fType').addEventListener('change', function(){ typeUi(); });

    $('#bpEnable').on('change', function(){
      var on = this.checked ? 1 : 0;
      post(U.toggle, {ev_battlepass:on}).done(function(j){
        var ok = !!(j&&j.ok);
        $('#bpEnBadge').text(on?'AKTİF':'PASİF').toggleClass('on', !!on).toggleClass('off', !on);
        $('#bpEnLabel').text(on?'Sistem açık':'Sistem kapalı');
        say('bpMsg', ok ? (on?'Battle Pass oyunda açıldı.':'Battle Pass oyunda kapatıldı.') : ((j&&j.msg)||'Hata'), ok);
      }).fail(function(){ say('bpMsg','İstek başarısız',false); });
    });
    document.getElementById('bpNew').addEventListener('click', function(){ fill(null); form(true); });
    document.getElementById('bpFormClose').addEventListener('click', function(){ form(false); });
    document.getElementById('fCancel').addEventListener('click', function(){ form(false); });
    document.getElementById('fSave').addEventListener('click', function(){
      var kind = document.getElementById('fType').selectedOptions[0].getAttribute('data-kind');
      var d = {id:$('#fId').val(), mtype:$('#fType').val(), target_count:$('#fCount').val(), target_vnum: kind==='none'?0:($('#fTarget').val()||0), name:$('#fName').val(),
        efsun_type:$('#fEfT').val(), efsun_value:$('#fEfV').val(), efsun_text:$('#fEfX').val(), affect_id:$('#fAff').val()};
      for (var n=1;n<=3;n++){ d['i'+n+'_vnum'] = $('#fI'+n).val()||0; d['i'+n+'_count'] = $('#fI'+n+'c').val()||0; }
      post(U.save, d).done(function(j){
        say('fMsg', (j&&j.msg)||'', !!(j&&j.ok));
        if (j && j.ok) setTimeout(function(){ location.reload(); }, 600);
      }).fail(function(x){ say('fMsg','HTTP '+(x.status||'?'),false); });
    });
    document.getElementById('bpTable').addEventListener('click', function(e){
      var b = e.target.closest('button[data-act]'); if (!b) return;
      var id = b.closest('tr').getAttribute('data-id'), act = b.getAttribute('data-act');
      if (act==='edit'){ fill(find(id)); form(true); }
      else if (act==='del'){ if (confirm('Bu görev silinsin mi? Sonraki görevlerin oyuncu ilerlemesi kayar.')) post(U.del,{id:id}).done(function(j){ if(j&&j.ok) location.reload(); else say('bpMsg',(j&&j.msg)||'Hata',false); }); }
      else { post(U.move,{id:id, dir: act==='up'?-1:1}).done(function(j){ if(j&&j.ok) location.reload(); else say('bpMsg',(j&&j.msg)||'Hata',false); }); }
    });
    document.getElementById('bpSaveOnly').addEventListener('click', function(){
      post(U.sezon, sezonData()).done(function(j){ say('bpMsg',(j&&j.msg)||'',!!(j&&j.ok)); });
    });
    document.getElementById('bpApply').addEventListener('click', function(){
      var btn = this; btn.disabled = true; say('bpMsg','Uygulanıyor...',true);
      post(U.sezon, sezonData()).done(function(j){
        if (!j || !j.ok){ say('bpMsg',(j&&j.msg)||'Kaydedilemedi',false); btn.disabled=false; return; }
        post(U.apply).done(function(r){ say('bpMsg',(r&&r.msg)||'',!!(r&&r.ok)); loadPlayers(); })
          .fail(function(x){ say('bpMsg','HTTP '+(x.status||'?'),false); }).always(function(){ btn.disabled=false; });
      }).fail(function(){ say('bpMsg','İstek başarısız',false); btn.disabled=false; });
    });
    document.getElementById('bpImport').addEventListener('click', function(){
      if (!confirm('Panel verisi silinip sunucudaki config dosyasından yeniden alınacak. Devam?')) return;
      post(U.imp).done(function(j){ say('bpMsg',(j&&j.msg)||'',!!(j&&j.ok)); if (j&&j.ok) setTimeout(function(){ location.reload(); },700); });
    });
    document.getElementById('plBody').addEventListener('click', function(e){
      var b = e.target.closest('button[data-act=reset]'); if (!b) return;
      var n = b.closest('tr').getAttribute('data-name');
      if (!confirm(n+' oyuncusunun Battle Pass ilerlemesi sıfırlansın mı?')) return;
      post(U.reset,{name:n}).done(function(j){ say('plMsg',(j&&j.msg)||'',!!(j&&j.ok)); loadPlayers(); });
    });
    document.getElementById('plResetAll').addEventListener('click', function(){
      var t = prompt('TÜM oyuncuların Battle Pass ilerlemesi sıfırlanacak (yedeği alınır).\nOnaylamak için SIFIRLA yazın:');
      if (t !== 'SIFIRLA') return;
      post(U.reset,{name:'*', onay:'SIFIRLA'}).done(function(j){ say('plMsg',(j&&j.msg)||'',!!(j&&j.ok)); loadPlayers(); });
    });
  }
  boot();
})();
</script>
<?=view('Static/Footer')?>
