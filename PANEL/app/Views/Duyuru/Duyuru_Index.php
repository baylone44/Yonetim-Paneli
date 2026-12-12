<?=view('Static/Header')?>
<?php
  $canEdit = !empty($canEdit);
  $rows = $rows ?? [];
  $p2pOk = !empty($p2pOk);
  $p2pHost = $p2pHost ?? '-';
  $p2pPortsList = $p2pPortsList ?? [];
?>
<style>
  .dy-card{border:1px solid #e6e8ec;border-radius:12px;background:#fff;margin-bottom:1rem;overflow:hidden}
  .dy-card .dy-head{padding:12px 18px;border-bottom:1px solid #eef0f3;background:linear-gradient(180deg,#fbfcfd,#f3f5f8)}
  .dy-card .dy-head h3{margin:0;font-size:.98rem;font-weight:700}
  .dy-card .dy-body{padding:16px 18px}
  .dy-hint{border:1px solid #fde68a;background:#fffbeb;color:#92400e;border-radius:10px;padding:.75rem 1rem;font-size:.88rem}
  .dy-bad{border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:10px;padding:.75rem 1rem;font-size:.88rem}
  .dy-ok{border:1px solid #bbf7d0;background:#f0fdf4;color:#166534;border-radius:10px;padding:.75rem 1rem;font-size:.88rem}
  .dy-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
  @media (max-width:900px){.dy-grid{grid-template-columns:1fr}}
  .dy-box-n{border:1px solid #cbd5e1;border-radius:12px;padding:14px 16px;background:#f8fafc}
  .dy-box-b{border:1px solid #c4b5fd;border-radius:12px;padding:14px 16px;background:#f5f3ff}
  .dy-box-n h4,.dy-box-b h4{margin:0 0 .35rem;font-size:1rem}
  .dy-box-n .code,.dy-box-b .code{font-family:ui-monospace,Consolas,monospace;font-size:.85rem;opacity:.85}
  .dy-btn-big{background:#7c3aed;border-color:#7c3aed;color:#fff}
  .dy-btn-big:hover{background:#6d28d9;color:#fff}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Yönetim</div>
        <h1 class="page-title">Oyun İçi Duyuru</h1>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'duyuru_duyuru_index',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuna duyuru gönderin ve zamanlanmış duyuruları yönetin.',
  'nkAdimlar' => ['Mesajı yazıp hedef kanalları seçin.', '**Gönder** ile oyun içine anında iletilir; zamanlı duyuru için süre belirleyin.'],
  'nkIpucu'   => 'Mesaj uzunluğu sınırlıdır; Türkçe karakterler oyun kodlamasına çevrilir.',
])?>

  <?php if ($p2pOk): ?>
    <div class="dy-ok mb-3">P2P açık · <?=esc($p2pHost)?> · <?=esc(implode(', ', $p2pPortsList))?></div>
  <?php else: ?>
    <div class="dy-bad mb-3">P2P kapalı</div>
  <?php endif; ?>

  <div class="dy-hint mb-3">
    Oyunda iki duyuru var:
    <b>Küçük</b> = chat komutu <code>/n</code> (P2P <code>NOTICE</code>) ·
    <b>Büyük</b> = chat komutu <code>/b</code> (P2P <code>BIG_NOTICE</code>).<br>
    Tekrar sn için FreeBSD <code>panel_duyuru_loop.py</code> açık olmalı.
  </div>

  <?php if ($canEdit): ?>
  <div class="dy-grid mb-3">
    <div class="dy-box-n">
      <h4>Küçük duyuru <span class="code">/n</span></h4>
      <p class="text-muted mb-2" style="font-size:.85rem">Chat üstü ince satır · P2P NOTICE</p>
      <label class="form-label">Mesaj</label>
      <input type="text" class="form-control mb-2" id="dyMesajN" maxlength="50" placeholder="/n mesaji">
      <div class="row g-2 align-items-end">
        <div class="col-5">
          <label class="form-label">Tekrar (sn)</label>
          <input type="number" class="form-control" id="dyTekrarN" value="0" min="0">
        </div>
        <div class="col-7 d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-primary" id="dyAnlikN">Anlık /n</button>
          <button type="button" class="btn btn-outline-secondary" id="dyKaydetN">Kaydet + /n</button>
        </div>
      </div>
    </div>

    <div class="dy-box-b">
      <h4>Büyük duyuru <span class="code">/b</span></h4>
      <p class="text-muted mb-2" style="font-size:.85rem">Üstten inen büyük kutu · P2P BIG_NOTICE</p>
      <label class="form-label">Mesaj</label>
      <input type="text" class="form-control mb-2" id="dyMesajB" maxlength="50" placeholder="/b mesaji">
      <div class="row g-2 align-items-end">
        <div class="col-5">
          <label class="form-label">Tekrar (sn)</label>
          <input type="number" class="form-control" id="dyTekrarB" value="0" min="0">
        </div>
        <div class="col-7 d-flex flex-wrap gap-2">
          <button type="button" class="btn dy-btn-big" id="dyAnlikB">Anlık /b</button>
          <button type="button" class="btn btn-outline-secondary" id="dyKaydetB" style="border-color:#7c3aed;color:#7c3aed">Kaydet + /b</button>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="dy-card">
    <div class="dy-head"><h3>Kayıtlı duyurular</h3></div>
    <div class="dy-body">
      <div class="table-responsive">
        <table class="table table-vcenter">
          <thead><tr><th>ID</th><th>Tip</th><th>Mesaj</th><th>Tekrar</th><th>Son</th><th>Durum</th><th></th></tr></thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="7" class="text-muted text-center py-3">Duyuru yok</td></tr>
            <?php else: foreach ($rows as $r):
              $tip = strtolower((string)($r->tip ?? 'notice'));
              $isBig = ($tip === 'big');
              $mesajUtf = model('Yonetim_model')->LocName($r->mesaj ?? '');
            ?>
              <tr>
                <td><?=(int)$r->id?></td>
                <td><?= $isBig
                  ? '<span class="badge" style="background:#7c3aed">/b Büyük</span>'
                  : '<span class="badge bg-secondary">/n Küçük</span>' ?></td>
                <td><?=esc($mesajUtf)?></td>
                <td><?=(int)$r->tekrar_sn?> sn</td>
                <td><?=esc($r->last_sent_at ?? '-')?></td>
                <td><?= ((int)$r->aktif) ? '<span class="text-success fw-bold">Aktif</span>' : '<span class="text-muted">Pasif</span>' ?></td>
                <td>
                  <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary dy-gonder" data-mesaj="<?=esc($mesajUtf,'attr')?>" data-tip="<?= $isBig?'big':'notice' ?>">Gönder</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary dy-toggle" data-id="<?=(int)$r->id?>" data-on="<?=(int)$r->aktif?0:1?>"><?= (int)$r->aktif?'Pasif':'Aktif' ?></button>
                    <button type="button" class="btn btn-sm btn-outline-danger dy-sil" data-id="<?=(int)$r->id?>">Sil</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  var CSRF_NAME='<?=csrf_token()?>', CSRF_HASH='<?=csrf_hash()?>';
  var URL_EKLE='<?=base_url('Duyuru/Ekle')?>';
  var URL_SIL='<?=base_url('Duyuru/Sil')?>';
  var URL_TG='<?=base_url('Duyuru/Toggle')?>';
  var URL_ANLIK='<?=base_url('Duyuru/AnlikGonder')?>';
  function popup(ok,msg){ if(window.Swal){Swal.fire({icon:ok?'success':'error',title:ok?'OK':'Hata',text:msg||''});return;} alert(msg||''); }
  function post(url,data,cb){ data=data||{}; data[CSRF_NAME]=CSRF_HASH; jQuery.ajax({url:url,type:'POST',data:data,dataType:'json'}).done(function(r){cb(null,r||{});}).fail(function(){cb('İstek başarısız');}); }
  function boot(){ if(!window.jQuery){setTimeout(boot,80);return;} var $=jQuery;
    function anlik(mesaj, tip){
      post(URL_ANLIK,{mesaj:mesaj,tip:tip}, function(err,res){
        if(err||!res.success){popup(false,err||res.error||'Hata');return;}
        popup(true,res.success);
      });
    }
    function kaydet(mesaj, tekrar, tip){
      post(URL_EKLE,{mesaj:mesaj,tekrar_sn:tekrar||0,tip:tip}, function(err,res){
        if(err||!res.success){popup(false,err||res.error||'Hata');return;}
        popup(true,res.success); setTimeout(function(){location.reload();},800);
      });
    }
    $('#dyAnlikN').on('click', function(){ anlik($('#dyMesajN').val(), 'notice'); });
    $('#dyKaydetN').on('click', function(){ kaydet($('#dyMesajN').val(), $('#dyTekrarN').val(), 'notice'); });
    $('#dyAnlikB').on('click', function(){ anlik($('#dyMesajB').val(), 'big'); });
    $('#dyKaydetB').on('click', function(){ kaydet($('#dyMesajB').val(), $('#dyTekrarB').val(), 'big'); });
    $(document).on('click','.dy-gonder', function(){
      post(URL_ANLIK,{mesaj:$(this).data('mesaj')||'', tip:$(this).data('tip')||'notice'}, function(err,res){
        if(err||!res.success){popup(false,err||res.error||'Hata');return;}
        popup(true,res.success);
      });
    });
    $(document).on('click','.dy-sil', function(){ if(!confirm('Sil?'))return;
      post(URL_SIL,{id:$(this).data('id')}, function(err,res){ if(err||!res.success){popup(false,err||res.error);return;} location.reload(); });
    });
    $(document).on('click','.dy-toggle', function(){
      post(URL_TG,{id:$(this).data('id'),on:$(this).data('on')}, function(err,res){ if(err||!res.success){popup(false,err||res.error);return;} location.reload(); });
    });
  } boot();
})();
</script>
<?=view('Static/Footer')?>
