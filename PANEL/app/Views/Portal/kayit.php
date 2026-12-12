<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Kayıt Ol</center></div>
  <div class="panel-body">
<?php if (!empty($kapali)): ?>
    <div class="portal-alert error">Kayıtlarımız şu anda kapalıdır.</div>
<?php else: ?>
    <form class="portal-form form-template" method="post" action="<?= base_url('portal/kayit') ?>" autocomplete="off">
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label>Web sitesi<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <label for="login">Kullanıcı Adı <small>(2-30 karakter: harf, rakam, _)</small></label>
      <input type="text" id="login" name="login" maxlength="30" required value="<?= esc(old('login')) ?>">
      <label for="password">Şifre <small>(4-16 karakter, Türkçe karakter ve boşluk yok)</small></label>
      <input type="password" id="password" name="password" maxlength="16" required>
      <label for="password2">Şifre (tekrar)</label>
      <input type="password" id="password2" name="password2" maxlength="16" required>
      <label for="email">E-posta</label>
      <input type="email" id="email" name="email" maxlength="64" required value="<?= esc(old('email')) ?>">
      <label for="ksk">Karakter Silme Kodu <small>(7 rakam)</small></label>
      <input type="text" id="ksk" name="ksk" maxlength="7" pattern="[0-9]{7}" inputmode="numeric" required value="<?= esc(old('ksk')) ?>">
      <center><button class="button-bg button-n" type="submit">Kayıt Ol</button></center>
    </form>
<?php endif; ?>
    <p style="text-align:center;margin-top:14px">Zaten hesabın var mı? <a href="<?= base_url('portal/giris') ?>">Giriş yap</a></p>
  </div>
</div>
