/**
 * FlowDesk Kurumsal — GitHub Pages İnteraktif Sürüm
 * Mevcut PHP + PDO tasarım sistemi (assets/css/app.css) ve 6 ilişkili tablo
 * şemasının tarayıcı içi (localStorage) tam fonksiyonel uygulaması.
 */
(() => {
    'use strict';

    const STORAGE_KEY = 'flowdesk_kurumsal_state_v2';
    const SESSION_KEY = 'flowdesk_kurumsal_session_v2';

    const DEPARTMENTS = [
        'Yazılım Geliştirme',
        'Ürün Yönetimi',
        'Bilgi Güvenliği',
        'Kurumsal Operasyon',
        'Tasarım & UX',
        'Veri & Analitik',
        'Yönetim Kurulu',
    ];

    const REGISTER_DEPARTMENTS = DEPARTMENTS.slice(0, 6);
    const PALETTE = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#db2777', '#dc2626', '#0f766e'];

    const STATUS_META = {
        todo: { key: 'todo', title: 'Yapılacaklar', subtitle: 'Planlanan ve sıradaki işler', accent: 'todo', prev: null, next: 'in_progress' },
        in_progress: { key: 'in_progress', title: 'Yapılıyor', subtitle: 'Aktif geliştirme ve yürütme', accent: 'progress', prev: 'todo', next: 'done' },
        done: { key: 'done', title: 'Tamamlandı', subtitle: 'Doğrulanan ve teslim edilenler', accent: 'done', prev: 'in_progress', next: null },
    };

    const PRIORITY_LABELS = {
        dusuk: 'Düşük',
        orta: 'Orta',
        yuksek: 'Yüksek',
        kritik: 'Kritik',
    };

    const PRIORITY_WEIGHT = { kritik: 1, yuksek: 2, orta: 3, dusuk: 4 };

    const PROJECT_STATUS_LABELS = {
        aktif: 'Aktif',
        beklemede: 'Beklemede',
        tamamlandi: 'Tamamlandı',
    };

    const ACTION_LABELS = {
        olusturuldu: 'Oluşturuldu',
        durum_degisti: 'Sütun Değişti',
        guncellendi: 'Güncellendi',
        atama_degisti: 'Sorumlu Değişti',
        yorum_eklendi: 'Yorum Eklendi',
        alt_gorev: 'Alt Görev',
    };

    const MONTHS_TR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

    const appRoot = document.getElementById('appRoot');
    const toastStack = document.getElementById('toastStack');
    const announcer = document.getElementById('a11yAnnouncer');
    const metaScheme = document.querySelector('meta[name="color-scheme"]');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const flipEasing = window.CSS?.supports?.('transition-timing-function', 'linear(0, 1)')
        ? 'linear(0, 0.52 18%, 1.04 48%, 0.99 74%, 1)'
        : 'cubic-bezier(0.2, 0.8, 0.2, 1)';

    // ========================================================================
    // SEED DATA (database/kurumsal_kanban.sql ile birebir)
    // ========================================================================
    function createSeedState() {
        return {
            nextIds: { users: 6, projects: 5, tasks: 13, subtasks: 19, comments: 7, activities: 17 },
            users: [
                { id: 1, ad_soyad: 'Ahmet Yılmaz', eposta: 'admin@flowdesk.com.tr', sifre: 'Admin123!', rol: 'admin', departman: 'Ürün Yönetimi', unvan: 'Dijital Dönüşüm Direktörü', avatar_renk: '#4f46e5', aktif: 1, son_giris: '2026-12-21 09:15:00', olusturulma_tarihi: '2026-11-01 09:00:00' },
                { id: 2, ad_soyad: 'Elif Kaya', eposta: 'elif.kaya@flowdesk.com.tr', sifre: 'Kullanici123!', rol: 'kullanici', departman: 'Yazılım Geliştirme', unvan: 'Kıdemli Backend Mühendisi', avatar_renk: '#0284c7', aktif: 1, son_giris: '2026-12-21 09:40:00', olusturulma_tarihi: '2026-11-03 10:15:00' },
                { id: 3, ad_soyad: 'Burak Demir', eposta: 'burak.demir@flowdesk.com.tr', sifre: 'Kullanici123!', rol: 'kullanici', departman: 'Bilgi Güvenliği', unvan: 'Siber Güvenlik Uzmanı', avatar_renk: '#059669', aktif: 1, son_giris: '2026-12-20 17:30:00', olusturulma_tarihi: '2026-11-05 11:20:00' },
                { id: 4, ad_soyad: 'Selin Araz', eposta: 'selin.araz@flowdesk.com.tr', sifre: 'Kullanici123!', rol: 'kullanici', departman: 'Tasarım & UX', unvan: 'Ürün Tasarım Lideri', avatar_renk: '#db2777', aktif: 1, son_giris: '2026-12-20 16:05:00', olusturulma_tarihi: '2026-11-08 14:00:00' },
                { id: 5, ad_soyad: 'Kaan Öztürk', eposta: 'kaan.ozturk@flowdesk.com.tr', sifre: 'Kullanici123!', rol: 'kullanici', departman: 'Veri & Analitik', unvan: 'İş Zekası Analisti', avatar_renk: '#d97706', aktif: 1, son_giris: '2026-12-19 18:10:00', olusturulma_tarihi: '2026-11-10 09:30:00' },
            ],
            projects: [
                { id: 1, kod: 'PRJ-ERP', baslik: 'Kurumsal ERP & Finans Entegrasyonu', aciklama: 'Muhasebe, satın alma ve tedarik zinciri modüllerinin merkezi REST API üzerinden birleştirilmesi projesi.', renk: '#4f46e5', durum: 'aktif', baslangic_tarihi: '2026-11-15', bitis_tarihi: '2027-01-30', olusturan_id: 1, olusturulma_tarihi: '2026-11-15 09:30:00' },
                { id: 2, kod: 'PRJ-SEC', baslik: 'ISO 27001 Bilgi Güvenliği Sıkılaştırma', aciklama: 'Kurumsal kimlik doğrulama, oturum güvenliği, loglama ve sızma testi bulgularının kapatılması.', renk: '#059669', durum: 'aktif', baslangic_tarihi: '2026-12-01', bitis_tarihi: '2027-01-15', olusturan_id: 1, olusturulma_tarihi: '2026-12-01 10:00:00' },
                { id: 3, kod: 'PRJ-MOB', baslik: 'Müşteri Self-Servis Portalı v3.0', aciklama: 'Kurumsal müşteriler için yeni nesil hızlı talep ve fatura izleme arayüzü tasarımı.', renk: '#0284c7', durum: 'aktif', baslangic_tarihi: '2026-12-05', bitis_tarihi: '2027-02-20', olusturan_id: 1, olusturulma_tarihi: '2026-12-05 11:15:00' },
                { id: 4, kod: 'PRJ-BI', baslik: 'Yönetim Kurulu Verimlilik Raporlaması', aciklama: 'Departman bazlı KPI ve çeyreklik SLA performans panolarının otomatikleştirilmesi.', renk: '#d97706', durum: 'beklemede', baslangic_tarihi: '2026-12-10', bitis_tarihi: '2027-03-01', olusturan_id: 1, olusturulma_tarihi: '2026-12-10 14:45:00' },
            ],
            tasks: [
                { id: 1, proje_id: 1, atanan_id: 2, olusturan_id: 1, baslik: 'Tedarikçi Fatura Mutabakat Servisi Tasarımı', aciklama: 'SAP ve iç finans veritabanı arasındaki fatura kalemlerini doğrulayan PDO tabanlı toplu aktarım servisinin yazılması.', durum: 'todo', oncelik: 'yuksek', etiket: 'Backend', tahmini_saat: 14.0, son_tarih: '2026-12-26', sira_no: 1, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-16 10:00:00', guncellenme_tarihi: '2026-12-16 10:00:00' },
                { id: 2, proje_id: 2, atanan_id: 3, olusturan_id: 1, baslik: 'OWASP Top 10 XSS ve CSRF Sızma Testi', aciklama: 'Tüm müşteri ve yönetim formlarında htmlspecialchars() çıktılarının ve CSRF token doğrulamalarının denetlenmesi.', durum: 'todo', oncelik: 'kritik', etiket: 'Güvenlik', tahmini_saat: 10.0, son_tarih: '2026-12-23', sira_no: 2, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-17 11:30:00', guncellenme_tarihi: '2026-12-17 11:30:00' },
                { id: 3, proje_id: 3, atanan_id: 4, olusturan_id: 1, baslik: 'Kurumsal Tasarım Sistemi Bileşen Kütüphanesi', aciklama: 'Erişilebilir modal pencereler, form doğrulama mesajları ve karanlık tema renk tokenlarının dokümante edilmesi.', durum: 'todo', oncelik: 'orta', etiket: 'UI / UX', tahmini_saat: 8.5, son_tarih: '2026-12-29', sira_no: 3, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-18 09:20:00', guncellenme_tarihi: '2026-12-18 09:20:00' },
                { id: 4, proje_id: 4, atanan_id: 5, olusturan_id: 1, baslik: 'Q4 Departman SLA Performans Veri Modeli', aciklama: 'Çeyrek sonu görev tamamlama hızı ve gecikme oranlarını hesaplayan analitik SQL sorgularının hazırlanması.', durum: 'todo', oncelik: 'dusuk', etiket: 'Analitik', tahmini_saat: 6.0, son_tarih: '2027-01-05', sira_no: 4, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-19 14:10:00', guncellenme_tarihi: '2026-12-19 14:10:00' },
                { id: 5, proje_id: 1, atanan_id: 2, olusturan_id: 1, baslik: 'Gerçek Zamanlı Stok Senkronizasyon Kuyruğu', aciklama: 'Depo hareketlerinin ERP sistemine gecikmesiz yansıması için işlem kuyruğu ve hata tekrar (retry) mekanizması.', durum: 'in_progress', oncelik: 'kritik', etiket: 'Entegrasyon', tahmini_saat: 16.0, son_tarih: '2026-12-24', sira_no: 1, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-14 09:00:00', guncellenme_tarihi: '2026-12-20 15:20:00' },
                { id: 6, proje_id: 2, atanan_id: 3, olusturan_id: 1, baslik: 'Rol Tabanlı Yetki Matrisi (Admin / Kullanıcı) Denetimi', aciklama: 'Yönetici ve standart ekip üyesi oturumlarında yetkisiz uç nokta erişimlerinin engellenmesi ve loglanması.', durum: 'in_progress', oncelik: 'yuksek', etiket: 'Yetkilendirme', tahmini_saat: 9.0, son_tarih: '2026-12-25', sira_no: 2, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-15 13:00:00', guncellenme_tarihi: '2026-12-20 16:40:00' },
                { id: 7, proje_id: 3, atanan_id: 4, olusturan_id: 2, baslik: 'Mobil Uyumlu Müşteri Paneli Prototipi', aciklama: 'Tablet ve mobil ekranlarda tek elle kullanımı kolaylaştıran navigasyon çekmecesi ve hızlı filtre barı.', durum: 'in_progress', oncelik: 'orta', etiket: 'Frontend', tahmini_saat: 12.0, son_tarih: '2026-12-27', sira_no: 3, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-16 15:45:00', guncellenme_tarihi: '2026-12-21 08:50:00' },
                { id: 8, proje_id: 1, atanan_id: 5, olusturan_id: 1, baslik: 'Aylık Nakit Akışı Özet Tablosu', aciklama: 'Yönetici özeti ekranı için gelir-gider projeksiyonlarını özetleyen KPI kartlarının doğrulanması.', durum: 'in_progress', oncelik: 'orta', etiket: 'Raporlama', tahmini_saat: 7.5, son_tarih: '2026-12-28', sira_no: 4, tamamlanma_tarihi: null, olusturulma_tarihi: '2026-12-17 10:30:00', guncellenme_tarihi: '2026-12-21 09:10:00' },
                { id: 9, proje_id: 2, atanan_id: 2, olusturan_id: 1, baslik: 'PDO Prepared Statements Veritabanı Katmanı Geçişi', aciklama: 'Eski sorguların tamamının parametrik PDO sorgularına dönüştürülerek SQL Injection riskinin sıfırlanması.', durum: 'done', oncelik: 'kritik', etiket: 'Mimari', tahmini_saat: 11.0, son_tarih: '2026-12-18', sira_no: 1, tamamlanma_tarihi: '2026-12-17 17:45:00', olusturulma_tarihi: '2026-12-10 09:00:00', guncellenme_tarihi: '2026-12-17 17:45:00' },
                { id: 10, proje_id: 2, atanan_id: 3, olusturan_id: 1, baslik: 'Bcrypt (password_hash) Şifre Saklama Standardizasyonu', aciklama: 'Tüm kullanıcı parola kayıtlarının güvenli tuzlanmış Bcrypt özetleriyle saklanması ve oturum yenileme.', durum: 'done', oncelik: 'yuksek', etiket: 'Güvenlik', tahmini_saat: 6.5, son_tarih: '2026-12-19', sira_no: 2, tamamlanma_tarihi: '2026-12-18 16:20:00', olusturulma_tarihi: '2026-12-11 10:30:00', guncellenme_tarihi: '2026-12-18 16:20:00' },
                { id: 11, proje_id: 3, atanan_id: 4, olusturan_id: 1, baslik: 'Kurumsal Marka Renk ve Tipografi Rehberi', aciklama: 'WCAG AA kontrast standartlarına uygun açık ve koyu tema renk paletinin onaylanması.', durum: 'done', oncelik: 'orta', etiket: 'Tasarım', tahmini_saat: 5.0, son_tarih: '2026-12-16', sira_no: 3, tamamlanma_tarihi: '2026-12-15 14:10:00', olusturulma_tarihi: '2026-12-09 11:00:00', guncellenme_tarihi: '2026-12-15 14:10:00' },
                { id: 12, proje_id: 1, atanan_id: 5, olusturan_id: 1, baslik: 'ERP Geçiş Faz-1 Veri Temizliği', aciklama: 'Mükerrer cari hesap kayıtlarının tekilleştirilmesi ve arşiv tablolarının yedeklenmesi.', durum: 'done', oncelik: 'dusuk', etiket: 'Veri', tahmini_saat: 8.0, son_tarih: '2026-12-20', sira_no: 4, tamamlanma_tarihi: '2026-12-19 18:00:00', olusturulma_tarihi: '2026-12-12 09:15:00', guncellenme_tarihi: '2026-12-19 18:00:00' },
            ],
            subtasks: [
                { id: 1, gorev_id: 1, baslik: 'Fatura JSON şema doğrulama kurallarını belirle', tamamlandi: 1 },
                { id: 2, gorev_id: 1, baslik: 'Mutabakat uyuşmazlık hata kodlarını tanımla', tamamlandi: 0 },
                { id: 3, gorev_id: 1, baslik: 'Birim test senaryolarını hazırla', tamamlandi: 0 },
                { id: 4, gorev_id: 2, baslik: 'Giriş ve kayıt formlarında XSS payload testi yap', tamamlandi: 1 },
                { id: 5, gorev_id: 2, baslik: 'AJAX uç noktalarında CSRF token zorunluluğunu doğrula', tamamlandi: 0 },
                { id: 6, gorev_id: 5, baslik: 'Kuyruk tablosu indekslerini optimize et', tamamlandi: 1 },
                { id: 7, gorev_id: 5, baslik: 'Dead-letter hata yakalama servisini kodla', tamamlandi: 1 },
                { id: 8, gorev_id: 5, baslik: 'Yük testi (1.000 eşzamanlı stok hareketi) gerçekleştir', tamamlandi: 0 },
                { id: 9, gorev_id: 6, baslik: 'require_admin() ara katman kontrolünü tüm yönetim sayfalarına ekle', tamamlandi: 1 },
                { id: 10, gorev_id: 6, baslik: 'Kullanıcı bazlı görev silme yetki sınırını test et', tamamlandi: 1 },
                { id: 11, gorev_id: 6, baslik: 'Denetim izi raporunu PDF/tablo görünümüne bağla', tamamlandi: 0 },
                { id: 12, gorev_id: 7, baslik: 'Mobil çekmece menü klavye odak yönetimini tamamla', tamamlandi: 1 },
                { id: 13, gorev_id: 7, baslik: 'Filtre çubuğu dar ekran kırılımlarını düzenle', tamamlandi: 0 },
                { id: 14, gorev_id: 9, baslik: 'config/db.php tekil PDO bağlantısını yapılandır', tamamlandi: 1 },
                { id: 15, gorev_id: 9, baslik: 'ATTR_EMULATE_PREPARES = false ayarını doğrula', tamamlandi: 1 },
                { id: 16, gorev_id: 9, baslik: 'Tüm CRUD sorgularını parametrik hale getir', tamamlandi: 1 },
                { id: 17, gorev_id: 10, baslik: 'password_hash() ve password_verify() entegrasyonu', tamamlandi: 1 },
                { id: 18, gorev_id: 10, baslik: 'Girişte session_regenerate_id(true) çağrısını ekle', tamamlandi: 1 },
            ],
            comments: [
                { id: 1, gorev_id: 5, kullanici_id: 2, yorum: 'Kuyruk işleyici servisin ilk sürümü test ortamına alındı. Ortalama yanıt süresi 42ms seviyesine düştü.', olusturulma_tarihi: '2026-12-19 14:35:00' },
                { id: 2, gorev_id: 5, kullanici_id: 1, yorum: 'Harika ilerleme Elif. Yük testi sonuçlarını Cuma toplantısı öncesi paylaşabilirsek yayına alabiliriz.', olusturulma_tarihi: '2026-12-20 10:15:00' },
                { id: 3, gorev_id: 6, kullanici_id: 3, yorum: 'Standart kullanıcı hesabı ile kullanicilar.php sayfasına doğrudan erişim denendi; sistem güvenli biçimde engelliyor.', olusturulma_tarihi: '2026-12-20 16:35:00' },
                { id: 4, gorev_id: 2, kullanici_id: 3, yorum: 'Test ortamında tüm form alanları için otomatik XSS doğrulama listesi hazırlandı.', olusturulma_tarihi: '2026-12-20 11:20:00' },
                { id: 5, gorev_id: 7, kullanici_id: 4, yorum: 'Karanlık ve açık tema geçişlerinde kontrast oranları 7.2:1 olarak ölçüldü.', olusturulma_tarihi: '2026-12-21 08:45:00' },
                { id: 6, gorev_id: 9, kullanici_id: 1, yorum: 'Kod incelemesi tamamlandı, hiçbir dinamik SQL birleştirmesi kalmadığı doğrulandı.', olusturulma_tarihi: '2026-12-17 17:40:00' },
            ],
            activities: [
                { id: 1, gorev_id: 9, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'PDO Prepared Statements Veritabanı Katmanı Geçişi görevi oluşturuldu.', olusturulma_tarihi: '2026-12-10 09:00:00' },
                { id: 2, gorev_id: 9, kullanici_id: 2, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', olusturulma_tarihi: '2026-12-12 10:15:00' },
                { id: 3, gorev_id: 9, kullanici_id: 2, islem_tipi: 'durum_degisti', eski_durum: 'in_progress', yeni_durum: 'done', aciklama: 'Görev durumu Yapılıyor sütunundan Tamamlandı sütununa taşındı.', olusturulma_tarihi: '2026-12-17 17:45:00' },
                { id: 4, gorev_id: 10, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'Bcrypt (password_hash) Şifre Saklama Standardizasyonu görevi oluşturuldu.', olusturulma_tarihi: '2026-12-11 10:30:00' },
                { id: 5, gorev_id: 10, kullanici_id: 3, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', olusturulma_tarihi: '2026-12-14 09:20:00' },
                { id: 6, gorev_id: 10, kullanici_id: 3, islem_tipi: 'durum_degisti', eski_durum: 'in_progress', yeni_durum: 'done', aciklama: 'Görev durumu Yapılıyor sütunundan Tamamlandı sütununa taşındı.', olusturulma_tarihi: '2026-12-18 16:20:00' },
                { id: 7, gorev_id: 5, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'Gerçek Zamanlı Stok Senkronizasyon Kuyruğu görevi oluşturuldu.', olusturulma_tarihi: '2026-12-14 09:00:00' },
                { id: 8, gorev_id: 5, kullanici_id: 2, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', olusturulma_tarihi: '2026-12-16 11:10:00' },
                { id: 9, gorev_id: 5, kullanici_id: 2, islem_tipi: 'yorum_eklendi', eski_durum: 'in_progress', yeni_durum: 'in_progress', aciklama: 'Göreve yeni bir ilerleme notu eklendi.', olusturulma_tarihi: '2026-12-19 14:35:00' },
                { id: 10, gorev_id: 6, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'Rol Tabanlı Yetki Matrisi (Admin / Kullanıcı) Denetimi görevi oluşturuldu.', olusturulma_tarihi: '2026-12-15 13:00:00' },
                { id: 11, gorev_id: 6, kullanici_id: 3, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', olusturulma_tarihi: '2026-12-17 09:40:00' },
                { id: 12, gorev_id: 7, kullanici_id: 2, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'Mobil Uyumlu Müşteri Paneli Prototipi görevi oluşturuldu.', olusturulma_tarihi: '2026-12-16 15:45:00' },
                { id: 13, gorev_id: 7, kullanici_id: 4, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Görev durumu Yapılacaklar sütunundan Yapılıyor sütununa taşındı.', olusturulma_tarihi: '2026-12-18 10:05:00' },
                { id: 14, gorev_id: 8, kullanici_id: 1, islem_tipi: 'durum_degisti', eski_durum: 'todo', yeni_durum: 'in_progress', aciklama: 'Aylık Nakit Akışı Özet Tablosu görevi Yapılıyor sütununa alındı.', olusturulma_tarihi: '2026-12-19 09:50:00' },
                { id: 15, gorev_id: 2, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'OWASP Top 10 XSS ve CSRF Sızma Testi görevi Kritik öncelikle eklendi.', olusturulma_tarihi: '2026-12-17 11:30:00' },
                { id: 16, gorev_id: 1, kullanici_id: 1, islem_tipi: 'olusturuldu', eski_durum: null, yeni_durum: 'todo', aciklama: 'Tedarikçi Fatura Mutabakat Servisi Tasarımı görevi Elif Kaya adına atandı.', olusturulma_tarihi: '2026-12-16 10:00:00' },
            ],
        };
    }

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.users) && Array.isArray(parsed.tasks)) {
                    return parsed;
                }
            }
        } catch (e) {}
        const seed = createSeedState();
        saveState(seed);
        return seed;
    }

    function saveState(s) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(s));
        } catch (e) {}
    }

    let state = loadState();
    let flashes = [];
    let activeDetailTaskId = 0;
    let filters = {
        kanban: { q: '', proje: 0, oncelik: '', atanan: 0, bana_atanan: false },
        projeler: { durum: '' },
        hareketler: { q: '', proje: 0, kullanici: 0, tip: '' },
        kullanicilar: { q: '', rol: '' },
    };

    function getCurrentUser() {
        const raw = sessionStorage.getItem(SESSION_KEY);
        if (!raw) return null;
        const id = Number(raw);
        return state.users.find((u) => u.id === id && u.aktif === 1) || null;
    }

    function setCurrentUser(user) {
        if (!user) sessionStorage.removeItem(SESSION_KEY);
        else sessionStorage.setItem(SESSION_KEY, String(user.id));
    }

    function isAdmin(user) {
        return Boolean(user && user.rol === 'admin');
    }

    function canModifyTask(task, user) {
        if (!user || !task) return false;
        return isAdmin(user) || task.atanan_id === user.id || task.olusturan_id === user.id;
    }

    function canDeleteTask(task, user) {
        if (!user || !task) return false;
        return isAdmin(user) || task.olusturan_id === user.id;
    }

    function addFlash(type, message) {
        flashes.push({ type, message });
    }

    function consumeFlashes() {
        const out = flashes.slice();
        flashes = [];
        return out;
    }

    function announce(text) {
        if (!announcer) return;
        announcer.textContent = '';
        window.setTimeout(() => { announcer.textContent = text; }, 100);
    }

    function showToast(message, isError = false) {
        if (!toastStack) return;
        const item = document.createElement('div');
        item.className = 'toast-item' + (isError ? ' toast-error' : '');
        item.textContent = message;
        toastStack.appendChild(item);
        window.setTimeout(() => item.remove(), 3400);
    }

    // ========================================================================
    // FORMAT & DATE HELPERS
    // ========================================================================
    function nowSql() {
        const d = new Date();
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    }

    function todayYmd(offsetDays = 0) {
        const d = new Date(Date.now() + offsetDays * 86400000);
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    }

    function formatDateTr(val, withTime = false) {
        if (!val) return '-';
        const clean = String(val).replace(' ', 'T');
        const parts = clean.split('T');
        const [y, m, d] = (parts[0] || '').split('-').map(Number);
        if (!y || !m || !d) return String(val);
        const base = `${String(d).padStart(2, '0')} ${MONTHS_TR[m - 1] || ''} ${y}`;
        if (withTime && parts[1]) {
            return `${base} ${parts[1].slice(0, 5)}`;
        }
        return base;
    }

    function formatHours(val) {
        return Number(val || 0).toFixed(1).replace('.', ',');
    }

    function userInitials(name) {
        const parts = String(name || 'KU').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return 'KU';
        if (parts.length === 1) return parts[0].slice(0, 2).toLocaleUpperCase('tr-TR');
        return (parts[0][0] + parts[parts.length - 1][0]).toLocaleUpperCase('tr-TR');
    }

    function dueDateState(dueYmd, status) {
        if (!dueYmd || status === 'done') return 'normal';
        const today = todayYmd(0);
        const soon = todayYmd(2);
        if (dueYmd < today) return 'overdue';
        if (dueYmd <= soon) return 'soon';
        return 'normal';
    }

    function validatePasswordStrength(pwd) {
        if (pwd.length < 8) return 'Şifre en az 8 karakter olmalıdır.';
        if (!/[A-ZÇĞİÖŞÜ]/.test(pwd) || !/[a-zçğıöşü]/.test(pwd) || !/[0-9]/.test(pwd)) {
            return 'Şifre en az bir büyük harf, bir küçük harf ve bir rakam içermelidir.';
        }
        return null;
    }

    function logActivity(taskId, userId, type, oldStatus, newStatus, desc) {
        state.activities.push({
            id: state.nextIds.activities++,
            gorev_id: taskId,
            kullanici_id: userId,
            islem_tipi: type,
            eski_durum: oldStatus,
            yeni_durum: newStatus,
            aciklama: desc,
            olusturulma_tarihi: nowSql(),
        });
    }

    // ========================================================================
    // SAFE DOM & SVG BUILDERS (Zero innerHTML)
    // ========================================================================
    function el(tag, attrs = {}, ...children) {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(attrs || {})) {
            if (value === null || value === undefined || value === false) continue;
            if (key === 'className') node.className = value;
            else if (key === 'style' && typeof value === 'object') {
                for (const [sk, sv] of Object.entries(value)) {
                    if (sk.startsWith('--')) node.style.setProperty(sk, sv);
                    else node.style[sk] = sv;
                }
            } else if (key.startsWith('on') && typeof value === 'function') {
                node.addEventListener(key.slice(2).toLowerCase(), value);
            } else if (key === 'checked' || key === 'selected' || key === 'required' || key === 'disabled' || key === 'hidden') {
                node[key] = Boolean(value);
            } else if (key === 'value') {
                node.value = String(value);
            } else {
                node.setAttribute(key, value === true ? '' : String(value));
            }
        }
        for (const child of children.flat(Infinity)) {
            if (child === null || child === undefined || child === false) continue;
            if (child instanceof Node) node.appendChild(child);
            else node.appendChild(document.createTextNode(String(child)));
        }
        return node;
    }

    function svgEl(tag, attrs = {}, ...children) {
        const node = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for (const [k, v] of Object.entries(attrs || {})) {
            if (v !== null && v !== undefined && v !== false) node.setAttribute(k, String(v));
        }
        for (const c of children.flat(Infinity)) {
            if (c instanceof Node) node.appendChild(c);
        }
        return node;
    }

    function iconBrand(size = 26) {
        return svgEl('svg', { width: size, height: size, viewBox: '0 0 24 24', fill: 'none', 'aria-hidden': 'true' },
            svgEl('rect', { x: 3, y: 3, width: 5, height: 18, rx: 1.8, fill: 'currentColor', opacity: 0.95 }),
            svgEl('rect', { x: 10, y: 3, width: 5, height: 13, rx: 1.8, fill: 'currentColor', opacity: 0.72 }),
            svgEl('rect', { x: 17, y: 3, width: 4, height: 9, rx: 1.8, fill: 'currentColor', opacity: 0.48 })
        );
    }

    function iconSun(size = 18) {
        return svgEl('svg', { class: 'icon-sun', width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
            svgEl('circle', { cx: 12, cy: 12, r: 5 }),
            svgEl('line', { x1: 12, y1: 1, x2: 12, y2: 3 }),
            svgEl('line', { x1: 12, y1: 21, x2: 12, y2: 23 }),
            svgEl('line', { x1: 4.22, y1: 4.22, x2: 5.64, y2: 5.64 }),
            svgEl('line', { x1: 18.36, y1: 18.36, x2: 19.78, y2: 19.78 }),
            svgEl('line', { x1: 1, y1: 12, x2: 3, y2: 12 }),
            svgEl('line', { x1: 21, y1: 12, x2: 23, y2: 12 }),
            svgEl('line', { x1: 4.22, y1: 19.78, x2: 5.64, y2: 18.36 }),
            svgEl('line', { x1: 18.36, y1: 5.64, x2: 19.78, y2: 4.22 })
        );
    }

    function iconMoon(size = 18) {
        return svgEl('svg', { class: 'icon-moon', width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
            svgEl('path', { d: 'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z' })
        );
    }

    function iconNav(name) {
        const base = { width: 19, height: 19, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' };
        if (name === 'kanban') {
            return svgEl('svg', base,
                svgEl('rect', { x: 3, y: 3, width: 5, height: 18, rx: 1 }),
                svgEl('rect', { x: 10, y: 3, width: 5, height: 12, rx: 1 }),
                svgEl('rect', { x: 17, y: 3, width: 4, height: 15, rx: 1 })
            );
        }
        if (name === 'projeler') {
            return svgEl('svg', base, svgEl('path', { d: 'M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z' }));
        }
        if (name === 'hareketler') {
            return svgEl('svg', base, svgEl('polyline', { points: '22 12 18 12 15 21 9 3 6 12 2 12' }));
        }
        if (name === 'kullanicilar') {
            return svgEl('svg', base,
                svgEl('path', { d: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2' }),
                svgEl('circle', { cx: 9, cy: 7, r: 4 }),
                svgEl('path', { d: 'M23 21v-2a4 4 0 0 0-3-3.87' }),
                svgEl('path', { d: 'M16 3.13a4 4 0 0 1 0 7.75' })
            );
        }
        return svgEl('svg', base,
            svgEl('path', { d: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2' }),
            svgEl('circle', { cx: 12, cy: 7, r: 4 })
        );
    }

    function iconSmall(name) {
        if (name === 'drag') {
            return svgEl('svg', { width: 14, height: 14, viewBox: '0 0 24 24', fill: 'currentColor', 'aria-hidden': 'true' },
                svgEl('circle', { cx: 9, cy: 6, r: 1.8 }), svgEl('circle', { cx: 15, cy: 6, r: 1.8 }),
                svgEl('circle', { cx: 9, cy: 12, r: 1.8 }), svgEl('circle', { cx: 15, cy: 12, r: 1.8 }),
                svgEl('circle', { cx: 9, cy: 18, r: 1.8 }), svgEl('circle', { cx: 15, cy: 18, r: 1.8 })
            );
        }
        if (name === 'eye') {
            return svgEl('svg', { width: 15, height: 15, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('path', { d: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z' }),
                svgEl('circle', { cx: 12, cy: 12, r: 3 })
            );
        }
        if (name === 'edit') {
            return svgEl('svg', { width: 15, height: 15, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('path', { d: 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7' }),
                svgEl('path', { d: 'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z' })
            );
        }
        if (name === 'trash') {
            return svgEl('svg', { width: 15, height: 15, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('polyline', { points: '3 6 5 6 21 6' }),
                svgEl('path', { d: 'M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2' })
            );
        }
        if (name === 'comment') {
            return svgEl('svg', { width: 13, height: 13, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('path', { d: 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z' })
            );
        }
        if (name === 'search') {
            return svgEl('svg', { width: 17, height: 17, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('circle', { cx: 11, cy: 11, r: 8 }),
                svgEl('line', { x1: 21, y1: 21, x2: 16.65, y2: 16.65 })
            );
        }
        if (name === 'calendar') {
            return svgEl('svg', { width: 15, height: 15, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('rect', { x: 3, y: 4, width: 18, height: 18, rx: 2 }),
                svgEl('line', { x1: 16, y1: 2, x2: 16, y2: 6 }),
                svgEl('line', { x1: 8, y1: 2, x2: 8, y2: 6 }),
                svgEl('line', { x1: 3, y1: 10, x2: 21, y2: 10 })
            );
        }
        if (name === 'logout') {
            return svgEl('svg', { width: 17, height: 17, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
                svgEl('path', { d: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4' }),
                svgEl('polyline', { points: '16 17 21 12 16 7' }),
                svgEl('line', { x1: 21, y1: 12, x2: 9, y2: 12 })
            );
        }
        if (name === 'plus') {
            return svgEl('svg', { width: 16, height: 16, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2.2, 'aria-hidden': 'true' },
                svgEl('line', { x1: 12, y1: 5, x2: 12, y2: 19 }),
                svgEl('line', { x1: 5, y1: 12, x2: 19, y2: 12 })
            );
        }
        return svgEl('svg', { width: 22, height: 22, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'aria-hidden': 'true' },
            svgEl('line', { x1: 3, y1: 6, x2: 21, y2: 6 }),
            svgEl('line', { x1: 3, y1: 12, x2: 21, y2: 12 }),
            svgEl('line', { x1: 3, y1: 18, x2: 21, y2: 18 })
        );
    }

    function makeThemeToggleBtn(size = 18) {
        return el(
            'button',
            {
                type: 'button',
                className: 'icon-btn theme-toggle-btn',
                title: 'Açık / Koyu Tema Değiştir',
                onClick: () => {
                    if (!metaScheme) return;
                    const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    const systemScheme = systemDark ? 'dark' : 'light';
                    let stored = null;
                    try { stored = localStorage.getItem('color-scheme'); } catch (e) {}
                    const current = (stored === 'dark' || stored === 'light') ? stored : systemScheme;
                    const target = current === 'dark' ? 'light' : 'dark';
                    try {
                        if (target === systemScheme) {
                            localStorage.removeItem('color-scheme');
                            metaScheme.content = 'light dark';
                        } else {
                            localStorage.setItem('color-scheme', target);
                            metaScheme.content = target;
                        }
                    } catch (e) {
                        metaScheme.content = target;
                    }
                    announce(target === 'dark' ? 'Koyu tema etkinleştirildi.' : 'Açık tema etkinleştirildi.');
                },
            },
            iconSun(size),
            iconMoon(size),
            el('span', { className: 'visually-hidden' }, 'Temayı değiştir')
        );
    }

    // ========================================================================
    // ROUTING
    // ========================================================================
    function getRoute() {
        const raw = (location.hash || '').replace(/^#/, '').split('?')[0].trim();
        const valid = ['giris', 'kayit', 'kanban', 'projeler', 'hareketler', 'kullanicilar', 'profil'];
        if (valid.includes(raw)) return raw;
        return getCurrentUser() ? 'kanban' : 'giris';
    }

    function navigate(route) {
        const target = `#${route}`;
        if (location.hash === target) render();
        else location.hash = target;
    }

    window.addEventListener('hashchange', () => render());

    // ========================================================================
    // AUTH VIEWS: GİRİŞ (giris.php) & KAYIT (kayit.php)
    // ========================================================================
    function renderLoginView(pageFlashes) {
        document.body.className = 'auth-body';
        document.title = 'Kurumsal Giriş — FlowDesk Kanban Yönetim Panosu';

        const errorBox = el('div', { className: 'flash-alert flash-error', role: 'alert', style: { display: 'none' } });
        const emailInput = el('input', {
            type: 'email', id: 'email', name: 'email', autocomplete: 'username', spellcheck: 'false',
            enterkeyhint: 'next', placeholder: 'ad.soyad@flowdesk.com.tr', required: true, autofocus: true,
        });
        const passInput = el('input', {
            type: 'password', id: 'password', name: 'password', autocomplete: 'current-password',
            enterkeyhint: 'done', placeholder: '••••••••', required: true,
        });

        const pwdToggle = el('button', {
            type: 'button', className: 'pwd-toggle-btn', 'aria-pressed': 'false', 'aria-label': 'Şifreyi göster',
            onClick: () => {
                const reveal = passInput.type === 'password';
                passInput.type = reveal ? 'text' : 'password';
                pwdToggle.setAttribute('aria-pressed', String(reveal));
                pwdToggle.textContent = reveal ? 'Gizle' : 'Göster';
            },
        }, 'Göster');

        function showError(msg) {
            errorBox.style.display = msg ? '' : 'none';
            if (!msg) {
                errorBox.replaceChildren();
                return;
            }
            errorBox.replaceChildren(
                el('span', { className: 'flash-icon', 'aria-hidden': 'true' }, '!'),
                el('span', { className: 'flash-text' }, msg)
            );
        }

        function doLogin(emailVal, passVal) {
            const cleanEmail = emailVal.trim().toLowerCase();
            if (!cleanEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
                showError('Lütfen geçerli bir kurumsal e-posta adresi girin.');
                emailInput.focus();
                return;
            }
            if (!passVal) {
                showError('Lütfen şifrenizi girin.');
                passInput.focus();
                return;
            }
            const user = state.users.find((u) => u.eposta.toLowerCase() === cleanEmail);
            if (!user || user.sifre !== passVal) {
                showError('E-posta adresi veya şifre hatalı. Lütfen bilgilerinizi kontrol edin.');
                return;
            }
            if (user.aktif !== 1) {
                showError('Bu kullanıcı hesabı pasif durumda. Lütfen sistem yöneticisi ile iletişime geçin.');
                return;
            }
            user.son_giris = nowSql();
            saveState(state);
            setCurrentUser(user);
            addFlash('success', `Hoş geldiniz, ${user.ad_soyad}! Oturumunuz güvenle başlatıldı.`);
            navigate('kanban');
        }

        const showcase = el('section', { className: 'auth-showcase', 'aria-label': 'Platform tanıtımı' },
            el('div', { className: 'showcase-header' },
                el('span', { className: 'brand-logo brand-logo-lg', 'aria-hidden': 'true' }, iconBrand(28)),
                el('div', {},
                    el('strong', { className: 'showcase-brand-title' }, 'FlowDesk Kurumsal'),
                    el('span', { className: 'showcase-brand-sub' }, 'Görev & Proje Verimlilik Platformu')
                )
            ),
            el('div', { className: 'showcase-hero' },
                el('span', { className: 'showcase-kicker' }, 'Kurumsal Operasyon & İş Akışı'),
                el('h1', {}, 'Kurumsal görev akışını tek merkezden yönetin.'),
                el('p', {}, 'Departmanlar arası görev dağılımını, teslim önceliklerini, alt kontrol listelerini ve tüm sütun geçiş kayıtlarını sade ve izlenebilir bir yapıda takip edin.')
            ),
            el('div', { className: 'showcase-workflow', 'aria-hidden': 'true' },
                el('div', { className: 'wf-column' },
                    el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-todo' }), el('span', {}, 'Yapılacaklar'), el('b', {}, '04')),
                    el('div', { className: 'wf-card' }, el('span', { className: 'wf-code' }, 'PRJ-ERP'), el('strong', {}, 'Fatura Mutabakat Servisi'), el('span', { className: 'wf-meta' }, 'Yüksek • 14 sa')),
                    el('div', { className: 'wf-card wf-card-ghost' }, el('span', { className: 'wf-code' }, 'PRJ-SEC'), el('strong', {}, 'Erişim Politikası İncelemesi'), el('span', { className: 'wf-meta' }, 'Planlandı'))
                ),
                el('div', { className: 'wf-column wf-column-active' },
                    el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-progress dot-live' }), el('span', {}, 'Yapılıyor'), el('b', {}, '03')),
                    el('div', { className: 'wf-card wf-card-moving' }, el('span', { className: 'wf-code' }, 'PRJ-ERP'), el('strong', {}, 'Stok Senkronizasyon Kuyruğu'), el('div', { className: 'wf-progress-track' }, el('span', { className: 'wf-progress-fill' })), el('span', { className: 'wf-meta' }, 'Kritik • 2/3 adım')),
                    el('div', { className: 'wf-card wf-card-ghost' }, el('span', { className: 'wf-code' }, 'PRJ-MOB'), el('strong', {}, 'Portal Arayüz Prototipi'), el('span', { className: 'wf-meta' }, 'Aktif • 12 sa'))
                ),
                el('div', { className: 'wf-column' },
                    el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-done' }), el('span', {}, 'Tamamlandı'), el('b', {}, '08')),
                    el('div', { className: 'wf-card wf-card-done' }, el('span', { className: 'wf-code' }, 'PRJ-SEC'), el('strong', {}, 'Oturum Altyapısı Denetimi'), el('span', { className: 'wf-meta' }, 'Doğrulandı')),
                    el('div', { className: 'wf-card wf-card-ghost' }, el('span', { className: 'wf-code' }, 'PRJ-BI'), el('strong', {}, 'Veri Temizliği Faz-1'), el('span', { className: 'wf-meta' }, 'Arşivlendi'))
                )
            ),
            el('div', { className: 'showcase-status-bar' },
                el('span', {}, 'v2.4'),
                el('span', { className: 'status-sep', 'aria-hidden': 'true' }, '•'),
                el('span', {}, 'Kurumsal Çalışma Alanı'),
                el('span', { className: 'status-sep', 'aria-hidden': 'true' }, '•'),
                el('span', {}, 'Güvenli Oturum')
            )
        );

        const loginForm = el('form', {
            className: 'auth-form',
            id: 'loginForm',
            onSubmit: (e) => {
                e.preventDefault();
                doLogin(emailInput.value, passInput.value);
            },
        },
            el('div', { className: 'field' },
                el('label', { for: 'email' }, 'Kurumsal E-posta Adresi ', el('span', { 'aria-hidden': 'true' }, '*')),
                emailInput
            ),
            el('div', { className: 'field' },
                el('div', { className: 'field-label-row' }, el('label', { for: 'password' }, 'Şifre ', el('span', { 'aria-hidden': 'true' }, '*'))),
                el('div', { className: 'password-input-wrap' }, passInput, pwdToggle)
            ),
            el('button', { type: 'submit', className: 'btn btn-primary btn-block btn-lg' }, 'Oturum Aç')
        );

        const demoAccounts = el('div', { className: 'demo-accounts-box' },
            el('div', { className: 'demo-box-title' }, 'Hızlı Değerlendirme Hesapları (Tek Tıkla Doldur)'),
            el('div', { className: 'demo-grid' },
                el('button', {
                    type: 'button',
                    className: 'demo-account-btn',
                    onClick: () => {
                        emailInput.value = 'admin@flowdesk.com.tr';
                        passInput.value = 'Admin123!';
                        showError('');
                        passInput.focus();
                    },
                },
                    el('span', { className: 'role-pill role-admin' }, 'Admin Rolü'),
                    el('strong', {}, 'admin@flowdesk.com.tr'),
                    el('code', {}, 'Şifre: Admin123!')
                ),
                el('button', {
                    type: 'button',
                    className: 'demo-account-btn',
                    onClick: () => {
                        emailInput.value = 'elif.kaya@flowdesk.com.tr';
                        passInput.value = 'Kullanici123!';
                        showError('');
                        passInput.focus();
                    },
                },
                    el('span', { className: 'role-pill role-user' }, 'Kullanıcı Rolü'),
                    el('strong', {}, 'elif.kaya@flowdesk.com.tr'),
                    el('code', {}, 'Şifre: Kullanici123!')
                )
            )
        );

        const panel = el('main', { className: 'auth-panel' },
            el('div', { className: 'auth-toolbar' }, makeThemeToggleBtn(17)),
            el('div', { className: 'auth-card' },
                el('div', { className: 'auth-card-header' },
                    el('h2', {}, 'Hesabınıza Giriş Yapın'),
                    el('p', {}, 'Kanban panosuna erişmek için kurumsal kimlik bilgilerinizi girin.')
                ),
                pageFlashes.map((f) => el('div', { className: `flash-alert flash-${f.type}`, role: 'status' }, el('span', { className: 'flash-text' }, f.message))),
                errorBox,
                loginForm,
                demoAccounts,
                el('p', { className: 'auth-switch' },
                    'Henüz kurumsal hesabınız yok mu? ',
                    el('a', { href: '#kayit', onClick: (e) => { e.preventDefault(); navigate('kayit'); } }, 'Yeni Ekip Üyesi Kaydı Oluşturun')
                )
            )
        );

        appRoot.replaceChildren(el('div', { className: 'auth-layout' }, showcase, panel));
    }

    function renderRegisterView() {
        document.body.className = 'auth-body';
        document.title = 'Yeni Ekip Üyesi Kaydı — FlowDesk Kurumsal Kanban';

        const errBox = el('div', { className: 'flash-alert flash-error', role: 'alert', style: { display: 'none' } });
        const nameIn = el('input', { type: 'text', id: 'ad_soyad', autocomplete: 'name', minlength: 3, maxlength: 100, placeholder: 'Örn: Mert Yılmaz', required: true, autofocus: true });
        const emailIn = el('input', { type: 'email', id: 'reg_eposta', autocomplete: 'email', spellcheck: 'false', maxlength: 150, placeholder: 'mert.yilmaz@flowdesk.com.tr', required: true });
        const depSel = el('select', { id: 'departman', required: true }, REGISTER_DEPARTMENTS.map((d) => el('option', { value: d }, d)));
        const unvanIn = el('input', { type: 'text', id: 'unvan', minlength: 2, maxlength: 100, placeholder: 'Örn: İş Analisti', required: true });
        const pwdIn = el('input', { type: 'password', id: 'reg_password', autocomplete: 'new-password', minlength: 8, required: true });

        const pwdToggle = el('button', {
            type: 'button', className: 'pwd-toggle-btn', 'aria-pressed': 'false', 'aria-label': 'Şifreyi göster',
            onClick: () => {
                const reveal = pwdIn.type === 'password';
                pwdIn.type = reveal ? 'text' : 'password';
                pwdToggle.setAttribute('aria-pressed', String(reveal));
                pwdToggle.textContent = reveal ? 'Gizle' : 'Göster';
            },
        }, 'Göster');

        const form = el('form', {
            className: 'auth-form',
            onSubmit: (e) => {
                e.preventDefault();
                const errs = [];
                const ad = nameIn.value.trim();
                const ep = emailIn.value.trim().toLowerCase();
                const unv = unvanIn.value.trim();
                const pwd = pwdIn.value;
                if (ad.length < 3) errs.push('Ad Soyad alanı en az 3 karakter olmalıdır.');
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(ep)) errs.push('Lütfen geçerli bir e-posta adresi girin.');
                if (unv.length < 2) errs.push('Lütfen görev unvanınızı belirtin.');
                const pErr = validatePasswordStrength(pwd);
                if (pErr) errs.push(pErr);
                if (state.users.some((u) => u.eposta.toLowerCase() === ep)) errs.push('Bu e-posta adresi ile kayıtlı bir kullanıcı zaten mevcut.');

                if (errs.length > 0) {
                    errBox.style.display = '';
                    errBox.replaceChildren(el('div', {},
                        el('strong', {}, 'Lütfen aşağıdaki alanları kontrol edin:'),
                        el('ul', { className: 'error-summary-list' }, errs.map((m) => el('li', {}, m)))
                    ));
                    return;
                }

                const color = PALETTE[state.nextIds.users % 6];
                state.users.push({
                    id: state.nextIds.users++,
                    ad_soyad: ad,
                    eposta: ep,
                    sifre: pwd,
                    rol: 'kullanici',
                    departman: depSel.value,
                    unvan: unv,
                    avatar_renk: color,
                    aktif: 1,
                    son_giris: null,
                    olusturulma_tarihi: nowSql(),
                });
                saveState(state);
                addFlash('success', 'Hesabınız başarıyla oluşturuldu! Şimdi giriş yapabilirsiniz.');
                navigate('giris');
            },
        },
            el('div', { className: 'field' }, el('label', { for: 'ad_soyad' }, 'Ad Soyad ', el('span', { 'aria-hidden': 'true' }, '*')), nameIn),
            el('div', { className: 'field' }, el('label', { for: 'reg_eposta' }, 'Kurumsal E-posta ', el('span', { 'aria-hidden': 'true' }, '*')), emailIn),
            el('div', { className: 'form-row-2' },
                el('div', { className: 'field' }, el('label', { for: 'departman' }, 'Departman ', el('span', { 'aria-hidden': 'true' }, '*')), depSel),
                el('div', { className: 'field' }, el('label', { for: 'unvan' }, 'Görev Unvanı ', el('span', { 'aria-hidden': 'true' }, '*')), unvanIn)
            ),
            el('div', { className: 'field' },
                el('label', { for: 'reg_password' }, 'Şifre ', el('span', { 'aria-hidden': 'true' }, '*')),
                el('span', { className: 'hint' }, 'En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.'),
                el('div', { className: 'password-input-wrap' }, pwdIn, pwdToggle)
            ),
            el('button', { type: 'submit', className: 'btn btn-primary btn-block btn-lg' }, 'Hesabı Oluştur')
        );

        const showcase = el('section', { className: 'auth-showcase', 'aria-label': 'Kayıt bilgilendirmesi' },
            el('div', { className: 'showcase-header' },
                el('span', { className: 'brand-logo brand-logo-lg', 'aria-hidden': 'true' }, iconBrand(28)),
                el('div', {}, el('strong', { className: 'showcase-brand-title' }, 'FlowDesk Kurumsal'), el('span', { className: 'showcase-brand-sub' }, 'Ekip Üyesi Kayıt Portalı'))
            ),
            el('div', { className: 'showcase-hero' },
                el('span', { className: 'showcase-kicker' }, 'Rol Tabanlı Erişim Yönetimi'),
                el('h1', {}, 'Ekibinize katılın, iş yükünüzü şeffaf yönetin.'),
                el('p', {}, 'Yeni kayıtlar güvenlik politikası gereği varsayılan olarak ', el('strong', {}, 'Kullanıcı (Ekip Üyesi)'), ' rolü ile açılır. Yönetici yetkileri sistem yöneticisi tarafından atanır.')
            ),
            el('div', { className: 'showcase-workflow showcase-workflow-compact', 'aria-hidden': 'true' },
                el('div', { className: 'wf-column' }, el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-todo' }), el('span', {}, 'Planlama')), el('div', { className: 'wf-card' }, el('span', { className: 'wf-code' }, 'ADIM 01'), el('strong', {}, 'Kurumsal Hesap Kaydı'), el('span', { className: 'wf-meta' }, 'Doğrulanmış e-posta'))),
                el('div', { className: 'wf-column wf-column-active' }, el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-progress dot-live' }), el('span', {}, 'Atama')), el('div', { className: 'wf-card wf-card-moving' }, el('span', { className: 'wf-code' }, 'ADIM 02'), el('strong', {}, 'Departman ve Rol Eşleme'), el('div', { className: 'wf-progress-track' }, el('span', { className: 'wf-progress-fill' })), el('span', { className: 'wf-meta' }, 'Varsayılan: Kullanıcı'))),
                el('div', { className: 'wf-column' }, el('div', { className: 'wf-col-head' }, el('span', { className: 'dot dot-done' }), el('span', {}, 'Aktif')), el('div', { className: 'wf-card wf-card-done' }, el('span', { className: 'wf-code' }, 'ADIM 03'), el('strong', {}, 'Pano Erişimi Hazır'), el('span', { className: 'wf-meta' }, 'Görev & yorum yetkisi')))
            ),
            el('div', { className: 'showcase-status-bar' }, el('span', {}, 'v2.4'), el('span', { className: 'status-sep' }, '•'), el('span', {}, 'Ekip Kayıt Portalı'), el('span', { className: 'status-sep' }, '•'), el('span', {}, 'Güvenli Oturum'))
        );

        const panel = el('main', { className: 'auth-panel' },
            el('div', { className: 'auth-toolbar' }, makeThemeToggleBtn(17)),
            el('div', { className: 'auth-card' },
                el('div', { className: 'auth-card-header' }, el('h2', {}, 'Yeni Hesap Oluştur'), el('p', {}, 'Bilgilerinizi eksiksiz doldurarak çalışma alanına katılın.')),
                errBox,
                form,
                el('p', { className: 'auth-switch' }, 'Zaten hesabınız var mı? ', el('a', { href: '#giris', onClick: (e) => { e.preventDefault(); navigate('giris'); } }, 'Giriş Sayfasına Dönün'))
            )
        );

        appRoot.replaceChildren(el('div', { className: 'auth-layout' }, showcase, panel));
    }

    // ========================================================================
    // APP SHELL (includes/header.php)
    // ========================================================================
    function renderAppShell(user, activeNav, pageTitle, pageSubtitle, headerActionNode, contentNodes, pageFlashes) {
        document.body.className = '';
        document.title = `${pageTitle} — FlowDesk Kurumsal Kanban`;

        const activeTasksCount = state.tasks.filter((t) => t.durum !== 'done').length;
        const activeProjectsCount = state.projects.filter((p) => p.durum === 'aktif').length;
        const usersCount = state.users.length;

        const backdrop = el('div', { className: 'sidebar-backdrop', id: 'sidebarBackdrop', hidden: true });
        const sidebar = el('aside', { className: 'app-sidebar', id: 'appSidebar', 'aria-label': 'Ana gezinme menüsü' });

        function toggleSidebar(open) {
            sidebar.classList.toggle('is-open', open);
            backdrop.hidden = !open;
        }
        backdrop.addEventListener('click', () => toggleSidebar(false));

        function navLink(key, label, badge = null, isAdminBadge = false) {
            return el('a', {
                href: `#${key}`,
                className: `nav-item${activeNav === key ? ' is-active' : ''}`,
                'aria-current': activeNav === key ? 'page' : null,
                onClick: (e) => {
                    e.preventDefault();
                    toggleSidebar(false);
                    navigate(key);
                },
            },
                iconNav(key),
                el('span', {}, label),
                badge !== null ? el('span', { className: `nav-badge${isAdminBadge ? ' nav-badge-admin' : ''}` }, String(badge)) : null
            );
        }

        sidebar.append(
            el('div', { className: 'sidebar-brand' },
                el('a', { href: '#kanban', className: 'brand-link', onClick: (e) => { e.preventDefault(); navigate('kanban'); } },
                    el('span', { className: 'brand-logo', 'aria-hidden': 'true' }, iconBrand(26)),
                    el('span', { className: 'brand-text' }, el('strong', {}, 'FlowDesk'), el('small', {}, 'Kurumsal Verimlilik'))
                ),
                el('button', { type: 'button', className: 'icon-btn sidebar-close-btn', 'aria-label': 'Menüyü kapat', onClick: () => toggleSidebar(false) }, '×')
            ),
            el('nav', { className: 'sidebar-nav' },
                el('div', { className: 'nav-group-label' }, 'Çalışma Alanı'),
                navLink('kanban', 'Kanban Panosu', activeTasksCount),
                navLink('projeler', 'Projeler & Analitik', activeProjectsCount),
                navLink('hareketler', 'Hareket Geçmişi'),
                isAdmin(user) ? el('div', { className: 'nav-group-label' }, 'Yönetim (Admin)') : null,
                isAdmin(user) ? navLink('kullanicilar', 'Ekip & Yetkiler', usersCount, true) : null,
                el('div', { className: 'nav-group-label' }, 'Hesap'),
                navLink('profil', 'Profil & Güvenlik')
            ),
            el('div', { className: 'sidebar-footer' },
                el('div', { className: 'user-card' },
                    el('span', { className: 'avatar', style: { '--avatar-bg': user.avatar_renk || '#4f46e5' } }, userInitials(user.ad_soyad)),
                    el('div', { className: 'user-meta' },
                        el('strong', { className: 'user-name' }, user.ad_soyad),
                        el('span', { className: 'user-sub' }, user.unvan || user.departman),
                        el('span', { className: `role-pill ${user.rol === 'admin' ? 'role-admin' : 'role-user'}` }, user.rol === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı')
                    )
                ),
                el('div', { className: 'logout-form', style: { display: 'flex', flexDirection: 'column', gap: '6px' } },
                    el('button', {
                        type: 'button',
                        className: 'btn btn-ghost btn-logout',
                        title: 'Güvenli Çıkış Yap',
                        onClick: () => {
                            setCurrentUser(null);
                            addFlash('info', 'Oturumunuz güvenli bir şekilde sonlandırıldı.');
                            navigate('giris');
                        },
                    }, iconSmall('logout'), el('span', {}, 'Güvenli Çıkış')),
                    el('button', {
                        type: 'button',
                        className: 'btn btn-ghost btn-sm',
                        style: { width: '100%', fontSize: '0.76rem', opacity: '0.8' },
                        title: 'Demo verilerini başlangıç durumuna döndür',
                        onClick: () => {
                            state = createSeedState();
                            saveState(state);
                            setCurrentUser(null);
                            addFlash('info', 'Demo verileri başlangıç durumuna sıfırlandı.');
                            navigate('giris');
                        },
                    }, 'Demo Verilerini Sıfırla')
                )
            )
        );

        const topbar = el('header', { className: 'app-topbar' },
            el('div', { className: 'topbar-left' },
                el('button', { type: 'button', className: 'icon-btn mobile-menu-btn', 'aria-label': 'Menüyü aç', onClick: () => toggleSidebar(true) }, iconSmall('menu')),
                el('div', { className: 'page-heading' }, el('h1', {}, pageTitle), el('p', {}, pageSubtitle))
            ),
            el('div', { className: 'topbar-right' },
                el('span', { className: 'date-chip', 'aria-label': 'Bugünün tarihi' }, iconSmall('calendar'), formatDateTr(todayYmd(0))),
                makeThemeToggleBtn(18),
                headerActionNode
            )
        );

        const flashStack = pageFlashes.length > 0
            ? el('div', { className: 'flash-stack', role: 'status', 'aria-live': 'polite' },
                pageFlashes.map((f) => {
                    const alertNode = el('div', { className: `flash-alert flash-${f.type}` },
                        el('span', { className: 'flash-icon', 'aria-hidden': 'true' }, f.type === 'success' ? '✓' : (f.type === 'error' ? '!' : 'i')),
                        el('span', { className: 'flash-text' }, f.message),
                        el('button', { type: 'button', className: 'flash-close', 'aria-label': 'Bildirimi kapat', onClick: () => alertNode.remove() }, '×')
                    );
                    return alertNode;
                })
            )
            : null;

        const main = el('main', { className: 'app-content', id: 'mainContent' }, flashStack, contentNodes);
        const appMain = el('div', { className: 'app-main' }, topbar, main);
        appRoot.replaceChildren(el('div', { className: 'app-shell', id: 'appShell' }, backdrop, sidebar, appMain));
    }

    // ========================================================================
    // MODAL HELPERS
    // ========================================================================
    function wireDialogBackdrop(dlg) {
        dlg.addEventListener('click', (e) => {
            if (e.target !== dlg) return;
            const r = dlg.getBoundingClientRect();
            if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) {
                dlg.close();
            }
        });
    }

    // ========================================================================
    // VIEW 1: KANBAN PANOSU (index.php)
    // ========================================================================
    function renderKanbanView(user, pageFlashes) {
        const f = filters.kanban;
        const activeUsers = state.users.filter((u) => u.aktif === 1).sort((a, b) => a.ad_soyad.localeCompare(b.ad_soyad, 'tr'));

        const filteredTasks = state.tasks.filter((t) => {
            if (f.proje > 0 && t.proje_id !== f.proje) return false;
            if (f.oncelik && t.oncelik !== f.oncelik) return false;
            const targetAssignee = f.bana_atanan ? user.id : f.atanan;
            if (targetAssignee > 0 && t.atanan_id !== targetAssignee) return false;
            if (f.q) {
                const q = f.q.toLocaleLowerCase('tr-TR');
                const hay = `${t.baslik} ${t.aciklama || ''} ${t.etiket || ''}`.toLocaleLowerCase('tr-TR');
                if (!hay.includes(q)) return false;
            }
            return true;
        }).sort((a, b) => (a.sira_no - b.sira_no) || ((PRIORITY_WEIGHT[a.oncelik] || 9) - (PRIORITY_WEIGHT[b.oncelik] || 9)) || (b.id - a.id));

        const grouped = { todo: [], in_progress: [], done: [] };
        const hours = { todo: 0, in_progress: 0, done: 0 };
        let criticalOpen = 0;
        let overdueCount = 0;

        filteredTasks.forEach((t) => {
            if (grouped[t.durum]) {
                grouped[t.durum].push(t);
                hours[t.durum] += Number(t.tahmini_saat || 0);
            }
            if (t.oncelik === 'kritik' && t.durum !== 'done') criticalOpen++;
            if (dueDateState(t.son_tarih, t.durum) === 'overdue') overdueCount++;
        });

        const total = filteredTasks.length;
        const doneCount = grouped.done.length;
        const rate = total > 0 ? Math.round((doneCount / total) * 100) : 0;

        // Task Create / Edit Modal
        const taskDialog = el('dialog', { id: 'taskFormDialog', className: 'app-dialog', closedby: 'any', 'aria-labelledby': 'taskFormTitle' });
        wireDialogBackdrop(taskDialog);

        const tfTitle = el('h1', { id: 'taskFormTitle', className: 'dialog-title' }, 'Yeni Görev Oluştur');
        const tfProje = el('select', { id: 'tf_proje', required: true }, state.projects.map((p) => el('option', { value: String(p.id) }, `[${p.kod}] ${p.baslik}`)));
        const tfAtanan = el('select', { id: 'tf_atanan' },
            el('option', { value: '' }, '-- Henüz Atanmadı --'),
            activeUsers.map((u) => el('option', { value: String(u.id) }, `${u.ad_soyad} (${u.departman})`))
        );
        const tfBaslik = el('input', { type: 'text', id: 'tf_baslik', minlength: 3, maxlength: 180, placeholder: 'Örn: Müşteri Fatura API Önbellekleme Geliştirmesi', required: true });
        const tfAciklama = el('textarea', { id: 'tf_aciklama', rows: 3, maxlength: 2000, placeholder: 'Görevin kapsamını, teknik gereksinimlerini veya teslim kriterlerini belirtin...' });
        const tfDurum = el('select', { id: 'tf_durum', required: true },
            el('option', { value: 'todo' }, 'Yapılacaklar'),
            el('option', { value: 'in_progress' }, 'Yapılıyor'),
            el('option', { value: 'done' }, 'Tamamlandı')
        );
        const tfOncelik = el('select', { id: 'tf_oncelik', required: true },
            el('option', { value: 'dusuk' }, 'Düşük'),
            el('option', { value: 'orta', selected: true }, 'Orta'),
            el('option', { value: 'yuksek' }, 'Yüksek'),
            el('option', { value: 'kritik' }, 'Kritik')
        );
        const tfEtiket = el('input', { type: 'text', id: 'tf_etiket', value: 'Genel', maxlength: 50, placeholder: 'Örn: Backend' });
        const tfSaat = el('input', { type: 'number', id: 'tf_saat', value: '4.0', min: '0.5', max: '500', step: '0.5', required: true });
        const tfTarih = el('input', { type: 'date', id: 'tf_tarih', value: todayYmd(5) });
        const tfSubtasks = el('textarea', { id: 'tf_subtasks', rows: 3, placeholder: 'Veritabanı sorgularını hazırla\nBirim testlerini çalıştır\nDokümantasyonu güncelle' });
        const tfSubGroup = el('div', { className: 'field', id: 'tf_subtasks_group' }, el('label', { for: 'tf_subtasks' }, 'Başlangıç Alt Görevleri (Opsiyonel — Her satıra bir adım)'), tfSubtasks);
        const tfSubmit = el('button', { type: 'submit', className: 'btn btn-primary' }, 'Görevi Kaydet');
        let editingTaskId = 0;

        function openCreateTask(defaultStatus = 'todo') {
            editingTaskId = 0;
            tfTitle.textContent = 'Yeni Görev Oluştur';
            tfBaslik.value = '';
            tfAciklama.value = '';
            tfProje.value = String(f.proje > 0 ? f.proje : (state.projects[0]?.id || 1));
            tfAtanan.value = '';
            tfDurum.value = defaultStatus;
            tfOncelik.value = 'orta';
            tfEtiket.value = 'Genel';
            tfSaat.value = '4.0';
            tfTarih.value = todayYmd(5);
            tfSubtasks.value = '';
            tfSubGroup.hidden = false;
            tfSubmit.textContent = 'Görevi Oluştur';
            taskDialog.showModal();
            tfBaslik.focus();
        }

        function openEditTask(task) {
            editingTaskId = task.id;
            tfTitle.textContent = 'Görevi Düzenle';
            tfProje.value = String(task.proje_id);
            tfAtanan.value = task.atanan_id ? String(task.atanan_id) : '';
            tfBaslik.value = task.baslik;
            tfAciklama.value = task.aciklama || '';
            tfDurum.value = task.durum;
            tfOncelik.value = task.oncelik;
            tfEtiket.value = task.etiket || 'Genel';
            tfSaat.value = String(task.tahmini_saat || 2);
            tfTarih.value = task.son_tarih || '';
            tfSubGroup.hidden = true;
            tfSubmit.textContent = 'Değişiklikleri Kaydet';
            taskDialog.showModal();
            tfBaslik.focus();
        }

        taskDialog.append(
            el('div', { className: 'dialog-header' }, tfTitle, el('button', { type: 'button', className: 'icon-btn', 'aria-label': 'Pencereyi kapat', onClick: () => taskDialog.close() }, '×')),
            el('form', {
                className: 'dialog-body stack-form',
                onSubmit: (e) => {
                    e.preventDefault();
                    const baslik = tfBaslik.value.trim();
                    const saat = Number(tfSaat.value);
                    if (baslik.length < 3 || Number.isNaN(saat) || saat < 0.5 || saat > 500) {
                        showToast('Görev başlığı (en az 3 karakter) veya süre geçerli değil.', true);
                        return;
                    }
                    const now = nowSql();
                    const projeId = Number(tfProje.value);
                    const atananId = tfAtanan.value ? Number(tfAtanan.value) : null;
                    const durum = tfDurum.value;
                    const oncelik = tfOncelik.value;
                    const etiket = tfEtiket.value.trim() || 'Genel';
                    const aciklama = tfAciklama.value.trim();
                    const sonTarih = tfTarih.value || null;

                    if (editingTaskId === 0) {
                        const maxOrder = state.tasks.filter((x) => x.durum === durum).reduce((m, x) => Math.max(m, x.sira_no), 0);
                        const newId = state.nextIds.tasks++;
                        state.tasks.push({
                            id: newId,
                            proje_id: projeId,
                            atanan_id: atananId,
                            olusturan_id: user.id,
                            baslik,
                            aciklama,
                            durum,
                            oncelik,
                            etiket,
                            tahmini_saat: Math.round(saat * 10) / 10,
                            son_tarih: sonTarih,
                            sira_no: maxOrder + 1,
                            tamamlanma_tarihi: durum === 'done' ? now : null,
                            olusturulma_tarihi: now,
                            guncellenme_tarihi: now,
                        });
                        tfSubtasks.value.split(/\r?\n/).slice(0, 15).forEach((line) => {
                            const clean = line.trim().slice(0, 200);
                            if (clean.length >= 2) {
                                state.subtasks.push({ id: state.nextIds.subtasks++, gorev_id: newId, baslik: clean, tamamlandi: 0 });
                            }
                        });
                        logActivity(newId, user.id, 'olusturuldu', null, durum, `"${baslik}" görevi "${STATUS_META[durum].title}" sütununda oluşturuldu.`);
                        addFlash('success', 'Yeni görev başarıyla oluşturuldu ve Kanban panosuna eklendi.');
                    } else {
                        const existing = state.tasks.find((x) => x.id === editingTaskId);
                        if (!existing || !canModifyTask(existing, user)) {
                            showToast('Bu görevi düzenleme yetkiniz bulunmuyor.', true);
                            return;
                        }
                        const oldStatus = existing.durum;
                        const oldAssignee = existing.atanan_id;
                        existing.proje_id = projeId;
                        existing.atanan_id = atananId;
                        existing.baslik = baslik;
                        existing.aciklama = aciklama;
                        existing.durum = durum;
                        existing.oncelik = oncelik;
                        existing.etiket = etiket;
                        existing.tahmini_saat = Math.round(saat * 10) / 10;
                        existing.son_tarih = sonTarih;
                        existing.tamamlanma_tarihi = durum === 'done' ? (existing.tamamlanma_tarihi || now) : null;
                        existing.guncellenme_tarihi = now;

                        if (oldStatus !== durum) {
                            logActivity(existing.id, user.id, 'durum_degisti', oldStatus, durum, `Görev durumu "${STATUS_META[oldStatus].title}" sütunundan "${STATUS_META[durum].title}" sütununa güncellendi.`);
                        } else if (oldAssignee !== atananId) {
                            logActivity(existing.id, user.id, 'atama_degisti', oldStatus, durum, 'Görev sorumlusu ve detayları güncellendi.');
                        } else {
                            logActivity(existing.id, user.id, 'guncellendi', oldStatus, durum, `"${baslik}" görev bilgileri güncellendi.`);
                        }
                        addFlash('success', 'Görev bilgileri başarıyla güncellendi.');
                    }
                    saveState(state);
                    taskDialog.close();
                    render();
                },
            },
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'tf_proje' }, 'Bağlı Proje ', el('span', { 'aria-hidden': 'true' }, '*')), tfProje),
                    el('div', { className: 'field' }, el('label', { for: 'tf_atanan' }, 'Sorumlu Ekip Üyesi'), tfAtanan)
                ),
                el('div', { className: 'field' }, el('label', { for: 'tf_baslik' }, 'Görev Başlığı ', el('span', { 'aria-hidden': 'true' }, '*')), tfBaslik),
                el('div', { className: 'field' }, el('label', { for: 'tf_aciklama' }, 'Detaylı Açıklama & Kabul Kriterleri'), tfAciklama),
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'tf_durum' }, 'Kanban Sütunu ', el('span', { 'aria-hidden': 'true' }, '*')), tfDurum),
                    el('div', { className: 'field' }, el('label', { for: 'tf_oncelik' }, 'Öncelik Seviyesi ', el('span', { 'aria-hidden': 'true' }, '*')), tfOncelik)
                ),
                el('div', { className: 'form-row-3' },
                    el('div', { className: 'field' }, el('label', { for: 'tf_etiket' }, 'Kategori / Etiket'), tfEtiket),
                    el('div', { className: 'field' }, el('label', { for: 'tf_saat' }, 'Tahmini Efor (Saat) ', el('span', { 'aria-hidden': 'true' }, '*')), tfSaat),
                    el('div', { className: 'field' }, el('label', { for: 'tf_tarih' }, 'Son Teslim Tarihi'), tfTarih)
                ),
                tfSubGroup,
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-ghost', onClick: () => taskDialog.close() }, 'Vazgeç'),
                    tfSubmit
                )
            )
        );

        // Task Delete Modal
        const deleteDialog = el('dialog', { id: 'deleteTaskDialog', className: 'app-dialog app-dialog-sm', closedby: 'any', 'aria-labelledby': 'delDialogTitle' });
        wireDialogBackdrop(deleteDialog);
        let deletingTaskId = 0;
        const delTitleStrong = el('strong', {}, 'Seçili görev');

        function openDeleteTask(task) {
            deletingTaskId = task.id;
            delTitleStrong.textContent = task.baslik;
            deleteDialog.showModal();
        }

        deleteDialog.append(
            el('div', { className: 'dialog-header' },
                el('h1', { id: 'delDialogTitle', className: 'dialog-title' }, 'Görevi Kalıcı Olarak Sil'),
                el('button', { type: 'button', className: 'icon-btn', 'aria-label': 'Pencereyi kapat', onClick: () => deleteDialog.close() }, '×')
            ),
            el('div', { className: 'dialog-body stack-form' },
                el('p', { className: 'confirm-text' }, delTitleStrong, ' kaydını, alt görevlerini ve hareket geçmişini silmek istediğinize emin misiniz? Bu işlem geri alınamaz.'),
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-secondary', onClick: () => deleteDialog.close() }, 'Vazgeç'),
                    el('button', {
                        type: 'button',
                        className: 'btn btn-danger',
                        onClick: () => {
                            const target = state.tasks.find((x) => x.id === deletingTaskId);
                            if (target && canDeleteTask(target, user)) {
                                state.tasks = state.tasks.filter((x) => x.id !== deletingTaskId);
                                state.subtasks = state.subtasks.filter((x) => x.gorev_id !== deletingTaskId);
                                state.comments = state.comments.filter((x) => x.gorev_id !== deletingTaskId);
                                state.activities = state.activities.filter((x) => x.gorev_id !== deletingTaskId);
                                saveState(state);
                                addFlash('success', `"${target.baslik}" görevi kalıcı olarak silindi.`);
                            }
                            deleteDialog.close();
                            render();
                        },
                    }, 'Evet, Görevi Sil')
                )
            )
        );

        // Task Detail Modal (Subtasks + Comments + Activity Timeline)
        const detailDialog = el('dialog', { id: 'taskDetailDialog', className: 'app-dialog app-dialog-wide', closedby: 'any', 'aria-labelledby': 'detailTitle' });
        wireDialogBackdrop(detailDialog);

        function openTaskDetail(taskId) {
            const task = state.tasks.find((t) => t.id === taskId);
            if (!task) return;
            activeDetailTaskId = taskId;
            const prj = state.projects.find((p) => p.id === task.proje_id);
            const assignee = state.users.find((u) => u.id === task.atanan_id);
            const creator = state.users.find((u) => u.id === task.olusturan_id);
            const canMod = canModifyTask(task, user);
            const subs = state.subtasks.filter((s) => s.gorev_id === taskId);
            const comms = state.comments.filter((c) => c.gorev_id === taskId).sort((a, b) => b.id - a.id);
            const acts = state.activities.filter((a) => a.gorev_id === taskId).sort((a, b) => b.id - a.id);
            const doneSubCount = subs.filter((s) => s.tamamlandi === 1).length;

            const newSubInput = el('input', { type: 'text', maxlength: 200, placeholder: 'Yeni bir alt adım ekleyin...', required: true });
            const newCommentInput = el('textarea', { rows: 2, maxlength: 1000, placeholder: 'İlerleme notu veya teknik geri bildirim yazın...', required: true });

            detailDialog.replaceChildren(
                el('div', { className: 'dialog-header' },
                    el('div', { className: 'detail-header-badges' },
                        el('span', { className: 'project-chip', style: { '--prj-color': prj ? prj.renk : '#4f46e5' } }, prj ? prj.kod : 'PRJ'),
                        el('span', { className: `priority-pill priority-${task.oncelik}` }, `${PRIORITY_LABELS[task.oncelik]} Öncelik`),
                        el('span', { className: `status-pill status-${task.durum}` }, STATUS_META[task.durum].title)
                    ),
                    el('button', { type: 'button', className: 'icon-btn', 'aria-label': 'Detay penceresini kapat', onClick: () => detailDialog.close() }, '×')
                ),
                el('div', { className: 'dialog-body detail-grid' },
                    el('div', { className: 'detail-main-col' },
                        el('h1', { id: 'detailTitle', className: 'detail-task-title' }, task.baslik),
                        el('p', { className: 'detail-desc' }, task.aciklama || 'Bu görev için ek açıklama girilmemiş.'),
                        el('section', { className: 'detail-section' },
                            el('div', { className: 'detail-sec-head' },
                                el('h2', {}, 'Alt Görev Kontrol Listesi'),
                                el('span', { className: 'nav-badge' }, `${doneSubCount}/${subs.length}`)
                            ),
                            el('ul', { className: 'subtask-list' },
                                subs.length === 0
                                    ? el('li', { className: 'hint' }, 'Bu görev için henüz alt kontrol adımı eklenmemiş.')
                                    : subs.map((sub) => {
                                        const chk = el('input', {
                                            type: 'checkbox',
                                            checked: sub.tamamlandi === 1,
                                            disabled: !canMod,
                                            onChange: () => {
                                                sub.tamamlandi = chk.checked ? 1 : 0;
                                                logActivity(task.id, user.id, 'alt_gorev', task.durum, task.durum, `Alt görev "${sub.baslik}" ${sub.tamamlandi ? 'tamamlandı' : 'yeniden açıldı'}.`);
                                                saveState(state);
                                                openTaskDetail(taskId);
                                            },
                                        });
                                        return el('li', { className: `subtask-item${sub.tamamlandi ? ' is-done' : ''}` },
                                            el('label', {}, chk, el('span', {}, sub.baslik)),
                                            canMod ? el('button', {
                                                type: 'button', className: 'card-icon-btn card-icon-danger', title: 'Alt görevi sil',
                                                onClick: () => {
                                                    state.subtasks = state.subtasks.filter((x) => x.id !== sub.id);
                                                    saveState(state);
                                                    openTaskDetail(taskId);
                                                },
                                            }, '×') : null
                                        );
                                    })
                            ),
                            canMod ? el('form', {
                                className: 'inline-add-form',
                                onSubmit: (e) => {
                                    e.preventDefault();
                                    const val = newSubInput.value.trim();
                                    if (val.length < 2) return;
                                    state.subtasks.push({ id: state.nextIds.subtasks++, gorev_id: taskId, baslik: val, tamamlandi: 0 });
                                    logActivity(taskId, user.id, 'alt_gorev', task.durum, task.durum, `Yeni alt görev eklendi: "${val}".`);
                                    saveState(state);
                                    showToast('Alt görev eklendi.');
                                    openTaskDetail(taskId);
                                },
                            }, newSubInput, el('button', { type: 'submit', className: 'btn btn-secondary btn-sm' }, 'Ekle')) : null
                        ),
                        el('section', { className: 'detail-section' },
                            el('div', { className: 'detail-sec-head' }, el('h2', {}, 'Ekip Yorumları & Notlar')),
                            el('form', {
                                className: 'comment-form',
                                onSubmit: (e) => {
                                    e.preventDefault();
                                    const val = newCommentInput.value.trim();
                                    if (val.length < 2) return;
                                    state.comments.push({ id: state.nextIds.comments++, gorev_id: taskId, kullanici_id: user.id, yorum: val, olusturulma_tarihi: nowSql() });
                                    logActivity(taskId, user.id, 'yorum_eklendi', task.durum, task.durum, 'Göreve yeni bir ilerleme notu eklendi.');
                                    saveState(state);
                                    showToast('Yorum kaydedildi.');
                                    openTaskDetail(taskId);
                                },
                            },
                                newCommentInput,
                                el('div', { className: 'comment-form-actions' }, el('button', { type: 'submit', className: 'btn btn-primary btn-sm' }, 'Yorum Gönder'))
                            ),
                            el('div', { className: 'comment-list' },
                                comms.length === 0
                                    ? el('p', { className: 'hint' }, 'Henüz yorum yazılmamış. İlk teknik notu siz ekleyebilirsiniz.')
                                    : comms.map((c) => {
                                        const author = state.users.find((u) => u.id === c.kullanici_id);
                                        const canDelC = isAdmin(user) || c.kullanici_id === user.id;
                                        return el('article', { className: 'comment-card' },
                                            el('div', { className: 'comment-head' },
                                                el('div', { className: 'user-inline' },
                                                    el('span', { className: 'avatar avatar-xs', style: { '--avatar-bg': author ? author.avatar_renk : '#64748b' } }, userInitials(author ? author.ad_soyad : 'KU')),
                                                    el('strong', {}, author ? author.ad_soyad : 'Kullanıcı')
                                                ),
                                                el('div', { className: 'user-inline' },
                                                    el('small', { className: 'hint' }, formatDateTr(c.olusturulma_tarihi, true)),
                                                    canDelC ? el('button', {
                                                        type: 'button', className: 'card-icon-btn card-icon-danger', title: 'Yorumu sil',
                                                        onClick: () => {
                                                            state.comments = state.comments.filter((x) => x.id !== c.id);
                                                            saveState(state);
                                                            openTaskDetail(taskId);
                                                        },
                                                    }, '×') : null
                                                )
                                            ),
                                            el('p', { className: 'comment-body' }, c.yorum)
                                        );
                                    })
                            )
                        )
                    ),
                    el('aside', { className: 'detail-side-col' },
                        el('div', { className: 'meta-box' },
                            el('h2', {}, 'Görev Künyesi'),
                            el('dl', { className: 'meta-dl' },
                                el('div', {}, el('dt', {}, 'Proje'), el('dd', {}, prj ? prj.baslik : '-')),
                                el('div', {}, el('dt', {}, 'Sorumlu'), el('dd', {}, assignee ? assignee.ad_soyad : 'Atanmadı')),
                                el('div', {}, el('dt', {}, 'Oluşturan'), el('dd', {}, creator ? creator.ad_soyad : '-')),
                                el('div', {}, el('dt', {}, 'Kategori'), el('dd', {}, `#${task.etiket || 'Genel'}`)),
                                el('div', {}, el('dt', {}, 'Tahmini Süre'), el('dd', {}, `${formatHours(task.tahmini_saat)} Saat`)),
                                el('div', {}, el('dt', {}, 'Son Tarih'), el('dd', {}, formatDateTr(task.son_tarih))),
                                el('div', {}, el('dt', {}, 'Oluşturulma'), el('dd', {}, formatDateTr(task.olusturulma_tarihi, true)))
                            )
                        ),
                        el('div', { className: 'meta-box' },
                            el('h2', {}, 'Hareket & Geçiş Kayıtları'),
                            el('ol', { className: 'activity-timeline' },
                                acts.map((act) => {
                                    const actor = state.users.find((u) => u.id === act.kullanici_id);
                                    return el('li', { className: 'activity-item' },
                                        el('strong', {}, `${actor ? actor.ad_soyad : 'Sistem'} • ${ACTION_LABELS[act.islem_tipi] || act.islem_tipi}`),
                                        el('span', {}, act.aciklama),
                                        el('small', {}, formatDateTr(act.olusturulma_tarihi, true))
                                    );
                                })
                            )
                        )
                    )
                )
            );
            if (!detailDialog.open) detailDialog.showModal();
        }

        detailDialog.addEventListener('close', () => {
            if (activeDetailTaskId) {
                activeDetailTaskId = 0;
                render();
            }
        });

        // KPI Grid
        const kpiGrid = el('section', { className: 'kpi-grid', 'aria-label': 'Pano verimlilik özeti' },
            el('article', { className: 'kpi-card kpi-card-highlight' },
                el('div', { className: 'kpi-top' }, el('span', { className: 'kpi-label' }, 'Genel Tamamlanma'), el('span', { className: 'kpi-badge', id: 'kpiTotalBadge' }, `${total} Görev`)),
                el('div', { className: 'kpi-progress-row' },
                    el('strong', { className: 'kpi-value', id: 'kpiRateValue' }, `%${rate}`),
                    el('div', { className: 'progress-track', 'aria-hidden': 'true' }, el('div', { className: 'progress-fill', id: 'kpiRateFill', style: { width: `${rate}%` } }))
                ),
                el('span', { className: 'kpi-foot' }, 'Verimlilik & teslimat oranı')
            ),
            el('article', { className: 'kpi-card' },
                el('div', { className: 'kpi-top' }, el('span', { className: 'kpi-label' }, 'Yapılacaklar'), el('span', { className: 'dot dot-todo', 'aria-hidden': 'true' })),
                el('strong', { className: 'kpi-value kpi-todo', id: 'kpiTodoCount' }, String(grouped.todo.length)),
                el('span', { className: 'kpi-foot' }, `${formatHours(hours.todo)} saat planlanan efor`)
            ),
            el('article', { className: 'kpi-card' },
                el('div', { className: 'kpi-top' }, el('span', { className: 'kpi-label' }, 'Yapılıyor (Aktif)'), el('span', { className: 'dot dot-progress dot-live', 'aria-hidden': 'true' })),
                el('strong', { className: 'kpi-value kpi-progress', id: 'kpiProgressCount' }, String(grouped.in_progress.length)),
                el('span', { className: 'kpi-foot' }, `${formatHours(hours.in_progress)} saat aktif iş yükü`)
            ),
            el('article', { className: 'kpi-card' },
                el('div', { className: 'kpi-top' }, el('span', { className: 'kpi-label' }, 'Tamamlandı'), el('span', { className: 'dot dot-done', 'aria-hidden': 'true' })),
                el('strong', { className: 'kpi-value kpi-done', id: 'kpiDoneCount' }, String(doneCount)),
                el('span', { className: 'kpi-foot' },
                    criticalOpen > 0 ? el('span', { className: 'text-danger' }, `${criticalOpen} kritik açık görev`)
                        : overdueCount > 0 ? el('span', { className: 'text-warning' }, `${overdueCount} geciken teslim`)
                            : 'Tüm kritik hedefler yolunda'
                )
            )
        );

        // Filter Bar
        const qIn = el('input', { type: 'search', id: 'filter_q', value: f.q, placeholder: 'Başlık, açıklama veya etiket ara...', spellcheck: 'false', enterkeyhint: 'search' });
        const prjSel = el('select', { id: 'filter_proje', 'aria-label': 'Proje filtresi' },
            el('option', { value: '0', selected: f.proje === 0 }, 'Tüm Projeler'),
            state.projects.map((p) => el('option', { value: String(p.id), selected: f.proje === p.id }, `[${p.kod}] ${p.baslik}`))
        );
        const prioSel = el('select', { id: 'filter_oncelik', 'aria-label': 'Öncelik filtresi' },
            el('option', { value: '', selected: f.oncelik === '' }, 'Tüm Öncelikler'),
            el('option', { value: 'kritik', selected: f.oncelik === 'kritik' }, 'Kritik Öncelik'),
            el('option', { value: 'yuksek', selected: f.oncelik === 'yuksek' }, 'Yüksek Öncelik'),
            el('option', { value: 'orta', selected: f.oncelik === 'orta' }, 'Orta Öncelik'),
            el('option', { value: 'dusuk', selected: f.oncelik === 'dusuk' }, 'Düşük Öncelik')
        );
        const usrSel = el('select', { id: 'filter_atanan', 'aria-label': 'Sorumlu kişi filtresi' },
            el('option', { value: '0', selected: !f.bana_atanan && f.atanan === 0 }, 'Tüm Ekip Üyeleri'),
            activeUsers.map((u) => el('option', { value: String(u.id), selected: !f.bana_atanan && f.atanan === u.id }, u.ad_soyad))
        );
        const mineChk = el('input', { type: 'checkbox', checked: f.bana_atanan });
        const hasFilter = Boolean(f.q || f.proje > 0 || f.oncelik || f.atanan > 0 || f.bana_atanan);

        const filterBar = el('search', { className: 'filter-bar', 'aria-label': 'Kanban görev filtreleme' },
            el('form', {
                className: 'filter-form',
                onSubmit: (e) => {
                    e.preventDefault();
                    filters.kanban = {
                        q: qIn.value.trim(),
                        proje: Number(prjSel.value || 0),
                        oncelik: prioSel.value,
                        atanan: Number(usrSel.value || 0),
                        bana_atanan: mineChk.checked,
                    };
                    render();
                },
            },
                el('div', { className: 'filter-search-wrap' }, iconSmall('search'), qIn, el('kbd', { className: 'kbd-hint', 'aria-hidden': 'true' }, '/')),
                el('div', { className: 'filter-select-group' },
                    prjSel, prioSel, usrSel,
                    el('label', { className: 'filter-check-pill' }, mineChk, el('span', {}, 'Bana Atananlar'))
                ),
                el('div', { className: 'filter-actions' },
                    el('button', { type: 'submit', className: 'btn btn-secondary' }, 'Filtrele'),
                    hasFilter ? el('button', {
                        type: 'button', className: 'btn btn-ghost',
                        onClick: () => {
                            filters.kanban = { q: '', proje: 0, oncelik: '', atanan: 0, bana_atanan: false };
                            render();
                        },
                    }, 'Temizle') : null
                )
            )
        );

        // Move task helper (used by quick arrows + drag-and-drop)
        function moveTaskToStatus(taskId, newStatus, orderedIds = null) {
            const task = state.tasks.find((t) => t.id === taskId);
            if (!task || !canModifyTask(task, user)) {
                showToast('Bu görevi taşıma yetkiniz bulunmuyor.', true);
                return false;
            }
            const oldStatus = task.durum;
            const now = nowSql();
            task.durum = newStatus;
            task.tamamlanma_tarihi = newStatus === 'done' ? (task.tamamlanma_tarihi || now) : null;
            task.guncellenme_tarihi = now;

            if (Array.isArray(orderedIds) && orderedIds.length > 0) {
                orderedIds.forEach((id, idx) => {
                    const t = state.tasks.find((x) => x.id === id);
                    if (t) t.sira_no = idx + 1;
                });
            }
            if (oldStatus !== newStatus) {
                logActivity(task.id, user.id, 'durum_degisti', oldStatus, newStatus, `Görev durumu "${STATUS_META[oldStatus].title}" sütunundan "${STATUS_META[newStatus].title}" sütununa taşındı.`);
            }
            saveState(state);
            const msg = oldStatus !== newStatus
                ? `"${task.baslik}" görevi ${STATUS_META[newStatus].title} sütununa taşındı.`
                : 'Görev sıralaması güncellendi.';
            showToast(msg);
            announce(msg);
            return true;
        }

        // Kanban Board
        const boardEl = el('section', { className: 'kanban-board', id: 'kanbanBoard', 'aria-label': 'Kanban görev sütunları' });

        ['todo', 'in_progress', 'done'].forEach((colKey) => {
            const col = STATUS_META[colKey];
            const colTasks = grouped[colKey];

            const listEl = el('div', { className: 'kanban-task-list', 'data-task-list': colKey },
                colTasks.map((task, idx) => {
                    const prj = state.projects.find((p) => p.id === task.proje_id);
                    const assignee = state.users.find((u) => u.id === task.atanan_id);
                    const assigneeName = assignee ? assignee.ad_soyad : 'Atanmadı';
                    const canMod = canModifyTask(task, user);
                    const canDel = canDeleteTask(task, user);
                    const dueSt = dueDateState(task.son_tarih, task.durum);
                    const subs = state.subtasks.filter((s) => s.gorev_id === task.id);
                    const subDone = subs.filter((s) => s.tamamlandi === 1).length;
                    const subPct = subs.length > 0 ? Math.round((subDone / subs.length) * 100) : 0;
                    const commCount = state.comments.filter((c) => c.gorev_id === task.id).length;

                    return el('article', {
                        className: `kanban-card priority-border-${task.oncelik}`,
                        'data-task-id': String(task.id),
                        'data-task-status': task.durum,
                        'data-can-modify': canMod ? '1' : '0',
                        style: { '--stagger': String(Math.min(idx, 6)) },
                    },
                        el('div', { className: 'card-top-row' },
                            el('div', { className: 'card-badges' },
                                canMod ? el('button', { type: 'button', className: 'drag-handle', 'data-drag-handle': '1', title: 'Sürükleyerek taşı', 'aria-label': `${task.baslik} görevini taşı` }, iconSmall('drag')) : null,
                                el('span', { className: 'project-chip', style: { '--prj-color': prj ? prj.renk : '#4f46e5' } }, prj ? prj.kod : 'PRJ'),
                                el('span', { className: `priority-pill priority-${task.oncelik}` }, PRIORITY_LABELS[task.oncelik])
                            ),
                            el('div', { className: 'card-quick-actions' },
                                el('button', { type: 'button', className: 'card-icon-btn', title: 'Detay, Alt Görevler ve Hareket Geçmişi', 'aria-label': `${task.baslik} detaylarını aç`, onClick: () => openTaskDetail(task.id) }, iconSmall('eye')),
                                canMod ? el('button', { type: 'button', className: 'card-icon-btn', title: 'Görevi Düzenle', 'aria-label': `${task.baslik} görevini düzenle`, onClick: () => openEditTask(task) }, iconSmall('edit')) : null,
                                canDel ? el('button', { type: 'button', className: 'card-icon-btn card-icon-danger', title: 'Görevi Sil', 'aria-label': `${task.baslik} görevini sil`, onClick: () => openDeleteTask(task) }, iconSmall('trash')) : null
                            )
                        ),
                        el('h3', { className: 'card-title' },
                            el('button', { type: 'button', className: 'card-title-btn', onClick: () => openTaskDetail(task.id) }, task.baslik)
                        ),
                        task.aciklama ? el('p', { className: 'card-desc' }, task.aciklama) : null,
                        el('div', { className: 'card-meta-tags' },
                            el('span', { className: 'meta-tag' }, `#${task.etiket || 'Genel'}`),
                            el('span', { className: 'meta-tag' }, `${formatHours(task.tahmini_saat)} sa`),
                            task.son_tarih ? el('span', { className: `meta-tag due-${dueSt}` }, `${dueSt === 'overdue' ? 'Gecikti: ' : ''}${formatDateTr(task.son_tarih)}`) : null
                        ),
                        subs.length > 0 ? el('div', { className: 'card-subtask-bar' },
                            el('div', { className: 'subbar-labels' }, el('span', {}, 'Alt Görevler'), el('strong', {}, `${subDone}/${subs.length}`)),
                            el('div', { className: 'progress-track progress-track-sm', 'aria-hidden': 'true' }, el('div', { className: 'progress-fill', style: { width: `${subPct}%` } }))
                        ) : null,
                        el('footer', { className: 'card-footer' },
                            el('div', { className: 'card-assignee', title: `Sorumlu: ${assigneeName}` },
                                el('span', { className: 'avatar avatar-xs', style: { '--avatar-bg': assignee ? assignee.avatar_renk : '#64748b' } }, userInitials(assigneeName)),
                                el('span', {}, assigneeName)
                            ),
                            el('div', { className: 'card-footer-right' },
                                commCount > 0 ? el('span', { className: 'comment-indicator', title: `${commCount} yorum` }, iconSmall('comment'), String(commCount)) : null,
                                canMod ? el('div', { className: 'step-move-group' },
                                    col.prev ? el('button', {
                                        type: 'button', className: 'step-move-btn', title: `${STATUS_META[col.prev].title} sütununa taşı`,
                                        'aria-label': `${STATUS_META[col.prev].title} sütununa taşı`,
                                        onClick: () => { if (moveTaskToStatus(task.id, col.prev)) render(); },
                                    }, '←') : null,
                                    col.next ? el('button', {
                                        type: 'button', className: 'step-move-btn', title: `${STATUS_META[col.next].title} sütununa taşı`,
                                        'aria-label': `${STATUS_META[col.next].title} sütununa taşı`,
                                        onClick: () => { if (moveTaskToStatus(task.id, col.next)) render(); },
                                    }, '→') : null
                                ) : null
                            )
                        )
                    );
                }),
                el('div', { className: 'kanban-empty-slot', 'data-empty-slot': colKey, hidden: colTasks.length > 0 },
                    el('p', {}, 'Bu sütunda görüntülenecek görev yok.'),
                    el('button', { type: 'button', className: 'btn btn-ghost btn-sm', onClick: () => openCreateTask(colKey) }, '+ İlk Görevi Ekle')
                )
            );

            boardEl.append(
                el('div', { className: `kanban-column col-${col.accent}`, 'data-column-status': colKey },
                    el('header', { className: 'kanban-col-header' },
                        el('div', { className: 'col-title-wrap' },
                            el('span', { className: `dot dot-${col.accent}${colKey === 'in_progress' ? ' dot-live' : ''}`, 'aria-hidden': 'true' }),
                            el('div', {}, el('h2', {}, col.title), el('small', {}, col.subtitle))
                        ),
                        el('div', { className: 'col-header-right' },
                            el('span', { className: 'col-count-badge', 'data-col-count': colKey }, String(colTasks.length)),
                            el('button', { type: 'button', className: 'icon-btn col-add-btn', title: `${col.title} sütununa görev ekle`, 'aria-label': `${col.title} sütununa görev ekle`, onClick: () => openCreateTask(colKey) }, '+')
                        )
                    ),
                    listEl
                )
            );
        });

        // Pointer Capture Drag-and-Drop between Kanban columns
        let dragState = null;
        const dropIndicator = el('div', { className: 'kanban-drop-indicator' });

        function clearDrag() {
            document.documentElement.classList.remove('is-dragging-card');
            dropIndicator.remove();
            boardEl.querySelectorAll('.kanban-column.is-drop-target').forEach((c) => c.classList.remove('is-drop-target'));
        }

        boardEl.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || dragState) return;
            const handle = e.target.closest('[data-drag-handle]');
            if (!handle) return;
            const card = handle.closest('.kanban-card');
            if (!card || card.getAttribute('data-can-modify') !== '1') return;
            e.preventDefault();
            handle.setPointerCapture(e.pointerId);
            dragState = {
                pointerId: e.pointerId,
                card,
                originList: card.parentElement,
                originNext: card.nextElementSibling,
                originStatus: card.getAttribute('data-task-status'),
                startX: e.clientX,
                startY: e.clientY,
                targetList: card.parentElement,
                refNode: card.nextElementSibling,
                moved: false,
            };
            card.classList.add('is-dragging');
            document.documentElement.classList.add('is-dragging-card');
        });

        const onPointerMove = (e) => {
            if (!dragState || e.pointerId !== dragState.pointerId) return;
            const dx = e.clientX - dragState.startX;
            const dy = e.clientY - dragState.startY;
            if (!dragState.moved && Math.hypot(dx, dy) < 4) return;
            dragState.moved = true;
            dragState.card.style.transform = `translate(${dx}px, ${dy}px) rotate(${prefersReducedMotion ? 0 : 1.1}deg) scale(1.015)`;
            const hit = document.elementFromPoint(e.clientX, e.clientY);
            const hitCol = hit ? hit.closest('.kanban-column') : null;
            boardEl.querySelectorAll('.kanban-column').forEach((c) => c.classList.toggle('is-drop-target', c === hitCol));
            if (!hitCol) return;
            const list = hitCol.querySelector('.kanban-task-list');
            if (!list) return;
            dragState.targetList = list;
            const siblings = Array.from(list.querySelectorAll('.kanban-card')).filter((c) => c !== dragState.card);
            let nextRef = list.querySelector('[data-empty-slot]');
            for (const sib of siblings) {
                const r = sib.getBoundingClientRect();
                if (e.clientY < r.top + r.height / 2) { nextRef = sib; break; }
            }
            dragState.refNode = nextRef;
            if (nextRef) list.insertBefore(dropIndicator, nextRef);
            else list.appendChild(dropIndicator);
        };

        const finishDrag = (cancelled) => {
            if (!dragState) return;
            const st = dragState;
            dragState = null;
            st.card.classList.remove('is-dragging');
            st.card.style.transform = '';
            clearDrag();
            if (cancelled || !st.moved || !st.targetList) return;
            const newStatus = st.targetList.getAttribute('data-task-list') || st.originStatus;
            if (st.targetList === st.originList && st.refNode === st.originNext) return;
            if (st.refNode) st.refNode.before(st.card);
            else st.targetList.appendChild(st.card);
            const orderedIds = Array.from(st.targetList.querySelectorAll('.kanban-card')).map((c) => Number(c.getAttribute('data-task-id')));
            moveTaskToStatus(Number(st.card.getAttribute('data-task-id')), newStatus, orderedIds);
            render();
        };

        boardEl.addEventListener('pointermove', onPointerMove);
        boardEl.addEventListener('pointerup', (e) => { if (dragState && e.pointerId === dragState.pointerId) finishDrag(false); });
        boardEl.addEventListener('pointercancel', (e) => { if (dragState && e.pointerId === dragState.pointerId) finishDrag(true); });

        const headerBtn = el('button', { type: 'button', className: 'btn btn-primary', onClick: () => openCreateTask('todo') },
            iconSmall('plus'), el('span', {}, 'Yeni Görev Ekle'), el('kbd', { className: 'kbd-hint kbd-hint-on-primary', 'aria-hidden': 'true' }, 'N')
        );

        renderAppShell(
            user, 'kanban', 'Kanban Görev Panosu',
            'Yapılacaklar, Yapılıyor ve Tamamlandı iş akışında gerçek zamanlı görev takibi',
            headerBtn,
            [kpiGrid, filterBar, boardEl, taskDialog, detailDialog, deleteDialog],
            pageFlashes
        );

        // Bind N and / shortcuts safely for current view
        window.__flowdeskOpenNewTask = () => openCreateTask('todo');
    }

    // ========================================================================
    // VIEW 2: PROJELER & ANALİTİK (projeler.php)
    // ========================================================================
    function renderProjectsView(user, pageFlashes) {
        window.__flowdeskOpenNewTask = null;
        const admin = isAdmin(user);
        const fStatus = filters.projeler.durum;
        const prjList = state.projects.filter((p) => !fStatus || p.durum === fStatus);

        const prjDialog = el('dialog', { className: 'app-dialog', closedby: 'any', 'aria-labelledby': 'prjDlgTitle' });
        wireDialogBackdrop(prjDialog);
        const delPrjDialog = el('dialog', { className: 'app-dialog app-dialog-sm', closedby: 'any', 'aria-labelledby': 'delPrjTitle' });
        wireDialogBackdrop(delPrjDialog);

        let editPrjId = 0;
        let delPrjId = 0;
        const dlgTitle = el('h1', { id: 'prjDlgTitle', className: 'dialog-title' }, 'Yeni Kurumsal Proje Oluştur');
        const pfKod = el('input', { type: 'text', id: 'pf_kod', maxlength: 20, placeholder: 'PRJ-FIN', required: true });
        const pfDurum = el('select', { id: 'pf_durum', required: true },
            el('option', { value: 'aktif' }, 'Aktif'),
            el('option', { value: 'beklemede' }, 'Beklemede'),
            el('option', { value: 'tamamlandi' }, 'Tamamlandı')
        );
        const pfBaslik = el('input', { type: 'text', id: 'pf_baslik', minlength: 3, maxlength: 150, required: true });
        const pfAciklama = el('textarea', { id: 'pf_aciklama', rows: 3, maxlength: 1500 });
        const pfBas = el('input', { type: 'date', id: 'pf_bas', value: todayYmd(0) });
        const pfBit = el('input', { type: 'date', id: 'pf_bit', value: todayYmd(45) });
        let selectedColor = PALETTE[0];
        const colorRadios = PALETTE.map((hex, i) => el('input', { type: 'radio', name: 'prj_renk', value: hex, checked: i === 0, onChange: () => { selectedColor = hex; } }));

        function openCreatePrj() {
            editPrjId = 0;
            dlgTitle.textContent = 'Yeni Kurumsal Proje Oluştur';
            pfKod.value = '';
            pfDurum.value = 'aktif';
            pfBaslik.value = '';
            pfAciklama.value = '';
            pfBas.value = todayYmd(0);
            pfBit.value = todayYmd(45);
            selectedColor = PALETTE[0];
            colorRadios[0].checked = true;
            prjDialog.showModal();
            pfKod.focus();
        }

        function openEditPrj(p) {
            editPrjId = p.id;
            dlgTitle.textContent = 'Projeyi Düzenle';
            pfKod.value = p.kod;
            pfDurum.value = p.durum;
            pfBaslik.value = p.baslik;
            pfAciklama.value = p.aciklama || '';
            pfBas.value = p.baslangic_tarihi || '';
            pfBit.value = p.bitis_tarihi || '';
            selectedColor = p.renk || PALETTE[0];
            const idx = PALETTE.indexOf(selectedColor);
            if (idx >= 0) colorRadios[idx].checked = true;
            prjDialog.showModal();
        }

        prjDialog.append(
            el('div', { className: 'dialog-header' }, dlgTitle, el('button', { type: 'button', className: 'icon-btn', onClick: () => prjDialog.close() }, '×')),
            el('form', {
                className: 'dialog-body stack-form',
                onSubmit: (e) => {
                    e.preventDefault();
                    const kod = pfKod.value.trim().toUpperCase();
                    const baslik = pfBaslik.value.trim();
                    if (!/^[A-Z0-9\-]{3,20}$/.test(kod)) { showToast('Proje kodu 3-20 karakter arası büyük harf, rakam veya tire olmalıdır.', true); return; }
                    if (baslik.length < 3) { showToast('Proje başlığı en az 3 karakter olmalıdır.', true); return; }
                    if (state.projects.some((p) => p.kod.toUpperCase() === kod && p.id !== editPrjId)) { showToast('Bu proje kodu zaten kullanılıyor.', true); return; }
                    if (editPrjId === 0) {
                        state.projects.push({
                            id: state.nextIds.projects++,
                            kod, baslik, aciklama: pfAciklama.value.trim(), renk: selectedColor, durum: pfDurum.value,
                            baslangic_tarihi: pfBas.value || null, bitis_tarihi: pfBit.value || null, olusturan_id: user.id, olusturulma_tarihi: nowSql(),
                        });
                        addFlash('success', `"${baslik}" projesi başarıyla oluşturuldu.`);
                    } else {
                        const target = state.projects.find((p) => p.id === editPrjId);
                        if (target) {
                            target.kod = kod; target.baslik = baslik; target.aciklama = pfAciklama.value.trim();
                            target.renk = selectedColor; target.durum = pfDurum.value;
                            target.baslangic_tarihi = pfBas.value || null; target.bitis_tarihi = pfBit.value || null;
                        }
                        addFlash('success', 'Proje bilgileri güncellendi.');
                    }
                    saveState(state);
                    prjDialog.close();
                    render();
                },
            },
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'pf_kod' }, 'Proje Kodu *'), pfKod),
                    el('div', { className: 'field' }, el('label', { for: 'pf_durum' }, 'Proje Durumu *'), pfDurum)
                ),
                el('div', { className: 'field' }, el('label', { for: 'pf_baslik' }, 'Proje Başlığı *'), pfBaslik),
                el('div', { className: 'field' }, el('label', { for: 'pf_aciklama' }, 'Proje Kapsamı & Hedefler'), pfAciklama),
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'pf_bas' }, 'Başlangıç Tarihi'), pfBas),
                    el('div', { className: 'field' }, el('label', { for: 'pf_bit' }, 'Hedef Bitiş Tarihi'), pfBit)
                ),
                el('fieldset', { className: 'color-fieldset' },
                    el('legend', {}, 'Proje Tema Rengi'),
                    el('div', { className: 'color-swatch-row' }, PALETTE.map((hex, i) => el('label', { className: 'swatch-option' }, colorRadios[i], el('span', { className: 'swatch-circle', style: { '--swatch-color': hex } }))))
                ),
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-ghost', onClick: () => prjDialog.close() }, 'Vazgeç'),
                    el('button', { type: 'submit', className: 'btn btn-primary' }, 'Projeyi Kaydet')
                )
            )
        );

        const delPrjStrong = el('strong', {}, 'Seçili proje');
        delPrjDialog.append(
            el('div', { className: 'dialog-header' }, el('h1', { id: 'delPrjTitle', className: 'dialog-title' }, 'Projeyi Sil'), el('button', { type: 'button', className: 'icon-btn', onClick: () => delPrjDialog.close() }, '×')),
            el('div', { className: 'dialog-body stack-form' },
                el('p', { className: 'confirm-text' }, delPrjStrong, ' ve bu projeye bağlı tüm Kanban görevleri silinecektir. Onaylıyor musunuz?'),
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-secondary', onClick: () => delPrjDialog.close() }, 'Vazgeç'),
                    el('button', {
                        type: 'button', className: 'btn btn-danger',
                        onClick: () => {
                            const taskIds = new Set(state.tasks.filter((t) => t.proje_id === delPrjId).map((t) => t.id));
                            state.tasks = state.tasks.filter((t) => t.proje_id !== delPrjId);
                            state.subtasks = state.subtasks.filter((s) => !taskIds.has(s.gorev_id));
                            state.comments = state.comments.filter((c) => !taskIds.has(c.gorev_id));
                            state.activities = state.activities.filter((a) => !taskIds.has(a.gorev_id));
                            state.projects = state.projects.filter((p) => p.id !== delPrjId);
                            saveState(state);
                            addFlash('success', 'Proje ve bağlı görev kayıtları silindi.');
                            delPrjDialog.close();
                            render();
                        },
                    }, 'Evet, Projeyi Sil')
                )
            )
        );

        const tabs = el('div', { className: 'pill-tabs', role: 'navigation', 'aria-label': 'Proje durumu filtresi' },
            [['', 'Tümü'], ['aktif', 'Aktif Projeler'], ['beklemede', 'Beklemede'], ['tamamlandi', 'Tamamlananlar']].map(([val, lbl]) =>
                el('button', {
                    type: 'button',
                    className: `pill-tab${fStatus === val ? ' is-active' : ''}`,
                    onClick: () => { filters.projeler.durum = val; render(); },
                }, lbl)
            )
        );

        const grid = el('section', { className: 'projects-grid', 'aria-label': 'Kurumsal projeler' },
            prjList.map((prj, idx) => {
                const pTasks = state.tasks.filter((t) => t.proje_id === prj.id);
                const todoG = pTasks.filter((t) => t.durum === 'todo').length;
                const progG = pTasks.filter((t) => t.durum === 'in_progress').length;
                const doneG = pTasks.filter((t) => t.durum === 'done').length;
                const totG = pTasks.length;
                const pct = totG > 0 ? Math.round((doneG / totG) * 100) : 0;
                const totalHrs = pTasks.reduce((s, t) => s + Number(t.tahmini_saat || 0), 0);

                return el('article', { className: 'project-card', style: { '--prj-accent': prj.renk, '--stagger': String(Math.min(idx, 6)) } },
                    el('div', { className: 'project-card-top' },
                        el('div', { className: 'project-badges' },
                            el('span', { className: 'project-chip', style: { '--prj-color': prj.renk } }, prj.kod),
                            el('span', { className: `prj-status-pill prj-status-${prj.durum}` }, PROJECT_STATUS_LABELS[prj.durum])
                        ),
                        admin ? el('div', { className: 'card-quick-actions' },
                            el('button', { type: 'button', className: 'card-icon-btn', title: 'Projeyi Düzenle', onClick: () => openEditPrj(prj) }, iconSmall('edit')),
                            el('button', { type: 'button', className: 'card-icon-btn card-icon-danger', title: 'Projeyi Sil', onClick: () => { delPrjId = prj.id; delPrjStrong.textContent = prj.baslik; delPrjDialog.showModal(); } }, iconSmall('trash'))
                        ) : null
                    ),
                    el('h2', { className: 'project-title' }, prj.baslik),
                    el('p', { className: 'project-desc' }, prj.aciklama || 'Proje açıklaması girilmemiş.'),
                    el('div', { className: 'project-progress-block' },
                        el('div', { className: 'subbar-labels' }, el('span', {}, `Kanban İlerlemesi (${doneG}/${totG} Tamamlandı)`), el('strong', {}, `%${pct}`)),
                        el('div', { className: 'stacked-bar', 'aria-hidden': 'true' },
                            totG > 0 ? [
                                el('span', { className: 'seg-done', style: { width: `${(doneG / totG) * 100}%` } }),
                                el('span', { className: 'seg-progress', style: { width: `${(progG / totG) * 100}%` } }),
                                el('span', { className: 'seg-todo', style: { width: `${(todoG / totG) * 100}%` } }),
                            ] : null
                        ),
                        el('div', { className: 'project-counts-row' },
                            el('span', {}, el('i', { className: 'dot dot-todo' }), ` ${todoG} Yapılacak`),
                            el('span', {}, el('i', { className: 'dot dot-progress' }), ` ${progG} Yapılıyor`),
                            el('span', {}, el('i', { className: 'dot dot-done' }), ` ${doneG} Tamamlandı`)
                        )
                    ),
                    el('footer', { className: 'project-card-footer' },
                        el('div', { className: 'project-dates' },
                            el('small', {}, `Takvim: ${formatDateTr(prj.baslangic_tarihi)} → ${formatDateTr(prj.bitis_tarihi)}`),
                            el('small', {}, 'Toplam Planlanan Efor: ', el('strong', {}, `${formatHours(totalHrs)} saat`))
                        ),
                        el('button', {
                            type: 'button', className: 'btn btn-secondary btn-sm',
                            onClick: () => {
                                filters.kanban = { q: '', proje: prj.id, oncelik: '', atanan: 0, bana_atanan: false };
                                navigate('kanban');
                            },
                        }, 'Panoda Aç →')
                    )
                );
            })
        );

        const activeMembers = state.users.filter((u) => u.aktif === 1).map((u) => {
            const uTasks = state.tasks.filter((t) => t.atanan_id === u.id);
            return {
                user: u,
                total: uTasks.length,
                todo: uTasks.filter((t) => t.durum === 'todo').length,
                prog: uTasks.filter((t) => t.durum === 'in_progress').length,
                done: uTasks.filter((t) => t.durum === 'done').length,
                hrs: uTasks.reduce((s, t) => s + Number(t.tahmini_saat || 0), 0),
            };
        }).sort((a, b) => (b.total - a.total) || a.user.ad_soyad.localeCompare(b.user.ad_soyad, 'tr'));

        const analytics = el('section', { className: 'panel-card', 'aria-labelledby': 'analyticsHeading' },
            el('div', { className: 'panel-header' },
                el('div', {}, el('h2', { id: 'analyticsHeading' }, 'Ekip İş Yükü & Verimlilik Dağılımı'), el('p', {}, 'Departman üyelerinin Yapılacaklar, Yapılıyor ve Tamamlandı sütunlarındaki görev performansı.'))
            ),
            el('div', { className: 'table-responsive', tabindex: '0', role: 'region', 'aria-label': 'Ekip verimlilik tablosu' },
                el('table', { className: 'data-table' },
                    el('thead', {}, el('tr', {}, ['Ekip Üyesi', 'Departman / Unvan', 'Yapılacaklar', 'Yapılıyor', 'Tamamlandı', 'Toplam Efor', 'Tamamlama Oranı'].map((h) => el('th', { scope: 'col' }, h)))),
                    el('tbody', {}, activeMembers.map((m) => {
                        const rate = m.total > 0 ? Math.round((m.done / m.total) * 100) : 0;
                        return el('tr', {},
                            el('td', {}, el('div', { className: 'user-inline' }, el('span', { className: 'avatar avatar-sm', style: { '--avatar-bg': m.user.avatar_renk } }, userInitials(m.user.ad_soyad)), el('strong', {}, m.user.ad_soyad))),
                            el('td', {}, el('div', { className: 'cell-stack' }, el('span', {}, m.user.departman), el('small', {}, m.user.unvan))),
                            el('td', {}, el('span', { className: 'status-count count-todo' }, String(m.todo))),
                            el('td', {}, el('span', { className: 'status-count count-progress' }, String(m.prog))),
                            el('td', {}, el('span', { className: 'status-count count-done' }, String(m.done))),
                            el('td', {}, el('strong', {}, `${formatHours(m.hrs)} sa`)),
                            el('td', {}, el('div', { className: 'inline-rate' }, el('div', { className: 'progress-track progress-track-sm' }, el('div', { className: 'progress-fill', style: { width: `${rate}%` } })), el('span', {}, `%${rate}`)))
                        );
                    }))
                )
            )
        );

        const headerAction = admin ? el('button', { type: 'button', className: 'btn btn-primary', onClick: () => openCreatePrj() }, '+ Yeni Proje Oluştur') : null;
        renderAppShell(user, 'projeler', 'Kurumsal Projeler & Verimlilik Analitiği', 'Proje bazlı Kanban ilerleme oranları ve ekip iş yükü dağılımı', headerAction, [tabs, grid, analytics, admin ? prjDialog : null, admin ? delPrjDialog : null], pageFlashes);
    }

    // ========================================================================
    // VIEW 3: HAREKET GEÇMİŞİ (hareketler.php)
    // ========================================================================
    function renderActivitiesView(user, pageFlashes) {
        window.__flowdeskOpenNewTask = null;
        const f = filters.hareketler;
        const logs = state.activities
            .map((a) => {
                const task = state.tasks.find((t) => t.id === a.gorev_id);
                const prj = task ? state.projects.find((p) => p.id === task.proje_id) : null;
                const actor = state.users.find((u) => u.id === a.kullanici_id);
                return { act: a, task, prj, actor };
            })
            .filter(({ act, task }) => {
                if (!task) return false;
                if (f.proje > 0 && task.proje_id !== f.proje) return false;
                if (f.kullanici > 0 && act.kullanici_id !== f.kullanici) return false;
                if (f.tip && act.islem_tipi !== f.tip) return false;
                if (f.q) {
                    const q = f.q.toLocaleLowerCase('tr-TR');
                    if (!(`${act.aciklama} ${task.baslik}`.toLocaleLowerCase('tr-TR').includes(q))) return false;
                }
                return true;
            })
            .sort((a, b) => b.act.id - a.act.id);

        const qIn = el('input', { type: 'search', id: 'log_q', value: f.q, placeholder: 'Görev adı veya işlem açıklaması ara...', spellcheck: 'false' });
        const pSel = el('select', { 'aria-label': 'Proje' }, el('option', { value: '0', selected: f.proje === 0 }, 'Tüm Projeler'), state.projects.map((p) => el('option', { value: String(p.id), selected: f.proje === p.id }, `[${p.kod}] ${p.baslik}`)));
        const uSel = el('select', { 'aria-label': 'Kullanıcı' }, el('option', { value: '0', selected: f.kullanici === 0 }, 'Tüm Kullanıcılar'), state.users.map((u) => el('option', { value: String(u.id), selected: f.kullanici === u.id }, u.ad_soyad)));
        const tSel = el('select', { 'aria-label': 'İşlem tipi' }, el('option', { value: '', selected: f.tip === '' }, 'Tüm İşlem Tipleri'), Object.entries(ACTION_LABELS).map(([k, v]) => el('option', { value: k, selected: f.tip === k }, v)));

        const filterBar = el('search', { className: 'filter-bar', 'aria-label': 'Hareket geçmişi filtreleme' },
            el('form', {
                className: 'filter-form',
                onSubmit: (e) => {
                    e.preventDefault();
                    filters.hareketler = { q: qIn.value.trim(), proje: Number(pSel.value || 0), kullanici: Number(uSel.value || 0), tip: tSel.value };
                    render();
                },
            },
                el('div', { className: 'filter-search-wrap' }, iconSmall('search'), qIn),
                el('div', { className: 'filter-select-group' }, pSel, uSel, tSel),
                el('div', { className: 'filter-actions' },
                    el('button', { type: 'submit', className: 'btn btn-secondary' }, 'Filtrele'),
                    (f.q || f.proje || f.kullanici || f.tip) ? el('button', { type: 'button', className: 'btn btn-ghost', onClick: () => { filters.hareketler = { q: '', proje: 0, kullanici: 0, tip: '' }; render(); } }, 'Temizle') : null
                )
            )
        );

        const tableCard = el('section', { className: 'panel-card' },
            el('div', { className: 'panel-header' }, el('div', {}, el('h2', {}, `Sistem Hareket Kayıtları (${logs.length} Kayıt)`), el('p', {}, 'İlişkili ', el('code', {}, 'gorev_hareketleri'), ' tablosundan gerçek zamanlı denetim listesi.'))),
            el('div', { className: 'table-responsive', tabindex: '0', role: 'region', 'aria-label': 'Hareket kayıtları' },
                el('table', { className: 'data-table' },
                    el('thead', {}, el('tr', {}, ['Tarih / Saat', 'İşlemi Yapan', 'Proje & Görev', 'İşlem Tipi', 'Sütun Geçişi', 'Detaylı Açıklama'].map((h) => el('th', { scope: 'col' }, h)))),
                    el('tbody', {},
                        logs.length === 0
                            ? el('tr', {}, el('td', { colspan: 6, className: 'empty-table-cell' }, 'Filtre kriterlerine uygun hareket kaydı bulunamadı.'))
                            : logs.map(({ act, task, prj, actor }) => {
                                const actorName = actor ? actor.ad_soyad : 'Sistem';
                                let transitionNode = el('span', {}, '-');
                                if (act.eski_durum && act.yeni_durum && act.eski_durum !== act.yeni_durum) {
                                    transitionNode = el('span', { className: 'transition-chip' }, el('b', {}, STATUS_META[act.eski_durum]?.title || act.eski_durum), ' → ', el('b', {}, STATUS_META[act.yeni_durum]?.title || act.yeni_durum));
                                } else if (act.yeni_durum) {
                                    transitionNode = el('span', { className: `status-pill status-${act.yeni_durum}` }, STATUS_META[act.yeni_durum]?.title || act.yeni_durum);
                                }
                                return el('tr', {},
                                    el('td', { className: 'nowrap-cell' }, el('code', {}, formatDateTr(act.olusturulma_tarihi, true))),
                                    el('td', {}, el('div', { className: 'user-inline' }, el('span', { className: 'avatar avatar-xs', style: { '--avatar-bg': actor ? actor.avatar_renk : '#64748b' } }, userInitials(actorName)), el('span', {}, actorName))),
                                    el('td', {}, el('div', { className: 'cell-stack' }, el('span', { className: 'project-chip', style: { '--prj-color': prj ? prj.renk : '#4f46e5' } }, prj ? prj.kod : 'PRJ'), el('strong', {}, task.baslik))),
                                    el('td', {}, el('span', { className: `action-badge action-${act.islem_tipi}` }, ACTION_LABELS[act.islem_tipi] || act.islem_tipi)),
                                    el('td', { className: 'nowrap-cell' }, transitionNode),
                                    el('td', {}, act.aciklama)
                                );
                            })
                    )
                )
            )
        );

        renderAppShell(user, 'hareketler', 'Görev Hareketleri & Denetim İzi', 'Yapılacaklar, Yapılıyor ve Tamamlandı sütun geçişleri ile tüm ekip aksiyonları', null, [filterBar, tableCard], pageFlashes);
    }

    // ========================================================================
    // VIEW 4: EKİP & YETKİLER [ADMIN ONLY] (kullanicilar.php)
    // ========================================================================
    function renderUsersView(user, pageFlashes) {
        window.__flowdeskOpenNewTask = null;
        if (!isAdmin(user)) {
            addFlash('error', 'Bu sayfaya yalnızca Sistem Yöneticisi (Admin) yetkisine sahip kullanıcılar erişebilir.');
            navigate('kanban');
            return;
        }
        const f = filters.kullanicilar;
        const rows = state.users.filter((u) => {
            if (f.rol && u.rol !== f.rol) return false;
            if (f.q) {
                const q = f.q.toLocaleLowerCase('tr-TR');
                if (!(`${u.ad_soyad} ${u.eposta} ${u.departman}`.toLocaleLowerCase('tr-TR').includes(q))) return false;
            }
            return true;
        });

        const usrDialog = el('dialog', { className: 'app-dialog', closedby: 'any', 'aria-labelledby': 'usrDlgTitle' });
        wireDialogBackdrop(usrDialog);
        const delUsrDialog = el('dialog', { className: 'app-dialog app-dialog-sm', closedby: 'any', 'aria-labelledby': 'delUsrTitle' });
        wireDialogBackdrop(delUsrDialog);

        let editUid = 0;
        let delUid = 0;
        const uDlgTitle = el('h1', { id: 'usrDlgTitle', className: 'dialog-title' }, 'Yeni Kullanıcı Hesabı Oluştur');
        const ufAd = el('input', { type: 'text', id: 'uf_ad', minlength: 3, maxlength: 100, required: true });
        const ufEp = el('input', { type: 'email', id: 'uf_ep', maxlength: 150, spellcheck: 'false', required: true });
        const ufDep = el('select', { id: 'uf_dep', required: true }, DEPARTMENTS.map((d) => el('option', { value: d }, d)));
        const ufUnv = el('input', { type: 'text', id: 'uf_unv', minlength: 2, maxlength: 100, required: true });
        const ufRol = el('select', { id: 'uf_rol', required: true }, el('option', { value: 'kullanici' }, 'Ekip Üyesi (Kullanıcı)'), el('option', { value: 'admin' }, 'Sistem Yöneticisi (Admin)'));
        const ufAktif = el('input', { type: 'checkbox', id: 'uf_aktif', checked: true });
        const ufPwd = el('input', { type: 'password', id: 'uf_pwd', autocomplete: 'new-password', minlength: 8 });
        const ufPwdLbl = el('label', { for: 'uf_pwd' }, 'Şifre *');
        let chosenColor = PALETTE[0];
        const colRadios = PALETTE.map((hex, i) => el('input', { type: 'radio', name: 'usr_renk', value: hex, checked: i === 0, onChange: () => { chosenColor = hex; } }));

        function openCreateUser() {
            editUid = 0;
            uDlgTitle.textContent = 'Yeni Kullanıcı Hesabı Oluştur';
            ufAd.value = ''; ufEp.value = ''; ufDep.value = DEPARTMENTS[0]; ufUnv.value = ''; ufRol.value = 'kullanici'; ufAktif.checked = true;
            ufPwd.value = ''; ufPwd.required = true; ufPwdLbl.textContent = 'Şifre *';
            chosenColor = PALETTE[0]; colRadios[0].checked = true;
            usrDialog.showModal();
            ufAd.focus();
        }

        function openEditUser(acc) {
            editUid = acc.id;
            uDlgTitle.textContent = 'Kullanıcı ve Rol Bilgilerini Düzenle';
            ufAd.value = acc.ad_soyad; ufEp.value = acc.eposta; ufDep.value = acc.departman; ufUnv.value = acc.unvan; ufRol.value = acc.rol; ufAktif.checked = acc.aktif === 1;
            ufPwd.value = ''; ufPwd.required = false; ufPwdLbl.textContent = 'Yeni Şifre (Opsiyonel)';
            chosenColor = acc.avatar_renk || PALETTE[0];
            const idx = PALETTE.indexOf(chosenColor);
            if (idx >= 0) colRadios[idx].checked = true;
            usrDialog.showModal();
        }

        usrDialog.append(
            el('div', { className: 'dialog-header' }, uDlgTitle, el('button', { type: 'button', className: 'icon-btn', onClick: () => usrDialog.close() }, '×')),
            el('form', {
                className: 'dialog-body stack-form',
                onSubmit: (e) => {
                    e.preventDefault();
                    const ad = ufAd.value.trim();
                    const ep = ufEp.value.trim().toLowerCase();
                    const unv = ufUnv.value.trim();
                    const rol = ufRol.value;
                    const aktif = ufAktif.checked ? 1 : 0;
                    const pwd = ufPwd.value;
                    if (ad.length < 3 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(ep) || unv.length < 2) { showToast('Ad, e-posta veya unvan bilgisi geçerli değil.', true); return; }
                    if (state.users.some((u) => u.eposta.toLowerCase() === ep && u.id !== editUid)) { showToast('Bu e-posta adresi zaten başka bir kullanıcıya kayıtlı.', true); return; }
                    if (editUid === 0 || pwd !== '') {
                        const pe = validatePasswordStrength(pwd);
                        if (pe) { showToast(pe, true); return; }
                    }
                    if (editUid === user.id && (rol !== 'admin' || aktif !== 1)) {
                        showToast('Güvenlik gereği kendi aktif Yönetici (Admin) rolünüzü düşüremez veya hesabınızı pasife alamazsınız.', true);
                        return;
                    }
                    if (editUid === 0) {
                        state.users.push({ id: state.nextIds.users++, ad_soyad: ad, eposta: ep, sifre: pwd, rol, departman: ufDep.value, unvan: unv, avatar_renk: chosenColor, aktif, son_giris: null, olusturulma_tarihi: nowSql() });
                        addFlash('success', `"${ad}" kullanıcısı başarıyla oluşturuldu.`);
                    } else {
                        const t = state.users.find((u) => u.id === editUid);
                        if (t) {
                            t.ad_soyad = ad; t.eposta = ep; t.departman = ufDep.value; t.unvan = unv; t.rol = rol; t.aktif = aktif; t.avatar_renk = chosenColor;
                            if (pwd !== '') t.sifre = pwd;
                        }
                        addFlash('success', 'Kullanıcı bilgileri ve rol yetkileri güncellendi.');
                    }
                    saveState(state);
                    usrDialog.close();
                    render();
                },
            },
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'uf_ad' }, 'Ad Soyad *'), ufAd),
                    el('div', { className: 'field' }, el('label', { for: 'uf_ep' }, 'Kurumsal E-posta *'), ufEp)
                ),
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'uf_dep' }, 'Departman *'), ufDep),
                    el('div', { className: 'field' }, el('label', { for: 'uf_unv' }, 'Görev Unvanı *'), ufUnv)
                ),
                el('div', { className: 'form-row-2' },
                    el('div', { className: 'field' }, el('label', { for: 'uf_rol' }, 'Sistem Rolü *'), ufRol),
                    el('div', { className: 'field checkbox-field' }, el('span', { className: 'field-fake-label' }, 'Oturum Erişimi'), el('label', { className: 'checkbox-inline' }, ufAktif, el('span', {}, 'Hesap Aktif (Giriş Yapabilir)')))
                ),
                el('div', { className: 'field' }, ufPwdLbl, el('span', { className: 'hint' }, 'En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.'), ufPwd),
                el('fieldset', { className: 'color-fieldset' }, el('legend', {}, 'Avatar Rengi'), el('div', { className: 'color-swatch-row' }, PALETTE.map((hex, i) => el('label', { className: 'swatch-option' }, colRadios[i], el('span', { className: 'swatch-circle', style: { '--swatch-color': hex } }))))),
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-ghost', onClick: () => usrDialog.close() }, 'Vazgeç'),
                    el('button', { type: 'submit', className: 'btn btn-primary' }, 'Kullanıcıyı Kaydet')
                )
            )
        );

        const delUsrStrong = el('strong', {}, 'Seçili kullanıcı');
        delUsrDialog.append(
            el('div', { className: 'dialog-header' }, el('h1', { id: 'delUsrTitle', className: 'dialog-title' }, 'Kullanıcı Hesabını Sil'), el('button', { type: 'button', className: 'icon-btn', onClick: () => delUsrDialog.close() }, '×')),
            el('div', { className: 'dialog-body stack-form' },
                el('p', { className: 'confirm-text' }, delUsrStrong, ' hesabını sistemden silmek istediğinize emin misiniz? Atanmış görevleri boşa çıkarılacak, oluşturduğu kayıtlar yönetici hesabına devredilecektir.'),
                el('div', { className: 'dialog-footer' },
                    el('button', { type: 'button', className: 'btn btn-secondary', onClick: () => delUsrDialog.close() }, 'Vazgeç'),
                    el('button', {
                        type: 'button', className: 'btn btn-danger',
                        onClick: () => {
                            if (delUid === user.id) return;
                            state.projects.forEach((p) => { if (p.olusturan_id === delUid) p.olusturan_id = user.id; });
                            state.tasks.forEach((t) => { if (t.olusturan_id === delUid) t.olusturan_id = user.id; if (t.atanan_id === delUid) t.atanan_id = null; });
                            state.users = state.users.filter((u) => u.id !== delUid);
                            saveState(state);
                            addFlash('success', 'Kullanıcı hesabı sistemden silindi.');
                            delUsrDialog.close();
                            render();
                        },
                    }, 'Evet, Kullanıcıyı Sil')
                )
            )
        );

        const qIn = el('input', { type: 'search', id: 'usr_q', value: f.q, placeholder: 'Ad soyad, e-posta veya departman ara...', spellcheck: 'false' });
        const rSel = el('select', { 'aria-label': 'Rol filtresi' },
            el('option', { value: '', selected: f.rol === '' }, 'Tüm Roller (Admin + Kullanıcı)'),
            el('option', { value: 'admin', selected: f.rol === 'admin' }, 'Yönetici (Admin)'),
            el('option', { value: 'kullanici', selected: f.rol === 'kullanici' }, 'Ekip Üyesi (Kullanıcı)')
        );

        const filterBar = el('search', { className: 'filter-bar' },
            el('form', {
                className: 'filter-form',
                onSubmit: (e) => { e.preventDefault(); filters.kullanicilar = { q: qIn.value.trim(), rol: rSel.value }; render(); },
            },
                el('div', { className: 'filter-search-wrap' }, iconSmall('search'), qIn),
                el('div', { className: 'filter-select-group' }, rSel),
                el('div', { className: 'filter-actions' },
                    el('button', { type: 'submit', className: 'btn btn-secondary' }, 'Filtrele'),
                    (f.q || f.rol) ? el('button', { type: 'button', className: 'btn btn-ghost', onClick: () => { filters.kullanicilar = { q: '', rol: '' }; render(); } }, 'Temizle') : null
                )
            )
        );

        const tableCard = el('section', { className: 'panel-card' },
            el('div', { className: 'panel-header' }, el('div', {}, el('h2', {}, `Kayıtlı Kullanıcılar & Yetki Rolleri (${rows.length} Hesap)`), el('p', {}, 'Yönetici paneli üzerinden ekip hesaplarını ve yetki rollerini yönetin.'))),
            el('div', { className: 'table-responsive', tabindex: '0', role: 'region', 'aria-label': 'Kayıtlı kullanıcılar' },
                el('table', { className: 'data-table' },
                    el('thead', {}, el('tr', {}, ['Kullanıcı', 'E-posta', 'Departman / Unvan', 'Yetki Rolü', 'Durum', 'Görev Performansı', 'Son Giriş', 'İşlemler'].map((h) => el('th', { scope: 'col' }, h)))),
                    el('tbody', {}, rows.map((acc) => {
                        const myT = state.tasks.filter((t) => t.atanan_id === acc.id);
                        const myDone = myT.filter((t) => t.durum === 'done').length;
                        return el('tr', {},
                            el('td', {}, el('div', { className: 'user-inline' }, el('span', { className: 'avatar avatar-sm', style: { '--avatar-bg': acc.avatar_renk } }, userInitials(acc.ad_soyad)), el('strong', {}, acc.ad_soyad))),
                            el('td', {}, el('code', {}, acc.eposta)),
                            el('td', {}, el('div', { className: 'cell-stack' }, el('span', {}, acc.departman), el('small', {}, acc.unvan))),
                            el('td', {}, el('span', { className: `role-pill ${acc.rol === 'admin' ? 'role-admin' : 'role-user'}` }, acc.rol === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı')),
                            el('td', {}, el('span', { className: `state-dot ${acc.aktif === 1 ? 'state-active' : 'state-passive'}` }, acc.aktif === 1 ? 'Aktif' : 'Pasif')),
                            el('td', {}, `${myDone} / ${myT.length} Tamamlandı`),
                            el('td', { className: 'nowrap-cell' }, el('small', {}, acc.son_giris ? formatDateTr(acc.son_giris, true) : 'Henüz giriş yok')),
                            el('td', {}, el('div', { className: 'table-actions' },
                                el('button', { type: 'button', className: 'btn btn-secondary btn-xs', onClick: () => openEditUser(acc) }, 'Düzenle'),
                                acc.id !== user.id ? el('button', { type: 'button', className: 'btn btn-danger btn-xs', onClick: () => { delUid = acc.id; delUsrStrong.textContent = acc.ad_soyad; delUsrDialog.showModal(); } }, 'Sil') : null
                            ))
                        );
                    }))
                )
            )
        );

        renderAppShell(user, 'kullanicilar', 'Ekip & Rol Yetkilendirme Yönetimi', 'Yönetici (Admin) paneli: kullanıcı hesapları, roller ve oturum erişim kontrolü', el('button', { type: 'button', className: 'btn btn-primary', onClick: () => openCreateUser() }, '+ Yeni Kullanıcı Ekle'), [filterBar, tableCard, usrDialog, delUsrDialog], pageFlashes);
    }

    // ========================================================================
    // VIEW 5: PROFİL & GÜVENLİK (profil.php)
    // ========================================================================
    function renderProfileView(user, pageFlashes) {
        window.__flowdeskOpenNewTask = null;
        const myT = state.tasks.filter((t) => t.atanan_id === user.id);
        const todoN = myT.filter((t) => t.durum === 'todo').length;
        const progN = myT.filter((t) => t.durum === 'in_progress').length;
        const doneN = myT.filter((t) => t.durum === 'done').length;

        const kpi = el('div', { className: 'kpi-grid' },
            el('article', { className: 'kpi-card' }, el('span', { className: 'kpi-label' }, 'Üzerimdeki Toplam Görev'), el('strong', { className: 'kpi-value' }, String(myT.length)), el('span', { className: 'kpi-foot' }, 'Atanan tüm görevler')),
            el('article', { className: 'kpi-card' }, el('span', { className: 'kpi-label' }, 'Yapılacaklar'), el('strong', { className: 'kpi-value kpi-todo' }, String(todoN)), el('span', { className: 'kpi-foot' }, 'Başlamayı bekleyen')),
            el('article', { className: 'kpi-card' }, el('span', { className: 'kpi-label' }, 'Yapılıyor'), el('strong', { className: 'kpi-value kpi-progress' }, String(progN)), el('span', { className: 'kpi-foot' }, 'Aktif üzerinde çalışılan')),
            el('article', { className: 'kpi-card' }, el('span', { className: 'kpi-label' }, 'Tamamlandı'), el('strong', { className: 'kpi-value kpi-done' }, String(doneN)), el('span', { className: 'kpi-foot' }, 'Teslim edilen görevler'))
        );

        const adIn = el('input', { type: 'text', id: 'prof_ad', value: user.ad_soyad, minlength: 3, maxlength: 100, required: true });
        const depSel = el('select', { id: 'prof_dep', required: true }, DEPARTMENTS.map((d) => el('option', { value: d, selected: user.departman === d }, d)));
        const unvIn = el('input', { type: 'text', id: 'prof_unv', value: user.unvan, minlength: 2, maxlength: 100, required: true });
        let profColor = user.avatar_renk || PALETTE[0];

        const curPwd = el('input', { type: 'password', id: 'current_password', autocomplete: 'current-password', required: true });
        const newPwd = el('input', { type: 'password', id: 'new_password', autocomplete: 'new-password', minlength: 8, required: true });
        const toggleNew = el('button', {
            type: 'button', className: 'pwd-toggle-btn', 'aria-pressed': 'false',
            onClick: () => {
                const r = newPwd.type === 'password';
                newPwd.type = r ? 'text' : 'password';
                toggleNew.setAttribute('aria-pressed', String(r));
                toggleNew.textContent = r ? 'Gizle' : 'Göster';
            },
        }, 'Göster');

        const twoCol = el('div', { className: 'two-col-grid' },
            el('section', { className: 'panel-card' },
                el('div', { className: 'panel-header' },
                    el('div', {}, el('h2', {}, 'Kurumsal Profil Bilgileri'), el('p', {}, 'Kartlarda ve hareket geçmişinde görünen bilgileriniz.')),
                    el('span', { className: `role-pill ${user.rol === 'admin' ? 'role-admin' : 'role-user'}` }, user.rol === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı')
                ),
                el('form', {
                    className: 'stack-form',
                    onSubmit: (e) => {
                        e.preventDefault();
                        if (adIn.value.trim().length < 3 || unvIn.value.trim().length < 2) { showToast('Ad Soyad veya unvan geçerli değil.', true); return; }
                        user.ad_soyad = adIn.value.trim();
                        user.departman = depSel.value;
                        user.unvan = unvIn.value.trim();
                        user.avatar_renk = profColor;
                        saveState(state);
                        addFlash('success', 'Profil bilgileriniz başarıyla güncellendi.');
                        render();
                    },
                },
                    el('div', { className: 'field' }, el('label', { for: 'prof_ep' }, 'Kurumsal E-posta (Değiştirilemez)'), el('input', { type: 'email', id: 'prof_ep', value: user.eposta, disabled: true })),
                    el('div', { className: 'field' }, el('label', { for: 'prof_ad' }, 'Ad Soyad *'), adIn),
                    el('div', { className: 'form-row-2' },
                        el('div', { className: 'field' }, el('label', { for: 'prof_dep' }, 'Departman *'), depSel),
                        el('div', { className: 'field' }, el('label', { for: 'prof_unv' }, 'Görev Unvanı *'), unvIn)
                    ),
                    el('fieldset', { className: 'color-fieldset' },
                        el('legend', {}, 'Avatar Rengi'),
                        el('div', { className: 'color-swatch-row' }, PALETTE.map((hex) => el('label', { className: 'swatch-option' },
                            el('input', { type: 'radio', name: 'prof_renk', value: hex, checked: profColor === hex, onChange: () => { profColor = hex; } }),
                            el('span', { className: 'swatch-circle', style: { '--swatch-color': hex } })
                        )))
                    ),
                    el('div', { className: 'form-actions' }, el('button', { type: 'submit', className: 'btn btn-primary' }, 'Profil Bilgilerini Kaydet'))
                )
            ),
            el('section', { className: 'panel-card' },
                el('div', { className: 'panel-header' }, el('div', {}, el('h2', {}, 'Şifre Güncelleme'), el('p', {}, 'Oturum şifrenizi güvenli kurallara uygun şekilde güncelleyin.'))),
                el('form', {
                    className: 'stack-form',
                    onSubmit: (e) => {
                        e.preventDefault();
                        if (curPwd.value !== user.sifre) { showToast('Mevcut şifrenizi hatalı girdiniz.', true); return; }
                        const pe = validatePasswordStrength(newPwd.value);
                        if (pe) { showToast(pe, true); return; }
                        user.sifre = newPwd.value;
                        saveState(state);
                        addFlash('success', 'Şifreniz güvenli şekilde güncellendi.');
                        render();
                    },
                },
                    el('div', { className: 'field' }, el('label', { for: 'current_password' }, 'Mevcut Şifreniz *'), curPwd),
                    el('div', { className: 'field' },
                        el('label', { for: 'new_password' }, 'Yeni Şifre *'),
                        el('span', { className: 'hint' }, 'En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.'),
                        el('div', { className: 'password-input-wrap' }, newPwd, toggleNew)
                    ),
                    el('div', { className: 'form-actions' }, el('button', { type: 'submit', className: 'btn btn-primary' }, 'Şifremi Güncelle'))
                )
            )
        );

        renderAppShell(user, 'profil', 'Profil & Hesap Güvenliği', 'Kişisel kurumsal bilgilerinizi ve oturum şifrenizi yönetin', null, [kpi, twoCol], pageFlashes);
    }

    // ========================================================================
    // KEYBOARD SHORTCUTS (/, N)
    // ========================================================================
    document.addEventListener('keydown', (e) => {
        const target = e.target;
        if (target && target.matches && target.matches('input, textarea, select, [contenteditable="true"]')) return;
        if (e.ctrlKey || e.metaKey || e.altKey || document.querySelector('dialog[open]')) return;

        if (e.key === '/') {
            const searchEl = document.getElementById('filter_q') || document.getElementById('log_q') || document.getElementById('usr_q');
            if (searchEl) {
                e.preventDefault();
                searchEl.focus();
                searchEl.select?.();
            }
        } else if ((e.key === 'n' || e.key === 'N') && typeof window.__flowdeskOpenNewTask === 'function') {
            e.preventDefault();
            window.__flowdeskOpenNewTask();
        }
    });

    // ========================================================================
    // MASTER RENDER
    // ========================================================================
    function render() {
        const route = getRoute();
        const user = getCurrentUser();
        const pageFlashes = consumeFlashes();

        if (!user) {
            if (route === 'kayit') renderRegisterView();
            else renderLoginView(pageFlashes);
            return;
        }
        if (route === 'giris' || route === 'kayit') {
            navigate('kanban');
            return;
        }
        if (route === 'projeler') renderProjectsView(user, pageFlashes);
        else if (route === 'hareketler') renderActivitiesView(user, pageFlashes);
        else if (route === 'kullanicilar') renderUsersView(user, pageFlashes);
        else if (route === 'profil') renderProfileView(user, pageFlashes);
        else renderKanbanView(user, pageFlashes);
    }

    render();
})();
