<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Kullanıcı Profil ve Şifre Güvenliği Sayfası
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login();
$pdo = get_pdo();

$allowedDepartments = [
    'Yazılım Geliştirme',
    'Ürün Yönetimi',
    'Bilgi Güvenliği',
    'Kurumsal Operasyon',
    'Tasarım & UX',
    'Veri & Analitik',
    'Yönetim Kurulu',
];
$allowedColors = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#db2777', '#dc2626', '#0f766e'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['form_action'] ?? '';

    if ($action === 'update_profile') {
        $adSoyad    = clean_str($_POST['ad_soyad'] ?? '', 100);
        $departman  = clean_str($_POST['departman'] ?? '', 80);
        $unvan      = clean_str($_POST['unvan'] ?? '', 100);
        $avatarRenk = clean_str($_POST['avatar_renk'] ?? '#4f46e5', 20);

        if (mb_strlen($adSoyad, 'UTF-8') < 3) {
            set_flash('error', 'Ad Soyad en az 3 karakter olmalıdır.');
        } elseif (!in_array($departman, $allowedDepartments, true)) {
            set_flash('error', 'Geçersiz departman seçimi.');
        } elseif (mb_strlen($unvan, 'UTF-8') < 2) {
            set_flash('error', 'Lütfen görev unvanınızı girin.');
        } else {
            if (!in_array($avatarRenk, $allowedColors, true)) {
                $avatarRenk = '#4f46e5';
            }
            $stmt = $pdo->prepare(
                'UPDATE kullanicilar
                 SET ad_soyad = :ad_soyad, departman = :departman, unvan = :unvan, avatar_renk = :renk
                 WHERE id = :id'
            );
            $stmt->execute([
                ':ad_soyad'  => $adSoyad,
                ':departman' => $departman,
                ':unvan'     => $unvan,
                ':renk'      => $avatarRenk,
                ':id'        => (int)$currentUser['id'],
            ]);
            set_flash('success', 'Profil bilgileriniz başarıyla güncellendi.');
            redirect('profil.php');
        }
    } elseif ($action === 'change_password') {
        $currentPwd = (string)($_POST['current_password'] ?? '');
        $newPwd     = (string)($_POST['new_password'] ?? '');

        $stmt = $pdo->prepare('SELECT sifre_hash FROM kullanicilar WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$currentUser['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPwd, (string)$row['sifre_hash'])) {
            set_flash('error', 'Mevcut şifrenizi hatalı girdiniz.');
        } else {
            $pwdErr = validate_password_strength($newPwd);
            if ($pwdErr !== null) {
                set_flash('error', $pwdErr);
            } else {
                $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE kullanicilar SET sifre_hash = :hash WHERE id = :id');
                $upd->execute([
                    ':hash' => $newHash,
                    ':id'   => (int)$currentUser['id'],
                ]);
                set_flash('success', 'Şifreniz password_hash() ile güvenli şekilde güncellendi.');
                redirect('profil.php');
            }
        }
    }
}

// Kullanıcının kişisel görev istatistikleri
$statStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS toplam,
        SUM(CASE WHEN durum = 'todo' THEN 1 ELSE 0 END) AS todo_sayi,
        SUM(CASE WHEN durum = 'in_progress' THEN 1 ELSE 0 END) AS progress_sayi,
        SUM(CASE WHEN durum = 'done' THEN 1 ELSE 0 END) AS done_sayi
     FROM gorevler
     WHERE atanan_id = :uid"
);
$statStmt->execute([':uid' => (int)$currentUser['id']]);
$myStats = $statStmt->fetch() ?: ['toplam' => 0, 'todo_sayi' => 0, 'progress_sayi' => 0, 'done_sayi' => 0];

$activeNav    = 'profil';
$pageTitle    = 'Profil & Hesap Güvenliği';
$pageSubtitle = 'Kişisel kurumsal bilgilerinizi ve oturum şifrenizi yönetin';

require_once __DIR__ . '/includes/header.php';
?>

<div class="kpi-grid">
    <article class="kpi-card">
        <span class="kpi-label">Üzerimdeki Toplam Görev</span>
        <strong class="kpi-value"><?= (int)$myStats['toplam'] ?></strong>
        <span class="kpi-foot">Atanan tüm görevler</span>
    </article>
    <article class="kpi-card">
        <span class="kpi-label">Yapılacaklar</span>
        <strong class="kpi-value kpi-todo"><?= (int)$myStats['todo_sayi'] ?></strong>
        <span class="kpi-foot">Başlamayı bekleyen</span>
    </article>
    <article class="kpi-card">
        <span class="kpi-label">Yapılıyor</span>
        <strong class="kpi-value kpi-progress"><?= (int)$myStats['progress_sayi'] ?></strong>
        <span class="kpi-foot">Aktif üzerinde çalışılan</span>
    </article>
    <article class="kpi-card">
        <span class="kpi-label">Tamamlandı</span>
        <strong class="kpi-value kpi-done"><?= (int)$myStats['done_sayi'] ?></strong>
        <span class="kpi-foot">Teslim edilen görevler</span>
    </article>
</div>

<div class="two-col-grid">
    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2>Kurumsal Profil Bilgileri</h2>
                <p>Kartlarda ve hareket geçmişinde görünen bilgileriniz.</p>
            </div>
            <span class="role-pill <?= $currentUser['rol'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                <?= $currentUser['rol'] === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı' ?>
            </span>
        </div>

        <form action="profil.php" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="update_profile">

            <div class="field">
                <label for="prof_eposta">Kurumsal E-posta (Değiştirilemez)</label>
                <input type="email" id="prof_eposta" value="<?= e($currentUser['eposta']) ?>" disabled>
            </div>

            <div class="field">
                <label for="prof_ad">Ad Soyad <span aria-hidden="true">*</span></label>
                <input type="text" id="prof_ad" name="ad_soyad" value="<?= e($currentUser['ad_soyad']) ?>" minlength="3" maxlength="100" required>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="prof_dep">Departman <span aria-hidden="true">*</span></label>
                    <select id="prof_dep" name="departman" required>
                        <?php foreach ($allowedDepartments as $dep): ?>
                            <option value="<?= e($dep) ?>" <?= $currentUser['departman'] === $dep ? 'selected' : '' ?>>
                                <?= e($dep) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="prof_unvan">Görev Unvanı <span aria-hidden="true">*</span></label>
                    <input type="text" id="prof_unvan" name="unvan" value="<?= e($currentUser['unvan']) ?>" minlength="2" maxlength="100" required>
                </div>
            </div>

            <fieldset class="color-fieldset">
                <legend>Avatar Rengi</legend>
                <div class="color-swatch-row">
                    <?php foreach ($allowedColors as $idx => $hex): ?>
                        <label class="swatch-option">
                            <input
                                type="radio"
                                name="avatar_renk"
                                value="<?= e($hex) ?>"
                                <?= ($currentUser['avatar_renk'] === $hex || ($idx === 0 && empty($currentUser['avatar_renk']))) ? 'checked' : '' ?>
                            >
                            <span class="swatch-circle" style="--swatch-color: <?= e($hex) ?>"></span>
                            <span class="visually-hidden"><?= e($hex) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Profil Bilgilerini Kaydet</button>
            </div>
        </form>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2>Şifre Güncelleme</h2>
                <p>Şifreniz veritabanında <code>password_hash()</code> (Bcrypt) ile saklanır.</p>
            </div>
        </div>

        <form action="profil.php" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="change_password">

            <div class="field">
                <label for="current_password">Mevcut Şifreniz <span aria-hidden="true">*</span></label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>

            <div class="field">
                <label for="new_password">Yeni Şifre <span aria-hidden="true">*</span></label>
                <span id="prof-pwd-hint" class="hint">En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.</span>
                <div class="password-input-wrap">
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        autocomplete="new-password"
                        minlength="8"
                        aria-describedby="prof-pwd-hint"
                        required
                    >
                    <button type="button" class="pwd-toggle-btn" data-toggle-password="new_password" aria-pressed="false" aria-label="Şifreyi göster">
                        Göster
                    </button>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Şifremi Güncelle</button>
            </div>
        </form>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
