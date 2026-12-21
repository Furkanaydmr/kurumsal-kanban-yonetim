<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Görev Hareketleri ve Sütun Geçiş Denetim İzi (gorev_hareketleri)
 * İlişkili Tablo Sorgusu: gorev_hareketleri + gorevler + projeler + kullanicilar
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login();
$pdo         = get_pdo();

$projects = $pdo->query('SELECT id, kod, baslik FROM projeler ORDER BY id ASC')->fetchAll();
$users    = $pdo->query('SELECT id, ad_soyad FROM kullanicilar ORDER BY ad_soyad ASC')->fetchAll();

$filterProje = (int)($_GET['proje'] ?? 0);
$filterUser  = (int)($_GET['kullanici'] ?? 0);
$filterType  = clean_str($_GET['tip'] ?? '', 40);
$filterQ     = clean_str($_GET['q'] ?? '', 100);

$validTypes = ['olusturuldu', 'durum_degisti', 'guncellendi', 'atama_degisti', 'yorum_eklendi', 'alt_gorev'];

$where  = [];
$params = [];

if ($filterProje > 0) {
    $where[]             = 'g.proje_id = :proje_id';
    $params[':proje_id'] = $filterProje;
}
if ($filterUser > 0) {
    $where[]                 = 'h.kullanici_id = :kullanici_id';
    $params[':kullanici_id'] = $filterUser;
}
if (in_array($filterType, $validTypes, true)) {
    $where[]        = 'h.islem_tipi = :tip';
    $params[':tip'] = $filterType;
}
if ($filterQ !== '') {
    $where[]       = '(LOWER(h.aciklama) LIKE LOWER(:q1) OR LOWER(g.baslik) LIKE LOWER(:q2))';
    $params[':q1'] = '%' . $filterQ . '%';
    $params[':q2'] = '%' . $filterQ . '%';
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT
        h.*,
        g.baslik AS gorev_baslik,
        p.kod AS proje_kod,
        p.renk AS proje_renk,
        k.ad_soyad AS kullanici_ad,
        k.avatar_renk AS kullanici_renk,
        k.rol AS kullanici_rol
    FROM gorev_hareketleri h
    INNER JOIN gorevler g ON g.id = h.gorev_id
    INNER JOIN projeler p ON p.id = g.proje_id
    LEFT JOIN kullanicilar k ON k.id = h.kullanici_id
    {$whereSql}
    ORDER BY h.id DESC
    LIMIT 100
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$activeNav    = 'hareketler';
$pageTitle    = 'Görev Hareketleri & Denetim İzi';
$pageSubtitle = 'Yapılacaklar, Yapılıyor ve Tamamlandı sütun geçişleri ile tüm ekip aksiyonları';

require_once __DIR__ . '/includes/header.php';
?>

<search class="filter-bar" aria-label="Hareket geçmişi filtreleme">
    <form action="hareketler.php" method="GET" class="filter-form">
        <div class="filter-search-wrap">
            <label for="log_q" class="visually-hidden">Hareket ara</label>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" id="log_q" name="q" value="<?= e($filterQ) ?>" placeholder="Görev adı veya işlem açıklaması ara..." spellcheck="false">
        </div>

        <div class="filter-select-group">
            <label for="log_proje" class="visually-hidden">Proje</label>
            <select id="log_proje" name="proje">
                <option value="0">Tüm Projeler</option>
                <?php foreach ($projects as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= $filterProje === (int)$p['id'] ? 'selected' : '' ?>>
                        [<?= e($p['kod']) ?>] <?= e($p['baslik']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="log_user" class="visually-hidden">Kullanıcı</label>
            <select id="log_user" name="kullanici">
                <option value="0">Tüm Kullanıcılar</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $filterUser === (int)$u['id'] ? 'selected' : '' ?>>
                        <?= e($u['ad_soyad']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="log_tip" class="visually-hidden">İşlem tipi</label>
            <select id="log_tip" name="tip">
                <option value="">Tüm İşlem Tipleri</option>
                <?php foreach ($validTypes as $vt): ?>
                    <option value="<?= e($vt) ?>" <?= $filterType === $vt ? 'selected' : '' ?>>
                        <?= e(action_type_label($vt)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Filtrele</button>
            <?php if ($filterProje > 0 || $filterUser > 0 || $filterType !== '' || $filterQ !== ''): ?>
                <a href="hareketler.php" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </div>
    </form>
</search>

<section class="panel-card" aria-label="Hareket kayıtları tablosu">
    <div class="panel-header">
        <div>
            <h2>Sistem Hareket Kayıtları (<?= count($logs) ?> Kayıt)</h2>
            <p>İlişkili <code>gorev_hareketleri</code> tablosundan gerçek zamanlı denetim listesi.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tarih / Saat</th>
                    <th>İşlemi Yapan</th>
                    <th>Proje &amp; Görev</th>
                    <th>İşlem Tipi</th>
                    <th>Sütun Geçişi</th>
                    <th>Detaylı Açıklama</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="empty-table-cell">Filtre kriterlerine uygun hareket kaydı bulunamadı.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $row): ?>
                        <?php $actor = $row['kullanici_ad'] ?: 'Sistem'; ?>
                        <tr>
                            <td class="nowrap-cell"><code><?= e(format_date_tr($row['olusturulma_tarihi'], true)) ?></code></td>
                            <td>
                                <div class="user-inline">
                                    <span class="avatar avatar-xs" style="--avatar-bg: <?= e($row['kullanici_renk'] ?: '#64748b') ?>">
                                        <?= e(user_initials($actor)) ?>
                                    </span>
                                    <span><?= e($actor) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="cell-stack">
                                    <span class="project-chip" style="--prj-color: <?= e($row['proje_renk']) ?>"><?= e($row['proje_kod']) ?></span>
                                    <strong><?= e($row['gorev_baslik']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <span class="action-badge action-<?= e($row['islem_tipi']) ?>">
                                    <?= e(action_type_label($row['islem_tipi'])) ?>
                                </span>
                            </td>
                            <td class="nowrap-cell">
                                <?php if (!empty($row['eski_durum']) && !empty($row['yeni_durum']) && $row['eski_durum'] !== $row['yeni_durum']): ?>
                                    <span class="transition-chip">
                                        <b><?= e(status_label($row['eski_durum'])) ?></b>
                                        &rarr;
                                        <b><?= e(status_label($row['yeni_durum'])) ?></b>
                                    </span>
                                <?php elseif (!empty($row['yeni_durum'])): ?>
                                    <span class="status-pill status-<?= e($row['yeni_durum']) ?>"><?= e(status_label($row['yeni_durum'])) ?></span>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['aciklama']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
