<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/AiDoktor')?>">AI Sistem Doktoru</a></li>
        </ol>
      </div>
    </div>
  </div>

  <?=view('partials/nasil_kullanilir', [
    'nkKey'     => 'ai_doktor',
    'nkDurum'   => 'anlik',
    'nkOzet'    => 'Panelin sağlığını denetleyen ve hata çözümü sunan yerleşik yardımcıyı buradan ayarlarsınız.',
    'nkAdimlar' => [
      'Her yönetici sayfasının **sağ alt köşesindeki "AI Sistem Doktoru"** düğmesine basın; pencere açılır.',
      '**Tarama** sekmesinde **"Sistemi Tara ve Hataları Bul"** der: PHP/izinler, panel ve oyun veritabanı, Kontrol API/HTTP tüneli/portlar ve son hata kayıtları denetlenir.',
      'Kırmızı/sarı satırın altında çözüm komutu görürseniz **Kopyala** ile alın; satırda yeşil **"Otomatik Onar"** düğmesi varsa tek tıkla düzeltir (ayar dosyası değişirse önce yedeği alınır).',
      '**Çözüm Sohbeti** sekmesine sorunuzu veya hata mesajını yapıştırın; sistemin o anki durumuna bakarak adım adım Türkçe çözüm verir.',
      'Aşağıdaki **API anahtarı isteğe bağlıdır**: girmezseniz yerleşik kural motoru zaten tam çalışır; girerseniz sohbet yanıtları Gemini/OpenAI ile zenginleşir.',
    ],
    'nkIpucu'   => 'Doktor yalnızca tam yetkili yöneticilere görünür. Şifre, token ve API anahtarları ekrana ve AI sağlayıcısına gönderilen özete yazılmaz.',
  ])?>

  <?=view('Ayarlar/_otonom_files')?>

  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="card-body">
          <form id="aiForm" autocomplete="off">
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="row">
              <div class="col-lg-4">
                <div class="mb-3">
                  <label class="form-label">Yapay zekâ sağlayıcısı</label>
                  <select class="form-select" name="saglayici" id="aiSag">
                    <option value="yok"    <?=$ai['saglayici']==='yok'?'selected':''?>>Kullanma — yalnızca yerleşik kural motoru</option>
                    <option value="gemini" <?=$ai['saglayici']==='gemini'?'selected':''?>>Google Gemini</option>
                    <option value="openai" <?=$ai['saglayici']==='openai'?'selected':''?>>OpenAI</option>
                  </select>
                </div>
              </div>
              <div class="col-lg-4">
                <div class="mb-3">
                  <label class="form-label">Model <span class="text-muted">(boşsa varsayılan)</span></label>
                  <input type="text" class="form-control" name="model" id="aiModel" value="<?=esc($ai['model'])?>" placeholder="gemini-3.5-flash-lite veya gpt-4o-mini" list="aiModelListe">
                  <datalist id="aiModelListe">
                    <option value="gemini-3.5-flash-lite">Gemini — varsayılan (hızlı, hafif)</option>
                    <option value="gemini-3.5-flash">Gemini — daha güçlü</option>
                    <option value="gpt-4o-mini">OpenAI — varsayılan</option>
                  </datalist>
                </div>
              </div>
              <div class="col-lg-4">
                <div class="mb-3">
                  <label class="form-label">API anahtarı <span class="text-muted">(isteğe bağlı)</span></label>
                  <input type="password" class="form-control" name="anahtar" id="aiKey" placeholder="<?=$ai['anahtarVar']?esc($ai['anahtarMaske']).' (kayıtlı — değiştirmek için yeni yazın)':'Anahtar yapıştırın'?>" autocomplete="new-password">
                  <?php if ($ai['anahtarVar']): ?>
                    <label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="anahtarSil" value="1"><span class="form-check-label">Kayıtlı anahtarı sil</span></label>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="alert alert-info mb-3">
              <b>Gizlilik:</b> Anahtar girilirse yalnızca sohbetteki sorunuz ile <u>maskelenmiş</u> sorun özeti seçtiğiniz sağlayıcıya gönderilir. Anahtar veritabanındaki ayarlar tablosunda saklanır ve bu sayfada asla tam gösterilmez. Taramalar her zaman yerelde çalışır.
            </div>
            <button type="submit" class="btn btn-primary">Kaydet</button>
            <button type="button" class="btn btn-outline-secondary ms-1" id="aiTest">Anahtarı sına</button>
            <span class="ms-2" id="aiSonuc"></span>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  var f=document.getElementById('aiForm'), s=document.getElementById('aiSonuc');
  var base=<?=json_encode(rtrim(base_url(), '/'))?>;
  function gonder(yol){
    s.className='ms-2 text-muted'; s.textContent='Bekleyin…';
    return fetch(base+'/Ayarlar/'+yol,{method:'POST',body:new FormData(f),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
      .then(function(r){return r.text().then(function(t){var j=null;try{j=JSON.parse(t);}catch(x){} if(!j){throw new Error('Beklenmeyen yanıt (HTTP '+r.status+'). Sayfayı yenileyip tekrar deneyin.');} return j;});})
      .then(function(j){ if(j.error){s.className='ms-2 text-danger'; s.textContent=j.error;} else {s.className='ms-2 text-success'; s.textContent=j.success;} })
      .catch(function(e){s.className='ms-2 text-danger'; s.textContent=e.message;});
  }
  f.addEventListener('submit',function(e){e.preventDefault(); gonder('AiDoktorKaydet').then(function(){document.getElementById('aiKey').value='';});});
  document.getElementById('aiTest').addEventListener('click',function(){gonder('AiDoktorTest');});
})();
</script>
<?=view('Static/Footer')?>
