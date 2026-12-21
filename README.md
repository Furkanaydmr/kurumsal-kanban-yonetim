# FlowDesk Kurumsal — Kanban Görev ve Proje Yönetim Panosu

![PHP 8+](https://img.shields.io/badge/PHP-8.0%2B-4F46E5?style=flat-square&logo=php&logoColor=white)
![PDO MySQL](https://img.shields.io/badge/Veritaban%C4%B1-PDO%20%2F%20MySQL-0284C7?style=flat-square&logo=mysql&logoColor=white)
![Güvenlik](https://img.shields.io/badge/G%C3%BCvenlik-Prepared%20Statements%20%7C%20XSS%20%7C%20CSRF-059669?style=flat-square)
![Yetkilendirme](https://img.shields.io/badge/RBAC-Admin%20%26%20Kullan%C4%B1c%C4%B1-D97706?style=flat-square)

**FlowDesk Kurumsal**, ekiplerin projelerini ve günlük iş yüklerini **Yapılacaklar**, **Yapılıyor** ve **Tamamlandı** sütunları arasında gerçek zamanlı olarak yönetmesini sağlayan, kurumsal güvenlik standartlarına uygun, rol tabanlı (**Admin / Kullanıcı**) bir **PHP & PDO Kanban Görev ve Proje Yönetim Platformu**dur.

---

## Proje Kriterleri Karşılama Tablosu

| Akademik Kriter | Uygulanan Teknik Çözüm | İlgili Dosyalar |
| :--- | :--- | :--- |
| **1. Veritabanı Tasarımı (PDO)** | `FOREIGN KEY` kısıtlamalarıyla birbirine bağlı **6 ilişkili tablo** (`kullanicilar`, `projeler`, `gorevler`, `gorev_hareketleri`, `gorev_yorumlari`, `alt_gorevler`) ve `ATTR_EMULATE_PREPARES => false` yapılandırmalı tekil **PDO** bağlantısı. | `config/db.php`<br>`database/kurumsal_kanban.sql` |
| **2. Oturum ve Yetkilendirme** | `$_SESSION` tabanlı güvenli giriş/çıkış (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), `password_hash()` / `password_verify()` (Bcrypt) şifreleme ve **Yönetici (Admin)** ile **Ekip Üyesi (Kullanıcı)** rol ayrımı. | `includes/auth.php`<br>`giris.php`, `kayit.php`, `cikis.php`<br>`kullanicilar.php` |
| **3. Tam CRUD İşlemleri** | Görev, Proje, Alt Görev, Yorum ve Kullanıcı modüllerinde eksiksiz **Ekleme (Create)**, **Çoklu Filtreleme/Arama (Read)**, **Sürükle-Bırak ve Form ile Güncelleme (Update)** ve **Onaylı Silme (Delete)** işlevleri. | `index.php`, `api/kanban_action.php`<br>`projeler.php`, `hareketler.php`<br>`kullanicilar.php`, `profil.php` |
| **4. Güvenlik ve Veri Doğrulama** | SQL Injection'a karşı **%100 PDO Prepared Statements**, XSS'e karşı tüm çıktılarda `htmlspecialchars()` (`e()` yardımcısı), tüm POST/AJAX isteklerinde kriptografik **CSRF Token** (`hash_equals`) ve çift katmanlı girdi doğrulaması. | `includes/functions.php`<br>Tüm `.php` ve `assets/js/app.js` dosyaları |
| **5. GitHub Teslimi ve Dokümantasyon** | Kaynak kodlar, dışa aktarılmış hazır verili `.sql` veritabanı dosyası (`database/kurumsal_kanban.sql`), kurulum rehberi, ER diyagramı ve canlı uygulama ekran görüntüleri. | `README.md`<br>`database/kurumsal_kanban.sql`<br>`docs/screenshots/` |

---

## Uygulama Ekran Görüntüleri

### 1. Kurumsal Giriş Ekranı ve Hızlı Rol Seçimi (`giris.php`)
![Kurumsal Giriş Ekranı](docs/screenshots/01-giris-ekrani.png)

### 2. Kanban Görev Panosu — Açık Tema (`index.php`)
*Üst yönetici KPI özet kartları, çoklu arama/filtre çubuğu ve **Yapılacaklar / Yapılıyor / Tamamlandı** sütunları arasında sürükle-bırak görev takibi:*
![Kanban Görev Panosu Açık Tema](docs/screenshots/02-kanban-panosu-acik.png)

### 3. Kanban Görev Panosu — Koyu Tema (`index.php`)
![Kanban Görev Panosu Koyu Tema](docs/screenshots/03-kanban-panosu-koyu.png)

### 4. Görev Detayları, Alt Görev Kontrol Listesi ve Sütun Hareket Geçmişi (`gorev_hareketleri`)
![Görev Detay ve Hareket Geçmişi](docs/screenshots/04-gorev-detay-hareketler.png)

### 5. Kurumsal Projeler Portföyü ve Verimlilik Analitiği (`projeler.php`)
![Projeler ve Verimlilik Analitiği](docs/screenshots/05-projeler-ve-analitik.png)

### 6. Yönetici (Admin) Ekip ve Rol Yetkilendirme Paneli (`kullanicilar.php`)
![Admin Kullanıcı ve Rol Yönetimi](docs/screenshots/06-admin-kullanici-yonetimi.png)

---

## Veritabanı Mimarisi (6 İlişkili Tablo)

```mermaid
erDiagram
    kullanicilar ||--o{ projeler : "olusturan_id"
    kullanicilar ||--o{ gorevler : "atanan_id / olusturan_id"
    projeler ||--o{ gorevler : "proje_id (CASCADE)"
    gorevler ||--o{ gorev_hareketleri : "gorev_id (CASCADE)"
    kullanicilar ||--o{ gorev_hareketleri : "kullanici_id"
    gorevler ||--o{ gorev_yorumlari : "gorev_id (CASCADE)"
    kullanicilar ||--o{ gorev_yorumlari : "kullanici_id"
    gorevler ||--o{ alt_gorevler : "gorev_id (CASCADE)"

    kullanicilar {
        int id PK
        varchar ad_soyad
        varchar eposta UK
        varchar sifre_hash
        enum rol "admin | kullanici"
        varchar departman
        varchar unvan
        tinyint aktif
    }
    projeler {
        int id PK
        varchar kod UK
        varchar baslik
        enum durum "aktif | beklemede | tamamlandi"
        date baslangic_tarihi
        date bitis_tarihi
        int olusturan_id FK
    }
    gorevler {
        int id PK
        int proje_id FK
        int atanan_id FK
        int olusturan_id FK
        varchar baslik
        enum durum "todo | in_progress | done"
        enum oncelik "dusuk | orta | yuksek | kritik"
        decimal tahmini_saat
        date son_tarih
    }
    gorev_hareketleri {
        int id PK
        int gorev_id FK
        int kullanici_id FK
        varchar islem_tipi
        varchar eski_durum
        varchar yeni_durum
        varchar aciklama
        datetime olusturulma_tarihi
    }
    gorev_yorumlari {
        int id PK
        int gorev_id FK
        int kullanici_id FK
        text yorum
    }
    alt_gorevler {
        int id PK
        int gorev_id FK
        varchar baslik
        tinyint tamamlandi
    }
```

---

## Kurulum Adımları

### Yöntem 1: XAMPP / WAMP / Laragon (MySQL & Apache) ile Kurulum

1. **Projeyi Kopyalayın:**
   Proje klasörünü web sunucunuzun kök dizinine (örn. `C:\xampp\htdocs\kurumsal-kanban`) yerleştirin.
2. **Veritabanını İçe Aktarın (`.sql`):**
   - XAMPP/WAMP kontrol panelinden **Apache** ve **MySQL** servislerini başlatın.
   - Tarayıcınızdan `http://localhost/phpmyadmin` adresine gidin.
   - Üst menüden **İçe Aktar (Import)** sekmesine tıklayın ve projedeki [`database/kurumsal_kanban.sql`](database/kurumsal_kanban.sql) dosyasını seçip çalıştırın. *(Dosya `kurumsal_kanban` veritabanını, ilişkili 6 tabloyu ve örnek kurumsal verileri otomatik oluşturur.)*
3. **Veritabanı Bağlantısını Kontrol Edin:**
   [`config/db.php`](config/db.php) dosyası varsayılan olarak `host=127.0.0.1`, `dbname=kurumsal_kanban`, `user=root`, `pass=""` ayarlarıyla çalışır. Farklı bir MySQL şifresi kullanıyorsanız bu dosyadan güncelleyebilirsiniz.
4. **Uygulamayı Başlatın:**
   Tarayıcınızdan `http://localhost/kurumsal-kanban/giris.php` adresini açın.

### Yöntem 2: PHP Yerleşik Sunucu (SQLite PDO Test Modu) ile Hızlı Ön İzleme

MySQL kurulu olmayan bir bilgisayarda hızlıca test etmek için:

```bash
php database/init_sqlite.php
php -d kanban.db_driver=sqlite -S 127.0.0.1:8088
```

Ardından tarayıcınızdan `http://127.0.0.1:8088/giris.php` adresini ziyaret edin.

---

## Hazır Test Hesapları (Rol Ayrımı Testi)

Giriş ekranındaki **"Tek Tıkla Doldur"** kartlarını kullanarak veya aşağıdaki bilgilerle farklı yetki rollerini hemen test edebilirsiniz:

| Rol | E-posta Adresi | Şifre | Yetki Kapsamı |
| :--- | :--- | :--- | :--- |
| **Yönetici (Admin)** | `admin@flowdesk.com.tr` | `Admin123!` | Tüm projeleri ve görevleri oluşturma/düzenleme/silme, `kullanicilar.php` üzerinden kullanıcı ekleme, rol değiştirme ve sistem yönetimi. |
| **Kullanıcı (Ekip Üyesi)** | `elif.kaya@flowdesk.com.tr` | `Kullanici123!` | Görev oluşturma, kendisine atanan veya oluşturduğu görevleri sütunlar arasında taşıma/güncelleme, alt görev ve yorum ekleme. *(Admin paneline ve başkalarının görevlerini silmeye erişimi sunucu tarafında engellenir.)* |
| **Kullanıcı (Ekip Üyesi)** | `burak.demir@flowdesk.com.tr` | `Kullanici123!` | Bilgi Güvenliği departmanı standart ekip üyesi yetkileri. |

---

## Klasör Yapısı

```text
kurumsal-kanban/
├── api/
│   └── kanban_action.php        # Sürükle-bırak, görev detay, alt görev ve yorum JSON API (PDO + CSRF)
├── assets/
│   ├── css/app.css              # Açık/koyu tema destekli kurumsal tasarım sistemi
│   └── js/app.js                # Pointer sürükle-bırak motoru, <dialog> yönetimi ve form doğrulama
├── config/
│   └── db.php                   # PDO veritabanı bağlantı katmanı
├── database/
│   ├── kurumsal_kanban.sql      # MySQL / MariaDB tam veritabanı dışa aktarım (.sql) dosyası
│   └── init_sqlite.php          # Hızlı yerel test için SQLite PDO kurulum betiği
├── docs/
│   └── screenshots/             # Uygulama ekran görüntüleri
├── includes/
│   ├── auth.php                 # SESSION yönetimi, password_verify() ve Admin/Kullanıcı RBAC kontrolleri
│   ├── functions.php            # htmlspecialchars(), CSRF token, doğrulama ve hareket kaydı yardımcıları
│   ├── header.php               # Kurumsal sol menü ve üst çubuk şablonu
│   └── footer.php               # Ortak bildirim ve erişilebilirlik alt şablonu
├── giris.php                    # Kurumsal kullanıcı giriş sayfası
├── kayit.php                    # Yeni ekip üyesi kayıt sayfası (password_hash)
├── cikis.php                    # Güvenli oturum sonlandırma
├── index.php                    # 3 Sütunlu (Yapılacaklar / Yapılıyor / Tamamlandı) Kanban Panosu & Görev CRUD
├── projeler.php                 # Kurumsal Proje Portföyü CRUD & Ekip Verimlilik Analitiği
├── hareketler.php               # İlişkili Görev Hareketleri & Sütun Geçiş Denetim İzi
├── kullanicilar.php             # [Sadece Admin] Kullanıcı ve Rol Yönetimi CRUD
└── profil.php                   # Kişisel profil ve şifre güncelleme sayfası
```
