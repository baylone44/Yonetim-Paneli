<?=view('Static/Header')?>
<?php
  /** @var array $rows */
  /** @var bool $canEdit */
  $canEdit = !empty($canEdit);
  $rows = $rows ?? [];
?>
<style>
  .sz-card{border:1px solid #e6e8ec;border-radius:12px;background:#fff;margin-bottom:1rem;overflow:hidden}
  .sz-head{padding:12px 18px;border-bottom:1px solid #eef0f3;background:linear-gradient(180deg,#fbfcfd,#f3f5f8);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
  .sz-head h3{margin:0;font-size:1rem;font-weight:700;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
  .sz-body{padding:16px 18px}
  .sz-badge{display:inline-block;font-size:.72rem;padding:.15rem .55rem;border-radius:999px;font-weight:700}
  .sz-badge.on{background:#dcfce7;color:#166534}
  .sz-badge.off{background:#fee2e2;color:#991b1b}
  .sz-tog{position:relative;width:56px;height:30px;flex-shrink:0;display:inline-block}
  .sz-tog input{opacity:0;width:0;height:0}
  .sz-tog span{position:absolute;inset:0;background:#cbd5e1;border-radius:30px;cursor:pointer;transition:.2s}
  .sz-tog span:before{content:"";position:absolute;width:24px;height:24px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.2)}
  .sz-tog input:checked + span{background:#2fb344}
  .sz-tog input:checked + span:before{transform:translateX(26px)}
  .sz-tog input:disabled + span{opacity:.5;cursor:not-allowed}
  .sz-tog-wrap{display:flex;align-items:center;gap:.6rem;font-size:.85rem;font-weight:600}
  .sz-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:.8rem;margin-bottom:.8rem}
  .sz-grid label{display:block;font-size:.76rem;color:#6b7280;margin-bottom:.2rem;font-weight:600}
  .sz-grid input,.sz-grid textarea{width:100%;padding:.4rem .55rem;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:#111827;font:inherit}
  .sz-grid textarea{min-height:64px;resize:vertical}
  .sz-info{font-size:.82rem;color:#6b7280;margin:.2rem 0 .8rem}
  .sz-info b{color:#374151}
  .sz-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
  .sz-msg{font-size:.85rem;color:#6b7280}
  .sz-msg.ok{color:#166534}
  .sz-msg.err{color:#b91c1c}
  .sz-live{font-size:.78rem;color:#6b7280}
  body.theme-dark .sz-card{background:#111a26;border-color:#1f2a37}
  body.theme-dark .sz-head{background:#0f1722;border-color:#1f2a37}
  body.theme-dark .sz-grid input,body.theme-dark .sz-grid textarea{background:#0b121c;border-color:#26364a;color:#e6edf3}
  body.theme-dark .sz-info b{color:#cbd5e1}
</style>

<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Etkinlik Yönetimi</div>
        <h1 class="page-title">Sezon Etkinlikleri <span class="sz-badge on" style="font-size:.75rem;vertical-align:middle">Anlık Çalışır (Rebootsuz)</span></h1>
      </div>
      <div class="col-auto">
        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('EtkinlikKontrol/Index') ?>">Diğer Etkinlikler</a>
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-sm btn-outline-primary" id="szQuestReload" title="Quest dosyalarını açık tüm core'lara yeniden yükletir">Quest'leri Yenile</button>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'sezon_etkinlik',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Paskalya, Noel, Cadılar Bayramı ve Ramazan etkinliklerini tek tıkla başlatın / bitirin.',
  'nkAdimlar' => [
    'Etkinliğin **Başlat / Bitir** anahtarını çevirin: ilgili event flag (**easter_event, xmas_event, halloween_event, ramadan_event**) oyuna anında gider.',
    'Başlatınca etkinlik NPC\'leri **1. köylerde** (Shinsoo, Chunjo, Jinno) kendiliğinden belirir; bitirince kaybolur. Noel\'de kar yağışı (**xmas_snow**) da açılır / kapanır.',
    '**Başlangıç / bitiş duyurusu** metnini yazın; anahtar çevrilince oyuna otomatik duyuru gider (en fazla 120 karakter).',
    '**Düşme oranı (%)** her öldürmede eşyanın düşme olasılığıdır (0 - 100, ondalık olabilir, örn. 2.5). Etkinlik açıkken **Ayarları Kaydet** dersen oran canlı güncellenir.',
    'Quest dosyalarını sunucuda değiştirdiyseniz **Quest\'leri Yenile** butonuna basın (rebootsuz).',
  ],
  'nkIpucu'   => 'Oranlar oyuncunun seviye farkı ve sunucunun genel drop çarpanıyla birlikte hesaplanır. Etkinlik bayrakları veritabanına yazılır; sunucu yeniden başlasa da açık etkinlik açık kalır.',
])?>

  <form id="szCsrfForm" class="d-none"><input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" id="szCsrf"></form>

<?php foreach ($rows as $r): ?>
  <div class="sz-card" data-key="<?= esc($r['key']) ?>">
    <div class="sz-head">
      <h3>
        <?= esc($r['label']) ?>
        <span class="sz-badge <?= $r['aktif'] ? 'on' : 'off' ?>" data-role="badge"><?= $r['aktif'] ? 'AKTİF' : 'KAPALI' ?></span>
        <code style="font-size:.75rem"><?= esc($r['flag']) ?></code>
      </h3>
      <div class="sz-tog-wrap">
        <span data-role="toglabel"><?= $r['aktif'] ? 'Bitir' : 'Başlat' ?></span>
        <label class="sz-tog">
          <input type="checkbox" data-role="toggle" <?= $r['aktif'] ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
          <span></span>
        </label>
      </div>
    </div>
    <div class="sz-body">
      <div class="sz-info"><b>NPC:</b> <?= esc($r['npc']) ?><br><?= esc($r['info']) ?></div>
      <div class="sz-grid">
        <div>
          <label>Başlangıç duyurusu</label>
          <textarea maxlength="120" data-f="duyuru_baslat" <?= $canEdit ? '' : 'disabled' ?>><?= esc($r['duyuru_baslat']) ?></textarea>
        </div>
        <div>
          <label>Bitiş duyurusu</label>
          <textarea maxlength="120" data-f="duyuru_bitir" <?= $canEdit ? '' : 'disabled' ?>><?= esc($r['duyuru_bitir']) ?></textarea>
        </div>
        <div>
          <label><?= esc($r['drop_label']) ?></label>
          <input type="number" min="0" max="100" step="0.01" data-f="drop_pct" value="<?= esc($r['drop_pct']) ?>" <?= $canEdit ? '' : 'disabled' ?>>
          <div class="sz-live">Oyundaki değer: <b data-role="live1">%<?= esc($r['live_drop_pct']) ?></b></div>
        </div>
        <?php if ($r['drop2']): ?>
        <div>
          <label><?= esc($r['drop2_label']) ?></label>
          <input type="number" min="0" max="100" step="0.01" data-f="drop2_pct" value="<?= esc($r['drop2_pct']) ?>" <?= $canEdit ? '' : 'disabled' ?>>
          <div class="sz-live">Oyundaki değer: <b data-role="live2">%<?= esc($r['live_drop2_pct']) ?></b></div>
        </div>
        <?php endif; ?>
      </div>
      <details class="sz-npc mb-3" data-role="npcbox">
        <summary style="cursor:pointer;font-weight:600;font-size:.88rem">NPC Konumları (oyun içi koordinat)</summary>
        <div class="sz-info" style="margin-top:.5rem">Koordinatlar oyunda gördüğün X / Y değeridir (haritanın sol-üstüne göre). Kaydedince etkinlik açıksa NPC'ler anında yeni yerine taşınır. <b>Konum al</b>: karakter adı girersen o karakterin en son kaydedilen konumunu doldurur (oyundan çıkış/kayıt anındaki yer).</div>
        <div style="overflow-x:auto">
        <table class="table table-sm sz-npc-table" style="font-size:.84rem">
          <thead><tr><th>NPC</th><?php foreach ($villages as $vm => $vn): ?><th><?= esc($vn) ?> (X / Y)</th><?php endforeach; ?></tr></thead>
          <tbody>
          <?php foreach (($npcRows[$r['key']] ?? []) as $n): ?>
            <tr data-vnum="<?= (int)$n['vnum'] ?>">
              <td><b><?= esc($n['name']) ?></b><br><span class="sz-live"><?= (int)$n['vnum'] ?></span></td>
              <?php foreach ($villages as $vm => $vn): $p = $n['pos'][$vm]; ?>
                <td style="white-space:nowrap">
                  <input type="number" min="1" max="1500" style="width:74px" data-map="<?= (int)$vm ?>" data-axis="x" value="<?= (int)$p['x'] ?>" <?= $canEdit ? '' : 'disabled' ?>>
                  <input type="number" min="1" max="1500" style="width:74px" data-map="<?= (int)$vm ?>" data-axis="y" value="<?= (int)$p['y'] ?>" <?= $canEdit ? '' : 'disabled' ?>>
                  <?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-outline-secondary" data-role="getpos" data-map="<?= (int)$vm ?>" title="Karakter konumunu al">Konum al</button><?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php if ($canEdit): ?>
        <div class="sz-actions">
          <button type="button" class="btn btn-success btn-sm" data-role="npcsave">Konumları Kaydet &amp; Uygula</button>
          <button type="button" class="btn btn-outline-danger btn-sm" data-role="npcreset">Varsayılana Dön</button>
          <span class="sz-msg" data-role="npcmsg"></span>
        </div>
        <?php endif; ?>
      </details>
      <?php if ($canEdit): ?>
      <div class="sz-actions">
        <button type="button" class="btn btn-primary btn-sm" data-role="save">Ayarları Kaydet</button>
        <label class="form-check mb-0" style="display:flex;gap:.35rem;align-items:center;font-size:.85rem">
          <input type="checkbox" class="form-check-input" data-role="announce" checked> Başlat/Bitir'de oyuna duyuru gönder
        </label>
        <span class="sz-msg" data-role="msg"></span>
      </div>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<script>
(function(){
  var URL_APPLY = '<?= base_url('EtkinlikKontrol/SezonUygula') ?>';
  var URL_QUEST = '<?= base_url('EtkinlikKontrol/SezonQuestYenile') ?>';
  var CSRF_NAME = '<?= csrf_token() ?>';
  var CSRF_HASH = '<?= csrf_hash() ?>';

  function post(url, data){
    data = data || {};
    data[CSRF_NAME] = CSRF_HASH;
    return jQuery.ajax({url:url, type:'POST', data:data, dataType:'json'}).always(function(x, st, xhr){
      var d = (x && x.csrf) ? x.csrf : null; if (d) CSRF_HASH = d;
    });
  }
  function card(el){ return el.closest('.sz-card'); }
  function fields(c){
    var o = {key: c.getAttribute('data-key')};
    c.querySelectorAll('[data-f]').forEach(function(i){ o[i.getAttribute('data-f')] = i.value; });
    var a = c.querySelector('[data-role=announce]');
    o.duyuru = (a && !a.checked) ? '0' : '1';
    return o;
  }
  function msg(c, t, ok){
    var m = c.querySelector('[data-role=msg]'); if(!m) return;
    m.textContent = t; m.className = 'sz-msg ' + (ok ? 'ok' : 'err');
  }
  function paint(c, row){
    var on = !!row.aktif;
    var b = c.querySelector('[data-role=badge]'); b.textContent = on ? 'AKTİF' : 'KAPALI'; b.className = 'sz-badge ' + (on ? 'on' : 'off');
    c.querySelector('[data-role=toggle]').checked = on;
    c.querySelector('[data-role=toglabel]').textContent = on ? 'Bitir' : 'Başlat';
    var l1 = c.querySelector('[data-role=live1]'); if (l1) l1.textContent = '%' + row.live_drop_pct;
    var l2 = c.querySelector('[data-role=live2]'); if (l2) l2.textContent = '%' + row.live_drop2_pct;
  }
  function send(c, action, done){
    var d = fields(c); d.action = action;
    msg(c, 'Uygulanıyor...', true);
    post(URL_APPLY, d).done(function(res){
      msg(c, res.msg || '', !!res.ok);
      if (res.rows) res.rows.forEach(function(r){ if (r.key === d.key) paint(c, r); });
      if (done) done(res);
    }).fail(function(){
      msg(c, 'İstek başarısız (oturum / sunucu).', false);
      var on = c.querySelector('[data-role=badge]').classList.contains('on');
      c.querySelector('[data-role=toggle]').checked = on;
    });
  }

  document.querySelectorAll('.sz-card').forEach(function(c){
    var t = c.querySelector('[data-role=toggle]');
    if (t) t.addEventListener('change', function(){
      var want = t.checked;
      var name = c.querySelector('h3').childNodes[0].textContent.trim();
      if (!confirm(name + (want ? ' BAŞLATILSIN mı? NPC\'ler köylerde belirecek.' : ' BİTİRİLSİN mi? NPC\'ler kaldırılacak.'))) { t.checked = !want; return; }
      send(c, want ? 'baslat' : 'bitir');
    });
    var s = c.querySelector('[data-role=save]');
    if (s) s.addEventListener('click', function(){ send(c, 'kaydet'); });
  });

  var URL_NPC = '<?= base_url('EtkinlikKontrol/SezonKonumKaydet') ?>';
  var URL_POS = '<?= base_url('EtkinlikKontrol/SezonKonumAl') ?>';

  function npcMsg(c, t, ok){
    var m = c.querySelector('[data-role=npcmsg]'); if(!m) return;
    m.textContent = t; m.className = 'sz-msg ' + (ok ? 'ok' : 'err');
  }
  function npcSend(c, reset){
    var d = {key: c.getAttribute('data-key'), reset: reset ? '1' : '0'};
    c.querySelectorAll('.sz-npc-table tbody tr').forEach(function(tr){
      var v = tr.getAttribute('data-vnum');
      tr.querySelectorAll('input[data-axis]').forEach(function(i){
        d['pos['+v+']['+i.getAttribute('data-map')+']['+i.getAttribute('data-axis')+']'] = i.value;
      });
    });
    npcMsg(c, 'Uygulanıyor...', true);
    post(URL_NPC, d).done(function(res){
      npcMsg(c, res.msg || '', !!res.ok);
      if (res.npc && res.npc[d.key]) {
        res.npc[d.key].forEach(function(n){
          var tr = c.querySelector('tr[data-vnum="'+n.vnum+'"]'); if(!tr) return;
          Object.keys(n.pos).forEach(function(m){
            tr.querySelector('input[data-map="'+m+'"][data-axis=x]').value = n.pos[m].x;
            tr.querySelector('input[data-map="'+m+'"][data-axis=y]').value = n.pos[m].y;
          });
        });
      }
    }).fail(function(){ npcMsg(c, 'İstek başarısız (oturum / sunucu).', false); });
  }
  document.querySelectorAll('.sz-card').forEach(function(c){
    var s = c.querySelector('[data-role=npcsave]');
    if (s) s.addEventListener('click', function(){ npcSend(c, false); });
    var r = c.querySelector('[data-role=npcreset]');
    if (r) r.addEventListener('click', function(){ if (confirm('Bu etkinliğin tüm NPC konumları varsayılana dönsün mü?')) npcSend(c, true); });
    c.querySelectorAll('[data-role=getpos]').forEach(function(b){
      b.addEventListener('click', function(){
        var name = prompt('Karakter adı (oyundan çıkış/kayıt anındaki konumu alınır):'); if (!name) return;
        var tr = b.closest('tr'), map = b.getAttribute('data-map');
        post(URL_POS, {name: name}).done(function(res){
          if (!res.ok) { npcMsg(c, res.msg || 'Konum alınamadı', false); return; }
          if (String(res.map) !== String(map)) { npcMsg(c, 'Karakter bu köyde değil (harita ' + res.map + '). Doğru köyün satırından dene.', false); return; }
          tr.querySelector('input[data-map="'+map+'"][data-axis=x]').value = res.x;
          tr.querySelector('input[data-map="'+map+'"][data-axis=y]').value = res.y;
          npcMsg(c, 'Konum dolduruldu: ' + res.x + ' / ' + res.y + ' — Kaydet & Uygula ile onayla.', true);
        }).fail(function(){ npcMsg(c, 'İstek başarısız.', false); });
      });
    });
  });

  var q = document.getElementById('szQuestReload');
  if (q) q.addEventListener('click', function(){
    q.disabled = true;
    post(URL_QUEST, {}).done(function(r){ alert(r.msg || (r.ok ? 'Quest\'ler yenilendi' : 'Yenilenemedi')); })
      .fail(function(){ alert('İstek başarısız'); }).always(function(){ q.disabled = false; });
  });
})();
</script>
<?=view('Static/Footer')?>
