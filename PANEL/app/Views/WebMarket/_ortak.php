<?php /* Web Market ortak JS: POST + CSRF + bildirim + guvenli Modal */ ?>
<div id="wmCfg" data-csrf-name="<?=csrf_token()?>" data-csrf-hash="<?=csrf_hash()?>" hidden></div>
<script>
window.WM = (function () {
  var cfg = document.getElementById('wmCfg');
  function modal(id) {
    var el = document.getElementById(id);
    if (!el || typeof window.bootstrap === 'undefined' || !window.bootstrap.Modal) {
      return { show: function () {}, hide: function () {} };
    }
    if (typeof window.bootstrap.Modal.getOrCreateInstance === 'function') {
      return window.bootstrap.Modal.getOrCreateInstance(el);
    }
    if (!el._wmModal) {
      el._wmModal = new window.bootstrap.Modal(el);
    }
    return el._wmModal;
  }
  function post(url, data) {
    var fd = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) {
      Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    }
    fd.set(cfg.dataset.csrfName, cfg.dataset.csrfHash);
    return fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': cfg.dataset.csrfHash
      }
    }).then(function (r) {
      return r.text().then(function (txt) {
        try {
          var j = JSON.parse(txt);
          if (j && j.csrf_hash) { cfg.dataset.csrfHash = j.csrf_hash; }
          return j;
        } catch (e) {
          var ipucu = r.status === 403 ? ' Oturum/güvenlik anahtarı (CSRF) süresi dolmuş olabilir: sayfayı yenileyin.'
            : (r.redirected || /GirisYap|<form[^>]+login/i.test(txt) ? ' Oturumunuz kapanmış olabilir: yeniden giriş yapın.' : '');
          var ozet = String(txt || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 200);
          return { type: 'error', error: 'Sunucu yanıtı okunamadı (HTTP ' + r.status + ').' + ipucu + (ozet ? ' Sunucu: ' + ozet : '') };
        }
      });
    });
  }
  function notify(res, reload) {
    var ok = res && res.type === 'success';
    var box = document.getElementById('wmAlert');
    if (box) {
      box.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
      box.innerHTML = (res && (res.success || res.error || res.message)) || 'İşlem tamamlanamadı';
      box.style.display = 'block';
      box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    if (typeof window.toastr !== 'undefined') {
      window.toastr[ok ? 'success' : 'error']((res && (res.success || res.error || res.message)) || 'İşlem tamamlanamadı');
    }
    if (ok && reload !== false) { setTimeout(function () { location.reload(); }, 600); }
  }
  function submitForm(form, url, modalId) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; }
      post(url, new FormData(form)).then(function (r) {
        if (btn) { btn.disabled = false; }
        if (r && r.type === 'success' && modalId) { modal(modalId).hide(); }
        notify(r);
      }).catch(function () {
        if (btn) { btn.disabled = false; }
        notify(null);
      });
    });
  }
  function del(url, data, text) {
    if (!confirm(text || 'Silmek istediğinize emin misiniz?')) { return; }
    post(url, data).then(function (r) { notify(r); }).catch(function () { notify(null); });
  }
  function fill(form, row) {
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.name === cfg.dataset.csrfName) { return; }
      var v = row && row[el.name] !== undefined && row[el.name] !== null ? row[el.name] : el.dataset.def || '';
      if (el.type === 'checkbox') { el.checked = String(v) === '1'; } else { el.value = v; }
    });
  }
  return { modal: modal, post: post, notify: notify, submitForm: submitForm, del: del, fill: fill };
})();
</script>
