<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="mb-1">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Ayarlar.sayfa.ayarlar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/SMTP')?>"><?=lang('Ayarlar.sayfa.smtpAyarlari')?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ayar_smtp',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Şifre sıfırlama gibi e-postalar için SMTP ayarları.',
  'nkAdimlar' => ['SMTP sunucu, kullanıcı ve parolayı girin; **Kaydet**.', 'Test e-postası göndererek doğrulayın.'],
])?>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="ay-govde">
<div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg></span>E-posta (SMTP) Ayarları</div>
            <p class="ay-kart-alt">Şifre sıfırlama gibi e-postaların gönderilmesi için.</p>
          <div class="ay-alan">
            <div class="form-label"><?=lang('Ayarlar.sayfa.hazirSMTPAyarlari')?></div>
            <select class="form-select" name="hazirAyarlar">
              <option value=""><?=lang('Genel.seciniz')?></option>
              <option value="gmail" data-host="smtp.gmail.com" data-mail="@gmail.com" data-port="465" data-security="ssl">Gmail</option>
              <option value="yandex" data-host="smtp.yandex.com.tr" data-mail="@yandex.com" data-port="465" data-security="ssl">Yandex</option>
            </select>
            <span class="ay-aciklama">E-posta sağlayıcınızı seçerseniz sunucu, port ve güvenlik alanları otomatik dolar.</span>
          </div>
          <form class="SMTPGuncelle row">
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.gonderenIsim')?></div>
                <input type="text" class="form-control" name="smtpGonderenIsim" value="<?=!empty($smtpGonderenIsim->setting_content)?$smtpGonderenIsim->setting_content:""?>" required>
                <span class="ay-aciklama">Alıcının e-postada göreceği gönderen adı.</span>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.epostaAdresi')?></div>
                <input type="email" class="form-control" name="smtpEpostaAdresi" value="<?=!empty($smtpEpostaAdresi->setting_content)?$smtpEpostaAdresi->setting_content:""?>" required>
                <span class="ay-aciklama">E-postaların gönderileceği sizin e-posta adresiniz.</span>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.epostaSifresi')?></div>
                <div class="input-group input-group-flat"><input type="password" name="smtpEpostaSifresi" class="form-control" autocomplete="off" value="<?=!empty($smtpEpostaSifresi->setting_content)?$smtpEpostaSifresi->setting_content:""?>" required><span class="input-group-text"><a href="javascript:void(0)" class="link-secondary sifreyiGoster" title="<?=lang('Genel.label.sifreyiGoster')?>" data-bs-toggle="tooltip"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="2" /><path d="M22 12c-2.667 4.667 -6 7 -10 7s-7.333 -2.333 -10 -7c2.667 -4.667 6 -7 10 -7s7.333 2.333 10 7" /></svg></a></span></div>
                <span class="ay-aciklama">E-posta hesabınızın (veya uygulama) şifresi.</span>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label">Host</div>
                <input type="text" class="form-control" name="smtpHost" value="<?=!empty($smtpHost->setting_content)?$smtpHost->setting_content:""?>" required>
                <span class="ay-aciklama">E-posta sağlayıcınızın giden posta sunucusu adresi.</span>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label">Port</div>
                <input type="text" class="form-control" name="smtpPort" value="<?=!empty($smtpPort->setting_content)?$smtpPort->setting_content:""?>" required>
                <span class="ay-aciklama">Sunucunun bağlantı numarası (çoğunlukla 465 veya 587).</span>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.guvenlikTuru')?></div>
                <select class="form-select" name="smtpGuvenlik"><option value="yok" <?=!empty($smtpGuvenlik->setting_content) && $smtpGuvenlik->setting_content=="yok"?'selected':false?>><?=lang('Genel.yok')?></option><option value="tls" <?=!empty($smtpGuvenlik->setting_content) && $smtpGuvenlik->setting_content=="tls"?'selected':false?>>TLS</option><option value="ssl" <?=!empty($smtpGuvenlik->setting_content) && $smtpGuvenlik->setting_content=="ssl"?'selected':false?>>SSL</option></select>
                <span class="ay-aciklama">E-postaların şifreli gönderilmesini sağlar; sağlayıcınız ne diyorsa onu seçin.</span>
              </div>
            </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="col-12"><div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.smtpAyarlariGuncelle')?></button></div></div>
          </form>
          </div>
          <div class="ay-kart">
            <div class="ay-kart-baslik"><span class="ay-ik"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5l10 -10"/></svg></span>E-posta Testi</div>
            <p class="ay-kart-alt">Ayarlar çalışıyor mu, deneme e-postasıyla görün.</p>
          <form action="<?=base_url('Ayarlar/TestEPostaGonder')?>" method="post">
              <div class="ay-alan ">
                <div class="form-label"><?=lang('Ayarlar.sayfa.gonderilecekEPostaAdresi')?></div>
                <input type="email" class="form-control" name="gonderilecekEPostaAdresi" value="<?=!empty($smtpEpostaAdresi->setting_content)?$smtpEpostaAdresi->setting_content:""?>" required>
                <span class="ay-aciklama">Deneme e-postasının gönderileceği adres; gelen kutunuzu kontrol edin.</span>
              </div>
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <div class="ay-kaydet"><button type="submit" class="btn btn-primary"><?=lang('Ayarlar.sayfa.testEpostasiniGonder')?></button></div>
          </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
