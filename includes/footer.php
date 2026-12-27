<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Ortak Alt Şablon (Toast Bildirim Alanı + Erişilebilirlik Duyurucu + JS)
 */
?>
        </main>
    </div>
</div>

<!-- Dinamik AJAX Bildirimleri (Toast) -->
<div class="toast-stack" id="toastStack" role="status" aria-live="polite"></div>

<!-- Ekran Okuyucular için Canlı Durum Duyurucusu -->
<div id="a11yAnnouncer" class="visually-hidden" aria-live="polite"></div>

<script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
