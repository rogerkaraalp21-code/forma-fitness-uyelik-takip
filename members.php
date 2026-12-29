<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare("SELECT id, full_name, email, phone, is_active FROM users WHERE id = ? AND role = 'member'");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'delete' && $id) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'member'");
        $stmt->execute([$id]);
        flash('success', 'Üye kaydı silindi.');
        redirect('members.php');
    }

    if ($action === 'save') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Ad soyad 2–120 karakter arasında olmalı.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors[] = 'Geçerli bir e-posta adresi girin.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+() \-]{7,25}$/', $phone)) {
            $errors[] = 'Telefon numarası geçerli formatta olmalı.';
        }
        if (!$id && strlen($password) < 8) {
            $errors[] = 'Yeni üye şifresi en az 8 karakter olmalı.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Şifre en az 8 karakter olmalı.';
        }

        if (!$errors) {
            try {
                if ($id) {
                    $sql = 'UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ?';
                    $values = [$name, $email, $phone ?: null, $isActive];
                    if ($password !== '') {
                        $sql .= ', password_hash = ?';
                        $values[] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    $sql .= " WHERE id = ? AND role = 'member'";
                    $values[] = $id;
                    $pdo->prepare($sql)->execute($values);
                    flash('success', 'Üye bilgileri güncellendi.');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'member', ?)");
                    $stmt->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT), $isActive]);
                    flash('success', 'Yeni üye oluşturuldu.');
                }
                redirect('members.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $errors[] = 'Bu e-posta adresi başka bir hesapta kullanılıyor.';
                } else {
                    throw $exception;
                }
            }
        }
        $editing = ['id' => $id ?: 0, 'full_name' => $name, 'email' => $email, 'phone' => $phone, 'is_active' => $isActive];
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$filter = (string) ($_GET['status'] ?? '');
$sql = "SELECT u.id, u.full_name, u.email, u.phone, u.is_active,
        (SELECT m.end_date FROM memberships m WHERE m.user_id = u.id AND m.status = 'active' ORDER BY m.end_date DESC LIMIT 1) AS end_date
        FROM users u WHERE u.role = 'member'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
}
if ($filter === 'active' || $filter === 'inactive') {
    $sql .= ' AND u.is_active = ?';
    $params[] = $filter === 'active' ? 1 : 0;
}
$sql .= ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

page_start('Üye Yönetimi', 'members');
?>
<div class="page-intro"><div><span class="eyebrow green">ÜYE KAYITLARI</span><h2>Üyelerini tanı, gelişimlerini takip et.</h2><p class="muted">Yeni üye ekle, bilgileri güncelle veya kayıtları filtrele.</p></div><span class="count-pill"><?= count($members) ?> kayıt</span></div>
<?php if ($errors): ?><div class="alert error"><strong>Kontrol et:</strong> <?= h(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="management-grid">
    <section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'KAYDI DÜZENLE' : 'YENİ KAYIT' ?></span><h3><?= $editing ? 'Üye bilgileri' : 'Üye ekle' ?></h3></div><span class="stat-icon mint">♙</span></div>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <label>Ad soyad<input name="full_name" value="<?= h($editing['full_name'] ?? '') ?>" maxlength="120" required></label>
            <label>E-posta<input type="email" name="email" value="<?= h($editing['email'] ?? '') ?>" maxlength="190" required></label>
            <label>Telefon <span class="optional">(isteğe bağlı)</span><input name="phone" value="<?= h($editing['phone'] ?? '') ?>" maxlength="25" placeholder="+90 5xx xxx xx xx"></label>
            <label><?= $editing ? 'Yeni şifre (değiştirmeyeceksen boş bırak)' : 'Başlangıç şifresi' ?><input type="password" name="password" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password"></label>
            <label class="check-label"><input type="checkbox" name="is_active" value="1" <?= !isset($editing['is_active']) || $editing['is_active'] ? 'checked' : '' ?>> Hesap aktif</label>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= $editing ? 'Değişiklikleri kaydet' : 'Üye oluştur' ?></button><?php if ($editing): ?><a class="button button-quiet" href="members.php">Vazgeç</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">ÜYE LİSTESİ</span><h3>Kayıtlı üyeler</h3></div></div>
        <form class="filter-row" method="get"><input type="search" name="q" value="<?= h($search) ?>" placeholder="İsim, e-posta veya telefon"><select name="status"><option value="">Tüm hesaplar</option><option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $filter === 'inactive' ? 'selected' : '' ?>>Pasif</option></select><button class="button button-quiet" type="submit">Filtrele</button></form>
        <div class="table-wrap"><table><thead><tr><th>ÜYE</th><th>TELEFON</th><th>PAKET BİTİŞİ</th><th>DURUM</th><th></th></tr></thead><tbody>
        <?php foreach ($members as $member): ?><tr><td><strong><?= h($member['full_name']) ?></strong><small><?= h($member['email']) ?></small></td><td><?= h($member['phone'] ?: '—') ?></td><td><?= h(format_date($member['end_date'])) ?></td><td><span class="badge <?= $member['is_active'] ? 'badge-ok' : 'badge-muted' ?>"><?= $member['is_active'] ? 'Aktif' : 'Pasif' ?></span></td><td class="actions"><a class="icon-button" href="members.php?edit=<?= (int) $member['id'] ?>" aria-label="Düzenle">✎</a><form method="post" onsubmit="return confirm('Bu üyeyi ve ilişkili kayıtlarını silmek istiyor musunuz?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $member['id'] ?>"><button class="icon-button danger" type="submit" aria-label="Sil">×</button></form></td></tr><?php endforeach; ?>
        <?php if (!$members): ?><tr><td colspan="5" class="empty-cell">Aramana uygun üye bulunamadı.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
<?php page_end(); ?>
