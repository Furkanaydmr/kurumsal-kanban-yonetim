<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Kullanıcı Giriş Sayfası (SESSION + password_verify + CSRF)
 */

require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect('index.php');
}

$errorMessage = '';
$emailInput   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMessage = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen tekrar deneyin.';
    } else {
        $emailInput = clean_str($_POST['email'] ?? '', 150);
        $password   = (string)($_POST['password'] ?? '');

        if ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Lütfen geçerli bir kurumsal e-posta adresi girin.';
        } elseif ($password === '') {
            $errorMessage = 'Lütfen şifrenizi girin.';
        } else {
            $result = attempt_login($emailInput, $password);
            if ($result['ok']) {
                set_flash('success', 'Hoş geldiniz, ' . $result['user']['ad_soyad'] . '! Oturumunuz güvenle başlatıldı.');
                redirect('index.php');
            } else {
                $errorMessage = $result['message'];
            }
        }
    }
}

$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
    try {
        document.querySelector('meta[name="color-scheme"]').content = localStorage.getItem("color-scheme") ?? "light dark";
    } catch (e) {}
    </script>
    <title>Kurumsal Giriş — FlowDesk Kanban Yönetim Panosu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
<div class="auth-layout">
    <!-- Sol Kurumsal Vitrin Paneli -->
    <section class="auth-showcase" aria-label="Platform tanıtımı">
        <div class="showcase-header">
            <span class="brand-logo brand-logo-lg" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
                    <rect x="3" y="3" width="5" height="18" rx="1.8" fill="currentColor"/>
                    <rect x="10" y="3" width="5" height="13" rx="1.8" fill="currentColor" opacity="0.75"/>
                    <rect x="17" y="3" width="4" height="9" rx="1.8" fill="currentColor" opacity="0.5"/>
                </svg>
            </span>
            <div>
                <strong class="showcase-brand-title">FlowDesk Kurumsal</strong>
                <span class="showcase-brand-sub">Görev &amp; Proje Verimlilik Platformu</span>
            </div>
        </div>

        <div class="showcase-hero">
            <span class="showcase-pill">Kurumsal Çevik İş Akışı</span>
            <h1>Projelerinizi <span>Yapılacaklar</span>, <span>Yapılıyor</span> ve <span>Tamamlandı</span> akışıyla yönetin.</h1>
            <p>Departmanlar arası görev dağılımını, öncelikleri, alt kontrol listelerini ve tüm durum geçiş geçmişini tek bir güvenli merkezden takip edin.</p>
        </div>

        <!-- Görsel Mini Kanban Önizleme Kartları -->
        <div class="showcase-kanban-preview" aria-hidden="true">
            <div class="mini-col">
                <div class="mini-col-head"><span class="dot dot-todo"></span>Yapılacaklar <b>4</b></div>
                <div class="mini-card">
                    <span class="mini-tag mini-tag-high">Yüksek</span>
                    <strong>ERP API Güvenlik Denetimi</strong>
                    <small>Bilgi Güvenliği • 12 Saat</small>
                </div>
            </div>
            <div class="mini-col">
                <div class="mini-col-head"><span class="dot dot-progress"></span>Yapılıyor <b>3</b></div>
                <div class="mini-card mini-card-active">
                    <span class="mini-tag mini-tag-crit">Kritik</span>
                    <strong>Q4 Kurumsal Bütçe Raporu</strong>
                    <small>Ürün Yönetimi • %75 Tamamlandı</small>
                </div>
            </div>
            <div class="mini-col">
                <div class="mini-col-head"><span class="dot dot-done"></span>Tamamlandı <b>8</b></div>
                <div class="mini-card mini-card-done">
                    <span class="mini-tag mini-tag-low">Tamam</span>
                    <strong>SSO Oturum Altyapısı Geçişi</strong>
                    <small>Yazılım Ekibi • Doğrulandı</small>
                </div>
            </div>
        </div>

        <div class="showcase-badges">
            <span>PDO &amp; İlişkili Tablolar</span>
            <span>Bcrypt Şifreleme</span>
            <span>Admin / Kullanıcı Rolleri</span>
            <span>XSS &amp; CSRF Koruması</span>
        </div>
    </section>

    <!-- Sağ Oturum Açma Formu -->
    <main class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <h2>Hesabınıza Giriş Yapın</h2>
                <p>Kanban panosuna erişmek için kurumsal kimlik bilgilerinizi girin.</p>
            </div>

            <?php foreach ($flashes as $flash): ?>
                <div class="flash-alert flash-<?= e($flash['type']) ?>" role="status">
                    <span class="flash-text"><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="flash-alert flash-error" role="alert">
                    <span class="flash-icon" aria-hidden="true">!</span>
                    <span class="flash-text"><?= e($errorMessage) ?></span>
                </div>
            <?php endif; ?>

            <form action="giris.php" method="POST" class="auth-form" id="loginForm">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">Kurumsal E-posta Adresi <span aria-hidden="true">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($emailInput) ?>"
                        autocomplete="username"
                        spellcheck="false"
                        enterkeyhint="next"
                        placeholder="ad.soyad@flowdesk.com.tr"
                        data-error="login-email-err"
                        required
                        autofocus
                    >
                    <div id="login-email-err" class="error-msg">
                        <span role="img" aria-label="Hata">⚠</span> Lütfen ornek@flowdesk.com.tr biçiminde geçerli bir e-posta girin.
                    </div>
                </div>

                <div class="field">
                    <div class="field-label-row">
                        <label for="password">Şifre <span aria-hidden="true">*</span></label>
                    </div>
                    <div class="password-input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            placeholder="••••••••"
                            data-error="login-pwd-err"
                            required
                        >
                        <button
                            type="button"
                            class="pwd-toggle-btn"
                            data-toggle-password="password"
                            aria-pressed="false"
                            aria-label="Şifreyi göster"
                        >
                            Göster
                        </button>
                    </div>
                    <div id="login-pwd-err" class="error-msg">
                        <span role="img" aria-label="Hata">⚠</span> Lütfen hesap şifrenizi girin.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Oturum Aç
                </button>
            </form>

            <!-- Hızlı Test / Değerlendirme Hesapları -->
            <div class="demo-accounts-box">
                <div class="demo-box-title">Hızlı Değerlendirme Hesapları (Tek Tıkla Doldur)</div>
                <div class="demo-grid">
                    <button
                        type="button"
                        class="demo-account-btn"
                        data-fill-email="admin@flowdesk.com.tr"
                        data-fill-pass="Admin123!"
                    >
                        <span class="role-pill role-admin">Admin Rolü</span>
                        <strong>admin@flowdesk.com.tr</strong>
                        <code>Şifre: Admin123!</code>
                    </button>

                    <button
                        type="button"
                        class="demo-account-btn"
                        data-fill-email="elif.kaya@flowdesk.com.tr"
                        data-fill-pass="Kullanici123!"
                    >
                        <span class="role-pill role-user">Kullanıcı Rolü</span>
                        <strong>elif.kaya@flowdesk.com.tr</strong>
                        <code>Şifre: Kullanici123!</code>
                    </button>
                </div>
            </div>

            <p class="auth-switch">
                Henüz kurumsal hesabınız yok mu?
                <a href="kayit.php">Yeni Ekip Üyesi Kaydı Oluşturun</a>
            </p>
        </div>
    </main>
</div>
<script src="assets/js/app.js" defer></script>
</body>
</html>
