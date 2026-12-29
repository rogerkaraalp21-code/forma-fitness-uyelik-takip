<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();
$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, user_id, plan_id, start_date, end_date, status FROM memberships WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM memberships WHERE id = ?')->execute([$id]);
        flash('success', 'Üyelik kaydı silindi.');
        redirect('memberships.php');
    }
    if ($action === 'save') {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
        $startDate = (string) ($_POST['start_date'] ?? '');
        $endDate = '';
        $status = (string) ($_POST['status'] ?? '');
        $validDate = static function (string $date): bool {
            $parsed = DateTime::createFromFormat('!Y-m-d', $date);
            return $parsed && $parsed->format('Y-m-d') === $date;
        };
        if (!$userId || !$planId) {
            $errors[] = 'Üye ve paket seçmelisiniz.';
        }
        if (!$validDate($startDate)) {
            $errors[] = 'Geçerli bir başlangıç tarihi seçin.';
        }
        if (!in_array($status, ['active', 'paused', 'cancelled'], true)) {
            $errors[] = 'Geçerli bir üyelik durumu seçin.';
        }
        if (!$errors) {
            $allowed = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'member'");
            $allowed->execute([$userId]);
            $planExists = $pdo->prepare('SELECT duration_days, is_active FROM membership_plans WHERE id = ?');
            $planExists->execute([$planId]);
            $plan = $planExists->fetch();
            if (!$allowed->fetchColumn() || !$plan || (!$plan['is_active'] && (!$editing || (int) $editing['plan_id'] !== $planId))) {
                $errors[] = 'Seçilen üye veya paket mevcut değil.';
            } else {
                $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
                $endDate = $start->modify('+' . (int) $plan['duration_days'] . ' days')->format('Y-m-d');
                if ($id) {
                    $pdo->prepare('UPDATE memberships SET user_id = ?, plan_id = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?')->execute([$userId, $planId, $startDate, $endDate, $status, $id]);
                    flash('success', 'Üyelik bilgileri güncellendi.');
                    redirect('memberships.php');
                } else {
                    $pdo->prepare('INSERT INTO memberships (user_id, plan_id, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)')->execute([$userId, $planId, $startDate, $endDate, $status]);
                    flash('success', 'Üyelik oluşturuldu.');
                    redirect('memberships.php');
                }
            }
        }
        $editing = ['id' => $id ?: 0, 'user_id' => $userId, 'plan_id' => $planId, 'start_date' => $startDate, 'end_date' => $endDate, 'status' => $status];
    }
}
$members = $pdo->query("SELECT id, full_name FROM users WHERE role = 'member' ORDER BY full_name")->fetchAll();
$plans = $pdo->query('SELECT id, name, duration_days, price, is_active FROM membership_plans ORDER BY name')->fetchAll();
$rows = $pdo->query('SELECT m.id, m.start_date, m.end_date, m.status, u.full_name, mp.name AS plan_name FROM memberships m JOIN users u ON u.id = m.user_id JOIN membership_plans mp ON mp.id = m.plan_id ORDER BY m.end_date DESC')->fetchAll();
page_start('Üyelik Takibi', 'memberships');
?>
<div class="page-intro"><div><span class="eyebrow green">PAKET VE SÜRE</span><h2>Üyelikleri kolayca takip et.</h2><p class="muted">Paket, başlangıç ve bitiş tarihleriyle kalan gün hesabı otomatik yapılır.</p></div></div>
<?php if ($errors): ?><div class="alert error"><strong>Kontrol et:</strong> <?= h(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="management-grid">
    <section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'KAYDI DÜZENLE' : 'YENİ KAYIT' ?></span><h3><?= $editing ? 'Üyelik bilgileri' : 'Üyelik oluştur' ?></h3></div><span class="stat-icon lime">◷</span></div>
        <?php if (!$members || !$plans): ?><div class="alert error">Üyelik açmak için önce en az bir üye ve aktif paket ekleyin.</div><?php else: ?>
        <form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <label>Üye<select name="user_id" required><option value="">Üye seçin</option><?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>" <?= (int) ($editing['user_id'] ?? 0) === (int) $member['id'] ? 'selected' : '' ?>><?= h($member['full_name']) ?></option><?php endforeach; ?></select></label>
            <label>Üyelik paketi<select name="plan_id" id="plan-id" required><option value="">Paket seçin</option><?php foreach ($plans as $plan): ?><option value="<?= (int) $plan['id'] ?>" data-duration="<?= (int) $plan['duration_days'] ?>" <?= (int) ($editing['plan_id'] ?? 0) === (int) $plan['id'] ? 'selected' : '' ?> <?= !$plan['is_active'] && (int) ($editing['plan_id'] ?? 0) !== (int) $plan['id'] ? 'disabled' : '' ?>><?= h($plan['name']) ?> · <?= (int) $plan['duration_days'] ?> gün · <?= number_format((float) $plan['price'], 2, ',', '.') ?> ₺<?= !$plan['is_active'] ? ' (Pasif)' : '' ?></option><?php endforeach; ?></select></label>
            <div class="two-fields"><label>Başlangıç<input type="date" id="start-date" name="start_date" value="<?= h($editing['start_date'] ?? date('Y-m-d')) ?>" required></label><label>Bitiş<input type="date" id="end-date" name="end_date" value="<?= h($editing['end_date'] ?? '') ?>" required></label></div>
            <label>Durum<select name="status"><option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option><option value="paused" <?= ($editing['status'] ?? '') === 'paused' ? 'selected' : '' ?>>Donduruldu</option><option value="cancelled" <?= ($editing['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>İptal edildi</option></select></label>
            <p class="field-hint">Bitiş tarihi, seçilen paketin süresine göre otomatik hesaplanır.</p>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= $editing ? 'Kaydet' : 'Üyeliği oluştur' ?></button><?php if ($editing): ?><a class="button button-quiet" href="memberships.php">Vazgeç</a><?php endif; ?></div>
        </form><?php endif; ?>
    </section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">SÜRE DURUMU</span><h3>Üyelik kayıtları</h3></div><span class="count-pill"><?= count($rows) ?> kayıt</span></div>
        <div class="table-wrap"><table><thead><tr><th>ÜYE / PAKET</th><th>TARİH</th><th>KALAN</th><th>DURUM</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $row): $days = remaining_days($row['end_date']); $active = $row['status'] === 'active' && $row['start_date'] <= date('Y-m-d') && $row['end_date'] >= date('Y-m-d'); ?><tr><td><strong><?= h($row['full_name']) ?></strong><small><?= h($row['plan_name']) ?></small></td><td><?= h(format_date($row['start_date'])) ?> — <?= h(format_date($row['end_date'])) ?></td><td><span class="badge <?= $active ? ($days <= 7 ? 'badge-warn' : 'badge-ok') : 'badge-muted' ?>"><?= $active ? $days . ' gün' : '—' ?></span></td><td><?= h(['active' => 'Aktif', 'paused' => 'Donduruldu', 'cancelled' => 'İptal'][$row['status']] ?? $row['status']) ?></td><td class="actions"><a class="icon-button" href="memberships.php?edit=<?= (int) $row['id'] ?>" aria-label="Düzenle">✎</a><form method="post" onsubmit="return confirm('Üyelik kaydını silmek istiyor musunuz?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="icon-button danger" type="submit" aria-label="Sil">×</button></form></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="empty-cell">Henüz üyelik eklenmemiş.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
<?php page_end(); ?>
