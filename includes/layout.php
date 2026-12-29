<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function page_start(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();
    ?>
    <!doctype html>
    <html lang="tr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> · <?= h(APP_NAME) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="dashboard.php"><span class="brand-mark">F</span><span>forma<span class="brand-light">/fitness</span></span></a>
            <div class="side-label">MENÜ</div>
            <nav class="side-nav">
                <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><span class="nav-icon">⌂</span> Genel Bakış</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="<?= $active === 'members' ? 'active' : '' ?>" href="members.php"><span class="nav-icon">♙</span> Üyeler</a>
                    <a class="<?= $active === 'memberships' ? 'active' : '' ?>" href="memberships.php"><span class="nav-icon">◷</span> Üyelikler</a>
                    <a class="<?= $active === 'plans' ? 'active' : '' ?>" href="plans.php"><span class="nav-icon">◇</span> Paketler</a>
                    <a class="<?= $active === 'programs' ? 'active' : '' ?>" href="programs.php"><span class="nav-icon">▤</span> Programlar</a>
                <?php else: ?>
                    <a class="<?= $active === 'attendance' ? 'active' : '' ?>" href="attendance.php"><span class="nav-icon">↗</span> Giriş Takibi</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-help"><span class="help-icon">✦</span><strong>Hareket et, iyi hisset.</strong><p>Bugün kendin için bir adım at.</p></div>
                <form class="side-logout-form" method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="side-logout" type="submit"><span class="nav-icon">↪</span> Güvenli çıkış</button></form>
            </div>
        </aside>
        <main class="main-area">
            <header class="topbar"><div><span class="topbar-kicker">FORMA FITNESS / YÖNETİM</span><h1><?= h($title) ?></h1></div>
                <div class="user-chip"><span class="avatar"><?= h(mb_substr($user['name'], 0, 1, 'UTF-8')) ?></span><span><strong><?= h($user['name']) ?></strong><small><?= $user['role'] === 'admin' ? 'Yönetici' : 'Üye' ?></small></span></div>
            </header>
            <?php if ($flash): ?>
                <div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
            <?php endif; ?>
            <section class="page-content">
    <?php
}

function page_end(): void
{
    ?>
            </section>
            <footer class="footer">© <?= date('Y') ?> Forma Fitness <span>•</span> Güçlü hisset, iyi yaşa.</footer>
        </main>
    </div>
    <script src="assets/js/app.js" defer></script>
    </body>
    </html>
    <?php
}
