# Forma Fitness — Üyelik ve Giriş Takip Sistemi

Fitness salonları için PHP ve PDO ile geliştirilmiş web tabanlı yönetim uygulaması. Üye kayıtları, paket süreleri, kalan gün hesabı, antrenman programı atamaları ve salon giriş/çıkışları tek panelden yönetilir.

> Bu proje Dicle Üniversitesi Ergani MYO 2026-2027 Güz Dönemi İnternet Programcılığı 2 dersi kapsamında gerçekleştirilmiştir.

## İçindekiler
0. Site : http://localhost/Forma-Fitness/login.php
1. [Özellikler](#özellikler)
2. [Teknolojiler ve güvenlik](#teknolojiler-ve-güvenlik)
3. [Kurulum](#kurulum)
4. [Kullanım](#kullanım)
5. [Veritabanı yapısı](#veritabanı-yapısı)
6. [Ekran görüntüleri](#ekran-görüntüleri)
7. [GitHub'a yükleme](#githuba-yükleme)

## Özellikler

- **Yönetici ve üye rolleri:** Oturum açma, güvenli çıkış, yönetici/üye yetkilendirmesi.
- **Üye CRUD:** Üye ekleme, arama ve aktiflik filtresi, düzenleme, silme.
- **Paket CRUD:** Paket adı, ücret, geçerlilik süresi ve aktiflik yönetimi.
- **Üyelik CRUD:** Üye ve paket eşleştirme, başlangıç/bitiş tarihi, durum ve kalan gün görünümü.
- **Program CRUD ve atama:** Program oluşturma, düzenleme, silme; üyeye aktif program atama.
- **Giriş/çıkış takibi:** Üyeler giriş ve çıkış saatlerini kaydeder, ziyaret geçmişini ve toplam salonda kalma süresini görür.
- **Duyarlı arayüz:** Masaüstü ve mobil ekranlara uyum sağlayan yönetim paneli.

## Teknolojiler ve güvenlik

- PHP 8.1+ (PDO, PDO MySQL, mbstring), MySQL 8.0+ veya MariaDB 10.4+
- PDO prepared statements; HTML çıktılarında `htmlspecialchars()`
- `password_hash()` / `password_verify()` ile şifre saklama ve doğrulama
- Oturum kimliğini girişte yenileme, `HttpOnly` ve `SameSite` oturum çerezi
- Formlarda CSRF token kontrolü, rol bazlı sayfa kontrolü ve sunucu tarafı doğrulama
- Üyelikte bitiş tarihi, seçilen paketin süresine göre hem arayüzde hem sunucuda hesaplanır.

## Kurulum

1. PHP 8.1+, MySQL/MariaDB ve Apache/Nginx (XAMPP veya Laragon kullanılabilir) kurun. PHP'de `pdo_mysql` ve `mbstring` etkin olmalıdır.
2. Bu klasörü web sunucunuzun kök dizinine kopyalayın (ör. XAMPP için `htdocs/forma-fitness`).
3. `database/schema.sql` dosyasını phpMyAdmin üzerinden içe aktarın. Dosya `forma_fitness` veritabanını ve gerekli tabloları oluşturur, ayrıca başlangıç paketlerini ekler.
4. Veritabanı bağlantısını ortam değişkenleriyle ayarlayın:

   | Değişken | Varsayılan | Açıklama |
   |---|---|---|
   | `DB_HOST` | `127.0.0.1` | MySQL sunucusu |
   | `DB_NAME` | `forma_fitness` | Veritabanı adı |
   | `DB_USER` | `root` | Veritabanı kullanıcı adı |
   | `DB_PASS` | boş | Veritabanı parolası |

   Yerel XAMPP kurulumunda varsayılan değerler çoğunlukla doğrudan çalışır. Canlı sunucuda bu değerleri sunucu ortamında tanımlayın; parolayı PHP kaynak koduna yazmayın.

5. Tarayıcıda `http://localhost/forma-fitness/setup.php` adresini açıp ilk yönetici hesabını oluşturun. Şifre en az 10 karakter olmalıdır.
6. Yönetici oluşturulduktan sonra **`setup.php` dosyasını web sunucusundan kaldırın**. Ardından `http://localhost/forma-fitness/` adresinden giriş yapın.
7. Yönetici panelinden üyeleri ve programları ekleyin; önce **Paketler**, sonra **Üyelikler** bölümünde paket üyeliği tanımlayın.

## Kullanım

### Yönetici

- **Üyeler:** Yeni hesap oluşturun, e-posta/telefon/isim üzerinden filtreleyin, hesabı pasifleştirin veya kaydı düzenleyip silin.
- **Paketler:** Süreyi gün olarak belirleyin. Kullanımda olan paket silinemez; isterseniz pasife alabilirsiniz.
- **Üyelikler:** Üye ve paket seçip tarih aralığı belirleyin. Paket süresine göre bitiş tarihi otomatik doldurulur. Üyelik listesinde kalan gün ve durum görüntülenir.
- **Antrenman Programları:** Programı oluşturun ve bir üyeye atayın. Yeni atama, üyenin önceki aktif programını pasife alır.

### Üye

- Giriş yaptıktan sonra paket durumunu, bitiş tarihini, kalan günü ve kendisine atanmış aktif programı görür.
- Geçerli üyeliği varsa **Giriş Takibi** bölümünden salona giriş yapar; çıkışta **Çıkış yap** düğmesini kullanır.
- Ziyaret geçmişinde giriş/çıkış saati ve salonda geçirilen süre listelenir.

## Veritabanı yapısı

`database/schema.sql` dışa aktarılmış kurulum şemasıdır. Tablolar arasındaki ilişkiler:

- `users` → `memberships` ve `attendance` (bir kullanıcı için birden çok üyelik/ziyaret)
- `membership_plans` → `memberships` (paket kullanılıyorsa silme kısıtlanır)
- `users` ve `workout_programs` → `workout_assignments` (üyeye program atama geçmişi)
- Program veya üye silindiğinde ilgili atama kayıtları yabancı anahtarlarla temizlenir.

## Ekran görüntüleri

Proje arayüzü yerel sunucuda açıldıktan sonra aşağıdaki ekranların görüntülerini alın ve `docs/screenshots/` klasörüne ekleyin:

| Ekran | Dosya adı |
|---|---|
| Giriş sayfası | `login.png` |
| Yönetici genel bakış | `admin-dashboard.png` |
| Üye/paket yönetimi | `memberships.png` |
| Üye paneli ve program | `member-dashboard.png` |
| Giriş takibi | `attendance.png` |

Görüntüleri ekledikten sonra bu bölüme Markdown görsel bağlantıları ekleyin. Örnek: `![Yönetici paneli](docs/screenshots/admin-dashboard.png)`.

## GitHub'a yükleme

GitHub'da yeni bir repository oluşturun ve proje klasöründeki terminalde:

```bash
git init
git add .
git commit -m "Forma Fitness üyelik takip projesi"
git branch -M main
git remote add origin https://github.com/KULLANICI_ADI/REPO_ADI.git
git push -u origin main
```

`KULLANICI_ADI` ve `REPO_ADI` alanlarını kendi GitHub bilgilerinizle değiştirin. Gerçek veritabanı parolalarını veya `.env` dosyalarını repoya eklemeyin.
