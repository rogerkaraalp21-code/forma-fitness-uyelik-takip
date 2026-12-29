<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();
$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, name, description, level, is_active FROM workout_programs WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM workout_programs WHERE id = ?')->execute([$id]);
        flash('success', 'Program ve program atamaları silindi.');
        redirect('programs.php');
    } elseif ($action === 'assign') {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $programId = filter_var($_POST['program_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId || !$programId) {
            $errors[] = 'Üye ve program seçmelisiniz.';
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'member' AND is_active = 1");
            $stmt->execute([$userId]);
            $programCheck = $pdo->prepare('SELECT COUNT(*) FROM workout_programs WHERE id = ? AND is_active = 1');
            $programCheck->execute([$programId]);
            if (!$stmt->fetchColumn() || !$programCheck->fetchColumn()) {
                $errors[] = 'Aktif bir üye ve program seçmelisiniz.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE workout_assignments SET is_active = 0 WHERE user_id = ? AND is_active = 1')->execute([$userId]);
                    $pdo->prepare('INSERT INTO workout_assignments (user_id, program_id, assigned_by) VALUES (?, ?, ?)')->execute([$userId, $programId, current_user()['id']]);
                    $pdo->commit();
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $exception;
                }
                flash('success', 'Antrenman programı üyeye atandı.');
                redirect('programs.php');
            }
        }
    } elseif ($action === 'save') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $level = (string) ($_POST['level'] ?? '');
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Program adı 2–120 karakter arasında olmalı.';
        }
        if (!in_array($level, ['Başlangıç', 'Orta', 'İleri'], true)) {
            $errors[] = 'Geçerli bir seviye seçin.';
        }
        if (mb_strlen($description) > 2000) {
            $errors[] = 'Açıklama en fazla 2000 karakter olabilir.';
        }
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE workout_programs SET name = ?, description = ?, level = ?, is_active = ? WHERE id = ?')->execute([$name, $description ?: null, $level, $active, $id]);
                flash('success', 'Program güncellendi.');
            } else {
                $pdo->prepare('INSERT INTO workout_programs (name, description, level, is_active) VALUES (?, ?, ?, ?)')->execute([$name, $description ?: null, $level, $active]);
                flash('success', 'Program oluşturuldu.');
            }
            redirect('programs.php');
        }
        $editing = ['id' => $id ?: 0, 'name' => $name, 'description' => $description, 'level' => $level, 'is_active' => $active];
    }
}
$members = $pdo->query("SELECT id, full_name FROM users WHERE role = 'member' AND is_active = 1 ORDER BY full_name")->fetchAll();
$programs = $pdo->query('SELECT wp.id, wp.name, wp.description, wp.level, wp.is_active, COUNT(DISTINCT CASE WHEN wa.is_active = 1 THEN wa.user_id END) AS assigned_count FROM workout_programs wp LEFT JOIN workout_assignments wa ON wa.program_id = wp.id GROUP BY wp.id ORDER BY wp.created_at DESC')->fetchAll();
$assignments = $pdo->query("SELECT u.full_name, wp.name, wp.level, wa.assigned_at FROM workout_assignments wa JOIN users u ON u.id = wa.user_id JOIN workout_programs wp ON wp.id = wa.program_id WHERE wa.is_active = 1 ORDER BY wa.assigned_at DESC LIMIT 8")->fetchAll();
page_start('Antrenman Programları', 'programs');
?>
<div class="page-intro"><div><span class="eyebrow green">PROGRAM KÜTÜPHANESİ</span><h2>Hedefe uygun programlar oluştur.</h2><p class="muted">Programları yönet ve üyelerine kişiselleştirilmiş antrenman ata.</p></div></div>
<?php if ($errors): ?><div class="alert error"><strong>Kontrol et:</strong> <?= h(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="management-grid">
    <section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'PROGRAMI DÜZENLE' : 'PROGRAM OLUŞTUR' ?></span><h3><?= $editing ? 'Program bilgileri' : 'Yeni program' ?></h3></div><span class="stat-icon mint">▤</span></div>
        <form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <label>Program adı<input name="name" maxlength="120" value="<?= h($editing['name'] ?? '') ?>" required placeholder="Örn. Güç ve dayanıklılık"></label>
            <label>Seviye<select name="level"><option <?= ($editing['level'] ?? '') === 'Başlangıç' ? 'selected' : '' ?>>Başlangıç</option><option <?= ($editing['level'] ?? '') === 'Orta' ? 'selected' : '' ?>>Orta</option><option <?= ($editing['level'] ?? '') === 'İleri' ? 'selected' : '' ?>>İleri</option></select></label>
            <label>Açıklama<textarea name="description" rows="4" maxlength="2000" placeholder="Programın odağını ve notlarını yazın..."><?= h($editing['description'] ?? '') ?></textarea></label>
            <label class="check-label"><input type="checkbox" name="is_active" value="1" <?= !isset($editing['is_active']) || $editing['is_active'] ? 'checked' : '' ?>> Program aktif</label>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= $editing ? 'Programı kaydet' : 'Program oluştur' ?></button><?php if ($editing): ?><a class="button button-quiet" href="programs.php">Vazgeç</a><?php endif; ?></div>
        </form>
        <div class="assign-box"><span class="eyebrow">ÜYEYE ATA</span><form method="post" class="form-stack compact-form"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="assign"><label>Üye<select name="user_id" required><option value="">Üye seçin</option><?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>"><?= h($member['full_name']) ?></option><?php endforeach; ?></select></label><label>Program<select name="program_id" required><option value="">Program seçin</option><?php foreach ($programs as $program): if ($program['is_active']): ?><option value="<?= (int) $program['id'] ?>"><?= h($program['name']) ?></option><?php endif; endforeach; ?></select></label><button class="button button-dark" type="submit">Programı ata →</button></form></div>
    </section>
    <div class="stack-panels"><section class="panel"><div class="panel-heading"><div><span class="eyebrow">KÜTÜPHANE</span><h3>Programlar</h3></div><span class="count-pill"><?= count($programs) ?></span></div><div class="program-list">
        <?php foreach ($programs as $program): ?><article class="program-row"><span class="program-symbol">✦</span><div class="program-copy"><strong><?= h($program['name']) ?></strong><small><?= h($program['level']) ?> · <?= (int) $program['assigned_count'] ?> üyeye atandı<?= !$program['is_active'] ? ' · Pasif' : '' ?></small></div><div class="actions"><a class="icon-button" href="programs.php?edit=<?= (int) $program['id'] ?>" aria-label="Düzenle">✎</a><form method="post" onsubmit="return confirm('Programı ve atamalarını silmek istiyor musunuz?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $program['id'] ?>"><button class="icon-button danger" type="submit" aria-label="Sil">×</button></form></div></article><?php endforeach; ?>
        <?php if (!$programs): ?><div class="empty-state">Henüz program eklenmemiş.</div><?php endif; ?>
    </div></section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">SON ATAMALAR</span><h3>Üyelerin programları</h3></div></div><?php if (!$assignments): ?><div class="empty-state">Henüz program ataması yok.</div><?php else: ?><div class="assignment-list"><?php foreach ($assignments as $assignment): ?><div><span class="avatar avatar-small"><?= h(mb_substr($assignment['full_name'], 0, 1, 'UTF-8')) ?></span><span><strong><?= h($assignment['full_name']) ?></strong><small><?= h($assignment['name']) ?> · <?= h($assignment['level']) ?></small></span><time><?= h(format_date($assignment['assigned_at'])) ?></time></div><?php endforeach; ?></div><?php endif; ?></section></div>
</div>
<?php page_end(); ?>
