<?=view('Static/Header')?>
<?=view('Kullanicilar/_stil')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="col-auto d-md-flex" style="line-height:40px">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url('Kullanicilar/Index')?>"><?=lang('Kullanicilar.sayfa.kullanicilar')?></a></li>
          <li class="breadcrumb-item"><a href="<?=base_url('Kullanicilar/Detay/'.$kullaniciBilgileri->user_id)?>"><?=lang('Kullanicilar.sayfa.kullaniciDetayi',['user_name' => $kullaniciBilgileri->user_name])?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Kullanicilar/Yetkilendirme/'.$kullaniciBilgileri->user_id)?>"><?=lang('Kullanicilar.sayfa.yetkilendirme')?></a></li>
        </ol>
      </div>
      <div class="col-auto ms-auto d-md-flex">
        <a href="<?=base_url('Kullanicilar/Index')?>" class="btn btn-dark me-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="5" y1="12" x2="19" y2="12" /><line x1="5" y1="12" x2="11" y2="18" /><line x1="5" y1="12" x2="11" y2="6" /></svg>
          <?=lang('Hata.geriDon')?>
        </a>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'kullanicilar_yetkilendirme',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Bu kullanıcının panelde hangi sayfalara girebileceğini belirleyin.',
  'nkAdimlar' => ['İzin vermek istediklerinizi açın; **Tümünü Seç / Temizle** ile hızlıca ayarlayın.', 'En alttaki **Yetkiyi Güncelle** düğmesine basın.'],
  'nkIpucu'   => 'Yetkileri en az gerekli düzeyde tutun.',
])?>
  <div class="row row-cards">
    <?=view('Kullanicilar/LeftMenu')?>
    <div class="col-md-8">
      <div class="card">
        <div class="card-body">
          <?php if ($kullaniciBilgileri->user_rank!="9"): ?>
            <div class="alert alert-info">
              <?=lang('Kullanicilar.sayfa.yetkilendirmeNot')?>
            </div>
            <form class="YetkiGuncelle">
              <div class="ku-yapisik d-flex flex-wrap gap-2 align-items-center">
                <strong class="me-auto">Erişim izinleri</strong>
                <button type="button" class="btn btn-sm btn-outline-primary ku-hepsi-sec">Tümünü Seç</button>
                <button type="button" class="btn btn-sm btn-outline-secondary ku-hepsi-temizle">Tümünü Temizle</button>
              </div>
              <div class="yetkiler">
                <?php if ($yetkiler): ?>
                  <?php foreach ($yetkiler as $key => $value): ?>
                    <div class="ku-kart ku-grup">
                      <div class="ku-kart-baslik">
                        <span><?=lang(''.ucfirst($key).'.yetki.'.$key)?></span>
                        <span class="ku-sec">
                          <button type="button" class="btn btn-sm btn-link ku-grup-sec">Seç</button>
                          <button type="button" class="btn btn-sm btn-link text-muted ku-grup-temizle">Temizle</button>
                        </span>
                      </div>
                      <?php foreach ($value as $key2 => $value2): ?>
                        <div class="ku-yetki">
                          <span><?=lang(''.ucfirst($key).'.yetki.'.$key2)?></span>
                          <label class="form-check form-switch m-0">
                            <input class="form-check-input" name="yetkiler[<?=$key2?>]" style="background-size: 1.5rem;" type="checkbox" <?=$value2==true?'checked':false?>>
                          </label>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
              <input type="hidden" name="id" value="<?=$kullaniciBilgileri->user_id?>">
              <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
              <div class="ku-kaydet">
                <button type="submit" class="btn btn-primary"><?=lang('Kullanicilar.sayfa.yetkisiniGuncelle')?></button>
              </div>
            </form>
            <script>
            document.addEventListener('click',function(e){
              var t=e.target.closest('.ku-hepsi-sec,.ku-hepsi-temizle,.ku-grup-sec,.ku-grup-temizle'); if(!t) return;
              var kapsam=t.closest('.ku-grup')||t.closest('form'), ac=/sec$/.test(t.className.split(' ').pop())||t.classList.contains('ku-hepsi-sec')||t.classList.contains('ku-grup-sec');
              kapsam.querySelectorAll('input[type=checkbox]').forEach(function(c){c.checked=ac;});
            });
            </script>
          <?php else: ?>
            <div class="alert alert-info">
              <?=lang('Kullanicilar.sayfa.yetkilendirmeNotIki')?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?=view('Static/Footer')?>
