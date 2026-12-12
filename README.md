# Yönetim Paneli

## Son Güncellemeler

| Sürüm | Tarih | Değişen dosyalar | Kurulum özeti |
|---|---|---|---|
| v1.0.5 | 13.12.2026 | `Menu.php`, `Title.php`, `Routes.php`, `install.php`, `Kullanicilar.php` (PANEL); oyuncu sitesi modüllerine ait 30 dosya silindi | Oyuncu sitesi modülleri (Web Market, Site Vitrin, Destek Talepleri, eski Portal) kaldırıldı. Kurulum adımları ve silinecek dosyalar güncelleme zip’i içindeki `KURULUM_NOTU.txt` dosyasında. |
| v1.0.4 | 13.12.2026 | `Menu.php`, `install.php`, `Bannerlar.php`, `Urunler.php`, `SiteVitrin/Index.php`, `DestekTalepleri/Index.php` (PANEL) | Web Oyuncu Pazarı kaldırıldı. Kurulum adımları ve silinecek dosyalar güncelleme zip’i içindeki `KURULUM_NOTU.txt` dosyasında. |
| v1.0.3 | 13.12.2026 | `WizardTools.php`, `kur_vds.sh` (PANEL ve VDS) | Yeni VDS kurulumunda MariaDB 10.11 uyumu: bağlantıya açık ayar (`zz_mekan2.cnf`), `/tmp/mysql.sock`, `sql_mode=NO_ENGINE_SUBSTITUTION`, MySQL 5.5 istemcisine geri dönüş kaldırıldı. `app/Config/WizardTools.php` ve `baslangic_freebsd/kur_vds.sh` dosyalarını hostingde değiştirin; çalışan kurulu sunucuda işlem gerekmez. |
| v1.0.2 | 12.12.2026 | `OtopilotMerkezi` (view), `otopilot.css`, `nasil_kullanilir.php`, `freebsd_control_api.py` | Otopilot Merkezi yeni görünümü ve küçük durum düzeltmesi. Panel dosyalarını yükleyin; VDS'te `freebsd_control_api.py` dosyasını `/usr/game/panel_control/` içine kopyalayıp `service m2control restart` çalıştırın. |
| v1.0.1 | 12.12.2026 | `SebnemIksir` (controller, model, view), `Routes.php`, `Menu.php`, `Title.php`, `freebsd_control_api.py`, `panel_proto.py` | Şebnem & İksir Yönetimi. Panel dosyalarını yükleyin; VDS'te iki `.py` dosyasını `/usr/game/panel_control/` içine kopyalayıp `service m2control restart` çalıştırın. |

PHP (CodeIgniter 4) ile yazılmış oyun sunucusu yönetim paneli, FreeBSD tarafında çalışan Kontrol API'si ve kurulum betikleri.

**Sürüm:** v1.0.5

## Özellikler

| Alan | Neler yapılır |
|---|---|
| Hesap ve oyuncu | Hesap kaydı, oyuncu yönetimi, yasaklar, GM yetkileri, işlem kayıtları |
| Eşya | Eşya yönetimi, **yükseltme (+ basma / dönüşüm)**, efsun, sandık içerikleri, ışınlanma yüzüğü |
| Dünya | Harita yönetimi, canavar, metin taşı, NPC, boss duyurusu |
| Etkinlik ve ekonomi | Etkinlik takvimi ve kontrolü, çark, balıkçılık, biyolog, nesne market |
| İletişim | Oyun içi duyuru, wiki sayfaları |
| Sunucu | Sunucu kontrolü, FreeBSD terminali, bakım modu, sistem doktoru, veri taşıma |
| Kurulum | Tek ekranlık kurulum sihirbazı (`install.php`) |

## Depo yapısı

```
PANEL/   Web paneli (hostingin public_html klasörüne gider)
VDS/     Kontrol API ve FreeBSD kurulum betikleri
```

`PANEL/baslangic_freebsd/` klasörü `VDS/` içeriğinin kurulum sihirbazının kullandığı kopyasıdır.

## Gereksinimler

- **Hosting:** PHP 7.4 veya 8.1+, MySQL 5.7+ / MariaDB 10.3+, `mysqli`, `curl`, `zip`, `mbstring`, `json`, `openssl`
- **VDS:** FreeBSD 14 (önerilir), root SSH erişimi
- **Oyun sunucusu:** Bu depoda **yoktur**. Kullanma hakkınız olan, kurulu bir oyun sunucunuz olmalıdır.

## Kurulum: phpMyAdmin + sihirbaz

### 1. Veritabanını açın
1. Hosting panelinden **phpMyAdmin**'e girin.
2. **Yeni** → veritabanı adını yazın → karşılaştırma `utf8mb4_general_ci` → **Oluştur**. Veritabanı boş kalsın.
3. Hosting panelinin "MySQL Veritabanları" bölümünden bir kullanıcı açıp bu veritabanında **tüm yetkileri** verin.

### 2. Paneli yükleyin
1. `PANEL/` klasörünün **içindekileri** (gizli `.htaccess` dosyaları dahil) `public_html` içine yükleyin.
2. `writable/` klasörüne yazma izni verin (775).

### 3. Sihirbazı çalıştırın
1. Tarayıcıdan `https://alan-adiniz.com/install.php` adresini açın.
2. Sistem gereksinimleri kartında her satır **Hazır** olmalı.
3. Kurulum türü olarak **Kurulu Oyuna Bağla** seçin.
4. Formu doldurun: site veritabanı bilgileri, VDS IP ve SSH root şifresi, panel yönetici hesabı.
5. **Kurulumu Başlat**'a basın ve sayfayı kapatmadan bekleyin.

> Kurulum ekranı, kurulum bitene kadar herkese açıktır. Dosyaları yükler yüklemez kurulumu tamamlayın.

Sihirbazdaki "Hazır Paket ile Kur" seçeneği ayrı bir oyun sunucusu paketi (`vds_hepsi.tar.gz`) ister; bu paket depoda dağıtılmaz.

### Kurulumdan sonra
- Oyun sunucusunda varsayılan bir hesap veya şifre varsa hemen değiştirin.
- 8080 (Kontrol API) ve 3306 (veritabanı) portlarını yalnızca hostinginizin IP adresine açın.

## Depoda olmayanlar

| Eksik | Etkisi |
|---|---|
| Oyun sunucusu, kaynak kodu ve oyun istemcisi | Kendi sunucunuzu kullanmanız gerekir |
| Eşya, harita ve NPC görselleri (`assets/img/icon`, `harita`, `npc`, `oyun`) | Panel çalışır, görseller boş görünür. Kendi dosyalarınızdan bu klasörlere koyabilirsiniz |
| Otomatik yama istemcisi (`otopack/`) | Hazır yama programı gelmez |

## Güncellemeler

### v1.0.0
- İlk yayın.
- **Eşya yükseltme (+ basma / dönüşüm) düzeltmeleri**
  - Yükseltme ekranından eşya bir kurala ve hedef eşyaya bağlanabiliyor.
  - Set görünümünde "Sonraki +Basma" alanı düzenlenebiliyor.
  - Kayıt sonrası değişiklik `item_proto.txt` dosyasına yazılıyor ve sunucuya `RELOAD p` gönderiliyor.
  - Kuralı olmayan hedef kaydedilemiyor; yeni kurallar 500'ün altında numara alıyor.
  - +9 sonrası zincirler kesilmiyor; boş malzeme yuvasından sonrakiler yok sayılmıyor.

Not: Yükseltme ID'si 500 ve üzeri olan eşyalar köy demircisinde (20016) basılmaz.
