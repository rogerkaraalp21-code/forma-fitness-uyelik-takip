<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();
$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, name, duration_days, price, description, is_active FROM membership_plans WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        try {
            $pdo->prepare('DELETE FROM membership_plans WHERE id = ?')->execute([$id]);
            flash('success', 'Paket silindi.');
            redirect('plans.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $errors[] = 'Bu paket üyelik kayıtlarında kullanılıyor. Önce ilgili üyelikleri düzenleyin veya paketi pasife alın.';
        }
    } elseif ($action === 'save') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $duration = filter_var($_POST['duration_days'] ?? null, FILTER_VALIDATE_INT);
        $priceInput = str_replace(',', '.', trim((string) ($_POST['price'] ?? '')));
        $description = trim((string) ($_POST['description'] ?? ''));
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Paket adı 2–100 karakter arasında olmalı.';
        }
        if (!$duration || $duration < 1 || $duration > 3650) {
            $errors[] = 'Paket süresi 1–3650 gün arasında olmalı.';
        }
        if (!is_numeric($priceInput) || (float) $priceInput < 0 || (float) $priceInput > 99999999) {
            $errors[] = 'Geçerli ve negatif olmayan bir ücret girin.';
        }
        if (mb_strlen($description) > 1000) {
            $errors[] = 'Açıklama en fazla 1000 karakter olabilir.';
        }
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE membership_plans SET name = ?, duration_days = ?, price = ?, description = ?, is_active = ? WHERE id = ?')->execute([$name, $duration, $priceInput, $description ?: null, $active, $id]);
                flash('success', 'Paket bilgileri güncellendi.');
            } else {
                $pdo->prepare('INSERT INTO membership_plans (name, duration_days, price, description, is_active) VALUES (?, ?, ?, ?, ?)')->execute([$name, $duration, $priceInput, $description ?: null, $active]);
                flash('success', 'Yeni paket oluşturuldu.');
            }
            redirect('plans.php');
        }
        $editing = ['id' => $id ?: 0, 'name' => $name, 'duration_days' => $duration, 'price' => $priceInput, 'description' => $description, 'is_active' => $active];
    }
}
$plans = $pdo->query('SELECT p.id, p.name, p.duration_days, p.price, p.description, p.is_active, COUNT(m.id) AS member_count FROM membership_plans p LEFT JOIN memberships m ON m.plan_id = p.id GROUP BY p.id ORDER BY p.created_at DESC')->fetchAll();
page_start('Paket Yönetimi', 'plans');
?>
<div class="page-intro"><div><span class="eyebrow green">ÜYELİK SEÇENEKLERİ</span><h2>Her hedefe uygun bir paket.</h2><p class="muted">Paket süresi ve ücretini belirle; üye kayıtlarında tekrar kullan.</p></div></div>
<?php if ($errors): ?><div class="alert error"><strong>Kontrol et:</strong> <?= h(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="management-grid">
    <section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'PAKETİ DÜZENLE' : 'YENİ PAKET' ?></span><h3><?= $editing ? 'Paket bilgileri' : 'Paket oluştur' ?></h3></div><span class="stat-icon lime">◇</span></div>
        <form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <label>Paket adı<input name="name" maxlength="100" value="<?= h($editing['name'] ?? '') ?>" required placeholder="Örn. 3 Aylık Fitness"></label>
            <div class="two-fields"><label>Süre (gün)<input type="number" name="duration_days" min="1" max="3650" value="<?= h((string) ($editing['duration_days'] ?? 90)) ?>" required></label><label>Ücret (₺)<input type="number" name="price" min="0" max="99999999" step="0.01" value="<?= h((string) ($editing['price'] ?? '')) ?>" required></label></div>
            <label>Açıklama<textarea name="description" rows="3" maxlength="1000"><?= h($editing['description'] ?? '') ?></textarea></label>
            <label class="check-label"><input type="checkbox" name="is_active" value="1" <?= !isset($editing['is_active']) || $editing['is_active'] ? 'checked' : '' ?>> Yeni üyeliklerde kullanılabilir</label>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= $editing ? 'Paketi kaydet' : 'Paket oluştur' ?></button><?php if ($editing): ?><a class="button button-quiet" href="plans.php">Vazgeç</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">TANIMLI PAKETLER</span><h3>Paket listesi</h3></div><span class="count-pill"><?= count($plans) ?> paket</span></div><div class="table-wrap"><table><thead><tr><th>PAKET</th><th>SÜRE</th><th>ÜCRET</th><th>KULLANIM</th><th>DURUM</th><th></th></tr></thead><tbody>
        <?php foreach ($plans as $plan): ?><tr><td><strong><?= h($plan['name']) ?></strong><small><?= h($plan['description'] ?: 'Açıklama eklenmemiş') ?></small></td><td><?= (int) $plan['duration_days'] ?> gün</td><td><?= number_format((float) $plan['price'], 2, ',', '.') ?> ₺</td><td><?= (int) $plan['member_count'] ?> kayıt</td><td><span class="badge <?= $plan['is_active'] ? 'badge-ok' : 'badge-muted' ?>"><?= $plan['is_active'] ? 'Aktif' : 'Pasif' ?></span></td><td class="actions"><a class="icon-button" href="plans.php?edit=<?= (int) $plan['id'] ?>" aria-label="Düzenle">✎</a><form method="post" onsubmit="return confirm('Paketi silmek istiyor musunuz?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><button class="icon-button danger" type="submit" aria-label="Sil">×</button></form></td></tr><?php endforeach; ?>
        <?php if (!$plans): ?><tr><td colspan="6" class="empty-cell">Henüz paket eklenmemiş.</td></tr><?php endif; ?>
    </tbody></table></div></section>
</div>
<?php page_end(); ?>
