-- ============================================================================
-- FlowDesk Kurumsal - Kanban Görev ve Proje Yönetim Panosu
-- Veritabanı Dışa Aktarım Dosyası (MySQL / MariaDB - PDO Uyumlu)
-- Karakter Seti: utf8mb4 / utf8mb4_turkish_ci
-- ============================================================================
-- Test Hesapları (Şifreler PHP password_hash() BCRYPT ile üretilmiştir):
--   1) Yönetici (Admin)   : admin@flowdesk.com.tr       | Şifre: Admin123!
--   2) Ekip Üyesi (User)  : elif.kaya@flowdesk.com.tr   | Şifre: Kullanici123!
--   3) Ekip Üyesi (User)  : burak.demir@flowdesk.com.tr | Şifre: Kullanici123!
--   4) Ekip Üyesi (User)  : selin.araz@flowdesk.com.tr  | Şifre: Kullanici123!
--   5) Ekip Üyesi (User)  : kaan.ozturk@flowdesk.com.tr | Şifre: Kullanici123!
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `kurumsal_kanban`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE `kurumsal_kanban`;

DROP TABLE IF EXISTS `alt_gorevler`;
DROP TABLE IF EXISTS `gorev_yorumlari`;
DROP TABLE IF EXISTS `gorev_hareketleri`;
DROP TABLE IF EXISTS `gorevler`;
DROP TABLE IF EXISTS `projeler`;
DROP TABLE IF EXISTS `kullanicilar`;

-- ----------------------------------------------------------------------------
-- 1. Tablo: kullanicilar (Oturum, Rol ve Departman Yönetimi)
-- ----------------------------------------------------------------------------
CREATE TABLE `kullanicilar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_soyad` VARCHAR(100) NOT NULL,
  `eposta` VARCHAR(150) NOT NULL,
  `sifre_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'kullanici') NOT NULL DEFAULT 'kullanici',
  `departman` VARCHAR(80) NOT NULL DEFAULT 'Yazılım Geliştirme',
  `unvan` VARCHAR(100) NOT NULL DEFAULT 'Uzman',
  `avatar_renk` VARCHAR(20) NOT NULL DEFAULT '#4f46e5',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `son_giris` DATETIME DEFAULT NULL,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kullanicilar_eposta` (`eposta`),
  KEY `idx_kullanicilar_rol` (`rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 2. Tablo: projeler (Kurumsal Proje Portföyü)
-- ----------------------------------------------------------------------------
CREATE TABLE `projeler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod` VARCHAR(20) NOT NULL,
  `baslik` VARCHAR(150) NOT NULL,
  `aciklama` TEXT DEFAULT NULL,
  `renk` VARCHAR(20) NOT NULL DEFAULT '#4f46e5',
  `durum` ENUM('aktif', 'beklemede', 'tamamlandi') NOT NULL DEFAULT 'aktif',
  `baslangic_tarihi` DATE DEFAULT NULL,
  `bitis_tarihi` DATE DEFAULT NULL,
  `olusturan_id` INT UNSIGNED NOT NULL,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projeler_kod` (`kod`),
  KEY `idx_projeler_durum` (`durum`),
  KEY `fk_projeler_olusturan` (`olusturan_id`),
  CONSTRAINT `fk_projeler_olusturan`
    FOREIGN KEY (`olusturan_id`) REFERENCES `kullanicilar` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 3. Tablo: gorevler (Ana İçerik - Kanban Kartları: Yapılacaklar / Yapılıyor / Tamamlandı)
-- ----------------------------------------------------------------------------
CREATE TABLE `gorevler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proje_id` INT UNSIGNED NOT NULL,
  `atanan_id` INT UNSIGNED DEFAULT NULL,
  `olusturan_id` INT UNSIGNED NOT NULL,
  `baslik` VARCHAR(180) NOT NULL,
  `aciklama` TEXT DEFAULT NULL,
  `durum` ENUM('todo', 'in_progress', 'done') NOT NULL DEFAULT 'todo',
  `oncelik` ENUM('dusuk', 'orta', 'yuksek', 'kritik') NOT NULL DEFAULT 'orta',
  `etiket` VARCHAR(50) DEFAULT 'Genel',
  `tahmini_saat` DECIMAL(5,1) NOT NULL DEFAULT 2.0,
  `son_tarih` DATE DEFAULT NULL,
  `sira_no` INT NOT NULL DEFAULT 0,
  `tamamlanma_tarihi` DATETIME DEFAULT NULL,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncellenme_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gorevler_durum_sira` (`durum`, `sira_no`),
  KEY `idx_gorevler_proje` (`proje_id`),
  KEY `idx_gorevler_atanan` (`atanan_id`),
  KEY `idx_gorevler_oncelik` (`oncelik`),
  CONSTRAINT `fk_gorevler_proje`
    FOREIGN KEY (`proje_id`) REFERENCES `projeler` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_gorevler_atanan`
    FOREIGN KEY (`atanan_id`) REFERENCES `kullanicilar` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_gorevler_olusturan`
    FOREIGN KEY (`olusturan_id`) REFERENCES `kullanicilar` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 4. Tablo: gorev_hareketleri (Detay / Hareketler ve Sütun Geçiş Denetim İzi)
-- ----------------------------------------------------------------------------
CREATE TABLE `gorev_hareketleri` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gorev_id` INT UNSIGNED NOT NULL,
  `kullanici_id` INT UNSIGNED DEFAULT NULL,
  `islem_tipi` VARCHAR(40) NOT NULL,
  `eski_durum` VARCHAR(30) DEFAULT NULL,
  `yeni_durum` VARCHAR(30) DEFAULT NULL,
  `aciklama` VARCHAR(500) NOT NULL,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hareketler_gorev` (`gorev_id`),
  KEY `idx_hareketler_kullanici` (`kullanici_id`),
  KEY `idx_hareketler_tarih` (`olusturulma_tarihi`),
  CONSTRAINT `fk_hareketler_gorev`
    FOREIGN KEY (`gorev_id`) REFERENCES `gorevler` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_hareketler_kullanici`
    FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 5. Tablo: gorev_yorumlari (Görev İçi Ekip İletişimi)
-- ----------------------------------------------------------------------------
CREATE TABLE `gorev_yorumlari` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gorev_id` INT UNSIGNED NOT NULL,
  `kullanici_id` INT UNSIGNED NOT NULL,
  `yorum` TEXT NOT NULL,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_yorumlar_gorev` (`gorev_id`),
  CONSTRAINT `fk_yorumlar_gorev`
    FOREIGN KEY (`gorev_id`) REFERENCES `gorevler` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_yorumlar_kullanici`
    FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ----------------------------------------------------------------------------
-- 6. Tablo: alt_gorevler (Görev İçi Alt Kontrol Listesi / Checklist)
-- ----------------------------------------------------------------------------
CREATE TABLE `alt_gorevler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gorev_id` INT UNSIGNED NOT NULL,
  `baslik` VARCHAR(200) NOT NULL,
  `tamamlandi` TINYINT(1) NOT NULL DEFAULT 0,
  `olusturulma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_alt_gorevler_gorev` (`gorev_id`),
  CONSTRAINT `fk_alt_gorevler_gorev`
    FOREIGN KEY (`gorev_id`) REFERENCES `gorevler` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ============================================================================
-- ÖRNEK KURUMSAL VERİLER (SEED DATA)
-- ============================================================================

INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `eposta`, `sifre_hash`, `rol`, `departman`, `unvan`, `avatar_renk`, `aktif`, `son_giris`, `olusturulma_tarihi`) VALUES
(1, 'Ahmet Yılmaz', 'admin@flowdesk.com.tr', '$2y$10$7h0UlFwDh.MI8JuZJUQl9OuwWUrFdoNAf.xdB1r75.JpfcMSrE5Pu', 'admin', 'Ürün Yönetimi', 'Dijital Dönüşüm Direktörü', '#4f46e5', 1, '2026-12-21 09:15:00', '2026-11-01 09:00:00'),
(2, 'Elif Kaya', 'elif.kaya@flowdesk.com.tr', '$2y$10$Ho4tH7CZKOQOMCuanRzRm.um5IXCN8XMN7/wHHiQWjW6i.DgQB6GK', 'kullanici', 'Yazılım Geliştirme', 'Kıdemli Backend Mühendisi', '#0284c7', 1, '2026-12-21 09:40:00', '2026-11-03 10:15:00'),
(3, 'Burak Demir', 'burak.demir@flowdesk.com.tr', '$2y$10$Ho4tH7CZKOQOMCuanRzRm.um5IXCN8XMN7/wHHiQWjW6i.DgQB6GK', 'kullanici', 'Bilgi Güvenliği', 'Siber Güvenlik Uzmanı', '#059669', 1, '2026-12-20 17:30:00', '2026-11-05 11:20:00'),
(4, 'Selin Araz', 'selin.araz@flowdesk.com.tr', '$2y$10$Ho4tH7CZKOQOMCuanRzRm.um5IXCN8XMN7/wHHiQWjW6i.DgQB6GK', 'kullanici', 'Tasarım & UX', 'Ürün Tasarım Lideri', '#db2777', 1, '2026-12-20 16:05:00', '2026-11-08 14:00:00'),
(5, 'Kaan Öztürk', 'kaan.ozturk@flowdesk.com.tr', '$2y$10$Ho4tH7CZKOQOMCuanRzRm.um5IXCN8XMN7/wHHiQWjW6i.DgQB6GK', 'kullanici', 'Veri & Analitik', 'İş Zekası Analisti', '#d97706', 1, '2026-12-19 18:10:00', '2026-11-10 09:30:00');

INSERT INTO `projeler` (`id`, `kod`, `baslik`, `aciklama`, `renk`, `durum`, `baslangic_tarihi`, `bitis_tarihi`, `olusturan_id`, `olusturulma_tarihi`) VALUES
(1, 'PRJ-ERP', 'Kurumsal ERP & Finans Entegrasyonu', 'Muhasebe, satın alma ve tedarik zinciri modüllerinin merkezi REST API üzerinden birleştirilmesi projesi.', '#4f46e5', 'aktif', '2026-11-15', '2027-01-30', 1, '2026-11-15 09:30:00'),
(2, 'PRJ-SEC', 'ISO 27001 Bilgi Güvenliği Sıkılaştırma', 'Kurumsal kimlik doğrulama, oturum güvenliği, loglama ve sızma testi bulgularının kapatılması.', '#059669', 'aktif', '2026-12-01', '2027-01-15', 1, '2026-12-01 10:00:00'),
(3, 'PRJ-MOB', 'Müşteri Self-Servis Portalı v3.0', 'Kurumsal müşteriler için yeni nesil hızlı talep ve fatura izleme arayüzü tasarımı.', '#0284c7', 'aktif', '2026-12-05', '2027-02-20', 1, '2026-12-05 11:15:00'),
(4, 'PRJ-BI', 'Yönetim Kurulu Verimlilik Raporlaması', 'Departman bazlı KPI ve çeyreklik SLA performans panolarının otomatikleştirilmesi.', '#d97706', 'beklemede', '2026-12-10', '2027-03-01', 1, '2026-12-10 14:45:00');

INSERT INTO `gorevler` (`id`, `proje_id`, `atanan_id`, `olusturan_id`, `baslik`, `aciklama`, `durum`, `oncelik`, `etiket`, `tahmini_saat`, `son_tarih`, `sira_no`, `tamamlanma_tarihi`, `olusturulma_tarihi`, `guncellenme_tarihi`) VALUES
-- YAPILACAKLAR (todo)
(1, 1, 2, 1, 'Tedarikçi Fatura Mutabakat Servisi Tasarımı', 'SAP ve iç finans veritabanı arasındaki fatura kalemlerini doğrulayan PDO tabanlı toplu aktarım servisinin yazılması.', 'todo', 'yuksek', 'Backend', 14.0, '2026-12-26', 1, NULL, '2026-12-16 10:00:00', '2026-12-16 10:00:00'),
(2, 2, 3, 1, 'OWASP Top 10 XSS ve CSRF Sızma Testi', 'Tüm müşteri ve yönetim formlarında htmlspecialchars() çıktılarının ve CSRF token doğrulamalarının denetlenmesi.', 'todo', 'kritik', 'Güvenlik', 10.0, '2026-12-23', 2, NULL, '2026-12-17 11:30:00', '2026-12-17 11:30:00'),
(3, 3, 4, 1, 'Kurumsal Tasarım Sistemi Bileşen Kütüphanesi', 'Erişilebilir modal pencereler, form doğrulama mesajları ve karanlık tema renk tokenlarının dokümante edilmesi.', 'todo', 'orta', 'UI / UX', 8.5, '2026-12-29', 3, NULL, '2026-12-18 09:20:00', '2026-12-18 09:20:00'),
(4, 4, 5, 1, 'Q4 Departman SLA Performans Veri Modeli', 'Çeyrek sonu görev tamamlama hızı ve gecikme oranlarını hesaplayan analitik SQL sorgularının hazırlanması.', 'todo', 'dusuk', 'Analitik', 6.0, '2027-01-05', 4, NULL, '2026-12-19 14:10:00', '2026-12-19 14:10:00'),

-- YAPILIYOR (in_progress)
(5, 1, 2, 1, 'Gerçek Zamanlı Stok Senkronizasyon Kuyruğu', 'Depo hareketlerinin ERP sistemine gecikmesiz yansıması için işlem kuyruğu ve hata tekrar (retry) mekanizması.', 'in_progress', 'kritik', 'Entegrasyon', 16.0, '2026-12-24', 1, NULL, '2026-12-14 09:00:00', '2026-12-20 15:20:00'),
(6, 2, 3, 1, 'Rol Tabanlı Yetki Matrisi (Admin / Kullanıcı) Denetimi', 'Yönetici ve standart ekip üyesi oturumlarında yetkisiz uç nokta erişimlerinin engellenmesi ve loglanması.', 'in_progress', 'yuksek', 'Yetkilendirme', 9.0, '2026-12-25', 2, NULL, '2026-12-15 13:00:00', '2026-12-20 16:40:00'),
(7, 3, 4, 2, 'Mobil Uyumlu Müşteri Paneli Prototipi', 'Tablet ve mobil ekranlarda tek elle kullanımı kolaylaştıran navigasyon çekmecesi ve hızlı filtre barı.', 'in_progress', 'orta', 'Frontend', 12.0, '2026-12-27', 3, NULL, '2026-12-16 15:45:00', '2026-12-21 08:50:00'),
(8, 1, 5, 1, 'Aylık Nakit Akışı Özet Tablosu', 'Yönetici özeti ekranı için gelir-gider projeksiyonlarını özetleyen KPI kartlarının doğrulanması.', 'in_progress', 'orta', 'Raporlama', 7.5, '2026-12-28', 4, NULL, '2026-12-17 10:30:00', '2026-12-21 09:10:00'),

-- TAMAMLANDI (done)
(9, 2, 2, 1, 'PDO Prepared Statements Veritabanı Katmanı Geçişi', 'Eski sorguların tamamının parametrik PDO sorgularına dönüştürülerek SQL Injection riskinin sıfırlanması.', 'done', 'kritik', 'Mimari', 11.0, '2026-12-18', 1, '2026-12-17 17:45:00', '2026-12-10 09:00:00', '2026-12-17 17:45:00'),
(10, 2, 3, 1, 'Bcrypt (password_hash) Şifre Saklama Standardizasyonu', 'Tüm kullanıcı parola kayıtlarının güvenli tuzlanmış Bcrypt özetleriyle saklanması ve oturum yenileme.', 'done', 'yuksek', 'Güvenlik', 6.5, '2026-12-19', 2, '2026-12-18 16:20:00', '2026-12-11 10:30:00', '2026-12-18 16:20:00'),
(11, 3, 4, 1, 'Kurumsal Marka Renk ve Tipografi Rehberi', 'WCAG AA kontrast standartlarına uygun açık ve koyu tema renk paletinin onaylanması.', 'done', 'orta', 'Tasarım', 5.0, '2026-12-16', 3, '2026-12-15 14:10:00', '2026-12-09 11:00:00', '2026-12-15 14:10:00'),
(12, 1, 5, 1, 'ERP Geçiş Faz-1 Veri Temizliği', 'Mükerrer cari hesap kayıtlarının tekilleştirilmesi ve arşiv tablolarının yedeklenmesi.', 'done', 'dusuk', 'Veri', 8.0, '2026-12-20', 4, '2026-12-19 18:00:00', '2026-12-12 09:15:00', '2026-12-19 18:00:00');

INSERT INTO `alt_gorevler` (`id`, `gorev_id`, `baslik`, `tamamlandi`, `olusturulma_tarihi`) VALUES
(1, 1, 'Fatura JSON şema doğrulama kurallarını belirle', 1, '2026-12-16 10:15:00'),
(2, 1, 'Mutabakat uyuşmazlık hata kodlarını tanımla', 0, '2026-12-16 10:16:00'),
(3, 1, 'Birim test senaryolarını hazırla', 0, '2026-12-16 10:17:00'),
(4, 2, 'Giriş ve kayıt formlarında XSS payload testi yap', 1, '2026-12-17 11:45:00'),
(5, 2, 'AJAX uç noktalarında CSRF token zorunluluğunu doğrula', 0, '2026-12-17 11:46:00'),
(6, 5, 'Kuyruk tablosu indekslerini optimize et', 1, '2026-12-15 09:30:00'),
(7, 5, 'Dead-letter hata yakalama servisini kodla', 1, '2026-12-17 14:20:00'),
(8, 5, 'Yük testi (1.000 eşzamanlı stok hareketi) gerçekleştir', 0, '2026-12-19 11:00:00'),
(9, 6, 'require_admin() ara katman kontrolünü tüm yönetim sayfalarına ekle', 1, '2026-12-16 10:00:00'),
(10, 6, 'Kullanıcı bazlı görev silme yetki sınırını test et', 1, '2026-12-18 16:00:00'),
(11, 6, 'Denetim izi raporunu PDF/tablo görünümüne bağla', 0, '2026-12-20 11:10:00'),
(12, 7, 'Mobil çekmece menü klavye odak yönetimini tamamla', 1, '2026-12-18 13:00:00'),
(13, 7, 'Filtre çubuğu dar ekran kırılımlarını düzenle', 0, '2026-12-19 15:30:00'),
(14, 9, 'config/db.php tekil PDO bağlantısını yapılandır', 1, '2026-12-11 09:00:00'),
(15, 9, 'ATTR_EMULATE_PREPARES = false ayarını doğrula', 1, '2026-12-13 11:00:00'),
(16, 9, 'Tüm CRUD sorgularını parametrik hale getir', 1, '2026-12-16 17:00:00'),
(17, 10, 'password_hash() ve password_verify() entegrasyonu', 1, '2026-12-14 14:00:00'),
(18, 10, 'Girişte session_regenerate_id(true) çağrısını ekle', 1, '2026-12-17 15:00:00');

INSERT INTO `gorev_yorumlari` (`id`, `gorev_id`, `kullanici_id`, `yorum`, `olusturulma_tarihi`) VALUES
(1, 5, 2, 'Kuyruk işleyici servisin ilk sürümü test ortamına alındı. Ortalama yanıt süresi 42ms seviyesine düştü.', '2026-12-19 14:35:00'),
(2, 5, 1, 'Harika ilerleme Elif. Yük testi sonuçlarını Cuma toplantısı öncesi paylaşabilirsek yayına alabiliriz.', '2026-12-20 10:15:00'),
(3, 6, 3, 'Standart kullanıcı hesabı ile kullanicilar.php sayfasına doğrudan erişim denendi; sistem güvenli biçimde engelliyor.', '2026-12-20 16:35:00'),
(4, 2, 3, 'Test ortamında tüm form alanları için otomatik XSS doğrulama listesi hazırlandı.', '2026-12-20 11:20:00'),
(5, 7, 4, 'Karanlık ve açık tema geçişlerinde kontrast oranları 7.2:1 olarak ölçüldü.', '2026-12-21 08:45:00'),
(6, 9, 1, 'Kod incelemesi tamamlandı, hiçbir dinamik SQL birleştirmesi kalmadığı doğrulandı.', '2026-12-17 17:40:00');

INSERT INTO `gorev_hareketleri` (`id`, `gorev_id`, `kullanici_id`, `islem_tipi`, `eski_durum`, `yeni_durum`, `aciklama`, `olusturulma_tarihi`) VALUES
(1, 9, 1, 'olusturuldu', NULL, 'todo', 'PDO Prepared Statements Veritabanı Katmanı Geçişi görevi oluşturuldu.', '2026-12-10 09:00:00'),
(2, 9, 2, 'durum_degisti', 'todo', 'in_progress', 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', '2026-12-12 10:15:00'),
(3, 9, 2, 'durum_degisti', 'in_progress', 'done', 'Görev durumu Yapılıyor sütunundan Tamamlandı sütununa taşındı.', '2026-12-17 17:45:00'),
(4, 10, 1, 'olusturuldu', NULL, 'todo', 'Bcrypt (password_hash) Şifre Saklama Standardizasyonu görevi oluşturuldu.', '2026-12-11 10:30:00'),
(5, 10, 3, 'durum_degisti', 'todo', 'in_progress', 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', '2026-12-14 09:20:00'),
(6, 10, 3, 'durum_degisti', 'in_progress', 'done', 'Görev durumu Yapılıyor sütunundan Tamamlandı sütununa taşındı.', '2026-12-18 16:20:00'),
(7, 5, 1, 'olusturuldu', NULL, 'todo', 'Gerçek Zamanlı Stok Senkronizasyon Kuyruğu görevi oluşturuldu.', '2026-12-14 09:00:00'),
(8, 5, 2, 'durum_degisti', 'todo', 'in_progress', 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', '2026-12-16 11:10:00'),
(9, 5, 2, 'yorum_eklendi', 'in_progress', 'in_progress', 'Göreve yeni bir ilerleme notu eklendi.', '2026-12-19 14:35:00'),
(10, 6, 1, 'olusturuldu', NULL, 'todo', 'Rol Tabanlı Yetki Matrisi (Admin / Kullanıcı) Denetimi görevi oluşturuldu.', '2026-12-15 13:00:00'),
(11, 6, 3, 'durum_degisti', 'todo', 'in_progress', 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', '2026-12-17 09:40:00'),
(12, 7, 2, 'olusturuldu', NULL, 'todo', 'Mobil Uyumlu Müşteri Paneli Prototipi görevi oluşturuldu.', '2026-12-16 15:45:00'),
(13, 7, 4, 'durum_degisti', 'todo', 'in_progress', 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', '2026-12-18 10:05:00'),
(14, 8, 1, 'durum_degisti', 'todo', 'in_progress', 'Aylık Nakit Akışı Özet Tablosu görevi Yapılıyor sütununa alındı.', '2026-12-19 09:50:00'),
(15, 2, 1, 'olusturuldu', NULL, 'todo', 'OWASP Top 10 XSS ve CSRF Sızma Testi görevi Kritik öncelikle eklendi.', '2026-12-17 11:30:00'),
(16, 1, 1, 'olusturuldu', NULL, 'todo', 'Tedarikçi Fatura Mutabakat Servisi Tasarımı görevi Elif Kaya adına atandı.', '2026-12-16 10:00:00');

SET FOREIGN_KEY_CHECKS = 1;
