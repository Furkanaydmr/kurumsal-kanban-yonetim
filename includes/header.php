<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Ortak Üst Şablon (Sidebar + Topbar)
 * Beklenen değişkenler: $currentUser, $pageTitle, $pageSubtitle (opsiyonel), $activeNav, $headerActions (opsiyonel)
 */

$activeNav     = $activeNav ?? 'kanban';
$pageTitle     = $pageTitle ?? 'Kanban Panosu';
$pageSubtitle  = $pageSubtitle ?? 'Kurumsal görev akışı ve proje verimlilik takibi';
$headerActions = $headerActions ?? '';
$flashes       = consume_flashes();

// Sol menü rozet sayaçları (PDO)
$navCounts = ['active_tasks' => 0, 'projects' => 0, 'users' => 0];
try {
    $pdoNav = get_pdo();
    $navCounts['active_tasks'] = (int)$pdoNav->query("SELECT COUNT(*) FROM gorevler WHERE durum != 'done'")->fetchColumn();
    $navCounts['projects']     = (int)$pdoNav->query("SELECT COUNT(*) FROM projeler WHERE durum = 'aktif'")->fetchColumn();
    if (is_admin($currentUser)) {
        $navCounts['users'] = (int)$pdoNav->query("SELECT COUNT(*) FROM kullanicilar")->fetchColumn();
    }
} catch (Throwable) {
    // Sayaç hatası arayüzü engellemesin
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
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> — FlowDesk Kurumsal Kanban</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
</head>
<body>
<div class="app-shell" id="appShell">
    <!-- Mobil Kenar Çubuğu Arka Planı -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>

    <!-- Kurumsal Sol Menü -->
    <aside class="app-sidebar" id="appSidebar" aria-label="Ana gezinme menüsü">
        <div class="sidebar-brand">
            <a href="index.php" class="brand-link">
                <span class="brand-logo" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <rect x="3" y="3" width="5" height="18" rx="1.8" fill="currentColor" opacity="0.95"/>
                        <rect x="10" y="3" width="5" height="13" rx="1.8" fill="currentColor" opacity="0.72"/>
                        <rect x="17" y="3" width="4" height="9" rx="1.8" fill="currentColor" opacity="0.48"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>FlowDesk</strong>
                    <small>Kurumsal Verimlilik</small>
                </span>
            </a>
            <button type="button" class="icon-btn sidebar-close-btn" id="sidebarCloseBtn" aria-label="Menüyü kapat">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-group-label">Çalışma Alanı</div>
            <a href="index.php" class="nav-item <?= $activeNav === 'kanban' ? 'is-active' : '' ?>" <?= $activeNav === 'kanban' ? 'aria-current="page"' : '' ?>>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="4" height="15" rx="1"/>
                </svg>
                <span>Kanban Panosu</span>
                <span class="nav-badge"><?= (int)$navCounts['active_tasks'] ?></span>
            </a>

            <a href="projeler.php" class="nav-item <?= $activeNav === 'projeler' ? 'is-active' : '' ?>" <?= $activeNav === 'projeler' ? 'aria-current="page"' : '' ?>>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                </svg>
                <span>Projeler &amp; Analitik</span>
                <span class="nav-badge"><?= (int)$navCounts['projects'] ?></span>
            </a>

            <a href="hareketler.php" class="nav-item <?= $activeNav === 'hareketler' ? 'is-active' : '' ?>" <?= $activeNav === 'hareketler' ? 'aria-current="page"' : '' ?>>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
                <span>Hareket Geçmişi</span>
            </a>

            <?php if (is_admin($currentUser)): ?>
                <div class="nav-group-label">Yönetim (Admin)</div>
                <a href="kullanicilar.php" class="nav-item <?= $activeNav === 'kullanicilar' ? 'is-active' : '' ?>" <?= $activeNav === 'kullanicilar' ? 'aria-current="page"' : '' ?>>
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Ekip &amp; Yetkiler</span>
                    <span class="nav-badge nav-badge-admin"><?= (int)$navCounts['users'] ?></span>
                </a>
            <?php endif; ?>

            <div class="nav-group-label">Hesap</div>
            <a href="profil.php" class="nav-item <?= $activeNav === 'profil' ? 'is-active' : '' ?>" <?= $activeNav === 'profil' ? 'aria-current="page"' : '' ?>>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
                <span>Profil &amp; Güvenlik</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card">
                <span class="avatar" style="--avatar-bg: <?= e($currentUser['avatar_renk'] ?: '#4f46e5') ?>">
                    <?= e(user_initials($currentUser['ad_soyad'])) ?>
                </span>
                <div class="user-meta">
                    <strong class="user-name"><?= e($currentUser['ad_soyad']) ?></strong>
                    <span class="user-sub"><?= e($currentUser['unvan'] ?: $currentUser['departman']) ?></span>
                    <span class="role-pill <?= $currentUser['rol'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                        <?= $currentUser['rol'] === 'admin' ? 'Yönetici (Admin)' : 'Kullanıcı' ?>
                    </span>
                </div>
            </div>
            <form action="cikis.php" method="POST" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-logout" title="Güvenli Çıkış Yap">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Güvenli Çıkış</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Ana İçerik Alanı -->
    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn mobile-menu-btn" id="sidebarOpenBtn" aria-label="Menüyü aç" aria-expanded="false" aria-controls="appSidebar">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div class="page-heading">
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= e($pageSubtitle) ?></p>
                </div>
            </div>

            <div class="topbar-right">
                <span class="date-chip" aria-label="Bugünün tarihi">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <?= e(format_date_tr(date('Y-m-d'))) ?>
                </span>

                <button type="button" class="icon-btn theme-toggle-btn" id="themeToggleBtn" title="Açık / Koyu Tema Değiştir">
                    <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                    </svg>
                    <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    <span class="visually-hidden">Temayı değiştir</span>
                </button>

                <?= $headerActions ?>
            </div>
        </header>

        <main class="app-content" id="mainContent">
            <?php if (!empty($flashes)): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="flash-alert flash-<?= e($flash['type']) ?>">
                            <span class="flash-icon" aria-hidden="true">
                                <?php if ($flash['type'] === 'success'): ?>✓<?php elseif ($flash['type'] === 'error'): ?>!<?php else: ?>i<?php endif; ?>
                            </span>
                            <span class="flash-text"><?= e($flash['message']) ?></span>
                            <button type="button" class="flash-close" data-dismiss-flash aria-label="Bildirimi kapat">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
