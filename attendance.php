<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_login();
if (current_user()['role'] !== 'member') {
    redirect('dashboard.php');
}
$pdo = db();
$userId = current_user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'checkin') {
        $membership = $pdo->prepare("SELECT id FROM memberships WHERE user_id = ? AND status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1");
        $membership->execute([$userId]);
        if (!$membership->fetch()) {
            flash('error', 'Geçerli bir üyeliğiniz olmadan giriş kaydı oluşturamazsınız.');
        } else {
            $open = $pdo->prepare('SELECT id FROM attendance WHERE user_id = ? AND check_out IS NULL LIMIT 1');
            $open->execute([$userId]);
            if ($open->fetch()) {
                flash('error', 'Açık bir giriş kaydınız var. Önce çıkış yapın.');
            } else {
                $pdo->prepare('INSERT INTO attendance (user_id) VALUES (?)')->execute([$userId]);
                flash('success', 'Giriş saatin kaydedildi. İyi antrenmanlar!');
            }
        }
        redirect('attendance.php');
    }
    if ($action === 'checkout') {
        $pdo->prepare('UPDATE attendance SET check_out = NOW() WHERE user_id = ? AND check_out IS NULL')->execute([$userId]);
        flash('success', 'Çıkış saatin kaydedildi.');
        redirect('attendance.php');
    }
}
$openStmt = $pdo->prepare('SELECT id, check_in FROM attendance WHERE user_id = ? AND check_out IS NULL ORDER BY check_in DESC LIMIT 1');
$openStmt->execute([$userId]);
$openVisit = $openStmt->fetch();
$historyStmt = $pdo->prepare('SELECT check_in, check_out FROM attendance WHERE user_id = ? ORDER BY check_in DESC LIMIT 30');
$historyStmt->execute([$userId]);
$history = $historyStmt->fetchAll();
page_start('Giriş Takibi', 'attendance');
?>
<div class="page-intro"><div><span class="eyebrow green">ZİYARET GEÇMİŞİ</span><h2>Her gelişin hedefine katkı.</h2><p class="muted">Salona giriş ve çıkış saatlerini kolayca kaydet.</p></div></div>
<div class="attendance-hero"><div><span class="eyebrow">BUGÜNÜN ZİYARETİ</span><h2><?= $openVisit ? 'Antrenman devam ediyor' : 'Hazır olduğunda başla.' ?></h2><p><?= $openVisit ? 'Giriş saatin: ' . h(date('H:i', strtotime($openVisit['check_in']))) : 'Giriş butonuna dokunarak ziyaretini kaydet.' ?></p></div><form method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $openVisit ? 'checkout' : 'checkin' ?>"><button class="button <?= $openVisit ? 'button-light' : 'button-primary' ?>" type="submit"><?= $openVisit ? 'Çıkış yap →' : 'Salona giriş yap →' ?></button></form><div class="hero-glow"></div></div>
<section class="panel attendance-table"><div class="panel-heading"><div><span class="eyebrow">SON ZİYARETLER</span><h3>Giriş geçmişin</h3></div><span class="count-pill">Son <?= count($history) ?> kayıt</span></div><div class="table-wrap"><table><thead><tr><th>TARİH</th><th>GİRİŞ</th><th>ÇIKIŞ</th><th>SÜRE</th></tr></thead><tbody>
<?php foreach ($history as $visit): $minutes = $visit['check_out'] ? max(0, (int) ((strtotime($visit['check_out']) - strtotime($visit['check_in'])) / 60)) : null; ?><tr><td><strong><?= h(format_date($visit['check_in'])) ?></strong></td><td><?= h(date('H:i', strtotime($visit['check_in']))) ?></td><td><?= $visit['check_out'] ? h(date('H:i', strtotime($visit['check_out']))) : '<span class="badge badge-warn">Devam ediyor</span>' ?></td><td><?= $minutes === null ? '—' : (int) floor($minutes / 60) . ' sa ' . ($minutes % 60) . ' dk' ?></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="4" class="empty-cell">Henüz ziyaret kaydı yok. İlk girişini bugün yap!</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php page_end(); ?>
