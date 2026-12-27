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
    <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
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
            <span class="showcase-kicker">Kurumsal Operasyon &amp; İş Akışı</span>
            <h1>Kurumsal görev akışını tek merkezden yönetin.</h1>
            <p>Departmanlar arası görev dağılımını, teslim önceliklerini, alt kontrol listelerini ve tüm sütun geçiş kayıtlarını sade ve izlenebilir bir yapıda takip edin.</p>
        </div>

        <!-- Canlı Animasyonlu Mimari İş Akışı Önizlemesi -->
        <div class="showcase-workflow" aria-hidden="true">
            <div class="wf-column">
                <div class="wf-col-head">
                    <span class="dot dot-todo"></span>
                    <span>Yapılacaklar</span>
                    <b>04</b>
                </div>
                <div class="wf-card">
                    <span class="wf-code">PRJ-ERP</span>
                    <strong>Fatura Mutabakat Servisi</strong>
                    <span class="wf-meta">Yüksek • 14 sa</span>
                </div>
                <div class="wf-card wf-card-ghost">
                    <span class="wf-code">PRJ-SEC</span>
                    <strong>Erişim Politikası İncelemesi</strong>
                    <span class="wf-meta">Planlandı</span>
                </div>
            </div>

            <div class="wf-column wf-column-active">
                <div class="wf-col-head">
                    <span class="dot dot-progress dot-live"></span>
                    <span>Yapılıyor</span>
                    <b>03</b>
                </div>
                <div class="wf-card wf-card-moving">
                    <span class="wf-code">PRJ-ERP</span>
                    <strong>Stok Senkronizasyon Kuyruğu</strong>
                    <div class="wf-progress-track"><span class="wf-progress-fill"></span></div>
                    <span class="wf-meta">Kritik • 2/3 adım</span>
                </div>
                <div class="wf-card wf-card-ghost">
                    <span class="wf-code">PRJ-MOB</span>
                    <strong>Portal Arayüz Prototipi</strong>
                    <span class="wf-meta">Aktif • 12 sa</span>
                </div>
            </div>

            <div class="wf-column">
                <div class="wf-col-head">
                    <span class="dot dot-done"></span>
                    <span>Tamamlandı</span>
                    <b>08</b>
                </div>
                <div class="wf-card wf-card-done">
                    <span class="wf-code">PRJ-SEC</span>
                    <strong>Oturum Altyapısı Denetimi</strong>
                    <span class="wf-meta">Doğrulandı</span>
                </div>
                <div class="wf-card wf-card-ghost">
                    <span class="wf-code">PRJ-BI</span>
                    <strong>Veri Temizliği Faz-1</strong>
                    <span class="wf-meta">Arşivlendi</span>
                </div>
            </div>
        </div>

        <div class="showcase-status-bar">
            <span>v2.4</span>
            <span class="status-sep" aria-hidden="true">•</span>
            <span>Kurumsal Çalışma Alanı</span>
            <span class="status-sep" aria-hidden="true">•</span>
            <span>Güvenli Oturum</span>
        </div>
    </section>

    <!-- Sağ Oturum Açma Formu -->
    <main class="auth-panel">
        <div class="auth-toolbar">
            <button type="button" class="icon-btn theme-toggle-btn" id="themeToggleBtn" title="Açık / Koyu Tema Değiştir">
                <svg class="icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.5"/><line x1="12" y1="1.5" x2="12" y2="3.5"/><line x1="12" y1="20.5" x2="12" y2="22.5"/><line x1="4.6" y1="4.6" x2="6" y2="6"/><line x1="18" y1="18" x2="19.4" y2="19.4"/><line x1="1.5" y1="12" x2="3.5" y2="12"/><line x1="20.5" y1="12" x2="22.5" y2="12"/><line x1="4.6" y1="19.4" x2="6" y2="18"/><line x1="18" y1="6" x2="19.4" y2="4.6"/>
                </svg>
                <svg class="icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
                <span class="visually-hidden">Temayı değiştir</span>
            </button>
        </div>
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
<script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
