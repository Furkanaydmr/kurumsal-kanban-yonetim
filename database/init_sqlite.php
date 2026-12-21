<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Taşınabilir SQLite PDO Başlatıcı (Yerel Hızlı Önizleme ve Otomatik Test İçin)
 * MySQL kurumsal_kanban.sql şemasının ve başlangıç verilerinin birebir PDO karşılığını oluşturur.
 */

putenv('KANBAN_DB_DRIVER=sqlite');
require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();

$pdo->exec("
DROP TABLE IF EXISTS alt_gorevler;
DROP TABLE IF EXISTS gorev_yorumlari;
DROP TABLE IF EXISTS gorev_hareketleri;
DROP TABLE IF EXISTS gorevler;
DROP TABLE IF EXISTS projeler;
DROP TABLE IF EXISTS kullanicilar;

CREATE TABLE kullanicilar (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ad_soyad TEXT NOT NULL,
    eposta TEXT NOT NULL UNIQUE,
    sifre_hash TEXT NOT NULL,
    rol TEXT NOT NULL DEFAULT 'kullanici' CHECK(rol IN ('admin', 'kullanici')),
    departman TEXT NOT NULL DEFAULT 'Yazılım Geliştirme',
    unvan TEXT NOT NULL DEFAULT 'Uzman',
    avatar_renk TEXT NOT NULL DEFAULT '#4f46e5',
    aktif INTEGER NOT NULL DEFAULT 1,
    son_giris TEXT DEFAULT NULL,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE projeler (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kod TEXT NOT NULL UNIQUE,
    baslik TEXT NOT NULL,
    aciklama TEXT DEFAULT NULL,
    renk TEXT NOT NULL DEFAULT '#4f46e5',
    durum TEXT NOT NULL DEFAULT 'aktif' CHECK(durum IN ('aktif', 'beklemede', 'tamamlandi')),
    baslangic_tarihi TEXT DEFAULT NULL,
    bitis_tarihi TEXT DEFAULT NULL,
    olusturan_id INTEGER NOT NULL,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (olusturan_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT
);

CREATE TABLE gorevler (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    proje_id INTEGER NOT NULL,
    atanan_id INTEGER DEFAULT NULL,
    olusturan_id INTEGER NOT NULL,
    baslik TEXT NOT NULL,
    aciklama TEXT DEFAULT NULL,
    durum TEXT NOT NULL DEFAULT 'todo' CHECK(durum IN ('todo', 'in_progress', 'done')),
    oncelik TEXT NOT NULL DEFAULT 'orta' CHECK(oncelik IN ('dusuk', 'orta', 'yuksek', 'kritik')),
    etiket TEXT DEFAULT 'Genel',
    tahmini_saat REAL NOT NULL DEFAULT 2.0,
    son_tarih TEXT DEFAULT NULL,
    sira_no INTEGER NOT NULL DEFAULT 0,
    tamamlanma_tarihi TEXT DEFAULT NULL,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    guncellenme_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (proje_id) REFERENCES projeler(id) ON DELETE CASCADE,
    FOREIGN KEY (atanan_id) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    FOREIGN KEY (olusturan_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT
);

CREATE TABLE gorev_hareketleri (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    gorev_id INTEGER NOT NULL,
    kullanici_id INTEGER DEFAULT NULL,
    islem_tipi TEXT NOT NULL,
    eski_durum TEXT DEFAULT NULL,
    yeni_durum TEXT DEFAULT NULL,
    aciklama TEXT NOT NULL,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (gorev_id) REFERENCES gorevler(id) ON DELETE CASCADE,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE SET NULL
);

CREATE TABLE gorev_yorumlari (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    gorev_id INTEGER NOT NULL,
    kullanici_id INTEGER NOT NULL,
    yorum TEXT NOT NULL,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (gorev_id) REFERENCES gorevler(id) ON DELETE CASCADE,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
);

CREATE TABLE alt_gorevler (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    gorev_id INTEGER NOT NULL,
    baslik TEXT NOT NULL,
    tamamlandi INTEGER NOT NULL DEFAULT 0,
    olusturulma_tarihi TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (gorev_id) REFERENCES gorevler(id) ON DELETE CASCADE
);
");

// kurumsal_kanban.sql içerisindeki INSERT ifadelerini doğrudan çalıştır
$sqlFile = file_get_contents(__DIR__ . '/kurumsal_kanban.sql');
if ($sqlFile === false) {
    throw new RuntimeException('kurumsal_kanban.sql okunamadı.');
}

if (preg_match_all('/^INSERT INTO `[a-z_]+`[\s\S]+?\);\s*$/mu', $sqlFile, $matches)) {
    $pdo->beginTransaction();
    foreach ($matches[0] as $insertSql) {
        $pdo->exec($insertSql);
    }
    $pdo->commit();
}

echo "SQLite PDO veritabani basariyla olusturuldu ve kurumsal_kanban.sql verileri yuklendi.\n";
