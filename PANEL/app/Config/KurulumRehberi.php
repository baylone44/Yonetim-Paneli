<?php
/**
 * "Bastan Sona Kurulum Rehberi" — 4 asamali, her komutun yaninda Kopyala dugmesi olan rehber.
 * CodeIgniter'dan bagimsiz: hem /Kurulum (install.php) hem Ayarlar > Tasima sayfasi ayni HTML'i kullanir.
 * Komutlardaki {{DEGISKEN}} yer tutucular sayfanin ustundeki alanlardan canli doldurulur; Kopyala doldurulmus metni kopyalar.
 */
class KurulumRehberi
{
  private static function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

  /** [asama => [baslik, ozet, adimlar => [[baslik, not, [komutlar], ?indirme]]]] */
  public static function stages(): array
  {
    return [
      1 => ['title' => 'Aşama 1 — FreeBSD VDS & Files', 'sum' => 'FreeBSD 12/13 • g++8 -std=c++11 • MySQL 5.5/5.6', 'steps' => [
        ['1.1 Sistem hazırlığı', 'VDS’e root ile SSH bağlanın (PuTTY / Windows Terminal). Sürümü doğrulayın ve derleyici + yardımcı paketleri kurun. FreeBSD 13’te depo kapalıysa bu adımı atlayıp Aşama 2’deki çevrimdışı .pkg yöntemini kullanın.', [
          'uname -a && freebsd-version',
          'env ASSUME_ALWAYS_YES=yes pkg bootstrap -f',
          'pkg install -y gmake gcc8 bash nano rsync',
          'g++8 --version',
        ]],
        ['1.2 Dosyaları VDS’e yükleyin', 'WinSCP ile game.tar.gz, mysql.tar.gz ve src.tar.gz dosyalarını /root klasörüne atın. Arşivlerin içindeki kök klasörü kontrol edin (açma komutunu buna göre seçin).', [
          'ls -lh /root/*.tar.gz',
          'tar -tzf /root/game.tar.gz | head -5',
        ]],
        ['1.3 Arşivleri açın (game → /usr/game, mysql → /var/db/mysql, src → /usr/src)', 'Arşiv içinde “game/” klasörü varsa -C /usr kullanın; doğrudan içerik varsa -C /usr/game. MySQL açılmadan önce servis durdurulur ve sahiplik mysql kullanıcısına verilir.', [
          'mkdir -p /usr/game && tar -xzpf /root/game.tar.gz -C /usr/game',
          'ls /usr/game | head',
          'service mysql-server stop 2>/dev/null; mkdir -p /var/db/mysql && tar -xzpf /root/mysql.tar.gz -C /var/db',
          'chown -R mysql:mysql /var/db/mysql',
          'mkdir -p /usr/src && tar -xzpf /root/src.tar.gz -C /usr',
          'ls /usr/src | head',
        ]],
        ['1.4 chmod izinleri', 'Çalıştırılabilir dosyalar (game, db, auth, run.sh, shut.sh) yürütme izni almalı; panel API klasörü yalnız root’a açık olmalı.', [
          'chmod -R 755 /usr/game',
          "find /usr/game -type f \\( -name '*.sh' -o -name 'game*' -o -name 'db' -o -name 'auth' \\) -exec chmod +x {} \\;",
          'mkdir -p /usr/game/panel_control && chmod 700 /usr/game/panel_control',
        ]],
        ['1.5 MySQL servisini başlatın', 'Veritabanları: account, player, common, log (varsa hotbackup). 5.5/5.6 sürümü olduğundan emin olun.', [
          'sysrc mysql_enable=YES',
          'service mysql-server start',
          'mysql -uroot -p -e "SELECT VERSION(); SHOW DATABASES;"',
          'sockstat -4 -l | grep 3306',
        ]],
        ['1.6 Panelin MySQL’e erişimi (GRANT)', 'Panel (hosting) bu MySQL’e bağlanacağı için hosting IP’sine yetki verin. MySQL 5.5/5.6 sözdizimi (IDENTIFIED BY ile). Yalnızca oyun veritabanlarına yetki verilir. Port 3306’yı pf ile yalnız hosting IP’sine açın (Aşama 2.5).', [
          "mysql -uroot -p -e \"GRANT ALL PRIVILEGES ON account.* TO 'panel'@'{{HOSTING_IP}}' IDENTIFIED BY '{{MYSQL_PASS}}'; GRANT ALL PRIVILEGES ON player.* TO 'panel'@'{{HOSTING_IP}}'; GRANT ALL PRIVILEGES ON log.* TO 'panel'@'{{HOSTING_IP}}'; GRANT ALL PRIVILEGES ON common.* TO 'panel'@'{{HOSTING_IP}}'; FLUSH PRIVILEGES;\"",
          "mysql -uroot -p -e \"SELECT user,host FROM mysql.user WHERE user='panel';\"",
        ]],
        ['1.7 Kanal CONFIG ayarları (BIND_IP, ADMINPAGE_IP, ADMINPAGE_PASSWORD)', 'Her kanal çekirdeğinin CONFIG dosyasında sunucu IP’si ve yönetim sayfası şifresi olmalı. 8080 tünelinde panel bağlantısı VDS’in kendi IP’sinden geldiği için ADMINPAGE_IP = VDS IP; doğrudan bağlantıda hosting IP’si (ikinci IP için ADMINPAGE_IP2 satırı eklenebilir). db/conf.txt içindeki SQL şifrelerini nano ile elle düzenleyin.', [
          "cd /usr/game && grep -rn 'BIND_IP\\|ADMINPAGE' --include=CONFIG . | head -30",
          "sed -i '' 's/^BIND_IP:.*/BIND_IP: {{VDS_IP}}/' channel*/core*/CONFIG auth/CONFIG game99/CONFIG 2>/dev/null",
          "sed -i '' 's/^ADMINPAGE_IP:.*/ADMINPAGE_IP: {{VDS_IP}}/' channel*/core*/CONFIG 2>/dev/null",
          "sed -i '' 's/^ADMINPAGE_PASSWORD:.*/ADMINPAGE_PASSWORD: {{ADMIN_PASS}}/' channel*/core*/CONFIG 2>/dev/null",
          'nano /usr/game/db/conf.txt',
        ]],
        ['1.8 Derleme (g++8, -std=c++11)', 'Sunucu kaynağında Makefile’ın olduğu klasöre girin (yol src paketinize göre değişir). Derleme sonrası çalıştırılabiliri ilgili çekirdek klasörüne kopyalayın; çekirdekleri panelden veya run.sh ile başlatın.', [
          'cd /usr/src/Server/game/src   # kendi src yapınıza göre düzeltin',
          'gmake clean',
          'gmake -j4 CXX=g++8 CXXFLAGS="-std=c++11 -O2 -w"',
          'ls -lh game* 2>/dev/null',
        ]],
      ]],
      2 => ['title' => 'Aşama 2 — VDS Kontrol API & 8080 HTTP Tüneli', 'sum' => '/usr/game/panel_control • setup_vds.sh • rc.d servisi • pf', 'steps' => [
        ['2.1 Kontrol API dosyalarını VDS’e gönderin', 'Panelin “baslangic_freebsd” klasörü Kontrol API’nin (Python, yalnız standart kütüphane) kurulum paketidir; kurulum /usr/game/panel_control altına yapılır. Windows PowerShell’den:', [
          'scp -r baslangic_freebsd root@{{VDS_IP}}:/root/',
        ]],
        ['2.2 Çevrimdışı python3 .pkg kurulumu (FreeBSD 13 depo kapanmasına karşı)', 'pkg deposuna erişilemiyorsa: internetli bir FreeBSD makinede python3 ve bağımlılıklarını .pkg olarak indirip VDS’te baslangic_freebsd/pkg/ içine koyun. setup_vds.sh bu klasörü otomatik tarar (--pkg KLASÖR ile de verilebilir).', [
          'pkg fetch -y -d -o /tmp/pk python3     # internetli FreeBSD makinede',
          'scp /tmp/pk/All/*.pkg root@{{VDS_IP}}:/root/baslangic_freebsd/pkg/',
          'cd /root/baslangic_freebsd/pkg && for i in 1 2 3; do for f in *.pkg; do pkg add -f $f; done; done',
          'python3 --version',
        ]],
        ['2.3 setup_vds.sh ile tek komut kurulum', '--tunnel = 8080 HTTP Tüneli (hosting yalnız 8080’e çıkabiliyorsa). --allow ile API portu yalnız panel IP’sine açılır. Betik sonunda IP, port ve TOKEN yazar; token’ı sihirbaza girin (veya sihirbazdaki “Tek tıkla VDS kurulumu” düğmesi bunu otomatik yapar). Tekrar çalıştırmak güvenlidir.', [
          'cd /root/baslangic_freebsd',
          'sh setup_vds.sh --tunnel --allow {{HOSTING_IP}}',
          '# Standart port için: sh setup_vds.sh --port 19501 --allow {{HOSTING_IP}}',
          '# Çevrimdışı paket klasörüyle: sh setup_vds.sh --tunnel --pkg /root/baslangic_freebsd/pkg',
        ]],
        ['2.4 rc.d servisi ve doğrulama', 'Servis /usr/local/etc/rc.d/m2control olarak kaydolur ve açılışta başlar; çökerse 3 sn sonra yeniden başlar.', [
          'service m2control status',
          'service m2control restart',
          'tail -n 30 /var/log/m2control.log',
          'sockstat -4 -l | grep -E "8080|19501"',
          'fetch -qo - "http://127.0.0.1:8080/status?token={{API_TOKEN}}" | head -c 300',
          'cat /usr/game/panel_control/control.conf   # TOKEN burada (yalnız root)',
        ]],
        ['2.5 pf güvenlik duvarı (IP kısıtlama)', 'API/Tünel (8080, 19501, 19502) ve MySQL (3306) yalnızca hosting IP’sine; oyuncu portları herkese açık olmalı. SSH oturumunuzu kapatmadan önce kuralları test edin (pfctl -nf).', [
          'ifconfig | head -5    # dış arayüz adını görün (ör. vtnet0 / em0)',
          "cat > /etc/pf.conf <<'EOF'\nset skip on lo0\nblock in all\npass out all keep state\npass in quick proto tcp from any to any port 22\npass in quick proto tcp from {{HOSTING_IP}} to any port { 8080 19501 19502 3306 }\npass in quick proto tcp from any to any port { 11002 12002 12102 12202 12302 13200 }\nEOF",
          'pfctl -nf /etc/pf.conf',
          'sysrc pf_enable=YES && service pf start',
          'pfctl -sr',
        ]],
        ['2.6 Kanal başlat / durdur', 'Kanallar panelden (Anasayfa → komuta merkezi) veya sihirbazdaki “Kanal kontrol” düğmeleriyle, ya da komutla yönetilir. Hedefler: all, db, auth, ch1..ch4, ch99.', [
          'fetch -qo - "http://127.0.0.1:8080/start?target=db,auth,ch1&token={{API_TOKEN}}"',
          'fetch -qo - "http://127.0.0.1:8080/stop?target=ch1&token={{API_TOKEN}}"',
          'fetch -qo - "http://127.0.0.1:8080/restart?target=all&token={{API_TOKEN}}"',
        ]],
      ]],
      3 => ['title' => 'Aşama 3 — Web Hosting & Admin Paneli', 'sum' => 'ZIP → public_html • PHP 8.1+ • cPanel/Plesk DB • phpMyAdmin • Sihirbaz', 'steps' => [
        ['3.1 ZIP’i public_html içine çıkarın', 'cPanel Dosya Yöneticisi → public_html → Yükle → panel ZIP’i → Çıkar. SSH’ınız varsa komutla da yapılır. İzinler: klasör 755, dosya 644, writable/ 775.', [
          'cd ~/public_html && unzip -o Tek_Tikla_Kurulum.zip',
          'find . -type d -exec chmod 755 {} \\; && find . -type f -exec chmod 644 {} \\;',
          'chmod -R 775 writable',
        ]],
        ['3.2 PHP 8.1+ ve eklentiler', 'cPanel → “Select PHP Version / PHP Sürümü Seç” (Plesk: PHP Ayarları). Gerekli eklentiler: mysqli, mbstring, intl, zip, curl, openssl, json (opsiyonel: ssh2, opcache).', [
          'php -v',
          'php -m | grep -Ei "mysqli|mbstring|intl|zip|curl|openssl|json|ssh2"',
        ]],
        ['3.3 cPanel / Plesk’te veritabanı açın', 'cPanel → MySQL Veritabanları: veritabanı + kullanıcı oluşturup kullanıcıyı veritabanına “TÜM YETKİLER” ile ekleyin (adlar hesap önekiyle başlar: hesap_metin2panel). Plesk → Veritabanları → Veritabanı Ekle. Bu bilgiler sihirbazda “Panel veritabanı” bölümüne yazılır.', []],
        ['3.4 phpMyAdmin ile SQL içe aktarın', 'İsterseniz tabloları sihirbaz kurar; phpMyAdmin tercih ediyorsanız önce panel veritabanını seçin → İçe Aktar → panel_kurulum.sql (13.763 ikon dahil). Oyun tarafı için oyuncu (player) veritabanını seçip oyun_yardimci.sql’i aktarın. Büyük dosyada upload_max_filesize / max_execution_time sınırını artırın veya “kısmi içe aktarma”yı açın.', [], ['sql_panel' => 'Panel Veritabanı SQL İndir (panel_kurulum.sql)', 'sql_oyun' => 'Oyun Yardımcı Tablolar SQL İndir (oyun_yardimci.sql)']],
        ['3.5 Kurulum Sihirbazı adımları', 'Tarayıcıda alan_adiniz/Kurulum açın → writable/install.key içindeki anahtarı girin → üstteki ön kontrolün yeşil olduğunu doğrulayın → bölümleri doldurun (veya profil JSON sürükleyin) → “Canlı Bağlantı Testi” → “Kurulumu Tamamla”. Ekran bitince otomatik kilitlenir.', [
          'cat ~/public_html/writable/install.key',
        ]],
      ]],
      4 => ['title' => 'Aşama 4 — Client Pack & Oyuna Bağlantı', 'sum' => 'serverinfo.py • PackMakerLite.exe • hata çözüm tablosu', 'steps' => [
        ['4.1 root pack içindeki serverinfo.py’yi düzenleyin', 'Client klasöründe pack/root.eix + root.epk dosyalarını açın (EterPack / PackMakerLite ile root klasörüne çıkarın). Sihirbaz kurulum sonunda hazır serverinfo.py üretir; kendi dosyanızla alan adlarını karşılaştırıp kopyalayın. Temel değerler:', [
          "SERVER_IP = \"{{VDS_IP}}\"\nAUTH_PORT = 11002\n# kanallar: ch1=12002, ch2=12102, ch3=12202, ch4=12302 (tcp_port ve udp_port)",
        ], ['serverinfo' => 'Hazır serverinfo.py İndir']],
        ['4.2 PackMakerLite.exe ile paketleme', 'root klasörünü PackMakerLite.exe ile paketleyip çıkan root.eix + root.epk dosyalarını client/pack/ içine koyun (eski dosyaları yedekleyin). Sihirbazın “Client Pack Paketi” indirmesi serverinfo.py + ROOT_PAKETLEME.bat içerir; .bat serverinfo.py’yi root\\ klasörüne kopyalayıp PackMakerLite’ı açar.', [], ['rootpack' => 'Client Pack Paketi (serverinfo.py + .bat) İndir']],
        ['4.3 Oyuna bağlanamıyorsanız', 'Sırayla: (1) kanal çalışıyor mu, (2) pf oyuncu portları açık mı, (3) BIND_IP doğru mu, (4) serverinfo.py IP/portlar doğru mu.', [
          'sockstat -4 -l | grep -E "11002|12002|12102"',
          'pfctl -sr | grep -E "12002|11002"',
          'tail -n 50 /usr/game/channel1/core1/syserr',
        ]],
      ], 'errors' => [
        ['Ayarı değiştirdim ama panel eski değeri gösteriyor', 'OPcache eski server_config.php’yi önbelleğe almış', 'Sihirbaz yazınca otomatik temizler. Olmazsa hosting panelinden PHP’yi yeniden başlatın/OPcache’i sıfırlayın veya 1-2 dk bekleyin.'],
        ['Canlı Bağlantı Testi: oyun portları (12002…) kapalı', 'Hosting giden bağlantıyı yalnız 80/443/8080’e izin veriyor veya pf kapalı', 'Sihirbaz otomatik 8080 HTTP Tüneli moduna geçer. VDS’te setup_vds.sh --tunnel çalıştırın ve pf’te 8080’i hosting IP’sine açın.'],
        ['Illegal mix of collations / Unknown column cash, mac, mileage…', 'Yeni VDS MySQL’inde big5/latin1/utf8 farkı veya eksik sütun', 'Sihirbazdaki “Şema & Collation Onarıcı”yı çalıştırın (veri silmez, eksik sütun ekler, panel tablolarını latin5’e çevirir).'],
        ['Loglardaki saatler 1-3 saat kayık', 'Hosting PHP saati ile FreeBSD MySQL saati farklı saat diliminde', 'Sihirbaz “Saat Farkı Senkronizasyonu” ölçüp TimeZone/DbTimeZone yazar. VDS saati yanlışsa: ntpdate -u pool.ntp.org ; sysrc ntpd_enable=YES'],
        ['Access denied for user ‘panel’@‘HOSTING_IP’', 'MySQL’de hosting IP’sine GRANT verilmemiş', 'Aşama 1.6 GRANT komutunu hosting IP’nizle çalıştırın; IP’yi sihirbazın otomatik onarıcısı gösterir.'],
        ['Specified key was too long (utf8mb4) — içe aktarma hatası', 'MySQL 5.5/5.6 eski InnoDB satır biçimi', 'Sihirbaz bu ifadeleri otomatik utf8’e düşürerek yeniden dener. phpMyAdmin’de elle aktarıyorsanız “utf8mb4” yerine “utf8” yapın.'],
        ['API erişilebilir fakat token reddedildi', 'Token eşleşmiyor', 'VDS: cat /usr/game/panel_control/control.conf ; ya da setup_vds.sh --new-token ve sihirbazda “Tek tıkla VDS kurulumu”.'],
        ['500 / beyaz sayfa / oturum açılmıyor', 'writable/ yazılamıyor veya PHP eklentisi eksik', 'Ön kontrol listesindeki kırmızıları düzeltin; chmod -R 775 writable; hatalar writable/logs/ içinde.'],
        ['Kurulum ekranı “kilitli” diyor', 'Kurulum tamamlanmış', 'Panel → Ayarlar → Taşıma → “Kurulum sihirbazını yeniden aç” veya writable/install.lock dosyasını silin.'],
      ]],
    ];
  }

  /**
   * @param array $opt  vars: [DEGISKEN=>varsayilan] ; dl: [anahtar=>url] indirme adresleri
   */
  public static function render(array $opt = []): string
  {
    $vars = $opt['vars'] ?? [];
    $dl   = $opt['dl'] ?? [];
    $labels = ['VDS_IP' => 'VDS IP', 'HOSTING_IP' => 'Hosting (panel) IP', 'MYSQL_PASS' => 'Panel MySQL şifresi', 'ADMIN_PASS' => 'Oyun adminpage şifresi', 'API_TOKEN' => 'Kontrol API token'];
    $o  = '<div class="kr" id="kr">' . self::css();
    $o .= '<div class="kr-head"><h3>📘 Baştan Sona Kurulum Rehberi</h3><p>Yeni bir kullanıcının sistemi sıfırdan kurabilmesi için 4 aşama. Aşağıdaki alanları doldurun: komutlardaki <code>{{…}}</code> yer tutucular canlı güncellenir; <b>Kopyala</b> doldurulmuş komutu panoya alır.</p>';
    $o .= '<div class="kr-vars">';
    foreach ($labels as $k => $lb) {
      $o .= '<label>' . self::h($lb) . '<input type="text" data-krv="' . $k . '" value="' . self::h($vars[$k] ?? '') . '" autocomplete="off" placeholder="' . $k . '"></label>';
    }
    $o .= '</div></div>';
    foreach (self::stages() as $n => $st) {
      $o .= '<details class="kr-stage" ' . ($n === 1 ? 'open' : '') . '><summary><span class="kr-n">' . $n . '</span><b>' . self::h($st['title']) . '</b><small>' . self::h($st['sum']) . '</small></summary><div class="kr-body">';
      $o .= '<div class="kr-allrow"><button type="button" class="kr-btn kr-all" data-stage="' . $n . '">Aşamanın tüm komutlarını kopyala</button></div>';
      foreach ($st['steps'] as $s) {
        $o .= '<div class="kr-step"><h4>' . self::h($s[0]) . '</h4><p>' . self::h($s[1]) . '</p>';
        foreach ($s[2] as $cmd) {
          $o .= '<div class="kr-cmd"><pre data-t="' . self::h($cmd) . '" data-stage="' . $n . '"></pre><button type="button" class="kr-btn kr-copy">Kopyala</button></div>';
        }
        if (!empty($s[3])) {
          $o .= '<div class="kr-dl">';
          foreach ($s[3] as $key => $lbl) {
            if (isset($dl[$key])) { $o .= '<a class="kr-btn kr-dlb" href="' . self::h($dl[$key]) . '">⬇ ' . self::h($lbl) . '</a> '; }
            else { $o .= '<span class="kr-note">(' . self::h($lbl) . ' — kurulum anahtarı/oturum açıldıktan sonra indirilebilir)</span> '; }
          }
          $o .= '</div>';
        }
        $o .= '</div>';
      }
      if (!empty($st['errors'])) {
        $o .= '<div class="kr-step"><h4>4.4 Sık karşılaşılan hatalar ve çözümleri</h4><table class="kr-tbl"><thead><tr><th>Belirti</th><th>Neden</th><th>Çözüm</th></tr></thead><tbody>';
        foreach ($st['errors'] as $e) { $o .= '<tr><td>' . self::h($e[0]) . '</td><td>' . self::h($e[1]) . '</td><td>' . self::h($e[2]) . '</td></tr>'; }
        $o .= '</tbody></table></div>';
      }
      $o .= '</div></details>';
    }
    $o .= self::js() . '</div>';
    return $o;
  }

  private static function css(): string
  {
    return '<style>
.kr{--krl:rgba(128,140,170,.35);margin:6px 0 18px;color:inherit}
.kr-head h3{margin:0 0 4px}.kr-head p{margin:0 0 10px;opacity:.8;font-size:13px}
.kr-vars{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;margin-bottom:12px}
.kr-vars label{display:block;font-size:12px;opacity:.85}.kr-vars input{width:100%;margin-top:2px;padding:6px 8px;border-radius:7px;border:1px solid var(--krl);background:rgba(0,0,0,.18);color:inherit;font:inherit}
.kr-stage{border:1px solid var(--krl);border-radius:12px;margin-bottom:10px;background:rgba(128,140,170,.06)}
.kr-stage>summary{cursor:pointer;padding:12px 14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;list-style:none}
.kr-stage>summary::-webkit-details-marker{display:none}
.kr-n{background:#4c8dff;color:#fff;border-radius:50%;width:26px;height:26px;display:inline-grid;place-items:center;font-size:13px;font-weight:700}
.kr-stage small{opacity:.65}.kr-body{padding:0 14px 12px}.kr-step{margin:10px 0 14px}.kr-step h4{margin:0 0 3px;font-size:14px}.kr-step p{margin:0 0 6px;font-size:13px;opacity:.85}
.kr-cmd{display:flex;gap:8px;align-items:stretch;margin:5px 0}.kr-cmd pre{flex:1;margin:0;padding:8px 10px;background:#0b1020;color:#cfe3ff;border:1px solid #27324a;border-radius:8px;overflow:auto;font:12.5px/1.45 ui-monospace,Consolas,monospace;white-space:pre-wrap;word-break:break-all}
.kr-btn{background:#26324d;color:#fff;border:0;border-radius:8px;padding:6px 12px;font:inherit;font-size:12.5px;cursor:pointer;text-decoration:none;display:inline-block}.kr-btn:hover{background:#34447a}.kr-btn.ok{background:#1f8a55}
.kr-allrow{text-align:right;margin:4px 0}.kr-dl{margin:6px 0}.kr-dlb{background:#4c8dff}.kr-note{font-size:12px;opacity:.6}
.kr-tbl{width:100%;border-collapse:collapse;font-size:12.5px}.kr-tbl th,.kr-tbl td{border:1px solid var(--krl);padding:6px 8px;text-align:left;vertical-align:top}.kr-tbl th{background:rgba(128,140,170,.15)}
</style>';
  }

  private static function js(): string
  {
    return '<script>(function(){
var root=document.getElementById("kr");if(!root||root.dataset.init)return;root.dataset.init=1;
function vals(){var v={};root.querySelectorAll("[data-krv]").forEach(function(i){v[i.dataset.krv]=i.value.trim();});return v;}
function fill(t){var v=vals();return t.replace(/\{\{([A-Z_]+)\}\}/g,function(m,k){return v[k]?v[k]:"<"+k+">";});}
function render(){root.querySelectorAll("pre[data-t]").forEach(function(p){p.textContent=fill(p.dataset.t);});}
root.querySelectorAll("[data-krv]").forEach(function(i){i.addEventListener("input",render);});render();
function copy(txt,btn){var done=function(){var o=btn.textContent;btn.textContent="Kopyalandı ✓";btn.classList.add("ok");setTimeout(function(){btn.textContent=o;btn.classList.remove("ok");},1400);};
 if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(txt).then(done,function(){fb(txt,done);});}else fb(txt,done);}
function fb(txt,done){var a=document.createElement("textarea");a.value=txt;a.style.position="fixed";a.style.opacity=0;document.body.appendChild(a);a.select();try{document.execCommand("copy");}catch(e){}document.body.removeChild(a);done();}
root.addEventListener("click",function(e){var b=e.target;
 if(b.classList.contains("kr-copy")){copy(b.parentNode.querySelector("pre").textContent,b);}
 if(b.classList.contains("kr-all")){var t=[];root.querySelectorAll("pre[data-stage=\""+b.dataset.stage+"\"]").forEach(function(p){if(p.textContent.trim().charAt(0)!=="#")t.push(p.textContent);});copy(t.join("\n"),b);}
});
window.krSetVars=function(o){for(var k in o){var i=root.querySelector("[data-krv=\""+k+"\"]");if(i){i.value=o[k];}}render();};
})();</script>';
  }
}
