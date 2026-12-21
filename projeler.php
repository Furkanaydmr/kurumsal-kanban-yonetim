<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Projeler Portföyü (Tam CRUD) ve Departman Verimlilik Analitiği
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login();
$pdo         = get_pdo();
$isAdminUser = is_admin($currentUser);

$allowedColors   = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#db2777', '#dc2626', '#0f766e'];
$allowedStatuses = ['aktif', 'beklemede', 'tamamlandi'];

// ============================================================================
// PROJE CRUD İŞLEMLERİ (Yönetici / Admin Yetkisiyle)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin();

    $action = (string)($_POST['form_action'] ?? '');

    if ($action === 'create_project' || $action === 'update_project') {
        $projeId   = (int)($_POST['proje_id'] ?? 0);
        $kod       = mb_strtoupper(clean_str($_POST['kod'] ?? '', 20), 'UTF-8');
        $baslik    = clean_str($_POST['baslik'] ?? '', 150);
        $aciklama  = clean_str($_POST['aciklama'] ?? '', 1500);
        $renk      = clean_str($_POST['renk'] ?? '#4f46e5', 20);
        $durum     = (string)($_POST['durum'] ?? 'aktif');
        $baslangic = trim((string)($_POST['baslangic_tarihi'] ?? '')) ?: null;
        $bitis     = trim((string)($_POST['bitis_tarihi'] ?? '')) ?: null;

        $errors = [];
        if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $kod)) {
            $errors[] = 'Proje kodu 3-20 karakter arası büyük harf, rakam veya tire içermelidir (Örn: PRJ-FIN).';
        }
        if (mb_strlen($baslik, 'UTF-8') < 3) {
            $errors[] = 'Proje başlığı en az 3 karakter olmalıdır.';
        }
        if (!in_array($durum, $allowedStatuses, true)) {
            $errors[] = 'Geçersiz proje durumu.';
        }
        if (!in_array($renk, $allowedColors, true)) {
            $renk = '#4f46e5';
        }
        if ($baslangic !== null && !is_valid_date($baslangic)) {
            $errors[] = 'Başlangıç tarihi geçersiz.';
        }
        if ($bitis !== null && !is_valid_date($bitis)) {
            $errors[] = 'Hedef bitiş tarihi geçersiz.';
        }

        // Benzersiz proje kodu kontrolü
        $dupStmt = $pdo->prepare('SELECT id FROM projeler WHERE UPPER(kod) = UPPER(:kod) AND id != :id LIMIT 1');
        $dupStmt->execute([':kod' => $kod, ':id' => $projeId]);
        if ($dupStmt->fetch()) {
            $errors[] = 'Bu proje kodu başka bir projede kullanılıyor.';
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect('projeler.php');
        }

        if ($action === 'create_project') {
            $ins = $pdo->prepare(
                'INSERT INTO projeler (kod, baslik, aciklama, renk, durum, baslangic_tarihi, bitis_tarihi, olusturan_id, olusturulma_tarihi)
                 VALUES (:kod, :baslik, :aciklama, :renk, :durum, :baslangic, :bitis, :olusturan, :tarih)'
            );
            $ins->execute([
                ':kod'       => $kod,
                ':baslik'    => $baslik,
                ':aciklama'  => $aciklama,
                ':renk'      => $renk,
                ':durum'     => $durum,
                ':baslangic' => $baslangic,
                ':bitis'     => $bitis,
                ':olusturan' => (int)$currentUser['id'],
                ':tarih'     => date('Y-m-d H:i:s'),
            ]);
            set_flash('success', '"' . $baslik . '" projesi başarıyla oluşturuldu.');
        } else {
            $upd = $pdo->prepare(
                'UPDATE projeler
                 SET kod = :kod, baslik = :baslik, aciklama = :aciklama, renk = :renk,
                     durum = :durum, baslangic_tarihi = :baslangic, bitis_tarihi = :bitis
                 WHERE id = :id'
            );
            $upd->execute([
                ':kod'       => $kod,
                ':baslik'    => $baslik,
                ':aciklama'  => $aciklama,
                ':renk'      => $renk,
                ':durum'     => $durum,
                ':baslangic' => $baslangic,
                ':bitis'     => $bitis,
                ':id'        => $projeId,
            ]);
            set_flash('success', 'Proje bilgileri güncellendi.');
        }
        redirect('projeler.php');
    }

    if ($action === 'delete_project') {
        $projeId = (int)($_POST['proje_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM projeler WHERE id = :id');
        $del->execute([':id' => $projeId]);
        set_flash('success', 'Proje ve bağlı görev kayıtları silindi.');
        redirect('projeler.php');
    }
}

// ============================================================================
// PROJE PORTFÖYÜ VE ANALİTİK SORGULARI
// ============================================================================
$filterStatus = clean_str($_GET['durum'] ?? '', 20);
$wherePrj     = '';
$paramsPrj    = [];
if (in_array($filterStatus, $allowedStatuses, true)) {
    $wherePrj            = 'WHERE p.durum = :durum';
    $paramsPrj[':durum'] = $filterStatus;
}

$prjStmt = $pdo->prepare("
    SELECT
        p.*,
        k.ad_soyad AS olusturan_ad,
        COUNT(g.id) AS toplam_gorev,
        SUM(CASE WHEN g.durum = 'todo' THEN 1 ELSE 0 END) AS todo_gorev,
        SUM(CASE WHEN g.durum = 'in_progress' THEN 1 ELSE 0 END) AS progress_gorev,
        SUM(CASE WHEN g.durum = 'done' THEN 1 ELSE 0 END) AS done_gorev,
        COALESCE(SUM(g.tahmini_saat), 0) AS toplam_saat
    FROM projeler p
    INNER JOIN kullanicilar k ON k.id = p.olusturan_id
    LEFT JOIN gorevler g ON g.proje_id = p.id
    {$wherePrj}
    GROUP BY p.id, p.kod, p.baslik, p.aciklama, p.renk, p.durum, p.baslangic_tarihi, p.bitis_tarihi, p.olusturan_id, p.olusturulma_tarihi, k.ad_soyad
    ORDER BY p.id ASC
");
$prjStmt->execute($paramsPrj);
$projectRows = $prjStmt->fetchAll();

// Ekip Üyesi İş Yükü ve Verimlilik Tablosu
$teamAnalytics = $pdo->query("
    SELECT
        k.id, k.ad_soyad, k.departman, k.unvan, k.avatar_renk,
        COUNT(g.id) AS toplam_gorev,
        SUM(CASE WHEN g.durum = 'todo' THEN 1 ELSE 0 END) AS todo_sayi,
        SUM(CASE WHEN g.durum = 'in_progress' THEN 1 ELSE 0 END) AS progress_sayi,
        SUM(CASE WHEN g.durum = 'done' THEN 1 ELSE 0 END) AS done_sayi,
        COALESCE(SUM(g.tahmini_saat), 0) AS efor_saat
    FROM kullanicilar k
    LEFT JOIN gorevler g ON g.atanan_id = k.id
    WHERE k.aktif = 1
    GROUP BY k.id, k.ad_soyad, k.departman, k.unvan, k.avatar_renk
    ORDER BY toplam_gorev DESC, k.ad_soyad ASC
")->fetchAll();

$activeNav    = 'projeler';
$pageTitle    = 'Kurumsal Projeler & Verimlilik Analitiği';
$pageSubtitle = 'Proje bazlı Kanban ilerleme oranları ve ekip iş yükü dağılımı';

$headerActions = $isAdminUser
    ? '<button type="button" class="btn btn-primary" data-open-create-project>+ Yeni Proje Oluştur</button>'
    : '';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Durum Sekme Filtresi -->
<div class="pill-tabs" role="navigation" aria-label="Proje durumu filtresi">
    <a href="projeler.php" class="pill-tab <?= $filterStatus === '' ? 'is-active' : '' ?>">Tümü</a>
    <a href="projeler.php?durum=aktif" class="pill-tab <?= $filterStatus === 'aktif' ? 'is-active' : '' ?>">Aktif Projeler</a>
    <a href="projeler.php?durum=beklemede" class="pill-tab <?= $filterStatus === 'beklemede' ? 'is-active' : '' ?>">Beklemede</a>
    <a href="projeler.php?durum=tamamlandi" class="pill-tab <?= $filterStatus === 'tamamlandi' ? 'is-active' : '' ?>">Tamamlananlar</a>
</div>

<!-- Proje Kartları Portföy Izgarası -->
<section class="projects-grid" aria-label="Kurumsal projeler">
    <?php foreach ($projectRows as $prj): ?>
        <?php
            $totalG = (int)$prj['toplam_gorev'];
            $todoG  = (int)$prj['todo_gorev'];
            $progG  = (int)$prj['progress_gorev'];
            $doneG  = (int)$prj['done_gorev'];
            $pct    = $totalG > 0 ? (int)round(($doneG / $totalG) * 100) : 0;

            $prjJson = json_encode([
                'id'               => (int)$prj['id'],
                'kod'              => $prj['kod'],
                'baslik'           => $prj['baslik'],
                'aciklama'         => $prj['aciklama'] ?? '',
                'renk'             => $prj['renk'],
                'durum'            => $prj['durum'],
                'baslangic_tarihi' => $prj['baslangic_tarihi'] ?? '',
                'bitis_tarihi'     => $prj['bitis_tarihi'] ?? '',
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        ?>
        <article class="project-card" style="--prj-accent: <?= e($prj['renk']) ?>">
            <div class="project-card-top">
                <div class="project-badges">
                    <span class="project-chip" style="--prj-color: <?= e($prj['renk']) ?>"><?= e($prj['kod']) ?></span>
                    <span class="prj-status-pill prj-status-<?= e($prj['durum']) ?>">
                        <?= e(project_status_label($prj['durum'])) ?>
                    </span>
                </div>
                <?php if ($isAdminUser): ?>
                    <div class="card-quick-actions">
                        <button type="button" class="card-icon-btn" data-edit-project="<?= e($prjJson) ?>" title="Projeyi Düzenle" aria-label="<?= e($prj['baslik']) ?> projesini düzenle">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button type="button" class="card-icon-btn card-icon-danger" data-delete-project="<?= (int)$prj['id'] ?>" data-delete-project-title="<?= e($prj['baslik']) ?>" title="Projeyi Sil" aria-label="<?= e($prj['baslik']) ?> projesini sil">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <h2 class="project-title"><?= e($prj['baslik']) ?></h2>
            <p class="project-desc"><?= e($prj['aciklama'] ?: 'Proje açıklaması girilmemiş.') ?></p>

            <div class="project-progress-block">
                <div class="subbar-labels">
                    <span>Kanban İlerlemesi (<?= $doneG ?>/<?= $totalG ?> Tamamlandı)</span>
                    <strong>%<?= $pct ?></strong>
                </div>
                <div class="stacked-bar" aria-hidden="true">
                    <?php if ($totalG > 0): ?>
                        <span class="seg-done" style="width: <?= round(($doneG / $totalG) * 100, 1) ?>%" title="Tamamlandı: <?= $doneG ?>"></span>
                        <span class="seg-progress" style="width: <?= round(($progG / $totalG) * 100, 1) ?>%" title="Yapılıyor: <?= $progG ?>"></span>
                        <span class="seg-todo" style="width: <?= round(($todoG / $totalG) * 100, 1) ?>%" title="Yapılacaklar: <?= $todoG ?>"></span>
                    <?php endif; ?>
                </div>
                <div class="project-counts-row">
                    <span><i class="dot dot-todo"></i> <?= $todoG ?> Yapılacak</span>
                    <span><i class="dot dot-progress"></i> <?= $progG ?> Yapılıyor</span>
                    <span><i class="dot dot-done"></i> <?= $doneG ?> Tamamlandı</span>
                </div>
            </div>

            <footer class="project-card-footer">
                <div class="project-dates">
                    <small>Takvim: <?= e(format_date_tr($prj['baslangic_tarihi'])) ?> &rarr; <?= e(format_date_tr($prj['bitis_tarihi'])) ?></small>
                    <small>Toplam Planlanan Efor: <strong><?= number_format((float)$prj['toplam_saat'], 1, ',', '.') ?> saat</strong></small>
                </div>
                <a href="index.php?proje=<?= (int)$prj['id'] ?>" class="btn btn-secondary btn-sm">Panoda Aç &rarr;</a>
            </footer>
        </article>
    <?php endforeach; ?>
</section>

<!-- Ekip İş Yükü ve Verimlilik Analitik Tablosu -->
<section class="panel-card" aria-labelledby="analyticsHeading">
    <div class="panel-header">
        <div>
            <h2 id="analyticsHeading">Ekip İş Yükü &amp; Verimlilik Dağılımı</h2>
            <p>Departman üyelerinin Yapılacaklar, Yapılıyor ve Tamamlandı sütunlarındaki görev performansı.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ekip Üyesi</th>
                    <th>Departman / Unvan</th>
                    <th>Yapılacaklar</th>
                    <th>Yapılıyor</th>
                    <th>Tamamlandı</th>
                    <th>Toplam Efor</th>
                    <th>Tamamlama Oranı</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teamAnalytics as $member): ?>
                    <?php
                        $mTotal = (int)$member['toplam_gorev'];
                        $mDone  = (int)$member['done_sayi'];
                        $mRate  = $mTotal > 0 ? (int)round(($mDone / $mTotal) * 100) : 0;
                    ?>
                    <tr>
                        <td>
                            <div class="user-inline">
                                <span class="avatar avatar-sm" style="--avatar-bg: <?= e($member['avatar_renk']) ?>">
                                    <?= e(user_initials($member['ad_soyad'])) ?>
                                </span>
                                <strong><?= e($member['ad_soyad']) ?></strong>
                            </div>
                        </td>
                        <td>
                            <div class="cell-stack">
                                <span><?= e($member['departman']) ?></span>
                                <small><?= e($member['unvan']) ?></small>
                            </div>
                        </td>
                        <td><span class="status-count count-todo"><?= (int)$member['todo_sayi'] ?></span></td>
                        <td><span class="status-count count-progress"><?= (int)$member['progress_sayi'] ?></span></td>
                        <td><span class="status-count count-done"><?= $mDone ?></span></td>
                        <td><strong><?= number_format((float)$member['efor_saat'], 1, ',', '.') ?> sa</strong></td>
                        <td>
                            <div class="inline-rate">
                                <div class="progress-track progress-track-sm">
                                    <div class="progress-fill" style="width: <?= $mRate ?>%"></div>
                                </div>
                                <span>%<?= $mRate ?></span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($isAdminUser): ?>
<!-- Proje Oluştur / Düzenle Modalı -->
<dialog id="projectFormDialog" class="app-dialog" closedby="any" aria-labelledby="prjDialogTitle">
    <div class="dialog-header">
        <h1 id="prjDialogTitle" class="dialog-title">Yeni Kurumsal Proje Oluştur</h1>
        <button type="button" class="icon-btn" data-close-dialog="projectFormDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>

    <form action="projeler.php" method="POST" id="projectCrudForm" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" id="pf_action" value="create_project">
        <input type="hidden" name="proje_id" id="pf_id" value="0">

        <div class="form-row-2">
            <div class="field">
                <label for="pf_kod">Proje Kodu <span aria-hidden="true">*</span></label>
                <input type="text" id="pf_kod" name="kod" maxlength="20" placeholder="PRJ-FIN" pattern="[A-Za-z0-9\-]{3,20}" required autofocus>
            </div>

            <div class="field">
                <label for="pf_durum">Proje Durumu <span aria-hidden="true">*</span></label>
                <select id="pf_durum" name="durum" required>
                    <option value="aktif">Aktif</option>
                    <option value="beklemede">Beklemede</option>
                    <option value="tamamlandi">Tamamlandı</option>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="pf_baslik">Proje Başlığı <span aria-hidden="true">*</span></label>
            <input type="text" id="pf_baslik" name="baslik" minlength="3" maxlength="150" placeholder="Örn: Dijital İK Onay Süreçleri" required>
        </div>

        <div class="field">
            <label for="pf_aciklama">Proje Kapsamı &amp; Hedefler</label>
            <textarea id="pf_aciklama" name="aciklama" rows="3" maxlength="1500"></textarea>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="pf_baslangic">Başlangıç Tarihi</label>
                <input type="date" id="pf_baslangic" name="baslangic_tarihi" value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="field">
                <label for="pf_bitis">Hedef Bitiş Tarihi</label>
                <input type="date" id="pf_bitis" name="bitis_tarihi" value="<?= e(date('Y-m-d', strtotime('+45 days'))) ?>">
            </div>
        </div>

        <fieldset class="color-fieldset">
            <legend>Proje Tema Rengi</legend>
            <div class="color-swatch-row">
                <?php foreach ($allowedColors as $idx => $hex): ?>
                    <label class="swatch-option">
                        <input type="radio" name="renk" value="<?= e($hex) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                        <span class="swatch-circle" style="--swatch-color: <?= e($hex) ?>"></span>
                        <span class="visually-hidden"><?= e($hex) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="dialog-footer">
            <button type="button" class="btn btn-ghost" data-close-dialog="projectFormDialog">Vazgeç</button>
            <button type="submit" class="btn btn-primary" id="pf_submit">Projeyi Kaydet</button>
        </div>
    </form>
</dialog>

<!-- Proje Silme Onay Modalı -->
<dialog id="deleteProjectDialog" class="app-dialog app-dialog-sm" closedby="any" aria-labelledby="delPrjTitle">
    <div class="dialog-header">
        <h1 id="delPrjTitle" class="dialog-title">Projeyi Sil</h1>
        <button type="button" class="icon-btn" data-close-dialog="deleteProjectDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>
    <form action="projeler.php" method="POST" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_project">
        <input type="hidden" name="proje_id" id="del_prj_id" value="0">

        <p class="confirm-text">
            <strong id="del_prj_title">Seçili proje</strong> ve bu projeye bağlı tüm Kanban görevleri silinecektir. Onaylıyor musunuz?
        </p>

        <div class="dialog-footer">
            <button type="button" class="btn btn-secondary" data-close-dialog="deleteProjectDialog" autofocus>Vazgeç</button>
            <button type="submit" class="btn btn-danger">Evet, Projeyi Sil</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
