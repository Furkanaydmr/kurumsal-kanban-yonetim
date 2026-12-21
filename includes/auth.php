<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Oturum (SESSION) ve Rol Tabanlı Yetkilendirme Katmanı
 *
 * - Güvenli PHP oturum başlatma (HttpOnly, SameSite=Lax, Strict Mode)
 * - password_verify() / password_hash() kimlik doğrulama
 * - Admin ve Kullanıcı (2 farklı rol) erişim kontrolleri
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Güvenli parametrelerle PHP oturumunu başlatır.
 */
function init_secure_session(): void
{
    send_security_headers();

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('FLOWDESK_SESSID');
        session_start();
    }
}

init_secure_session();

/**
 * Oturum açmış kullanıcının güncel bilgilerini döndürür.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cachedUser = null;
    if ($cachedUser !== null) {
        return $cachedUser;
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, ad_soyad, eposta, rol, departman, unvan, avatar_renk, aktif
         FROM kullanicilar
         WHERE id = :id AND aktif = 1
         LIMIT 1'
    );
    $stmt->execute([':id' => (int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        return null;
    }

    // Oturumdaki rol bilgisini veritabanıyla senkron tut
    $_SESSION['user_role'] = $user['rol'];
    $_SESSION['user_name'] = $user['ad_soyad'];

    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Kullanıcının giriş yapmış olmasını zorunlu kılar.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Devam etmek için lütfen kurumsal hesabınızla giriş yapın.');
        redirect('giris.php');
    }
    return $user;
}

/**
 * Kullanıcının Admin (Yönetici) rolünde olmasını zorunlu kılar.
 */
function require_admin(): array
{
    $user = require_login();
    if (($user['rol'] ?? '') !== 'admin') {
        set_flash('error', 'Bu sayfaya veya işleme yalnızca Yönetici (Admin) rolündeki kullanıcılar erişebilir.');
        redirect('index.php');
    }
    return $user;
}

/**
 * Aktif kullanıcının Admin olup olmadığını döndürür.
 */
function is_admin(?array $user = null): bool
{
    $u = $user ?? current_user();
    return $u !== null && ($u['rol'] ?? '') === 'admin';
}

/**
 * Kullanıcının belirli bir görevi düzenleme yetkisi olup olmadığını kontrol eder.
 * Admin tüm görevleri düzenleyebilir; Kullanıcı kendisine atanan veya kendi oluşturduğu görevleri düzenleyebilir.
 */
function can_modify_task(array $task, array $user): bool
{
    if ($user['rol'] === 'admin') {
        return true;
    }
    $uid = (int)$user['id'];
    return ((int)($task['atanan_id'] ?? 0) === $uid) || ((int)($task['olusturan_id'] ?? 0) === $uid);
}

/**
 * Kullanıcının belirli bir görevi silme yetkisi olup olmadığını kontrol eder.
 * Admin tüm görevleri silebilir; Kullanıcı yalnızca kendi oluşturduğu görevleri silebilir.
 */
function can_delete_task(array $task, array $user): bool
{
    if ($user['rol'] === 'admin') {
        return true;
    }
    return (int)($task['olusturan_id'] ?? 0) === (int)$user['id'];
}

/**
 * E-posta ve şifre ile güvenli giriş yapar (password_verify + session_regenerate_id).
 */
function attempt_login(string $email, string $password): array
{
    // Basit oturum içi kaba kuvvet (brute-force) koruması
    $lockUntil = (int)($_SESSION['login_lock_until'] ?? 0);
    if ($lockUntil > time()) {
        $remaining = $lockUntil - time();
        return [
            'ok'      => false,
            'message' => "Çok fazla hatalı giriş denemesi. Lütfen {$remaining} saniye sonra tekrar deneyin.",
        ];
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, ad_soyad, eposta, sifre_hash, rol, departman, unvan, avatar_renk, aktif
         FROM kullanicilar
         WHERE LOWER(eposta) = LOWER(:eposta)
         LIMIT 1'
    );
    $stmt->execute([':eposta' => trim($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['sifre_hash'])) {
        $_SESSION['login_attempts'] = ((int)($_SESSION['login_attempts'] ?? 0)) + 1;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_lock_until'] = time() + 30;
            $_SESSION['login_attempts'] = 0;
        }
        return [
            'ok'      => false,
            'message' => 'E-posta adresi veya şifre hatalı. Lütfen bilgilerinizi kontrol edin.',
        ];
    }

    if ((int)$user['aktif'] !== 1) {
        return [
            'ok'      => false,
            'message' => 'Hesabınız pasif durumdadır. Lütfen sistem yöneticiniz ile iletişime geçin.',
        ];
    }

    // Başarılı giriş: Session Fixation saldırısına karşı oturum kimliğini yenile
    session_regenerate_id(true);
    unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);

    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['user_role']  = $user['rol'];
    $_SESSION['user_name']  = $user['ad_soyad'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $upd = $pdo->prepare('UPDATE kullanicilar SET son_giris = :tarih WHERE id = :id');
    $upd->execute([
        ':tarih' => date('Y-m-d H:i:s'),
        ':id'    => (int)$user['id'],
    ]);

    return ['ok' => true, 'user' => $user];
}

/**
 * Kullanıcı oturumunu güvenli biçimde sonlandırır.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
