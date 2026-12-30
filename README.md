# FlowDesk Kurumsal — Kanban Görev ve Proje Yönetim Panosu

![PHP 8+](https://img.shields.io/badge/PHP-8.0%2B-4F46E5?style=flat-square&logo=php&logoColor=white)
![PDO MySQL](https://img.shields.io/badge/Veritaban%C4%B1-PDO%20%2F%20MySQL-0284C7?style=flat-square&logo=mysql&logoColor=white)
![Güvenlik](https://img.shields.io/badge/G%C3%BCvenlik-Prepared%20Statements%20%7C%20XSS%20%7C%20CSRF-059669?style=flat-square)
![Yetkilendirme](https://img.shields.io/badge/RBAC-Admin%20%26%20Kullan%C4%B1c%C4%B1-D97706?style=flat-square)

**FlowDesk Kurumsal**, ekiplerin projelerini ve günlük iş yüklerini **Yapılacaklar**, **Yapılıyor** ve **Tamamlandı** sütunları arasında gerçek zamanlı olarak yönetmesini sağlayan, kurumsal güvenlik standartlarına uygun, rol tabanlı (**Admin / Kullanıcı**) bir **PHP & PDO Kanban Görev ve Proje Yönetim Platformu**dur.

> Bu proje Dicle Üniversitesi Ergani MYO 2026-2027 Güz Dönemi İnternet Programcılığı 2 dersi kapsamında gerçekleştirilmiştir.

**GitHub Pages Önizlemesi:** <https://furkanaydmr.github.io/kurumsal-kanban-yonetim/> 

## İçindekiler

- [Öne Çıkan Özellikler](#öne-çıkan-özellikler)
- [Teknik Mimari ve Güvenlik](#teknik-mimari-ve-güvenlik)
- [Uygulama Ekran Görüntüleri](#uygulama-ekran-görüntüleri)
- [Veritabanı Mimarisi](#veritabanı-mimarisi)
- [Kurulum Adımları](#kurulum-adımları)
- [Demo Hesapları](#demo-hesapları)
- [Klasör Yapısı](#klasör-yapısı)

---

## Öne Çıkan Özellikler

- **3 Sütunlu Kanban Panosu:** Görev kartlarını **Yapılacaklar**, **Yapılıyor** ve **Tamamlandı** sütunları arasında sürükle-bırak ya da kart üzerindeki hızlı geçiş oklarıyla anında taşıyın; sütun içi sıralamalar veritabanında kalıcı olarak saklanır.
- **Üst Yönetici Özeti ve Çoklu Filtreleme:** Toplam görev sayısı, tamamlanma yüzdesi, planlanan/aktif efor saatleri ve geciken iş uyarıları canlı hesaplanır. Proje, öncelik, sorumlu üye, *"Bana Atananlar"* ve kelime aramasıyla panoyu anlık daraltabilirsiniz.
- **Alt Görevler, Yorumlar ve Hareket Geçmişi:** Her görevin kendi kontrol listesi (`checklist`), ekip içi yorum alanı ve otomatik tutulan denetim izi (`gorev_hareketleri`) bulunur. Yapılan her durum değişikliği, yorum ve güncelleme tarih/saat ve kullanıcı bilgisiyle kayıt altına alınır.
- **Proje Portföyü ve Verimlilik Analitiği:** `projeler.php` ekranında her projenin 3 segmentli Kanban ilerleme çubuğu, takvimi, toplam eforu ve ekip üyelerinin iş yükü/tamamlama oranları özetlenir.
- **Üretken Arayüz ve Kısayollar:** Açık ve koyu tema desteği (`color-scheme` uyumlu), mobil çekmece menü, animasyonlu yerel `<dialog>` pencereleri ve klavye kısayolları (`/` ile arama, `N` ile yeni görev, `Esc` ile pencere/menü kapatma) sunar.

## Teknik Mimari ve Güvenlik

- **Veritabanı Katmanı (PDO & İlişkili Şema):** `config/db.php` üzerinden tekil (*singleton*) PDO bağlantısı `ATTR_ERRMODE => ERRMODE_EXCEPTION` ve `ATTR_EMULATE_PREPARES => false` ayarlarıyla kurulur. Şema `FOREIGN KEY` kısıtlamalarıyla birbirine bağlı 6 ilişkili tablodan (`kullanicilar`, `projeler`, `gorevler`, `gorev_hareketleri`, `gorev_yorumlari`, `alt_gorevler`) oluşur; yerel hızlı testler için SQLite sürücüsü de desteklenir.
- **Oturum ve Rol Tabanlı Yetkilendirme (RBAC):** `includes/auth.php` katmanı `HttpOnly`, `SameSite=Lax` ve `use_strict_mode` yapılandırmalı `SESSION` yönetimi, girişte `session_regenerate_id(true)` ve hatalı denemelerde geçici oturum kilidi uygular. Şifreler `password_hash()` (Bcrypt) ile saklanır ve `password_verify()` ile doğrulanır. Sistem **Yönetici (`admin`)** ve **Ekip Üyesi (`kullanici`)** rollerini sunucu tarafında ayırır.
- **Tam CRUD İşlemleri:** Görev, proje, alt görev, yorum ve kullanıcı modüllerinin tamamında ekleme, çoklu filtreleme/arama, güncelleme ve onaylı silme işlemleri sorunsuz çalışır.
- **Güvenlik ve Veri Doğrulama:** Tüm SQL sorguları parametrik **Prepared Statements** ile çalıştırılır; HTML çıktıları `e()` (`htmlspecialchars`) yardımcısıyla, istemci tarafı dinamik DOM içerikleri `textContent` ile basılarak XSS riski önlenir. Tüm `POST` formları ve AJAX uç noktaları `hash_equals()` tabanlı **CSRF token** kontrolü ve çift katmanlı (sunucu + HTML5/`:user-invalid`) girdi doğrulamasıyla korunur.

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

## Veritabanı Mimarisi

Sistem, 3. Normal Form (3NF) ilkelerine uygun olarak **6 ilişkili tablodan** oluşur. Diyagramda her varlık için yalnızca anahtar alanlar (`PK`: Birincil Anahtar, `FK`: Yabancı Anahtar, `UK`: Tekil Anahtar) ve temel nitelikler gösterilmiştir; ilişki çizgilerinde `||--o{` **zorunlu bire-çok (1:N)**, `|o--o{` ise **isteğe bağlı bire-çok (0..1:N)** kardinalitesini ifade eder.

```mermaid
erDiagram
    kullanicilar ||--o{ projeler : "oluşturur"
    projeler ||--o{ gorevler : "içerir"
    kullanicilar ||--o{ gorevler : "oluşturur"
    kullanicilar |o--o{ gorevler : "atanır"
    gorevler ||--o{ alt_gorevler : "alt adımlara ayrılır"
    gorevler ||--o{ gorev_yorumlari : "yorum alır"
    kullanicilar ||--o{ gorev_yorumlari : "yazar"
    gorevler ||--o{ gorev_hareketleri : "hareket kaydeder"
    kullanicilar |o--o{ gorev_hareketleri : "gerçekleştirir"

    kullanicilar {
        INT id PK
        VARCHAR eposta UK
        VARCHAR ad_soyad
        ENUM rol
    }
    projeler {
        INT id PK
        VARCHAR kod UK
        INT olusturan_id FK
        VARCHAR baslik
        ENUM durum
    }
    gorevler {
        INT id PK
        INT proje_id FK
        INT olusturan_id FK
        INT atanan_id FK
        VARCHAR baslik
        ENUM durum
    }
    alt_gorevler {
        INT id PK
        INT gorev_id FK
        VARCHAR baslik
        TINYINT tamamlandi
    }
    gorev_yorumlari {
        INT id PK
        INT gorev_id FK
        INT kullanici_id FK
        TEXT yorum
    }
    gorev_hareketleri {
        INT id PK
        INT gorev_id FK
        INT kullanici_id FK
        VARCHAR islem_tipi
    }
```

### Tablo ve İlişki Özeti

| Tablo (Varlık) | Anahtarlar (`PK` / `UK`) | Yabancı Anahtarlar (`FK`) ve Silme Kuralı | Görev / Kapsam |
| :--- | :--- | :--- | :--- |
| `kullanicilar` | `id` (PK), `eposta` (UK) | — | Kullanıcı hesapları, Bcrypt parola özeti (`sifre_hash`), rol (`admin` / `kullanici`), departman ve aktiflik durumu. |
| `projeler` | `id` (PK), `kod` (UK) | `olusturan_id` → `kullanicilar.id` (`RESTRICT`) | Kurumsal proje kayıtları, durum (`aktif` / `beklemede` / `tamamlandi`) ve başlangıç-bitiş takvimi. |
| `gorevler` | `id` (PK) | `proje_id` → `projeler.id` (`CASCADE`), `olusturan_id` → `kullanicilar.id` (`RESTRICT`), `atanan_id` → `kullanicilar.id` (`SET NULL`) | Kanban kartları (`todo` / `in_progress` / `done`), öncelik, tahmini efor saati, son tarih ve sütun sıra numarası. |
| `alt_gorevler` | `id` (PK) | `gorev_id` → `gorevler.id` (`CASCADE`) | Görevlere bağlı alt kontrol listesi (`checklist`) maddeleri ve tamamlanma bayrağı. |
| `gorev_yorumlari` | `id` (PK) | `gorev_id` → `gorevler.id` (`CASCADE`), `kullanici_id` → `kullanicilar.id` (`CASCADE`) | Görev bazlı ekip içi değerlendirme ve ilerleme notları. |
| `gorev_hareketleri` | `id` (PK) | `gorev_id` → `gorevler.id` (`CASCADE`), `kullanici_id` → `kullanicilar.id` (`SET NULL`) | Görev oluşturma, sütun geçişi (`eski_durum` → `yeni_durum`) ve güncelleme denetim izi. |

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

## Demo Hesapları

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
│   ├── favicon.svg              # Kurumsal uygulama ikonu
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
