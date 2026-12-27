<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Ana Kanban Görev Yönetim Panosu
 * Yapılacaklar (todo), Yapılıyor (in_progress) ve Tamamlandı (done) Sütunları
 * Tam CRUD + Filtreleme/Arama + Sürükle-Bırak + Detay/Hareket Geçmişi Modalı
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login();
$pdo         = get_pdo();

// ============================================================================
// 1. POST CRUD İŞLEMLERİ (Create, Update, Quick Move, Delete)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction  = (string)($_POST['form_action'] ?? '');
    $returnQuery = clean_str($_POST['return_query'] ?? '', 300);
    $redirectUrl = 'index.php' . ($returnQuery !== '' ? '?' . ltrim($returnQuery, '?') : '');

    $validStatuses   = ['todo', 'in_progress', 'done'];
    $validPriorities = ['dusuk', 'orta', 'yuksek', 'kritik'];

    if ($formAction === 'create_task' || $formAction === 'update_task') {
        $taskId      = (int)($_POST['task_id'] ?? 0);
        $projeId     = (int)($_POST['proje_id'] ?? 0);
        $baslik      = clean_str($_POST['baslik'] ?? '', 180);
        $aciklama    = clean_str($_POST['aciklama'] ?? '', 2000);
        $durum       = (string)($_POST['durum'] ?? 'todo');
        $oncelik     = (string)($_POST['oncelik'] ?? 'orta');
        $atananRaw   = $_POST['atanan_id'] ?? '';
        $atananId    = ($atananRaw !== '' && (int)$atananRaw > 0) ? (int)$atananRaw : null;
        $etiket      = clean_str($_POST['etiket'] ?? 'Genel', 50) ?: 'Genel';
        $tahminiSaat = (float)str_replace(',', '.', (string)($_POST['tahmini_saat'] ?? '2'));
        $sonTarihRaw = trim((string)($_POST['son_tarih'] ?? ''));
        $sonTarih    = $sonTarihRaw !== '' ? $sonTarihRaw : null;
        $altGorevRaw = trim((string)($_POST['alt_gorevler_text'] ?? ''));

        $errors = [];
        if (mb_strlen($baslik, 'UTF-8') < 3) {
            $errors[] = 'Görev başlığı en az 3 karakter olmalıdır.';
        }
        if (!in_array($durum, $validStatuses, true)) {
            $errors[] = 'Geçersiz görev durumu seçildi.';
        }
        if (!in_array($oncelik, $validPriorities, true)) {
            $errors[] = 'Geçersiz öncelik seviyesi seçildi.';
        }
        if ($tahminiSaat < 0.5 || $tahminiSaat > 500) {
            $errors[] = 'Tahmini efor süresi 0.5 ile 500 saat arasında olmalıdır.';
        }
        if ($sonTarih !== null && !is_valid_date($sonTarih)) {
            $errors[] = 'Son teslim tarihi geçerli bir tarih (YYYY-AA-GG) olmalıdır.';
        }

        // Proje varlığını doğrula
        $prjChk = $pdo->prepare('SELECT id FROM projeler WHERE id = :id LIMIT 1');
        $prjChk->execute([':id' => $projeId]);
        if (!$prjChk->fetch()) {
            $errors[] = 'Lütfen geçerli bir kurumsal proje seçin.';
        }

        // Atanan kullanıcı varlığını doğrula
        if ($atananId !== null) {
            $usrChk = $pdo->prepare('SELECT id FROM kullanicilar WHERE id = :id AND aktif = 1 LIMIT 1');
            $usrChk->execute([':id' => $atananId]);
            if (!$usrChk->fetch()) {
                $errors[] = 'Atanan ekip üyesi bulunamadı veya pasif durumda.';
            }
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect($redirectUrl);
        }

        $now = date('Y-m-d H:i:s');

        if ($formAction === 'create_task') {
            $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(sira_no), 0) + 1 FROM gorevler WHERE durum = :durum');
            $maxStmt->execute([':durum' => $durum]);
            $nextOrder = (int)$maxStmt->fetchColumn();

            $completedAt = $durum === 'done' ? $now : null;

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO gorevler
                    (proje_id, atanan_id, olusturan_id, baslik, aciklama, durum, oncelik, etiket, tahmini_saat, son_tarih, sira_no, tamamlanma_tarihi, olusturulma_tarihi, guncellenme_tarihi)
                 VALUES
                    (:proje_id, :atanan_id, :olusturan_id, :baslik, :aciklama, :durum, :oncelik, :etiket, :tahmini_saat, :son_tarih, :sira_no, :tamamlanma, :olusturulma, :guncellenme)'
            );
            $ins->execute([
                ':proje_id'     => $projeId,
                ':atanan_id'    => $atananId,
                ':olusturan_id' => (int)$currentUser['id'],
                ':baslik'       => $baslik,
                ':aciklama'     => $aciklama,
                ':durum'        => $durum,
                ':oncelik'      => $oncelik,
                ':etiket'       => $etiket,
                ':tahmini_saat' => round($tahminiSaat, 1),
                ':son_tarih'    => $sonTarih,
                ':sira_no'      => $nextOrder,
                ':tamamlanma'   => $completedAt,
                ':olusturulma'  => $now,
                ':guncellenme'  => $now,
            ]);
            $newTaskId = (int)$pdo->lastInsertId();

            // Varsa satır satır girilen ilk alt görevleri ekle
            if ($altGorevRaw !== '') {
                $lines   = preg_split('/\r\n|\r|\n/', $altGorevRaw) ?: [];
                $subStmt = $pdo->prepare(
                    'INSERT INTO alt_gorevler (gorev_id, baslik, tamamlandi, olusturulma_tarihi)
                     VALUES (:gid, :baslik, 0, :tarih)'
                );
                foreach (array_slice($lines, 0, 15) as $line) {
                    $subTitle = clean_str($line, 200);
                    if (mb_strlen($subTitle, 'UTF-8') >= 2) {
                        $subStmt->execute([
                            ':gid'    => $newTaskId,
                            ':baslik' => $subTitle,
                            ':tarih'  => $now,
                        ]);
                    }
                }
            }

            log_task_activity(
                $pdo,
                $newTaskId,
                (int)$currentUser['id'],
                'olusturuldu',
                null,
                $durum,
                sprintf('"%s" görevi "%s" sütununda oluşturuldu.', $baslik, status_label($durum))
            );
            $pdo->commit();

            set_flash('success', 'Yeni görev başarıyla oluşturuldu ve Kanban panosuna eklendi.');
            redirect($redirectUrl);
        }

        if ($formAction === 'update_task') {
            $oldStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id LIMIT 1');
            $oldStmt->execute([':id' => $taskId]);
            $existing = $oldStmt->fetch();

            if (!$existing) {
                set_flash('error', 'Güncellenecek görev bulunamadı.');
                redirect($redirectUrl);
            }
            if (!can_modify_task($existing, $currentUser)) {
                set_flash('error', 'Bu görevi düzenleme yetkiniz bulunmuyor.');
                redirect($redirectUrl);
            }

            $oldStatus   = (string)$existing['durum'];
            $completedAt = $durum === 'done'
                ? ($existing['tamamlanma_tarihi'] ?: $now)
                : null;

            $pdo->beginTransaction();
            $upd = $pdo->prepare(
                'UPDATE gorevler
                 SET proje_id = :proje_id,
                     atanan_id = :atanan_id,
                     baslik = :baslik,
                     aciklama = :aciklama,
                     durum = :durum,
                     oncelik = :oncelik,
                     etiket = :etiket,
                     tahmini_saat = :tahmini_saat,
                     son_tarih = :son_tarih,
                     tamamlanma_tarihi = :tamamlanma,
                     guncellenme_tarihi = :guncellenme
                 WHERE id = :id'
            );
            $upd->execute([
                ':proje_id'     => $projeId,
                ':atanan_id'    => $atananId,
                ':baslik'       => $baslik,
                ':aciklama'     => $aciklama,
                ':durum'        => $durum,
                ':oncelik'      => $oncelik,
                ':etiket'       => $etiket,
                ':tahmini_saat' => round($tahminiSaat, 1),
                ':son_tarih'    => $sonTarih,
                ':tamamlanma'   => $completedAt,
                ':guncellenme'  => $now,
                ':id'           => $taskId,
            ]);

            if ($oldStatus !== $durum) {
                log_task_activity(
                    $pdo,
                    $taskId,
                    (int)$currentUser['id'],
                    'durum_degisti',
                    $oldStatus,
                    $durum,
                    sprintf('Görev durumu "%s" sütunundan "%s" sütununa güncellendi.', status_label($oldStatus), status_label($durum))
                );
            } elseif ((int)($existing['atanan_id'] ?? 0) !== (int)($atananId ?? 0)) {
                log_task_activity(
                    $pdo,
                    $taskId,
                    (int)$currentUser['id'],
                    'atama_degisti',
                    $oldStatus,
                    $durum,
                    'Görev sorumlusu ve detayları güncellendi.'
                );
            } else {
                log_task_activity(
                    $pdo,
                    $taskId,
                    (int)$currentUser['id'],
                    'guncellendi',
                    $oldStatus,
                    $durum,
                    sprintf('"%s" görev bilgileri güncellendi.', $baslik)
                );
            }
            $pdo->commit();

            set_flash('success', 'Görev bilgileri başarıyla güncellendi.');
            redirect($redirectUrl);
        }
    }

    if ($formAction === 'quick_status') {
        $taskId    = (int)($_POST['task_id'] ?? 0);
        $newStatus = (string)($_POST['new_status'] ?? '');

        if ($taskId > 0 && in_array($newStatus, $validStatuses, true)) {
            $stmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $taskId]);
            $task = $stmt->fetch();

            if ($task && can_modify_task($task, $currentUser)) {
                $oldStatus   = (string)$task['durum'];
                $now         = date('Y-m-d H:i:s');
                $completedAt = $newStatus === 'done' ? ($task['tamamlanma_tarihi'] ?: $now) : null;

                $upd = $pdo->prepare(
                    'UPDATE gorevler SET durum = :durum, tamamlanma_tarihi = :tamamlanma, guncellenme_tarihi = :guncellenme WHERE id = :id'
                );
                $upd->execute([
                    ':durum'       => $newStatus,
                    ':tamamlanma'  => $completedAt,
                    ':guncellenme' => $now,
                    ':id'          => $taskId,
                ]);

                if ($oldStatus !== $newStatus) {
                    log_task_activity(
                        $pdo,
                        $taskId,
                        (int)$currentUser['id'],
                        'durum_degisti',
                        $oldStatus,
                        $newStatus,
                        sprintf('Görev durumu "%s" sütunundan "%s" sütununa taşındı.', status_label($oldStatus), status_label($newStatus))
                    );
                }
                set_flash('success', 'Görev "' . status_label($newStatus) . '" sütununa taşındı.');
            } else {
                set_flash('error', 'Bu görevi taşıma yetkiniz bulunmuyor.');
            }
        }
        redirect($redirectUrl);
    }

    if ($formAction === 'delete_task') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $stmt   = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $taskId]);
        $task = $stmt->fetch();

        if (!$task) {
            set_flash('error', 'Silinecek görev bulunamadı.');
        } elseif (!can_delete_task($task, $currentUser)) {
            set_flash('error', 'Bu görevi silme yetkiniz yok (Yalnızca Admin veya görevi oluşturan silebilir).');
        } else {
            $del = $pdo->prepare('DELETE FROM gorevler WHERE id = :id');
            $del->execute([':id' => $taskId]);
            set_flash('success', '"' . $task['baslik'] . '" görevi kalıcı olarak silindi.');
        }
        redirect($redirectUrl);
    }
}

// ============================================================================
// 2. VERİ OKUMA VE ÇOKLU FİLTRELEME (READ + FILTER)
// ============================================================================
$projects = $pdo->query('SELECT id, kod, baslik, renk, durum FROM projeler ORDER BY id ASC')->fetchAll();
$users    = $pdo->query('SELECT id, ad_soyad, departman, unvan, avatar_renk, rol FROM kullanicilar WHERE aktif = 1 ORDER BY ad_soyad ASC')->fetchAll();

$filterProje   = (int)($_GET['proje'] ?? 0);
$filterOncelik = clean_str($_GET['oncelik'] ?? '', 20);
$filterAtanan  = (int)($_GET['atanan'] ?? 0);
$filterMine    = ($_GET['bana_atanan'] ?? '') === '1';
$filterQuery   = clean_str($_GET['q'] ?? '', 100);

if ($filterMine) {
    $filterAtanan = (int)$currentUser['id'];
}

$where  = [];
$params = [];

if ($filterProje > 0) {
    $where[]            = 'g.proje_id = :proje_id';
    $params[':proje_id'] = $filterProje;
}
if (in_array($filterOncelik, ['dusuk', 'orta', 'yuksek', 'kritik'], true)) {
    $where[]            = 'g.oncelik = :oncelik';
    $params[':oncelik'] = $filterOncelik;
}
if ($filterAtanan > 0) {
    $where[]             = 'g.atanan_id = :atanan_id';
    $params[':atanan_id'] = $filterAtanan;
}
if ($filterQuery !== '') {
    $where[]      = '(LOWER(g.baslik) LIKE LOWER(:q1) OR LOWER(COALESCE(g.aciklama, \'\')) LIKE LOWER(:q2) OR LOWER(COALESCE(g.etiket, \'\')) LIKE LOWER(:q3))';
    $likeVal      = '%' . $filterQuery . '%';
    $params[':q1'] = $likeVal;
    $params[':q2'] = $likeVal;
    $params[':q3'] = $likeVal;
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$taskSql = "
    SELECT
        g.*,
        p.kod AS proje_kod,
        p.baslik AS proje_baslik,
        p.renk AS proje_renk,
        u.ad_soyad AS atanan_ad,
        u.avatar_renk AS atanan_renk,
        o.ad_soyad AS olusturan_ad,
        (SELECT COUNT(*) FROM alt_gorevler a WHERE a.gorev_id = g.id) AS alt_toplam,
        (SELECT COUNT(*) FROM alt_gorevler a WHERE a.gorev_id = g.id AND a.tamamlandi = 1) AS alt_tamam,
        (SELECT COUNT(*) FROM gorev_yorumlari y WHERE y.gorev_id = g.id) AS yorum_sayisi
    FROM gorevler g
    INNER JOIN projeler p ON p.id = g.proje_id
    LEFT JOIN kullanicilar u ON u.id = g.atanan_id
    INNER JOIN kullanicilar o ON o.id = g.olusturan_id
    {$whereSql}
    ORDER BY
        g.sira_no ASC,
        CASE g.oncelik
            WHEN 'kritik' THEN 1
            WHEN 'yuksek' THEN 2
            WHEN 'orta'   THEN 3
            ELSE 4
        END ASC,
        g.id DESC
";

$taskStmt = $pdo->prepare($taskSql);
$taskStmt->execute($params);
$allTasks = $taskStmt->fetchAll();

$columns = [
    'todo' => [
        'key'      => 'todo',
        'title'    => 'Yapılacaklar',
        'subtitle' => 'Planlanan ve sıradaki işler',
        'accent'   => 'todo',
        'prev'     => null,
        'next'     => 'in_progress',
        'tasks'    => [],
        'hours'    => 0.0,
    ],
    'in_progress' => [
        'key'      => 'in_progress',
        'title'    => 'Yapılıyor',
        'subtitle' => 'Aktif geliştirme ve yürütme',
        'accent'   => 'progress',
        'prev'     => 'todo',
        'next'     => 'done',
        'tasks'    => [],
        'hours'    => 0.0,
    ],
    'done' => [
        'key'      => 'done',
        'title'    => 'Tamamlandı',
        'subtitle' => 'Doğrulanan ve teslim edilenler',
        'accent'   => 'done',
        'prev'     => 'in_progress',
        'next'     => null,
        'tasks'    => [],
        'hours'    => 0.0,
    ],
];

$criticalCount = 0;
$overdueCount  = 0;

foreach ($allTasks as $t) {
    $st = $t['durum'];
    if (isset($columns[$st])) {
        $columns[$st]['tasks'][] = $t;
        $columns[$st]['hours']  += (float)$t['tahmini_saat'];
    }
    if ($t['oncelik'] === 'kritik' && $st !== 'done') {
        $criticalCount++;
    }
    if (due_date_state($t['son_tarih'], $st) === 'overdue') {
        $overdueCount++;
    }
}

$totalTasks     = count($allTasks);
$todoCount      = count($columns['todo']['tasks']);
$progressCount  = count($columns['in_progress']['tasks']);
$doneCount      = count($columns['done']['tasks']);
$completionRate = $totalTasks > 0 ? (int)round(($doneCount / $totalTasks) * 100) : 0;

$hasActiveFilter = ($filterProje > 0 || $filterOncelik !== '' || $filterAtanan > 0 || $filterMine || $filterQuery !== '');
$currentQueryStr = http_build_query(array_filter([
    'proje'       => $filterProje > 0 ? $filterProje : null,
    'oncelik'     => $filterOncelik !== '' ? $filterOncelik : null,
    'atanan'      => (!$filterMine && $filterAtanan > 0) ? $filterAtanan : null,
    'bana_atanan' => $filterMine ? '1' : null,
    'q'           => $filterQuery !== '' ? $filterQuery : null,
]));

$activeNav    = 'kanban';
$pageTitle    = 'Kanban Görev Panosu';
$pageSubtitle = 'Yapılacaklar, Yapılıyor ve Tamamlandı iş akışında gerçek zamanlı görev takibi';

$headerActions = '<button type="button" class="btn btn-primary" data-open-create-task="todo">' .
    '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>' .
    '<span>Yeni Görev Ekle</span>' .
    '<kbd class="kbd-hint kbd-hint-on-primary" aria-hidden="true">N</kbd></button>';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Üst Yönetici Verimlilik KPI Şeridi -->
<section class="kpi-grid" aria-label="Pano verimlilik özeti">
    <article class="kpi-card kpi-card-highlight">
        <div class="kpi-top">
            <span class="kpi-label">Genel Tamamlanma</span>
            <span class="kpi-badge" id="kpiTotalBadge"><?= $totalTasks ?> Görev</span>
        </div>
        <div class="kpi-progress-row">
            <strong class="kpi-value" id="kpiRateValue" data-count-to="<?= $completionRate ?>" data-count-prefix="%">%<?= $completionRate ?></strong>
            <div class="progress-track" aria-hidden="true">
                <div class="progress-fill" id="kpiRateFill" style="width: <?= $completionRate ?>%"></div>
            </div>
        </div>
        <span class="kpi-foot">Verimlilik &amp; teslimat oranı</span>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Yapılacaklar</span>
            <span class="dot dot-todo" aria-hidden="true"></span>
        </div>
        <strong class="kpi-value kpi-todo" id="kpiTodoCount" data-count-to="<?= $todoCount ?>"><?= $todoCount ?></strong>
        <span class="kpi-foot"><?= number_format($columns['todo']['hours'], 1, ',', '.') ?> saat planlanan efor</span>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Yapılıyor (Aktif)</span>
            <span class="dot dot-progress dot-live" aria-hidden="true"></span>
        </div>
        <strong class="kpi-value kpi-progress" id="kpiProgressCount" data-count-to="<?= $progressCount ?>"><?= $progressCount ?></strong>
        <span class="kpi-foot"><?= number_format($columns['in_progress']['hours'], 1, ',', '.') ?> saat aktif iş yükü</span>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Tamamlandı</span>
            <span class="dot dot-done" aria-hidden="true"></span>
        </div>
        <strong class="kpi-value kpi-done" id="kpiDoneCount" data-count-to="<?= $doneCount ?>"><?= $doneCount ?></strong>
        <span class="kpi-foot">
            <?php if ($criticalCount > 0): ?>
                <span class="text-danger"><?= $criticalCount ?> kritik açık görev</span>
            <?php elseif ($overdueCount > 0): ?>
                <span class="text-warning"><?= $overdueCount ?> geciken teslim</span>
            <?php else: ?>
                Tüm kritik hedefler yolunda
            <?php endif; ?>
        </span>
    </article>
</section>

<!-- Arama ve Çoklu Filtreleme Çubuğu (<search> semantik sarmalayıcısı) -->
<search class="filter-bar" aria-label="Kanban görev filtreleme">
    <form action="index.php" method="GET" class="filter-form">
        <div class="filter-search-wrap">
            <label for="filter_q" class="visually-hidden">Görev ara</label>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                type="search"
                id="filter_q"
                name="q"
                value="<?= e($filterQuery) ?>"
                placeholder="Başlık, açıklama veya etiket ara..."
                spellcheck="false"
                enterkeyhint="search"
            >
            <kbd class="kbd-hint" aria-hidden="true">/</kbd>
        </div>

        <div class="filter-select-group">
            <label for="filter_proje" class="visually-hidden">Proje filtresi</label>
            <select id="filter_proje" name="proje">
                <option value="0">Tüm Projeler</option>
                <?php foreach ($projects as $prj): ?>
                    <option value="<?= (int)$prj['id'] ?>" <?= $filterProje === (int)$prj['id'] ? 'selected' : '' ?>>
                        [<?= e($prj['kod']) ?>] <?= e($prj['baslik']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="filter_oncelik" class="visually-hidden">Öncelik filtresi</label>
            <select id="filter_oncelik" name="oncelik">
                <option value="">Tüm Öncelikler</option>
                <option value="kritik" <?= $filterOncelik === 'kritik' ? 'selected' : '' ?>>Kritik Öncelik</option>
                <option value="yuksek" <?= $filterOncelik === 'yuksek' ? 'selected' : '' ?>>Yüksek Öncelik</option>
                <option value="orta" <?= $filterOncelik === 'orta' ? 'selected' : '' ?>>Orta Öncelik</option>
                <option value="dusuk" <?= $filterOncelik === 'dusuk' ? 'selected' : '' ?>>Düşük Öncelik</option>
            </select>

            <label for="filter_atanan" class="visually-hidden">Sorumlu kişi filtresi</label>
            <select id="filter_atanan" name="atanan">
                <option value="0">Tüm Ekip Üyeleri</option>
                <?php foreach ($users as $usr): ?>
                    <option value="<?= (int)$usr['id'] ?>" <?= (!$filterMine && $filterAtanan === (int)$usr['id']) ? 'selected' : '' ?>>
                        <?= e($usr['ad_soyad']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="filter-check-pill">
                <input type="checkbox" name="bana_atanan" value="1" <?= $filterMine ? 'checked' : '' ?>>
                <span>Bana Atananlar</span>
            </label>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Filtrele</button>
            <?php if ($hasActiveFilter): ?>
                <a href="index.php" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </div>
    </form>
</search>

<!-- 3 Sütunlu Kurumsal Kanban Panosu: Yapılacaklar | Yapılıyor | Tamamlandı -->
<section class="kanban-board" id="kanbanBoard" aria-label="Kanban görev sütunları">
    <?php foreach ($columns as $colKey => $col): ?>
        <div class="kanban-column col-<?= e($col['accent']) ?>" data-column-status="<?= e($colKey) ?>">
            <header class="kanban-col-header">
                <div class="col-title-wrap">
                    <span class="dot dot-<?= e($col['accent']) ?><?= $colKey === 'in_progress' ? ' dot-live' : '' ?>" aria-hidden="true"></span>
                    <div>
                        <h2><?= e($col['title']) ?></h2>
                        <small><?= e($col['subtitle']) ?></small>
                    </div>
                </div>
                <div class="col-header-right">
                    <span class="col-count-badge" data-col-count="<?= e($colKey) ?>"><?= count($col['tasks']) ?></span>
                    <button
                        type="button"
                        class="icon-btn col-add-btn"
                        data-open-create-task="<?= e($colKey) ?>"
                        title="<?= e($col['title']) ?> sütununa görev ekle"
                        aria-label="<?= e($col['title']) ?> sütununa görev ekle"
                    >
                        +
                    </button>
                </div>
            </header>

            <div class="kanban-task-list" data-task-list="<?= e($colKey) ?>">
                <?php foreach ($col['tasks'] as $task): ?>
                    <?php
                        $taskId       = (int)$task['id'];
                        $canModify    = can_modify_task($task, $currentUser);
                        $canDelete    = can_delete_task($task, $currentUser);
                        $dueState     = due_date_state($task['son_tarih'], $task['durum']);
                        $subTotal     = (int)$task['alt_toplam'];
                        $subDone      = (int)$task['alt_tamam'];
                        $subPct       = $subTotal > 0 ? (int)round(($subDone / $subTotal) * 100) : 0;
                        $assigneeName = $task['atanan_ad'] ?: 'Atanmadı';
                        $editPayload  = json_encode([
                            'id'           => $taskId,
                            'proje_id'     => (int)$task['proje_id'],
                            'atanan_id'    => $task['atanan_id'] !== null ? (int)$task['atanan_id'] : '',
                            'baslik'       => $task['baslik'],
                            'aciklama'     => $task['aciklama'] ?? '',
                            'durum'        => $task['durum'],
                            'oncelik'      => $task['oncelik'],
                            'etiket'       => $task['etiket'] ?? 'Genel',
                            'tahmini_saat' => (float)$task['tahmini_saat'],
                            'son_tarih'    => $task['son_tarih'] ?? '',
                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                    ?>
                    <article
                        class="kanban-card priority-border-<?= e($task['oncelik']) ?>"
                        data-task-id="<?= $taskId ?>"
                        data-task-status="<?= e($task['durum']) ?>"
                        data-can-modify="<?= $canModify ? '1' : '0' ?>"
                    >
                        <div class="card-top-row">
                            <div class="card-badges">
                                <?php if ($canModify): ?>
                                    <button
                                        type="button"
                                        class="drag-handle"
                                        data-drag-handle
                                        title="Sürükleyerek taşı"
                                        aria-label="<?= e($task['baslik']) ?> görevini taşı"
                                    >
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/>
                                            <circle cx="9" cy="12" r="1.8"/><circle cx="15" cy="12" r="1.8"/>
                                            <circle cx="9" cy="18" r="1.8"/><circle cx="15" cy="18" r="1.8"/>
                                        </svg>
                                    </button>
                                <?php endif; ?>
                                <span class="project-chip" style="--prj-color: <?= e($task['proje_renk']) ?>">
                                    <?= e($task['proje_kod']) ?>
                                </span>
                                <span class="priority-pill priority-<?= e($task['oncelik']) ?>">
                                    <?= e(priority_label($task['oncelik'])) ?>
                                </span>
                            </div>

                            <div class="card-quick-actions">
                                <button
                                    type="button"
                                    class="card-icon-btn"
                                    data-open-detail="<?= $taskId ?>"
                                    title="Detay, Alt Görevler ve Hareket Geçmişi"
                                    aria-label="<?= e($task['baslik']) ?> detaylarını aç"
                                >
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                                <?php if ($canModify): ?>
                                    <button
                                        type="button"
                                        class="card-icon-btn"
                                        data-open-edit="<?= e($editPayload) ?>"
                                        title="Görevi Düzenle"
                                        aria-label="<?= e($task['baslik']) ?> görevini düzenle"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <button
                                        type="button"
                                        class="card-icon-btn card-icon-danger"
                                        data-open-delete="<?= $taskId ?>"
                                        data-delete-title="<?= e($task['baslik']) ?>"
                                        title="Görevi Sil"
                                        aria-label="<?= e($task['baslik']) ?> görevini sil"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        </svg>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h3 class="card-title">
                            <button type="button" class="card-title-btn" data-open-detail="<?= $taskId ?>">
                                <?= e($task['baslik']) ?>
                            </button>
                        </h3>

                        <?php if (!empty($task['aciklama'])): ?>
                            <p class="card-desc"><?= e($task['aciklama']) ?></p>
                        <?php endif; ?>

                        <div class="card-meta-tags">
                            <span class="meta-tag">#<?= e($task['etiket'] ?: 'Genel') ?></span>
                            <span class="meta-tag"><?= number_format((float)$task['tahmini_saat'], 1, ',', '.') ?> sa</span>
                            <?php if (!empty($task['son_tarih'])): ?>
                                <span class="meta-tag due-<?= e($dueState) ?>">
                                    <?php if ($dueState === 'overdue'): ?>Gecikti: <?php endif; ?>
                                    <?= e(format_date_tr($task['son_tarih'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($subTotal > 0): ?>
                            <div class="card-subtask-bar" data-card-subbar="<?= $taskId ?>">
                                <div class="subbar-labels">
                                    <span>Alt Görevler</span>
                                    <strong data-card-subtext="<?= $taskId ?>"><?= $subDone ?>/<?= $subTotal ?></strong>
                                </div>
                                <div class="progress-track progress-track-sm" aria-hidden="true">
                                    <div class="progress-fill" data-card-subfill="<?= $taskId ?>" style="width: <?= $subPct ?>%"></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <footer class="card-footer">
                            <div class="card-assignee" title="Sorumlu: <?= e($assigneeName) ?>">
                                <span class="avatar avatar-xs" style="--avatar-bg: <?= e($task['atanan_renk'] ?: '#64748b') ?>">
                                    <?= e(user_initials($assigneeName)) ?>
                                </span>
                                <span><?= e($assigneeName) ?></span>
                            </div>

                            <div class="card-footer-right">
                                <?php if ((int)$task['yorum_sayisi'] > 0): ?>
                                    <span class="comment-indicator" title="<?= (int)$task['yorum_sayisi'] ?> yorum">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                        </svg>
                                        <?= (int)$task['yorum_sayisi'] ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($canModify): ?>
                                    <div class="step-move-group">
                                        <?php if ($col['prev'] !== null): ?>
                                            <form action="index.php" method="POST" class="inline-move-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="form_action" value="quick_status">
                                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                                <input type="hidden" name="new_status" value="<?= e($col['prev']) ?>">
                                                <input type="hidden" name="return_query" value="<?= e($currentQueryStr) ?>">
                                                <button
                                                    type="submit"
                                                    class="step-move-btn"
                                                    data-ajax-move="<?= e($col['prev']) ?>"
                                                    data-task-id="<?= $taskId ?>"
                                                    title="<?= e(status_label($col['prev'])) ?> sütununa taşı"
                                                    aria-label="<?= e(status_label($col['prev'])) ?> sütununa taşı"
                                                >&larr;</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($col['next'] !== null): ?>
                                            <form action="index.php" method="POST" class="inline-move-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="form_action" value="quick_status">
                                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                                <input type="hidden" name="new_status" value="<?= e($col['next']) ?>">
                                                <input type="hidden" name="return_query" value="<?= e($currentQueryStr) ?>">
                                                <button
                                                    type="submit"
                                                    class="step-move-btn"
                                                    data-ajax-move="<?= e($col['next']) ?>"
                                                    data-task-id="<?= $taskId ?>"
                                                    title="<?= e(status_label($col['next'])) ?> sütununa taşı"
                                                    aria-label="<?= e(status_label($col['next'])) ?> sütununa taşı"
                                                >&rarr;</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </footer>
                    </article>
                <?php endforeach; ?>

                <div class="kanban-empty-slot" data-empty-slot="<?= e($colKey) ?>" <?= !empty($col['tasks']) ? 'hidden' : '' ?>>
                    <p>Bu sütunda görüntülenecek görev yok.</p>
                    <button type="button" class="btn btn-ghost btn-sm" data-open-create-task="<?= e($colKey) ?>">
                        + İlk Görevi Ekle
                    </button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<!-- ========================================================================
     1. MODAL: Görev Ekleme / Düzenleme (<dialog closedby="any">)
     ======================================================================== -->
<dialog id="taskFormDialog" class="app-dialog" closedby="any" aria-labelledby="taskFormTitle">
    <div class="dialog-header">
        <h1 id="taskFormTitle" class="dialog-title">Yeni Görev Oluştur</h1>
        <button type="button" class="icon-btn" data-close-dialog="taskFormDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>

    <form action="index.php" method="POST" id="taskCrudForm" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" id="tf_action" value="create_task">
        <input type="hidden" name="task_id" id="tf_task_id" value="0">
        <input type="hidden" name="return_query" value="<?= e($currentQueryStr) ?>">

        <div class="form-row-2">
            <div class="field">
                <label for="tf_proje">Bağlı Proje <span aria-hidden="true">*</span></label>
                <select id="tf_proje" name="proje_id" required>
                    <?php foreach ($projects as $prj): ?>
                        <option value="<?= (int)$prj['id'] ?>" <?= $filterProje === (int)$prj['id'] ? 'selected' : '' ?>>
                            [<?= e($prj['kod']) ?>] <?= e($prj['baslik']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="tf_atanan">Sorumlu Ekip Üyesi</label>
                <select id="tf_atanan" name="atanan_id">
                    <option value="">-- Henüz Atanmadı --</option>
                    <?php foreach ($users as $usr): ?>
                        <option value="<?= (int)$usr['id'] ?>">
                            <?= e($usr['ad_soyad']) ?> (<?= e($usr['departman']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="tf_baslik">Görev Başlığı <span aria-hidden="true">*</span></label>
            <input
                type="text"
                id="tf_baslik"
                name="baslik"
                minlength="3"
                maxlength="180"
                placeholder="Örn: Müşteri Fatura API Önbellekleme Geliştirmesi"
                data-error="tf-baslik-err"
                required
                autofocus
            >
            <div id="tf-baslik-err" class="error-msg">
                <span role="img" aria-label="Hata">⚠</span> Lütfen en az 3 karakterden oluşan açık bir görev başlığı yazın.
            </div>
        </div>

        <div class="field">
            <label for="tf_aciklama">Detaylı Açıklama &amp; Kabul Kriterleri</label>
            <textarea
                id="tf_aciklama"
                name="aciklama"
                rows="3"
                maxlength="2000"
                placeholder="Görevin kapsamını, teknik gereksinimlerini veya teslim kriterlerini belirtin..."
            ></textarea>
        </div>

        <div class="form-row-2">
            <div class="field">
                <label for="tf_durum">Kanban Sütunu <span aria-hidden="true">*</span></label>
                <select id="tf_durum" name="durum" required>
                    <option value="todo">Yapılacaklar</option>
                    <option value="in_progress">Yapılıyor</option>
                    <option value="done">Tamamlandı</option>
                </select>
            </div>

            <div class="field">
                <label for="tf_oncelik">Öncelik Seviyesi <span aria-hidden="true">*</span></label>
                <select id="tf_oncelik" name="oncelik" required>
                    <option value="dusuk">Düşük</option>
                    <option value="orta" selected>Orta</option>
                    <option value="yuksek">Yüksek</option>
                    <option value="kritik">Kritik</option>
                </select>
            </div>
        </div>

        <div class="form-row-3">
            <div class="field">
                <label for="tf_etiket">Kategori / Etiket</label>
                <input type="text" id="tf_etiket" name="etiket" value="Genel" maxlength="50" placeholder="Örn: Backend">
            </div>

            <div class="field">
                <label for="tf_saat">Tahmini Efor (Saat) <span aria-hidden="true">*</span></label>
                <input type="number" id="tf_saat" name="tahmini_saat" value="4.0" min="0.5" max="500" step="0.5" required>
            </div>

            <div class="field">
                <label for="tf_tarih">Son Teslim Tarihi</label>
                <input type="date" id="tf_tarih" name="son_tarih" value="<?= e(date('Y-m-d', strtotime('+5 days'))) ?>">
            </div>
        </div>

        <div class="field" id="tf_subtasks_group">
            <label for="tf_subtasks">Başlangıç Alt Görevleri (Opsiyonel — Her satıra bir adım)</label>
            <textarea
                id="tf_subtasks"
                name="alt_gorevler_text"
                rows="3"
                placeholder="Veritabanı sorgularını hazırla&#10;Birim testlerini çalıştır&#10;Dokümantasyonu güncelle"
            ></textarea>
        </div>

        <div class="dialog-footer">
            <button type="button" class="btn btn-ghost" data-close-dialog="taskFormDialog">Vazgeç</button>
            <button type="submit" class="btn btn-primary" id="tf_submit_btn">Görevi Kaydet</button>
        </div>
    </form>
</dialog>

<!-- ========================================================================
     2. MODAL: Görev Detayları, Alt Görevler, Yorumlar ve Hareket Geçmişi
     ======================================================================== -->
<dialog id="taskDetailDialog" class="app-dialog app-dialog-wide" closedby="any" aria-labelledby="detailTitle">
    <div class="dialog-header">
        <div class="detail-header-badges">
            <span class="project-chip" id="detProjectChip">PRJ</span>
            <span class="priority-pill" id="detPriorityPill">Orta</span>
            <span class="status-pill" id="detStatusPill">Yapılacaklar</span>
        </div>
        <button type="button" class="icon-btn" data-close-dialog="taskDetailDialog" aria-label="Detay penceresini kapat">&times;</button>
    </div>

    <div class="dialog-body detail-grid">
        <!-- Sol Sütun: Görev Açıklaması, Alt Görevler ve Yorumlar -->
        <div class="detail-main-col">
            <h1 id="detailTitle" class="detail-task-title">Görev Başlığı</h1>
            <p id="detDescription" class="detail-desc"></p>

            <!-- Alt Görev Kontrol Listesi -->
            <section class="detail-section" aria-labelledby="subtaskHeading">
                <div class="detail-sec-head">
                    <h2 id="subtaskHeading">Alt Görev Kontrol Listesi</h2>
                    <span class="nav-badge" id="detSubtaskCounter">0/0</span>
                </div>
                <ul class="subtask-list" id="detSubtaskList"></ul>
                <form id="addSubtaskForm" class="inline-add-form">
                    <label for="newSubtaskInput" class="visually-hidden">Yeni alt görev</label>
                    <input type="text" id="newSubtaskInput" maxlength="200" placeholder="Yeni bir alt adım ekleyin..." required>
                    <button type="submit" class="btn btn-secondary btn-sm">Ekle</button>
                </form>
            </section>

            <!-- Ekip Yorumları -->
            <section class="detail-section" aria-labelledby="commentsHeading">
                <div class="detail-sec-head">
                    <h2 id="commentsHeading">Ekip Yorumları &amp; Notlar</h2>
                </div>
                <form id="addCommentForm" class="comment-form">
                    <label for="newCommentInput" class="visually-hidden">Görev yorumu yazın</label>
                    <textarea id="newCommentInput" rows="2" maxlength="1000" placeholder="İlerleme notu veya teknik geri bildirim yazın..." required></textarea>
                    <div class="comment-form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Yorum Gönder</button>
                    </div>
                </form>
                <div class="comment-list" id="detCommentList"></div>
            </section>
        </div>

        <!-- Sağ Sütun: Künye Bilgileri ve Sütun Hareket Geçmişi (detay/hareketler) -->
        <aside class="detail-side-col">
            <div class="meta-box">
                <h2>Görev Künyesi</h2>
                <dl class="meta-dl">
                    <div><dt>Proje</dt><dd id="detMetaProject">-</dd></div>
                    <div><dt>Sorumlu</dt><dd id="detMetaAssignee">-</dd></div>
                    <div><dt>Oluşturan</dt><dd id="detMetaCreator">-</dd></div>
                    <div><dt>Kategori</dt><dd id="detMetaTag">-</dd></div>
                    <div><dt>Tahmini Süre</dt><dd id="detMetaHours">-</dd></div>
                    <div><dt>Son Tarih</dt><dd id="detMetaDue">-</dd></div>
                    <div><dt>Oluşturulma</dt><dd id="detMetaCreated">-</dd></div>
                </dl>
            </div>

            <div class="meta-box">
                <h2>Hareket &amp; Geçiş Kayıtları</h2>
                <ol class="activity-timeline" id="detActivityList"></ol>
            </div>
        </aside>
    </div>
</dialog>

<!-- ========================================================================
     3. MODAL: Görev Silme Onayı (<dialog closedby="any">)
     ======================================================================== -->
<dialog id="deleteTaskDialog" class="app-dialog app-dialog-sm" closedby="any" aria-labelledby="delDialogTitle">
    <div class="dialog-header">
        <h1 id="delDialogTitle" class="dialog-title">Görevi Kalıcı Olarak Sil</h1>
        <button type="button" class="icon-btn" data-close-dialog="deleteTaskDialog" aria-label="Pencereyi kapat">&times;</button>
    </div>
    <form action="index.php" method="POST" class="dialog-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_task">
        <input type="hidden" name="task_id" id="del_task_id" value="0">
        <input type="hidden" name="return_query" value="<?= e($currentQueryStr) ?>">

        <p class="confirm-text">
            <strong id="del_task_title">Seçili görev</strong> kaydını, alt görevlerini ve hareket geçmişini silmek istediğinize emin misiniz? Bu işlem geri alınamaz.
        </p>

        <div class="dialog-footer">
            <button type="button" class="btn btn-secondary" data-close-dialog="deleteTaskDialog" autofocus>Vazgeç</button>
            <button type="submit" class="btn btn-danger">Evet, Görevi Sil</button>
        </div>
    </form>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
