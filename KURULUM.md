# Tandem – Kurulum Rehberi (macOS + XAMPP)

Tandem, ekiplerin proje planını, görevlerini, dosyalarını, bütçesini ve haftalık raporlarını tek yerde takip ettiği bir web sitesidir.
Full Stack Development dersi – Grup 5.

Kullanılan teknolojiler: HTML, CSS, JavaScript, jQuery, PHP (framework yok), MySQL.

---

## 1. Gerekenler

- **XAMPP for macOS** (PHP 8.x sürümü): https://www.apachefriends.org
  - "XAMPP-VM" değil, normal **installer** sürümünü indirin.
- İnternet bağlantısı (Google Fonts ve jQuery CDN'den yükleniyor).

## 2. XAMPP'i kurun ve başlatın

1. İndirdiğiniz `.dmg` dosyasını açıp XAMPP'i kurun (`/Applications/XAMPP` klasörüne kurulur).
2. **Applications → XAMPP → manager-osx** uygulamasını açın.
3. **Manage Servers** sekmesinde **Apache Web Server** ve **MySQL Database** için **Start**'a basın. İkisi de yeşil olmalı.

> Mac "geliştiricisi doğrulanamadı" derse: Sistem Ayarları → Gizlilik ve Güvenlik → "Yine de Aç".

## 3. Proje dosyalarını kopyalayın

Proje klasörünü `htdocs` içine **`tandem`** adıyla kopyalayın:

```
/Applications/XAMPP/htdocs/tandem/
```

İçinde `index.php`, `config.php`, `sql/`, `planning/` vb. doğrudan görünmeli (iç içe `tandem/proje/...` olmamalı).

Dosya yükleme klasörüne yazma izni verin (Terminal):

```bash
chmod -R 777 /Applications/XAMPP/htdocs/tandem/uploads
```

Bu izin olmazsa dosya ve fiş yüklerken "could not be saved" hatası alırsınız.

## 4. Veritabanını SQL dosyalarıyla oluşturun

phpMyAdmin kullanmıyoruz; her şey `sql/` klasöründeki iki dosyayla kuruluyor:

| Dosya | Ne yapar |
|---|---|
| `sql/login.sql` | `tandem_db` veritabanını ve `users` tablosunu oluşturur; rolleri (manager / member) ve başlangıçta girişe kapalı örnek kullanıcıları ekler |
| `sql/database.sql` | Diğer tüm tabloları (projeler, aşamalar, görevler, dosyalar, masraflar, raporlar…) ve örnek veriyi ekler |

**Sıra önemli: önce `login.sql`, sonra `database.sql`.**

Terminal'i açıp şunları sırayla yazın:

```bash
cd /Applications/XAMPP/htdocs/tandem
```

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p --default-character-set=utf8mb4 < sql/login.sql
```

`Enter password:` sorusunda XAMPP'te root şifresi boş olduğu için sadece **Enter**'a basın.

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p --default-character-set=utf8mb4 < sql/database.sql
```

Kontrol etmek için:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p tandem_db -e "SHOW TABLES;"
```

15 tablo listelenmeli (`users`, `projects`, `tasks`, …).

> `--default-character-set=utf8mb4` Türkçe karakterlerin (ç, ğ, ı, ö, ş, ü) doğru kaydedilmesi için gereklidir.

**Veritabanını sıfırlamak** (örnek veriye geri dönmek) için aynı iki komutu tekrar çalıştırmanız yeterli; dosyalar önce eski tabloları siler.

## 5. Ayarlar (`config.php`)

Veritabanı ayarları sadece `config.php` dosyasında durur:

```php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'tandem_db';
```

XAMPP'in varsayılan ayarlarıyla hiçbir şeyi değiştirmeniz gerekmez. MySQL root şifresi koyduysanız `$db_pass` satırına yazın.

## 6. Siteyi açın

Tarayıcıda: **http://localhost/tandem/**

### Örnek hesaplar

Örnek hesaplar, yerel bir demo şifresi belirlenene kadar giriş yapamaz. İki SQL dosyasını içe aktardıktan sonra proje klasöründe aşağıdaki komutlardan işletim sisteminize uygun olanı çalıştırın. İstendiğinde demo hesapları için bir şifre girin.

- Windows PowerShell: `& 'C:\xampp\php\php.exe' sql/set_demo_password.php`
- macOS Terminal: `/Applications/XAMPP/xamppfiles/bin/php sql/set_demo_password.php`

Bu komut yalnızca altı örnek hesabı günceller. Kurulum SQL dosyalarını yeniden içe aktarırsanız demo şifresini tekrar belirleyin.

| E-posta | Şifre | Rol | Proje |
|---|---|---|---|
| ahmet@tandem.test | Yerelde belirlenir | Yönetici | Online Store Launch |
| fatma@tandem.test | Yerelde belirlenir | Yönetici | Campus Event App |
| ceren@tandem.test | Yerelde belirlenir | Üye | İki projede de |
| rana@tandem.test | Yerelde belirlenir | Üye | Online Store Launch |
| murat@tandem.test | Yerelde belirlenir | Üye | Online Store Launch |
| deniz@tandem.test | Yerelde belirlenir | Üye | Campus Event App |

## 7. Klasör yapısı

```
tandem/
├── config.php            veritabanı ayarları (tek yer)
├── login.php / logout.php
├── index.php             My Projects
├── project_new.php       yeni proje (yönetici)
├── project.php           proje ana sayfası (özet kutuları)
├── includes/             db.php, auth.php, functions.php, header.php (menü), footer.php
├── css/style.css
├── js/main.js
├── sql/                  login.sql, database.sql
├── planning/             Modül 1 – Proje planı ve tarih değişiklikleri
├── tasks/                Modül 2 – Görevler, iş yükü ve engeller
├── deliverables/         Modül 3 – Teslimler ve revizyonlar
├── budget/               Modül 4 – Bütçe ve masraflar
├── reports/              Modül 5 – Haftalık raporlar
└── uploads/              yüklenen dosyalar (files/) ve fişler (receipts/)
```

Ortak kısımlar (giriş, roller, menü, ana sayfa, veritabanı bağlantısı) ana klasörde ve `includes/` içinde. Her modülün PHP ve JS dosyaları kendi klasöründe.

| Modül | Klasör | Sayfalar |
|---|---|---|
| 1 – Planlama | `planning/` | milestones.php, request_date.php, requests.php |
| 2 – Görevler | `tasks/` | board.php, task_form.php, task_detail.php, workload.php |
| 3 – Teslimler | `deliverables/` | pending.php, submit.php, review.php, history.php, download.php |
| 4 – Bütçe | `budget/` | overview.php, categories.php, expense_form.php, expense_review.php, receipt.php |
| 5 – Raporlar | `reports/` | archive.php, create.php, view.php |

## 8. Sık karşılaşılan sorunlar

**"Database connection failed: No such file or directory"**
MySQL çalışmıyor demektir. manager-osx'ten MySQL'i başlatın. Hâlâ olmuyorsa `config.php` içinde `$db_host = '127.0.0.1';` yapın.

**"Access denied for user 'root'"**
MySQL root şifresi boş değil. Şifreyi `config.php` içindeki `$db_pass` satırına yazın.

**Apache başlamıyor**
80 numaralı port başka bir program tarafından kullanılıyor olabilir. manager-osx → Manage Servers → Apache → Configure → port'u 8080 yapın ve siteyi `http://localhost:8080/tandem/` adresinden açın.

**Dosya yüklenmiyor**
- `chmod -R 777 /Applications/XAMPP/htdocs/tandem/uploads` komutunu çalıştırdığınızdan emin olun.
- Büyük dosyalar için `/Applications/XAMPP/xamppfiles/etc/php.ini` içinde `upload_max_filesize` ve `post_max_size` değerlerini en az `10M` yapıp Apache'yi yeniden başlatın. (Site teslim dosyalarında 10 MB, fişlerde 5 MB sınırı koyuyor.)

**Türkçe karakterler bozuk görünüyor**
SQL dosyalarını `--default-character-set=utf8mb4` olmadan çalıştırmışsınızdır. 4. adımdaki iki komutu bu seçenekle tekrar çalıştırın.

**`uploads/files/...` adresi "Forbidden" veriyor**
Bu normal. Yüklenen dosyalara doğrudan erişim `.htaccess` ile kapalı; dosyalar site içindeki "Download" / "Receipt" linkleriyle, sadece proje üyelerine açılıyor.

---

## Ek: Windows'ta çalıştırma

1. XAMPP for Windows kurun, **XAMPP Control Panel**'den Apache ve MySQL'i başlatın.
2. Proje klasörünü `C:\xampp\htdocs\tandem` olarak kopyalayın.
3. PowerShell `<` işaretini desteklemediği için SQL dosyalarını `cmd /c` ile çalıştırın:

```powershell
cd C:\xampp\htdocs\tandem
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < sql\login.sql"
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < sql\database.sql"
```

4. Tarayıcıda http://localhost/tandem/ adresini açın.
