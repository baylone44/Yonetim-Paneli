<?=view('Static/Header')?>
<?php
  $year = (int)($year ?? date('Y'));
  $month = (int)($month ?? date('n'));
  $rows = $rows ?? [];
  $icons = $icons ?? [];
  $eventTypes = $eventTypes ?? [];
  $canEdit = !empty($canEdit);
  $monthNames = [1=>'Ocak',2=>'Şubat',3=>'Mart',4=>'Nisan',5=>'Mayıs',6=>'Haziran',7=>'Temmuz',8=>'Ağustos',9=>'Eylül',10=>'Ekim',11=>'Kasım',12=>'Aralık'];
  $prevM = $month - 1; $prevY = $year; if ($prevM < 1) { $prevM = 12; $prevY--; }
  $nextM = $month + 1; $nextY = $year; if ($nextM > 12) { $nextM = 1; $nextY++; }
  $byDay = [];
  foreach ($rows as $r) { $byDay[(int)$r['event_day']][] = $r; }
  $daysInMonth = (int)date('t', mktime(0,0,0,$month,1,$year));
  $startDow = (int)date('N', mktime(0,0,0,$month,1,$year));
  $todayD = (date('Y') == $year && date('n') == $month) ? (int)date('j') : 0;
  // tur -> renk
  $palette = ['#0e7490','#7c3aed','#b45309','#047857','#be123c','#1d4ed8','#a16207','#0f766e','#9333ea','#c2410c'];
  $typeColor = function($t) use ($palette) { return $t > 0 ? $palette[$t % count($palette)] : '#475569'; };
?>
<style>
  .ek-wrap { --bg:#12162b; --cell:#181d38; --line:#2a3052; --txt:#e5e7f5; --mut:#8a90b4; }
  .ek-bar { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
  .ek-title { font-size:1.5rem; font-weight:700; margin:0 auto 0 8px; }
  .ek-info { background:#0e7490; color:#fff; border-radius:6px; padding:10px 14px; margin-bottom:12px; font-size:.85rem; }
  .ek-grid { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); border-top:1px solid var(--line); border-left:1px solid var(--line); background:var(--bg); }
  .ek-head { padding:8px; text-align:center; font-weight:600; color:var(--mut); background:var(--cell); border-right:1px solid var(--line); border-bottom:1px solid var(--line); font-size:.8rem; }
  .ek-cell { min-height:104px; padding:4px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); color:var(--txt); }
  .ek-cell.empty { background:#0e1226; }
  .ek-cell.today { background:#26264a; }
  .ek-cell .n { text-align:right; font-size:.72rem; color:var(--mut); padding-right:2px; }
  .ek-ev { display:block; width:100%; text-align:left; border:0; border-radius:3px; color:#fff; font-size:.72rem; padding:2px 5px; margin-bottom:2px; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .ek-ev b { margin-right:4px; }
  .ek-ev.off { opacity:.4; text-decoration:line-through; }
  .ek-modal { position:fixed; inset:0; background:rgba(0,0,0,.55); display:none; z-index:2000; align-items:flex-start; justify-content:center; overflow:auto; padding:40px 12px; }
  .ek-modal.open { display:flex; }
  .ek-box { background:#fff; color:#222; border-radius:6px; width:100%; max-width:560px; padding:18px 20px; box-shadow:0 10px 40px rgba(0,0,0,.4); }
  .ek-box h4 { margin:0 0 12px; font-size:1.05rem; display:flex; justify-content:space-between; }
  .ek-box h4 span { cursor:pointer; color:#888; }
  .ek-note { background:#0e90a6; color:#fff; border-radius:4px; padding:10px 12px; font-size:.82rem; margin-bottom:12px; }
  .ek-box label { font-size:.75rem; color:#666; margin:0; }
</style>

<div class="container-xl ek-wrap">
  <div class="page-header d-print-none mb-2">
    <div class="page-pretitle">Etkinlik Yönetimi</div>
  </div>

  <div class="ek-info">
    Oyun içi etkinliklerinizi aşağıdaki takvime göre planlayabilirsiniz. Kaydedilen etkinlik başlangıç tarihinde oyunda otomatik başlar, bitiş tarihinde otomatik biter (en geç 30 saniye içinde oyuna yansır). Etkinlik oyun içi takvimde (F9) görünür.
  </div>

  <div class="ek-bar">
    <?php if ($canEdit): ?><button type="button" class="btn btn-success" id="ekNew">+ Etkinlik Oluştur</button><?php endif; ?>
    <div class="ek-title"><?=esc($monthNames[$month])?> <?=$year?></div>
    <a class="btn" href="<?=base_url('EtkinlikTakvimi/Index')?>">bugün</a>
    <a class="btn" href="<?=base_url('EtkinlikTakvimi/Index?y='.$prevY.'&m='.$prevM)?>">&lsaquo;</a>
    <a class="btn" href="<?=base_url('EtkinlikTakvimi/Index?y='.$nextY.'&m='.$nextM)?>">&rsaquo;</a>
    <?php if ($canEdit): ?><button type="button" id="etSunucu" class="btn btn-primary">Oyuna Eşitle</button><?php endif; ?>
  </div>

  <div class="ek-grid">
    <?php foreach (['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $dn): ?><div class="ek-head"><?=$dn?></div><?php endforeach; ?>
    <?php for ($i = 1; $i < $startDow; $i++) echo '<div class="ek-cell empty"></div>'; ?>
    <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
      <div class="ek-cell<?=$d === $todayD ? ' today' : ''?>">
        <div class="n"><?=$d?></div>
        <?php foreach (($byDay[$d] ?? []) as $ev):
          $t = (int)($ev['event_type'] ?? 0);
          $hh = !empty($ev['start_at']) ? date('H:i', strtotime($ev['start_at'])) : '';
          $lab = $ev['title'] ?: ($eventTypes[$t][0] ?? $ev['icon_key']);
        ?>
          <button type="button" class="ek-ev<?=empty($ev['status']) ? ' off' : ''?>" style="background:<?=$typeColor($t)?>"
            title="<?=esc($lab)?>" data-row='<?=esc(json_encode($ev, JSON_UNESCAPED_UNICODE), "attr")?>'>
            <?php if ($hh): ?><b><?=$hh?></b><?php endif; ?><?=esc($lab)?>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>

<?php if ($canEdit): ?>
<div class="ek-modal" id="ekModal">
  <div class="ek-box">
    <h4><span style="color:#222;cursor:default" id="ekHead">Etkinlik Oluştur</span><span id="ekClose">&times;</span></h4>
    <div class="ek-note" id="ekHint">Etkinlik türünü seçin.</div>
    <form id="etForm" autocomplete="off">
      <input type="hidden" id="etId" value="0">
      <input type="hidden" id="etDay"><input type="hidden" id="etMonth"><input type="hidden" id="etYear">
      <div class="mb-2">
        <select class="form-select" id="etType">
          <?php foreach ($eventTypes as $k => $t): ?><option value="<?=(int)$k?>"><?=esc($t[0])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mb-2">
        <select class="form-select" id="etChannel">
          <option value="0">Tüm Kanallar</option>
          <?php for ($c = 1; $c <= 4; $c++): ?><option value="<?=$c?>">CH<?=$c?></option><?php endfor; ?>
        </select>
      </div>
      <div class="mb-2">
        <select class="form-select" id="etEmpire">
          <option value="0">Tüm Bayraklar</option><option value="1">Kırmızı Bayrak</option>
          <option value="2">Sarı Bayrak</option><option value="3">Mavi Bayrak</option>
        </select>
      </div>
      <div class="row g-2 mb-2">
        <div class="col-6"><label>Başlangıç Tarihi ve Saati</label><input type="datetime-local" class="form-control" id="etStart" required></div>
        <div class="col-6"><label>Bitiş Tarihi ve Saati</label><input type="datetime-local" class="form-control" id="etEnd" required></div>
      </div>
      <div class="row g-2 mb-2">
        <div class="col-6" id="etV0Wrap"><label id="etV0Lab">Bonus %</label><input type="number" min="0" class="form-control" id="etV0" value="0"></div>
        <div class="col-6" id="etChanceWrap"><label>Şans (0-100)</label><input type="number" min="0" max="100" class="form-control" id="etChance" value="10"></div>
        <div class="col-6" id="etV1Wrap"><label id="etV1Lab">Miktar</label><input type="number" min="0" class="form-control" id="etV1" value="0"></div>
        <div class="col-6" id="etV2Wrap"><label id="etV2Lab">Eşya vnum</label><input type="number" min="0" class="form-control" id="etV2" value="0"></div>
      </div>
      <details class="mb-2">
        <summary style="font-size:.8rem;color:#666;cursor:pointer">Gelişmiş (başlık, ikon, not)</summary>
        <div class="row g-2 mt-1">
          <div class="col-12"><label>Başlık (boşsa tür adı)</label><input class="form-control" id="etTitle"></div>
          <div class="col-6"><label>İkon</label>
            <select class="form-select" id="etIcon"><?php foreach ($icons as $k => $lab): ?><option value="<?=esc($k)?>"><?=esc($lab)?></option><?php endforeach; ?></select></div>
          <div class="col-6"><label>Etiket</label><input class="form-control" id="etTag" value="EVENT"></div>
          <div class="col-12"><label>Not</label><input class="form-control" id="etNote"></div>
          <div class="col-6"><label><input type="checkbox" id="etX2"> x2 işareti</label></div>
          <div class="col-6"><label><input type="checkbox" id="etStatus" checked> Aktif</label></div>
        </div>
      </details>
      <div class="d-flex gap-2 justify-content-end">
        <button type="button" class="btn btn-outline-danger me-auto" id="ekDel" style="display:none">Sil</button>
        <button type="submit" class="btn btn-success">Oluştur</button>
        <button type="button" class="btn btn-secondary" id="ekCancel">Kapat</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function(){
  var CSRF_NAME = '<?=csrf_token()?>', CSRF_HASH = '<?=csrf_hash()?>';
  var URL_SAVE = '<?=base_url('EtkinlikTakvimi/Kaydet')?>';
  var URL_DEL = '<?=base_url('EtkinlikTakvimi/Sil')?>';
  var URL_SEND = '<?=base_url('EtkinlikTakvimi/SunucuyaGonder')?>';
  var YEAR = <?=(int)$year?>, MONTH = <?=(int)$month?>;
  var ET_TYPES = <?=json_encode($eventTypes, JSON_UNESCAPED_UNICODE)?>;

  function popup(ok, msg){
    if (window.Swal) { Swal.fire({icon: ok?'success':'error', title: ok?'Tamam':'Hata', text: msg||''}); return; }
    alert(msg||'');
  }
  function post(url, data, cb){
    data = data || {}; data[CSRF_NAME] = CSRF_HASH;
    jQuery.ajax({url:url, type:'POST', data:data, dataType:'json'})
      .done(function(r){ cb(null, r||{}); })
      .fail(function(x){ var m='İstek başarısız'; try{m=JSON.parse(x.responseText).error||m;}catch(e){} cb(m); });
  }
  function pad(n){ return (n<10?'0':'')+n; }
  function localNow(addH){
    var d = new Date(Date.now() + (addH||0)*3600000);
    return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())+'T'+pad(d.getHours())+':'+pad(d.getMinutes());
  }
  function toLocal(s){ return s ? String(s).replace(' ', 'T').substring(0, 16) : ''; }

  function boot(){
    if (!window.jQuery) { setTimeout(boot, 80); return; }
    var $ = jQuery;
    var $m = $('#ekModal');

    // tur -> hangi alanlar gorunur (value3 = sans, 250 uzerinden)
    function refreshType(){
      var t = ET_TYPES[$('#etType').val()]; var f = t ? t[2] : {};
      $('#etChanceWrap').toggle(!!f.value3);
      $('#etV0Wrap').toggle(!!f.value0); if (f.value0) $('#etV0Lab').text(f.value0);
      $('#etV1Wrap').toggle(!!f.value1); if (f.value1) $('#etV1Lab').text(f.value1);
      $('#etV2Wrap').toggle(!!f.value2); if (f.value2) $('#etV2Lab').text(f.value2);
      $('#ekHint').text(t ? t[1] : '');
    }
    $('#etType').on('change', refreshType);

    function openNew(){
      $('#ekHead').text('Etkinlik Oluştur'); $('#etId').val(0); $('#ekDel').hide();
      $('#etTitle,#etNote').val(''); $('#etTag').val('EVENT'); $('#etX2').prop('checked', false); $('#etStatus').prop('checked', true);
      $('#etIcon').prop('selectedIndex', 0); $('#etType').prop('selectedIndex', 0);
      $('#etChannel,#etEmpire').val(0);
      $('#etStart').val(localNow(0)); $('#etEnd').val(localNow(2));
      $('#etChance').val(10); $('#etV0,#etV1,#etV2').val(0);
      refreshType(); $m.addClass('open');
    }
    function openEdit(r){
      $('#ekHead').text('Etkinliği Düzenle'); $('#etId').val(r.id||0); $('#ekDel').show();
      $('#etTitle').val(r.title||''); $('#etNote').val(r.note||''); $('#etTag').val(r.tag||'EVENT');
      $('#etIcon').val(r.icon_key||'chest');
      $('#etX2').prop('checked', parseInt(r.is_x2,10)===1);
      $('#etStatus').prop('checked', parseInt(r.status,10)!==0);
      $('#etType').val(parseInt(r.event_type,10)||$('#etType option:first').val());
      $('#etChannel').val(r.channel_flag||0); $('#etEmpire').val(r.empire_flag||0);
      var d = r.event_year+'-'+pad(+r.event_month)+'-'+pad(+r.event_day);
      $('#etStart').val(toLocal(r.start_at) || d+'T00:00');
      $('#etEnd').val(toLocal(r.end_at) || d+'T23:59');
      $('#etChance').val(Math.round((parseInt(r.value3,10)||0)/2.5));
      $('#etV0').val(r.value0||0); $('#etV1').val(r.value1||0); $('#etV2').val(r.value2||0);
      refreshType(); $m.addClass('open');
    }
    $('#ekNew').on('click', openNew);
    $('#ekClose,#ekCancel').on('click', function(){ $m.removeClass('open'); });
    $('.ek-ev').on('click', function(){
      var r = $(this).data('row') || {};
      if (typeof r === 'string') { try { r = JSON.parse(r); } catch(e){ r = {}; } }
      openEdit(r);
    });

    $('#etForm').on('submit', function(e){
      e.preventDefault();
      var tid = $('#etType').val(), t = ET_TYPES[tid] || ['Etkinlik'];
      var st = $('#etStart').val(), en = $('#etEnd').val();
      if (!st || !en) { popup(false, 'Başlangıç ve bitiş zamanı gerekli'); return; }
      var sd = st.split('T')[0].split('-');
      var f = (ET_TYPES[tid] || [0,0,{}])[2];
      var data = {
        id: $('#etId').val(),
        title: $('#etTitle').val() || t[0],
        event_day: parseInt(sd[2],10), event_month: parseInt(sd[1],10), event_year: parseInt(sd[0],10),
        icon_key: $('#etIcon').val(), tag: $('#etTag').val(),
        is_x2: $('#etX2').is(':checked') ? 1 : 0, status: $('#etStatus').is(':checked') ? 1 : 0,
        note: $('#etNote').val(),
        event_type: tid, start_at: st.replace('T',' ')+':00', end_at: en.replace('T',' ')+':00',
        empire_flag: $('#etEmpire').val(), channel_flag: $('#etChannel').val(),
        value0: f.value0 ? $('#etV0').val() : 0,
        value1: f.value1 ? $('#etV1').val() : 0,
        value2: f.value2 ? $('#etV2').val() : 0,
        value3: f.value3 ? Math.max(1, Math.min(250, Math.round(($('#etChance').val()||0) * 2.5))) : 0
      };
      post(URL_SAVE, data, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        popup(true, res.success);
        setTimeout(function(){ location.href = '<?=base_url('EtkinlikTakvimi/Index')?>?y='+data.event_year+'&m='+data.event_month; }, 600);
      });
    });

    $('#ekDel').on('click', function(){
      if (!confirm('Etkinlik silinsin mi?')) return;
      post(URL_DEL, {id: parseInt($('#etId').val(),10)}, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        location.reload();
      });
    });

    $('#etSunucu').on('click', function(){
      var $b = $(this).prop('disabled', true);
      post(URL_SEND, {year: YEAR, month: MONTH}, function(err, res){
        $b.prop('disabled', false);
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        popup(true, res.success);
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
</script>
<?=view('Static/Footer')?>
