<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_login();
$user = current_user();

if ($user['role'] === 'admin') {
    $pdo = db();
    $memberCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND is_active = 1")->fetchColumn();
    $activeCount = (int) $pdo->query("SELECT COUNT(*) FROM memberships WHERE status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE()")->fetchColumn();
    $todayCount = (int) $pdo->query('SELECT COUNT(*) FROM attendance WHERE DATE(check_in) = CURDATE()')->fetchColumn();
    $latest = $pdo->query("SELECT u.full_name, u.email, m.end_date, mp.name AS plan_name FROM memberships m JOIN users u ON u.id = m.user_id JOIN membership_plans mp ON mp.id = m.plan_id WHERE m.status = 'active' AND m.start_date <= CURDATE() AND m.end_date >= CURDATE() ORDER BY m.end_date ASC LIMIT 6")->fetchAll();
    page_start('Genel Bakış', 'dashboard');
    ?>
    <div class="welcome-row"><div><span class="eyebrow green">SALONUN NABZI</span><h2>Merhaba, <?= h($user['name']) ?> 👋</h2><p class="muted">Bugünün özeti ve üyelik durumları burada.</p></div><a class="button button-primary" href="members.php">+ Yeni üye ekle</a></div>
    <div class="stats-grid">
        <article class="stat-card"><div class="stat-top"><span>Toplam aktif üye</span><span class="stat-icon mint">♙</span></div><strong><?= $memberCount ?></strong><small>Aktif hesap</small></article>
        <article class="stat-card"><div class="stat-top"><span>Geçerli üyelik</span><span class="stat-icon lime">◷</span></div><strong><?= $activeCount ?></strong><small>Paketi devam eden üye</small></article>
        <article class="stat-card"><div class="stat-top"><span>Bugünkü giriş</span><span class="stat-icon peach">↗</span></div><strong><?= $todayCount ?></strong><small>Salon ziyaret sayısı</small></article>
    </div>
    <div class="content-grid">
        <section class="panel"><div class="panel-heading"><div><span class="eyebrow">ÜYELİK TAKİBİ</span><h3>Yaklaşan bitişler</h3></div><a class="text-link" href="memberships.php">Tümünü gör →</a></div>
            <?php if (!$latest): ?><div class="empty-state">Henüz üyelik kaydı bulunmuyor.</div><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>ÜYE</th><th>PAKET</th><th>BİTİŞ</th><th>KALAN</th></tr></thead><tbody>
                <?php foreach ($latest as $row): $days = remaining_days($row['end_date']); ?>
                <tr><td><strong><?= h($row['full_name']) ?></strong><small><?= h($row['email']) ?></small></td><td><?= h($row['plan_name']) ?></td><td><?= h(format_date($row['end_date'])) ?></td><td><span class="badge <?= $days <= 7 ? 'badge-warn' : 'badge-ok' ?>"><?= $days ?> gün</span></td></tr>
                <?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </section>
        <aside class="feature-card"><div class="feature-symbol">✦</div><span class="eyebrow">YÖNETİM NOTU</span><h3>İstikrarlı takip,<br>daha güçlü topluluk.</h3><p>Üyelik sürelerini düzenli kontrol edin ve her üyeye hedeflerine uygun program atayın.</p><a href="programs.php">Programları yönet <span>↗</span></a><div class="feature-orbit"></div></aside>
    </div>
    <?php
} else {
    $stmt = db()->prepare("SELECT m.start_date, m.end_date, m.status, mp.name AS plan_name, mp.duration_days FROM memberships m JOIN membership_plans mp ON mp.id = m.plan_id WHERE m.user_id = ? ORDER BY (m.status = 'active' AND m.start_date <= CURDATE() AND m.end_date >= CURDATE()) DESC, m.end_date DESC LIMIT 1");
    $stmt->execute([$user['id']]);
    $membership = $stmt->fetch();
    $programStmt = db()->prepare("SELECT wp.name, wp.description, wp.level, wa.assigned_at FROM workout_assignments wa JOIN workout_programs wp ON wp.id = wa.program_id WHERE wa.user_id = ? AND wa.is_active = 1 ORDER BY wa.assigned_at DESC LIMIT 1");
    $programStmt->execute([$user['id']]);
    $program = $programStmt->fetch();
    $days = $membership ? remaining_days($membership['end_date']) : 0;
    page_start('Üye Paneli', 'dashboard');
    ?>
    <div class="welcome-row"><div><span class="eyebrow green">BUGÜN SENİN GÜNÜN</span><h2>Hoş geldin, <?= h($user['name']) ?> 👋</h2><p class="muted">Hedeflerine doğru ilerlemeye devam et.</p></div><a class="button button-primary" href="attendance.php">Bugün giriş yap →</a></div>
    <div class="member-hero"><div><span class="eyebrow">ÜYELİK DURUMUN</span><h2><?= $membership ? h($membership['plan_name']) : 'Henüz üyelik yok' ?></h2><p><?= $membership ? h(format_date($membership['start_date'])) . ' — ' . h(format_date($membership['end_date'])) : 'Üyelik bilgileri için salon yönetimiyle görüş.' ?></p></div><div class="days-ring"><strong><?= $days ?></strong><span>KALAN<br>GÜN</span></div><div class="hero-glow"></div></div>
    <div class="content-grid member-grid"><section class="panel"><div class="panel-heading"><div><span class="eyebrow">SANA ÖZEL</span><h3>Antrenman programın</h3></div><span class="stat-icon lime">▤</span></div>
        <?php if ($program): ?><div class="program-detail"><span class="badge badge-ok"><?= h($program['level']) ?></span><h3><?= h($program['name']) ?></h3><p><?= h($program['description'] ?: 'Program açıklaması eklenmemiş.') ?></p><small>Atanma: <?= h(format_date($program['assigned_at'])) ?></small></div><?php else: ?><div class="empty-state">Henüz aktif bir program atanmamış. Yöneticinle görüşebilirsin.</div><?php endif; ?>
        </section><aside class="feature-card"><div class="feature-symbol">↗</div><span class="eyebrow">BUGÜNKÜ HEDEF</span><h3>Küçük adımlar,<br>büyük değişimler.</h3><p>Salon ziyaretlerini kaydet, gelişimindeki sürekliliği gör.</p><a href="attendance.php">Giriş geçmişine git <span>↗</span></a></aside></div>
    <?php
}
page_end();
