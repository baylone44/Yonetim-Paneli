<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Giriş Yap</center></div>
  <div class="panel-body">
    <form class="portal-form form-template" method="post" action="<?= base_url('portal/giris') ?>" autocomplete="off">
      <?= csrf_field() ?>
      <label for="login">Kullanıcı Adı</label>
      <input type="text" id="login" name="login" maxlength="30" required autofocus value="<?= esc(old('login')) ?>">
      <label for="password">Şifre</label>
      <input type="password" id="password" name="password" maxlength="64" required>
      <center><button class="button-bg button-n" type="submit">Giriş Yap</button></center>
    </form>
    <p style="text-align:center;margin-top:14px">Hesabın yok mu? <a href="<?= base_url('portal/kayit') ?>">Hemen kayıt ol</a></p>
  </div>
</div>
