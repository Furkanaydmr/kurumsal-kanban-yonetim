<?php
declare(strict_types=1);

/**
 * FlowDesk Kurumsal - Kanban AJAX İşlem Uç Noktası (JSON + PDO Prepared Statements + CSRF)
 *
 * Desteklenen işlemler:
 * - get_task_details : Görev detayı, alt görevler, yorumlar ve hareket geçmişini getirir
 * - move_task        : Sürükle-bırak veya hızlı taşıma ile sütun/sıra günceller ve hareket kaydı düşer
 * - add_subtask      : Alt görev (checklist) ekler
 * - toggle_subtask   : Alt görev tamamlanma durumunu değiştirir
 * - delete_subtask   : Alt görev siler
 * - add_comment      : Göreve yorum ekler ve hareket kaydı oluşturur
 * - delete_comment   : Görev yorumunu siler
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

$currentUser = current_user();
if ($currentUser === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Oturum süresi doldu. Lütfen yeniden giriş yapın.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Yalnızca POST istekleri kabul edilir.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = [];
if (is_string($rawBody) && $rawBody !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}
if (empty($payload)) {
    $payload = $_POST;
}

$csrfToken = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'CSRF güvenlik doğrulaması başarısız oldu.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo    = get_pdo();
$action = (string)($payload['action'] ?? '');

try {
    if ($action === 'get_task_details') {
        $taskId = (int)($payload['task_id'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT g.*,
                    p.kod AS proje_kod, p.baslik AS proje_baslik, p.renk AS proje_renk,
                    u.ad_soyad AS atanan_ad, u.unvan AS atanan_unvan, u.avatar_renk AS atanan_renk,
                    o.ad_soyad AS olusturan_ad
             FROM gorevler g
             INNER JOIN projeler p ON p.id = g.proje_id
             LEFT JOIN kullanicilar u ON u.id = g.atanan_id
             INNER JOIN kullanicilar o ON o.id = g.olusturan_id
             WHERE g.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $taskId]);
        $task = $stmt->fetch();

        if (!$task) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Görev kaydı bulunamadı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Alt görevler
        $subStmt = $pdo->prepare(
            'SELECT id, baslik, tamamlandi, olusturulma_tarihi
             FROM alt_gorevler
             WHERE gorev_id = :gid
             ORDER BY id ASC'
        );
        $subStmt->execute([':gid' => $taskId]);
        $subtasks = $subStmt->fetchAll();

        // Yorumlar
        $comStmt = $pdo->prepare(
            'SELECT y.id, y.yorum, y.kullanici_id, y.olusturulma_tarihi,
                    k.ad_soyad, k.avatar_renk, k.rol
             FROM gorev_yorumlari y
             INNER JOIN kullanicilar k ON k.id = y.kullanici_id
             WHERE y.gorev_id = :gid
             ORDER BY y.id DESC'
        );
        $comStmt->execute([':gid' => $taskId]);
        $comments = [];
        foreach ($comStmt->fetchAll() as $c) {
            $comments[] = [
                'id'         => (int)$c['id'],
                'yorum'      => $c['yorum'],
                'ad_soyad'   => $c['ad_soyad'],
                'initials'   => user_initials($c['ad_soyad']),
                'avatar_renk'=> $c['avatar_renk'] ?: '#4f46e5',
                'rol'        => $c['rol'],
                'tarih_tr'   => format_date_tr($c['olusturulma_tarihi'], true),
                'can_delete' => is_admin($currentUser) || ((int)$c['kullanici_id'] === (int)$currentUser['id']),
            ];
        }

        // Hareket geçmişi (gorev_hareketleri)
        $actStmt = $pdo->prepare(
            'SELECT h.id, h.islem_tipi, h.eski_durum, h.yeni_durum, h.aciklama, h.olusturulma_tarihi,
                    k.ad_soyad, k.avatar_renk
             FROM gorev_hareketleri h
             LEFT JOIN kullanicilar k ON k.id = h.kullanici_id
             WHERE h.gorev_id = :gid
             ORDER BY h.id DESC
             LIMIT 30'
        );
        $actStmt->execute([':gid' => $taskId]);
        $activities = [];
        foreach ($actStmt->fetchAll() as $a) {
            $actorName = $a['ad_soyad'] ?: 'Sistem';
            $activities[] = [
                'id'          => (int)$a['id'],
                'islem_tipi'  => $a['islem_tipi'],
                'islem_etiket'=> action_type_label($a['islem_tipi']),
                'eski_durum'  => $a['eski_durum'] ? status_label($a['eski_durum']) : null,
                'yeni_durum'  => $a['yeni_durum'] ? status_label($a['yeni_durum']) : null,
                'aciklama'    => $a['aciklama'],
                'ad_soyad'    => $actorName,
                'initials'    => user_initials($actorName),
                'avatar_renk' => $a['avatar_renk'] ?: '#64748b',
                'tarih_tr'    => format_date_tr($a['olusturulma_tarihi'], true),
            ];
        }

        echo json_encode([
            'ok'   => true,
            'task' => [
                'id'                 => (int)$task['id'],
                'proje_id'           => (int)$task['proje_id'],
                'proje_kod'          => $task['proje_kod'],
                'proje_baslik'       => $task['proje_baslik'],
                'proje_renk'         => $task['proje_renk'],
                'atanan_id'          => $task['atanan_id'] !== null ? (int)$task['atanan_id'] : null,
                'atanan_ad'          => $task['atanan_ad'] ?: 'Atanmadı',
                'atanan_unvan'       => $task['atanan_unvan'] ?: '',
                'atanan_initials'    => user_initials($task['atanan_ad'] ?: 'Atanmadı'),
                'atanan_renk'        => $task['atanan_renk'] ?: '#64748b',
                'olusturan_ad'       => $task['olusturan_ad'],
                'baslik'             => $task['baslik'],
                'aciklama'           => $task['aciklama'] ?: '',
                'durum'              => $task['durum'],
                'durum_etiket'       => status_label($task['durum']),
                'oncelik'            => $task['oncelik'],
                'oncelik_etiket'     => priority_label($task['oncelik']),
                'etiket'             => $task['etiket'] ?: 'Genel',
                'tahmini_saat'       => (float)$task['tahmini_saat'],
                'son_tarih'          => $task['son_tarih'] ?: '',
                'son_tarih_tr'       => format_date_tr($task['son_tarih']),
                'olusturulma_tr'     => format_date_tr($task['olusturulma_tarihi'], true),
                'tamamlanma_tr'      => $task['tamamlanma_tarihi'] ? format_date_tr($task['tamamlanma_tarihi'], true) : null,
                'can_modify'         => can_modify_task($task, $currentUser),
                'can_delete'         => can_delete_task($task, $currentUser),
            ],
            'subtasks'   => array_map(static fn(array $s): array => [
                'id'         => (int)$s['id'],
                'baslik'     => $s['baslik'],
                'tamamlandi' => (int)$s['tamamlandi'] === 1,
            ], $subtasks),
            'comments'   => $comments,
            'activities' => $activities,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'move_task') {
        $taskId      = (int)($payload['task_id'] ?? 0);
        $newStatus   = (string)($payload['new_status'] ?? '');
        $orderedIds  = is_array($payload['ordered_ids'] ?? null) ? $payload['ordered_ids'] : [];
        $validStatus = ['todo', 'in_progress', 'done'];

        if ($taskId <= 0 || !in_array($newStatus, $validStatus, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Geçersiz görev veya hedef sütun bilgisi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $taskId]);
        $task = $stmt->fetch();

        if (!$task) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Taşınacak görev bulunamadı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!can_modify_task($task, $currentUser)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bu görevin durumunu değiştirme yetkiniz bulunmuyor.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $oldStatus   = (string)$task['durum'];
        $now         = date('Y-m-d H:i:s');
        $completedAt = $newStatus === 'done'
            ? ($task['tamamlanma_tarihi'] ?: $now)
            : null;

        $pdo->beginTransaction();

        $upd = $pdo->prepare(
            'UPDATE gorevler
             SET durum = :durum, tamamlanma_tarihi = :tamamlanma, guncellenme_tarihi = :guncellenme
             WHERE id = :id'
        );
        $upd->execute([
            ':durum'       => $newStatus,
            ':tamamlanma'  => $completedAt,
            ':guncellenme' => $now,
            ':id'          => $taskId,
        ]);

        // Sütun içi kart sıralamasını güncelle
        if (!empty($orderedIds)) {
            $posStmt = $pdo->prepare('UPDATE gorevler SET sira_no = :sira WHERE id = :id AND durum = :durum');
            $pos = 1;
            foreach ($orderedIds as $oid) {
                $oidInt = (int)$oid;
                if ($oidInt > 0) {
                    $posStmt->execute([
                        ':sira'  => $pos++,
                        ':id'    => $oidInt,
                        ':durum' => $newStatus,
                    ]);
                }
            }
        }

        if ($oldStatus !== $newStatus) {
            $desc = sprintf(
                'Görev durumu "%s" sütunundan "%s" sütununa taşındı.',
                status_label($oldStatus),
                status_label($newStatus)
            );
            log_task_activity($pdo, $taskId, (int)$currentUser['id'], 'durum_degisti', $oldStatus, $newStatus, $desc);
        }

        $pdo->commit();

        // Güncel genel sayaçları döndür
        $countsRow = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN durum = 'todo' THEN 1 ELSE 0 END) AS todo,
                SUM(CASE WHEN durum = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN durum = 'done' THEN 1 ELSE 0 END) AS done
             FROM gorevler"
        )->fetch();

        echo json_encode([
            'ok'           => true,
            'changed'      => $oldStatus !== $newStatus,
            'old_status'   => $oldStatus,
            'new_status'   => $newStatus,
            'status_label' => status_label($newStatus),
            'message'      => $oldStatus !== $newStatus
                ? 'Görev "' . status_label($newStatus) . '" sütununa taşındı.'
                : 'Görev sıralaması güncellendi.',
            'counts'       => [
                'total'       => (int)($countsRow['total'] ?? 0),
                'todo'        => (int)($countsRow['todo'] ?? 0),
                'in_progress' => (int)($countsRow['in_progress'] ?? 0),
                'done'        => (int)($countsRow['done'] ?? 0),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_subtask') {
        $taskId = (int)($payload['task_id'] ?? 0);
        $title  = clean_str($payload['baslik'] ?? '', 200);

        if ($taskId <= 0 || mb_strlen($title, 'UTF-8') < 2) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Alt görev başlığı en az 2 karakter olmalıdır.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $taskId]);
        $task = $stmt->fetch();
        if (!$task || !can_modify_task($task, $currentUser)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bu göreve alt adım ekleme yetkiniz yok.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $ins = $pdo->prepare(
            'INSERT INTO alt_gorevler (gorev_id, baslik, tamamlandi, olusturulma_tarihi)
             VALUES (:gid, :baslik, 0, :tarih)'
        );
        $ins->execute([
            ':gid'    => $taskId,
            ':baslik' => $title,
            ':tarih'  => date('Y-m-d H:i:s'),
        ]);
        $subId = (int)$pdo->lastInsertId();

        log_task_activity($pdo, $taskId, (int)$currentUser['id'], 'alt_gorev', $task['durum'], $task['durum'], 'Alt görev eklendi: ' . $title);

        echo json_encode([
            'ok'      => true,
            'subtask' => ['id' => $subId, 'baslik' => $title, 'tamamlandi' => false],
            'message' => 'Alt görev eklendi.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'toggle_subtask') {
        $subId = (int)($payload['subtask_id'] ?? 0);
        $stmt  = $pdo->prepare(
            'SELECT a.id, a.gorev_id, a.baslik, a.tamamlandi, g.atanan_id, g.olusturan_id, g.durum
             FROM alt_gorevler a
             INNER JOIN gorevler g ON g.id = a.gorev_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $subId]);
        $sub = $stmt->fetch();

        if (!$sub || !can_modify_task($sub, $currentUser)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bu alt görevi güncelleme yetkiniz yok.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $newVal = ((int)$sub['tamamlandi'] === 1) ? 0 : 1;
        $upd = $pdo->prepare('UPDATE alt_gorevler SET tamamlandi = :val WHERE id = :id');
        $upd->execute([':val' => $newVal, ':id' => $subId]);

        $cntStmt = $pdo->prepare(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN tamamlandi = 1 THEN 1 ELSE 0 END) AS done
             FROM alt_gorevler WHERE gorev_id = :gid'
        );
        $cntStmt->execute([':gid' => (int)$sub['gorev_id']]);
        $cnt = $cntStmt->fetch();

        echo json_encode([
            'ok'         => true,
            'tamamlandi' => $newVal === 1,
            'task_id'    => (int)$sub['gorev_id'],
            'progress'   => [
                'total' => (int)($cnt['total'] ?? 0),
                'done'  => (int)($cnt['done'] ?? 0),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_subtask') {
        $subId = (int)($payload['subtask_id'] ?? 0);
        $stmt  = $pdo->prepare(
            'SELECT a.id, a.gorev_id, g.atanan_id, g.olusturan_id
             FROM alt_gorevler a
             INNER JOIN gorevler g ON g.id = a.gorev_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $subId]);
        $sub = $stmt->fetch();

        if (!$sub || !can_modify_task($sub, $currentUser)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bu alt görevi silme yetkiniz yok.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $del = $pdo->prepare('DELETE FROM alt_gorevler WHERE id = :id');
        $del->execute([':id' => $subId]);

        echo json_encode(['ok' => true, 'task_id' => (int)$sub['gorev_id']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_comment') {
        $taskId  = (int)($payload['task_id'] ?? 0);
        $comment = clean_str($payload['yorum'] ?? '', 1000);

        if ($taskId <= 0 || mb_strlen($comment, 'UTF-8') < 2) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Lütfen en az 2 karakterlik bir yorum yazın.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $chk = $pdo->prepare('SELECT id, durum FROM gorevler WHERE id = :id LIMIT 1');
        $chk->execute([':id' => $taskId]);
        $task = $chk->fetch();
        if (!$task) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Görev bulunamadı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare(
            'INSERT INTO gorev_yorumlari (gorev_id, kullanici_id, yorum, olusturulma_tarihi)
             VALUES (:gid, :uid, :yorum, :tarih)'
        );
        $ins->execute([
            ':gid'   => $taskId,
            ':uid'   => (int)$currentUser['id'],
            ':yorum' => $comment,
            ':tarih' => $now,
        ]);
        $commentId = (int)$pdo->lastInsertId();

        log_task_activity($pdo, $taskId, (int)$currentUser['id'], 'yorum_eklendi', $task['durum'], $task['durum'], 'Göreve yeni bir ekip yorumu eklendi.');

        echo json_encode([
            'ok'      => true,
            'comment' => [
                'id'          => $commentId,
                'yorum'       => $comment,
                'ad_soyad'    => $currentUser['ad_soyad'],
                'initials'    => user_initials($currentUser['ad_soyad']),
                'avatar_renk' => $currentUser['avatar_renk'] ?: '#4f46e5',
                'rol'         => $currentUser['rol'],
                'tarih_tr'    => format_date_tr($now, true),
                'can_delete'  => true,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_comment') {
        $commentId = (int)($payload['comment_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, gorev_id, kullanici_id FROM gorev_yorumlari WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $commentId]);
        $com = $stmt->fetch();

        if (!$com) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Yorum bulunamadı.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!is_admin($currentUser) && (int)$com['kullanici_id'] !== (int)$currentUser['id']) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Yalnızca kendi yorumunuzu silebilirsiniz.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $del = $pdo->prepare('DELETE FROM gorev_yorumlari WHERE id = :id');
        $del->execute([':id' => $commentId]);

        echo json_encode(['ok' => true, 'task_id' => (int)$com['gorev_id']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Tanımsız API işlemi.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Sunucu hatası oluştu: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
