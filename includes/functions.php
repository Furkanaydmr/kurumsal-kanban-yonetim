<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Güvenlik, Doğrulama ve Yardımcı Fonksiyonlar
 *
 * - XSS koruması için htmlspecialchars() sarmalayıcısı: e()
 * - CSRF token üretimi ve doğrulaması
 * - Sunucu taraflı girdi doğrulama yardımcıları
 * - Görev hareket/denetim kaydı (detay/hareketler) oluşturucu
 */

/**
 * HTTP güvenlik başlıklarını gönderir.
 */
function send_security_headers(): void
{
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

/**
 * XSS saldırılarına karşı güvenli çıktı üretir.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Oturuma bağlı kriptografik CSRF token üretir veya mevcut olanı döndürür.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Formlar için gizli CSRF input alanı döndürür.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Gelen POST veya AJAX CSRF token değerini doğrular.
 */
function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($submitted) || $submitted === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Geçersiz CSRF durumunda işlemi güvenli şekilde sonlandırır.
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.');
        $fallback = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        $target = basename((string)parse_url($fallback, PHP_URL_PATH)) ?: 'index.php';
        redirect($target);
    }
}

/**
 * Güvenli yönlendirme yapar.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Oturum tabanlı tek seferlik bildirim (Flash Message) ekler.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

/**
 * Oturumdaki bildirimleri okur ve temizler.
 */
function consume_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

/**
 * Metin girdisini kırpar ve kontrol karakterlerinden arındırır.
 */
function clean_str(mixed $input, int $maxLength = 500): string
{
    $str = trim((string)($input ?? ''));
    // Satır sonları hariç görünmez kontrol karakterlerini temizle
    $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? '';
    if (mb_strlen($str, 'UTF-8') > $maxLength) {
        $str = mb_substr($str, 0, $maxLength, 'UTF-8');
    }
    return $str;
}

/**
 * YYYY-MM-DD tarih formatını doğrular.
 */
function is_valid_date(?string $date): bool
{
    if ($date === null || $date === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Şifre karmaşıklığını doğrular (En az 8 karakter, 1 büyük harf, 1 küçük harf, 1 rakam).
 */
function validate_password_strength(string $password): ?string
{
    if (mb_strlen($password, 'UTF-8') < 8) {
        return 'Şifre en az 8 karakter uzunluğunda olmalıdır.';
    }
    if (!preg_match('/[A-ZÇĞİÖŞÜ]/u', $password)) {
        return 'Şifre en az bir büyük harf içermelidir.';
    }
    if (!preg_match('/[a-zçğıöşü]/u', $password)) {
        return 'Şifre en az bir küçük harf içermelidir.';
    }
    if (!preg_match('/\d/', $password)) {
        return 'Şifre en az bir rakam içermelidir.';
    }
    return null;
}

/**
 * Görev durum kodlarını Türkçe etiketlere çevirir.
 */
function status_label(string $status): string
{
    return match ($status) {
        'todo'        => 'Yapılacaklar',
        'in_progress' => 'Yapılıyor',
        'done'        => 'Tamamlandı',
        default       => 'Bilinmiyor',
    };
}

/**
 * Öncelik kodlarını Türkçe etiketlere çevirir.
 */
function priority_label(string $priority): string
{
    return match ($priority) {
        'dusuk'  => 'Düşük',
        'orta'   => 'Orta',
        'yuksek' => 'Yüksek',
        'kritik' => 'Kritik',
        default  => 'Orta',
    };
}

/**
 * Proje durum etiketini döndürür.
 */
function project_status_label(string $status): string
{
    return match ($status) {
        'aktif'      => 'Aktif',
        'beklemede'  => 'Beklemede',
        'tamamlandi' => 'Tamamlandı',
        default      => 'Aktif',
    };
}

/**
 * Hareket işlem tipi etiketini döndürür.
 */
function action_type_label(string $type): string
{
    return match ($type) {
        'olusturuldu'    => 'Görev Oluşturuldu',
        'durum_degisti'  => 'Sütun / Durum Değişti',
        'guncellendi'    => 'Görev Güncellendi',
        'atama_degisti'  => 'Sorumlu Değişti',
        'yorum_eklendi'  => 'Yorum Eklendi',
        'alt_gorev'      => 'Alt Görev İşlemi',
        default          => 'İşlem Kaydı',
    };
}

/**
 * Ad Soyad bilgisinden 2 harfli avatar kısaltması üretir.
 */
function user_initials(string $fullName): string
{
    $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($parts) === 0) {
        return 'KU';
    }
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    }
    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $last  = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');
    return mb_strtoupper($first . $last, 'UTF-8');
}

/**
 * Tarihi okunabilir Türkçe kısa formata dönüştürür (Örn: 24 Ara 2026).
 */
function format_date_tr(?string $dateStr, bool $withTime = false): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return 'Belirtilmedi';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $months = [
        1 => 'Oca', 2 => 'Şub', 3 => 'Mar', 4 => 'Nis',
        5 => 'May', 6 => 'Haz', 7 => 'Tem', 8 => 'Ağu',
        9 => 'Eyl', 10 => 'Eki', 11 => 'Kas', 12 => 'Ara',
    ];
    $day   = date('d', $ts);
    $month = $months[(int)date('n', $ts)] ?? date('m', $ts);
    $year  = date('Y', $ts);
    $base  = "{$day} {$month} {$year}";

    return $withTime ? $base . ' ' . date('H:i', $ts) : $base;
}

/**
 * Görevin son teslim tarihinin gecikip gecikmediğini kontrol eder.
 */
function due_date_state(?string $dueDate, string $taskStatus): string
{
    if ($taskStatus === 'done' || $dueDate === null || $dueDate === '') {
        return 'normal';
    }
    $today = date('Y-m-d');
    if ($dueDate < $today) {
        return 'overdue';
    }
    $soon = date('Y-m-d', strtotime('+2 days'));
    if ($dueDate <= $soon) {
        return 'soon';
    }
    return 'normal';
}

/**
 * Görev hareket / denetim tablosuna (gorev_hareketleri) PDO Prepared Statement ile kayıt ekler.
 */
function log_task_activity(
    PDO $pdo,
    int $taskId,
    ?int $userId,
    string $actionType,
    ?string $oldStatus,
    ?string $newStatus,
    string $description
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO gorev_hareketleri (gorev_id, kullanici_id, islem_tipi, eski_durum, yeni_durum, aciklama, olusturulma_tarihi)
         VALUES (:gorev_id, :kullanici_id, :islem_tipi, :eski_durum, :yeni_durum, :aciklama, :tarih)'
    );
    $stmt->execute([
        ':gorev_id'     => $taskId,
        ':kullanici_id' => $userId,
        ':islem_tipi'   => $actionType,
        ':eski_durum'   => $oldStatus,
        ':yeni_durum'   => $newStatus,
        ':aciklama'     => clean_str($description, 500),
        ':tarih'        => date('Y-m-d H:i:s'),
    ]);
}

/**
 * Statik varlıklara (CSS/JS/SVG) dosya değiştirilme zamanına göre önbellek kırıcı (?v=...) ekler.
 */
function asset_url(string $relativePath): string
{
    $cleanPath = ltrim($relativePath, '/');
    $fullPath  = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
    $ver       = is_file($fullPath) ? (string)filemtime($fullPath) : '2.4';
    return $cleanPath . '?v=' . $ver;
}
