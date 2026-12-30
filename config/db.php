<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Kanban Görev ve Proje Yönetim Panosu
 * PDO Veritabanı Bağlantı Yapılandırması
 *
 * Varsayılan olarak MySQL / MariaDB ile çalışır; ortam değişkenleriyle SQLite PDO da seçilebilir.
 */

define('DB_DRIVER', getenv('KANBAN_DB_DRIVER') ?: (get_cfg_var('kanban.db_driver') ?: 'mysql'));
define('DB_HOST', getenv('KANBAN_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('KANBAN_DB_PORT') ?: '3306');
define('DB_NAME', getenv('KANBAN_DB_NAME') ?: 'kurumsal_kanban');
define('DB_USER', getenv('KANBAN_DB_USER') ?: 'root');
define('DB_PASS', getenv('KANBAN_DB_PASS') !== false ? (string)getenv('KANBAN_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Tekil (Singleton) PDO bağlantısı döndürür.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (DB_DRIVER === 'sqlite') {
            $sqlitePath = getenv('KANBAN_SQLITE_PATH')
                ?: dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'kurumsal_kanban.sqlite';
            $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        die(
            '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Veritabanı Bağlantı Hatası</title>' .
            '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#0f172a;color:#e2e8f0;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem}' .
            '.card{max-width:620px;background:#1e293b;border:1px solid #334155;border-radius:16px;padding:2rem;box-shadow:0 20px 40px rgba(0,0,0,.35)}' .
            'h1{margin-top:0;color:#f87171;font-size:1.35rem}code{background:#0f172a;padding:.2rem .45rem;border-radius:6px;color:#38bdf8}' .
            'ol{line-height:1.7;color:#cbd5e1}</style></head><body><div class="card">' .
            '<h1>Veritabanı Bağlantısı Kurulamadı (PDO)</h1>' .
            '<p>Lütfen MySQL servisinizin çalıştığından ve veritabanı dosyasının içe aktarıldığından emin olun:</p>' .
            '<ol><li>MySQL / MariaDB servisinizin çalıştığını doğrulayın veya SQLite modu (<code>php database/init_sqlite.php</code>) kullanın.</li>' .
            '<li>MySQL için <code>database/kurumsal_kanban.sql</code> dosyasını veritabanına içe aktarın.</li>' .
            '<li>Bağlantı bilgilerinizi gerekirse <code>config/db.php</code> dosyasından güncelleyin.</li></ol>' .
            '<p style="font-size:.85rem;color:#94a3b8;margin-bottom:0">Teknik Detay: ' . $safeMsg . '</p>' .
            '</div></body></html>'
        );
    }

    return $pdo;
}

$pdo = get_pdo();
