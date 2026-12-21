<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Yönetici (Admin) Ekip ve Rol Yönetim Modülü
 * Yalnızca 'admin' rolündeki kullanıcılar erişebilir (require_admin()).
 * Tam Kullanıcı CRUD + password_hash() + Rol Ayrımı (Admin / Kullanıcı)
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_admin();
$pdo         = get_pdo();

$allowedDepartments = [
    'Yazılım Geliştirme',
    'Ürün Yönetimi',
    'Bilgi Güvenliği',
    'Kurumsal Operasyon',
    'Tasarım & UX',
    'Veri & Analitik',
    'Yönetim Kurulu',
];
$allowedRoles  = ['admin', 'kullanici'];
$allowedColors = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#db2777', '#dc2626', '#0f766e'];

// ============================================================================
// KULLANICI CRUD İŞLEMLERİ (Create, Update, Delete)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['form_action'] ?? '');

    if ($action === 'create_user' || $action === 'update_user') {
        $userId     = (int)($_POST['user_id'] ?? 0);
        $adSoyad    = clean_str($_POST['ad_soyad'] ?? '', 100);
        $eposta     = mb_strtolower(clean_str($_POST['eposta'] ?? '', 150), 'UTF-8');
        $rol        = (string)($_POST['rol'] ?? 'kullanici');
        $departman  = clean_str($_POST['departman'] ?? 'Yazılım Geliştirme', 80);
        $unvan      = clean_str($_POST['unvan'] ?? '', 100);
        $avatarRenk = clean_str($_POST['avatar_renk'] ?? '#4f46e5', 20);
        $aktif      = isset($_POST['aktif']) && $_POST['aktif'] === '1' ? 1 : 0;
        $password   = (string)($_POST['password'] ?? '');

        $errors = [];
        if (mb_strlen($adSoyad, 'UTF-8') < 3) {
            $errors[] = 'Ad Soyad en az 3 karakter olmalıdır.';
        }
        if ($eposta === '' || !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Lütfen geçerli bir e-posta adresi girin.';
        }
        if (!in_array($rol, $allowedRoles, true)) {
            $errors[] = 'Geçersiz kullanıcı rolü.';
        }
        if (!in_array($departman, $allowedDepartments, true)) {
            $errors[] = 'Geçersiz departman seçimi.';
        }
        if (mb_strlen($unvan, 'UTF-8') < 2) {
            $errors[] = 'Lütfen görev unvanını girin.';
        }
        if (!in_array($avatarRenk, $allowedColors, true)) {
            $avatarRenk = '#4f46e5';
        }

        // E-posta tekillik kontrolü
        $dup = $pdo->prepare('SELECT id FROM kullanicilar WHERE LOWER(eposta) = LOWER(:eposta) AND id != :id LIMIT 1');
        $dup->execute([':eposta' => $eposta, ':id' => $userId]);
        if ($dup->fetch()) {
            $errors[] = 'Bu e-posta adresi sistemde başka bir kullanıcıya kayıtlı.';
        }

        if ($action === 'create_user' || $password !== '') {
            $pwdErr = validate_password_strength($password);
            if ($pwdErr !== null) {
                $errors[] = $pwdErr;
            }
        }

        // Kendi hesabının admin yetkisini kaldırma veya pasife alma koruması
        if ($action === 'update_user' && $userId === (int)$currentUser['id']) {
            if ($rol !== 'admin' || $aktif !== 1) {
                $errors[] = 'Güvenlik gereği kendi aktif Yönetici (Admin) rolünüzü düşüremez veya hesabınızı pasife alamazsınız.';
            }
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect('kullanicilar.php');
        }

        if ($action === 'create_user') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare(
                'INSERT INTO kullanicilar (ad_soyad, eposta, sifre_hash, rol, departman, unvan, avatar_renk, aktif, olusturulma_tarihi)
                 VALUES (:ad_soyad, :eposta, :hash, :rol, :departman, :unvan, :renk, :aktif, :tarih)'
            );
            $ins->execute([
                ':ad_soyad'  => $adSoyad,
                ':eposta'    => $eposta,
                ':hash'      => $hash,
                ':rol'       => $rol,
                ':departman' => $departman,
                ':unvan'     => $unvan,
                ':renk'      => $avatarRenk,
                ':aktif'     => $aktif,
                ':tarih'     => date('Y-m-d H:i:s'),
            ]);
            set_flash('success', '"' . $adSoyad . '" kullanıcısı (' . ($rol === 'admin' ? 'Admin' : 'Kullanıcı') . ') başarıyla oluşturuldu.');
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd  = $pdo->prepare(
                    'UPDATE kullanicilar
                     SET ad_soyad = :ad_soyad, eposta = :eposta, sifre_hash = :hash, rol = :rol,
                         departman = :departman, unvan = :unvan, avatar_renk = :renk, aktif = :aktif
                     WHERE id = :id'
                );
                $upd->execute([
                    ':ad_soyad'  => $adSoyad,
                    ':eposta'    => $eposta,
                    ':hash'      => $hash,
                    ':rol'       => $rol,
                    ':departman' => $departman,
                    ':unvan'     => $unvan,
                    ':renk'      => $avatarRenk,
                    ':aktif'     => $aktif,
                    ':id'        => $userId,
                ]);
            } else {
                $upd = $pdo->prepare(
                    'UPDATE kullanicilar
                     SET ad_soyad = :ad_soyad, eposta = :eposta, rol = :rol,
                         departman = :departman, unvan = :unvan, avatar_renk = :renk, aktif = :aktif
                     WHERE id = :id'
                );
                $upd->execute([
                    ':ad_soyad'  => $adSoyad,
                    ':eposta'    => $eposta,
                    ':rol'       => $rol,
                    ':departman' => $departman,
                    ':unvan'     => $unvan,
                    ':renk'      => $avatarRenk,
                    ':aktif'     => $aktif,
                    ':id'        => $userId,
                ]);
            }
            set_flash('success', 'Kullanıcı bilgileri ve rol yetkileri güncellendi.');
        }
        redirect('kullanicilar.php');
    }

    if ($action === 'delete_user') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId === (int)$currentUser['id']) {
            set_flash('error', 'Kendi aktif yönetici hesabınızı silemezsiniz.');
            redirect('kullanicilar.php');
        }

        $pdo->beginTransaction();
        // Kullanıcının oluşturduğu proje/görevlerin sahipliğini aktif Admin'e devret (RESTRICT hatasını önle)
        $rePrj = $pdo->prepare('UPDATE projeler SET olusturan_id = :admin_id WHERE olusturan_id = :uid');
        $rePrj->execute([':admin_id' => (int)$currentUser['id'], ':uid' => $userId]);

        $reTsk = $pdo->prepare('UPDATE gorevler SET olusturan_id = :admin_id WHERE olusturan_id = :uid');
        $reTsk->execute([':admin_id' => (int)$currentUser['id'], ':uid' => $userId]);

        $del = $pdo->prepare('DELETE FROM kullanicilar WHERE id = :id');
        $del->execute([':id' => $userId]);
        $pdo->commit();

        set_flash('success', 'Kullanıcı hesabı sistemden silindi.');
        redirect('kullanicilar.php');
    }
}

// ============================================================================
// KULLANICI LİSTELEME VE FİLTRELEME
// ============================================================================
$filterRol = clean_str($_GET['rol'] ?? '', 20);
$filterQ   = clean_str($_GET['q'] ?? '', 100);

$where  = [];
$params = [];
if (in_array($filterRol, $allowedRoles, true)) {
    $where[]        = 'k.rol = :rol';
    $params[':rol'] = $filterRol;
}
if ($filterQ !== '') {
    $where[]       = '(LOWER(k.ad_soyad) LIKE LOWER(:q1) OR LOWER(k.eposta) LIKE LOWER(:q2) OR LOWER(k.departman) LIKE LOWER(:q3))';
    $params[':q1'] = '%' . $filterQ . '%';
    $params[':q2'] = '%' . $filterQ . '%';
    $params[':q3'] = '%' . $filterQ . '%';
}
$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT
        k.*,
        (SELECT COUNT(*) FROM gorevler g WHERE g.atanan_id = k.id) AS atanan_gorev,
        (SELECT COUNT(*) FROM gorevler g WHERE g.atanan_id = k.id AND g.durum = 'done') AS tamamlanan_gorev
    FROM kullanicilar k
    {$whereSql}
    ORDER BY k.rol ASC, k.id ASC
");
$stmt->execute($params);
$userRows = $stmt->fetchAll();

$activeNav     = 'kullanicilar';
$pageTitle     = 'Ekip & Rol Yetkilendirme Yönetimi';
$pageSubtitle  = 'Yönetici (Admin) paneli: kullanıcı hesapları, roller ve oturum erişim kontrolü';
$headerActions = '<button type="button" class="btn btn-primary" data-open-create-user>+ Yeni Kullanıcı Ekle</button>';

require_once __DIR__ . '/includes/header.php';
?>

<search class="filter-bar" aria-label="Kullanıcı arama ve rol filtreleme">
    <form action="kullanicilar.php" method="GET" class="filter-form">
        <div class="filter-search-wrap">
            <label for="usr_q" class="visually-hidden">Kullanıcı ara</label>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" id="usr_q" name="q" value="<?= e($filterQ) ?>" placeholder="Ad soyad, e-posta veya departman ara..." spellcheck="false">
        </div>

        <div class="filter-select-group">
            <label for="usr_rol" class="visually-hidden">Rol filtresi</label>
            <select id="usr_rol" name="rol">
                <option value="">Tüm Roller (Admin + Kullanıcı)</option>
                <option value="admin" <?= $filterRol === 'admin' ? 'selected' : '' ?>>Yönetici (Admin)</option>
                <option value="kullanici" <?= $filterRol === 'kullanici' ? 'selected' : '' ?>>Ekip Üyesi (Kullanıcı)</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Filtrele</button>
            <?php if ($filterRol !== '' || $filterQ !== ''): ?>
                <a href="kullanicilar.php" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </div>
    </form>
</search>

<section class="panel-card" aria-label="Sistem kullanıcıları tablosu">
    <div class="panel-header">
        <div>
            <h2>Kayıtlı Kullanıcılar &amp; Yetki Rolleri (<?= count($userRows) ?> Hesap)</h2>
            <p>Şifreler veritabanında <code>password_hash()</code> ile şifrelenmiş olarak tutulur.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kullanıcı</th>
                    <th>E-posta</th>
                    <th>Departman / Unvan</th>
                    <th>Yetki Rolü</th>
                    <th>Durum</th>
                    <th>Görev Performansı</th>
                    <th>Son Giriş</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userRows as $u): ?>
                    <?php
                        $uid     = (int)$u['id'];
                        $usrJson = json_encode([
                            'id'          => $uid,
                            'ad_soyad'    => $u['ad_soyad'],
                            'eposta'      => $u['eposta'],
                            'rol'         => $u['rol'],
                            'departman'   => $u['departman'],
                            'unvan'       => $u['unvan'],
                            'avatar_renk' => $u['avatar_renk'],
                            'aktif'       => (int)$u['aktif'] === 1,
                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                    ?>
                    <tr>
                        <td>
                            <div class="user-inline">
                                <span class="avatar avatar-sm" style="--avatar-bg: <?= e($u['avatar_renk']) ?>">
                                    <?= e(user_initials($u['ad_soyad'])) ?>
                                </span>
                                <strong><?= e($u['ad_soyad']) ?></strong>
                            </div>
                        </td>
                        <td><code><?= e($u['eposta']) ?></code></td>
                        <td>
                            <div class="cell-stack">
                                <span><?= e($u['departman']) ?></span>
                                <small><?= e($u['unvan']) ?></small>
                            </div>
                        </td>
                        <td>
                            <span class="role-pill <?= $u['rol'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                <?= $u['rol'] === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int)$u['aktif'] === 1): ?>
                                <span class="state-dot state-active">Aktif</span>
                            <?php else: ?>
                                <span class="state-dot state-passive">Pasif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span><?= (int)$u['tamamlanan_gorev'] ?> / <?= (int)$u['atanan_gorev'] ?> Tamamlandı</span>
                        </td>
                        <td class="nowrap-cell">
                            <small><?= $u['son_giris'] ? e(format_date_tr($u['son_giris'], true)) : 'Henüz giriş yok' ?></small>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-xs" data-edit-user="<?= e($usrJson) ?>">
                                    Düzenle
                                </button>
                                <?php if ($uid !== (int)$currentUser['id']): ?>
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-xs"
                                        data-delete-user="<?= $uid ?>"
                                        data-delete-user-name="<?= e($u['ad_soyad']) ?>"
                                    >
                                        Sil
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Kullanıcı Ekle / Düzenle Modalı -->
<dialog id="userFormDialog" class="app-dialog" closedby="any" aria-labelledby="usrDialogTitle">
    <div class="dialog-header">
        <h1 id="usrDialogTitle" class="dialog-title">Yeni Kullanıcı Hesabı Oluştur</h1>
        <button type="button" class="icon-btn" data-close-dialog="userFormDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>

    <form action="kullanicilar.php" method="POST" id="userCrudForm" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" id="uf_action" value="create_user">
        <input type="hidden" name="user_id" id="uf_id" value="0">

        <div class="form-row-2">
            <div class="field">
                <label for="uf_ad">Ad Soyad <span aria-hidden="true">*</span></label>
                <input type="text" id="uf_ad" name="ad_soyad" minlength="3" maxlength="100" required autofocus>
            </div>

            <div class="field">
                <label for="uf_eposta">Kurumsal E-posta <span aria-hidden="true">*</span></label>
                <input type="email" id="uf_eposta" name="eposta" maxlength="150" spellcheck="false" required>
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="uf_departman">Departman <span aria-hidden="true">*</span></label>
                <select id="uf_departman" name="departman" required>
                    <?php foreach ($allowedDepartments as $dep): ?>
                        <option value="<?= e($dep) ?>"><?= e($dep) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="uf_unvan">Görev Unvanı <span aria-hidden="true">*</span></label>
                <input type="text" id="uf_unvan" name="unvan" minlength="2" maxlength="100" placeholder="Örn: Kıdemli Uzman" required>
            </div>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="uf_rol">Sistem Rolü <span aria-hidden="true">*</span></label>
                <select id="uf_rol" name="rol" required>
                    <option value="kullanici">Ekip Üyesi (Kullanıcı)</option>
                    <option value="admin">Sistem Yöneticisi (Admin)</option>
                </select>
            </div>

            <div class="field checkbox-field">
                <span class="field-fake-label">Oturum Erişimi</span>
                <label class="checkbox-inline">
                    <input type="checkbox" id="uf_aktif" name="aktif" value="1" checked>
                    <span>Hesap Aktif (Giriş Yapabilir)</span>
                </label>
            </div>
        </div>

        <div class="field">
            <label for="uf_password" id="uf_pwd_label">Şifre <span aria-hidden="true">*</span></label>
            <span class="hint" id="uf_pwd_hint">En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.</span>
            <div class="password-input-wrap">
                <input type="password" id="uf_password" name="password" autocomplete="new-password" minlength="8" aria-describedby="uf_pwd_hint" required>
                <button type="button" class="pwd-toggle-btn" data-toggle-password="uf_password" aria-pressed="false" aria-label="Şifreyi göster">Göster</button>
            </div>
        </div>

        <fieldset class="color-fieldset">
            <legend>Avatar Rengi</legend>
            <div class="color-swatch-row">
                <?php foreach ($allowedColors as $idx => $hex): ?>
                    <label class="swatch-option">
                        <input type="radio" name="avatar_renk" value="<?= e($hex) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                        <span class="swatch-circle" style="--swatch-color: <?= e($hex) ?>"></span>
                        <span class="visually-hidden"><?= e($hex) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="dialog-footer">
            <button type="button" class="btn btn-ghost" data-close-dialog="userFormDialog">Vazgeç</button>
            <button type="submit" class="btn btn-primary" id="uf_submit">Kullanıcıyı Kaydet</button>
        </div>
    </form>
</dialog>

<!-- Kullanıcı Silme Onay Modalı -->
<dialog id="deleteUserDialog" class="app-dialog app-dialog-sm" closedby="any" aria-labelledby="delUsrTitle">
    <div class="dialog-header">
        <h1 id="delUsrTitle" class="dialog-title">Kullanıcı Hesabını Sil</h1>
        <button type="button" class="icon-btn" data-close-dialog="deleteUserDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>
    <form action="kullanicilar.php" method="POST" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_user">
        <input type="hidden" name="user_id" id="del_usr_id" value="0">

        <p class="confirm-text">
            <strong id="del_usr_name">Seçili kullanıcı</strong> hesabını sistemden silmek istediğinize emin misiniz? Atanmış görevleri boşa çıkarılacak, oluşturduğu kayıtlar yönetici hesabına devredilecektir.
        </p>

        <div class="dialog-footer">
            <button type="button" class="btn btn-secondary" data-close-dialog="deleteUserDialog" autofocus>Vazgeç</button>
            <button type="submit" class="btn btn-danger">Evet, Kullanıcıyı Sil</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
