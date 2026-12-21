<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Yeni Kullanıcı Kayıt Sayfası (password_hash + Prepared Statements)
 * Varsayılan olarak 'kullanici' rolü ile güvenli kayıt oluşturur.
 */

require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect('index.php');
}

$errors = [];
$form = [
    'ad_soyad'  => '',
    'eposta'    => '',
    'departman' => 'Yazılım Geliştirme',
    'unvan'     => '',
];

$allowedDepartments = [
    'Yazılım Geliştirme',
    'Ürün Yönetimi',
    'Bilgi Güvenliği',
    'Kurumsal Operasyon',
    'Tasarım & UX',
    'Veri & Analitik',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Güvenlik doğrulaması (CSRF) başarısız oldu.';
    } else {
        $form['ad_soyad']  = clean_str($_POST['ad_soyad'] ?? '', 100);
        $form['eposta']    = mb_strtolower(clean_str($_POST['eposta'] ?? '', 150), 'UTF-8');
        $form['departman'] = clean_str($_POST['departman'] ?? '', 80);
        $form['unvan']     = clean_str($_POST['unvan'] ?? '', 100);
        $password          = (string)($_POST['password'] ?? '');

        if (mb_strlen($form['ad_soyad'], 'UTF-8') < 3) {
            $errors[] = 'Ad Soyad alanı en az 3 karakter olmalıdır.';
        }
        if ($form['eposta'] === '' || !filter_var($form['eposta'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Lütfen geçerli bir e-posta adresi girin.';
        }
        if (!in_array($form['departman'], $allowedDepartments, true)) {
            $errors[] = 'Lütfen listeden geçerli bir departman seçin.';
        }
        if (mb_strlen($form['unvan'], 'UTF-8') < 2) {
            $errors[] = 'Lütfen görev unvanınızı belirtin (Örn: Kıdemli Uzman).';
        }

        $pwdError = validate_password_strength($password);
        if ($pwdError !== null) {
            $errors[] = $pwdError;
        }

        if (empty($errors)) {
            $pdo = get_pdo();
            $chk = $pdo->prepare('SELECT id FROM kullanicilar WHERE LOWER(eposta) = LOWER(:eposta) LIMIT 1');
            $chk->execute([':eposta' => $form['eposta']]);

            if ($chk->fetch()) {
                $errors[] = 'Bu e-posta adresi ile kayıtlı bir kullanıcı zaten mevcut.';
            } else {
                $palette = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#db2777'];
                $avatarColor = $palette[random_int(0, count($palette) - 1)];
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $ins = $pdo->prepare(
                    'INSERT INTO kullanicilar (ad_soyad, eposta, sifre_hash, rol, departman, unvan, avatar_renk, aktif, olusturulma_tarihi)
                     VALUES (:ad_soyad, :eposta, :sifre_hash, :rol, :departman, :unvan, :avatar_renk, 1, :tarih)'
                );
                $ins->execute([
                    ':ad_soyad'    => $form['ad_soyad'],
                    ':eposta'      => $form['eposta'],
                    ':sifre_hash'  => $hash,
                    ':rol'         => 'kullanici',
                    ':departman'   => $form['departman'],
                    ':unvan'       => $form['unvan'],
                    ':avatar_renk' => $avatarColor,
                    ':tarih'       => date('Y-m-d H:i:s'),
                ]);

                set_flash('success', 'Hesabınız başarıyla oluşturuldu! Şimdi giriş yapabilirsiniz.');
                redirect('giris.php');
            }
        }
    }
}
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
    <title>Yeni Ekip Üyesi Kaydı — FlowDesk Kurumsal Kanban</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
<div class="auth-layout">
    <section class="auth-showcase" aria-label="Kayıt bilgilendirmesi">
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
                <span class="showcase-brand-sub">Ekip Üyesi Kayıt Portalı</span>
            </div>
        </div>

        <div class="showcase-hero">
            <span class="showcase-pill">Rol Tabanlı Erişim (RBAC)</span>
            <h1>Ekibinize katılın ve görevlerinizi gerçek zamanlı takip edin.</h1>
            <p>Yeni kayıtlar güvenlik politikası gereği varsayılan olarak <strong>Kullanıcı (Ekip Üyesi)</strong> rolü ile açılır. Yönetici yetkileri sistem yöneticisi tarafından atanır.</p>
        </div>

        <div class="showcase-badges">
            <span>password_hash() Güvenliği</span>
            <span>Sunucu + İstemci Doğrulaması</span>
            <span>CSRF Korumalı Form</span>
        </div>
    </section>

    <main class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <h2>Yeni Hesap Oluştur</h2>
                <p>Bilgilerinizi eksiksiz doldurarak çalışma alanına katılın.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="flash-alert flash-error" role="alert">
                    <div>
                        <strong>Lütfen aşağıdaki alanları kontrol edin:</strong>
                        <ul class="error-summary-list">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form action="kayit.php" method="POST" class="auth-form">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="ad_soyad">Ad Soyad <span aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="ad_soyad"
                        name="ad_soyad"
                        value="<?= e($form['ad_soyad']) ?>"
                        autocomplete="name"
                        minlength="3"
                        maxlength="100"
                        placeholder="Örn: Mert Yılmaz"
                        data-error="reg-name-err"
                        required
                        autofocus
                    >
                    <div id="reg-name-err" class="error-msg">
                        <span role="img" aria-label="Hata">⚠</span> Lütfen en az 3 karakterden oluşan ad ve soyadınızı girin.
                    </div>
                </div>

                <div class="field">
                    <label for="reg_eposta">Kurumsal E-posta <span aria-hidden="true">*</span></label>
                    <input
                        type="email"
                        id="reg_eposta"
                        name="eposta"
                        value="<?= e($form['eposta']) ?>"
                        autocomplete="email"
                        spellcheck="false"
                        maxlength="150"
                        placeholder="mert.yilmaz@flowdesk.com.tr"
                        data-error="reg-email-err"
                        required
                    >
                    <div id="reg-email-err" class="error-msg">
                        <span role="img" aria-label="Hata">⚠</span> Lütfen geçerli bir e-posta adresi girin.
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="departman">Departman <span aria-hidden="true">*</span></label>
                        <select id="departman" name="departman" required>
                            <?php foreach ($allowedDepartments as $dep): ?>
                                <option value="<?= e($dep) ?>" <?= $form['departman'] === $dep ? 'selected' : '' ?>>
                                    <?= e($dep) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="unvan">Görev Unvanı <span aria-hidden="true">*</span></label>
                        <input
                            type="text"
                            id="unvan"
                            name="unvan"
                            value="<?= e($form['unvan']) ?>"
                            minlength="2"
                            maxlength="100"
                            placeholder="Örn: İş Analisti"
                            data-error="reg-title-err"
                            required
                        >
                        <div id="reg-title-err" class="error-msg">
                            <span role="img" aria-label="Hata">⚠</span> Lütfen unvanınızı girin.
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label for="reg_password">Şifre <span aria-hidden="true">*</span></label>
                    <span id="pwd-hint" class="hint">En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.</span>
                    <div class="password-input-wrap">
                        <input
                            type="password"
                            id="reg_password"
                            name="password"
                            autocomplete="new-password"
                            minlength="8"
                            aria-describedby="pwd-hint"
                            data-error="reg-pwd-err"
                            required
                        >
                        <button
                            type="button"
                            class="pwd-toggle-btn"
                            data-toggle-password="reg_password"
                            aria-pressed="false"
                            aria-label="Şifreyi göster"
                        >
                            Göster
                        </button>
                    </div>
                    <div id="reg-pwd-err" class="error-msg">
                        <span role="img" aria-label="Hata">⚠</span> Şifreniz en az 8 karakter olmalı ve kuralları sağlamalıdır.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Hesabı Oluştur
                </button>
            </form>

            <p class="auth-switch">
                Zaten hesabınız var mı?
                <a href="giris.php">Giriş Sayfasına Dönün</a>
            </p>
        </div>
    </main>
</div>
<script src="assets/js/app.js" defer></script>
</body>
</html>
