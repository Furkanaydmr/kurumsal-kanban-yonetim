<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Güvenli Oturum Kapatma (SESSION Sonlandırma)
 */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Çıkış işlemi sırasında güvenlik doğrulaması başarısız oldu.');
        redirect('index.php');
    }
    logout_user();
    init_secure_session();
    set_flash('info', 'Oturumunuz güvenli bir şekilde sonlandırıldı.');
    redirect('giris.php');
}

// Doğrudan GET ile gelinirse de güvenli çıkış onay formu yerine ana sayfaya veya girişe yönlendir
if (current_user() === null) {
    redirect('giris.php');
}
redirect('index.php');
