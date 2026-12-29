<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string) ($_POST['password'] ?? '');
    if (!$email || $password === '') {
        $error = 'Geçerli e-posta adresi ve şifre girin.';
    } else {
        $stmt = db()->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            redirect('dashboard.php');
        }
        $error = 'E-posta veya şifre hatalı.';
    }
}
$flash = take_flash();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giriş yap · Forma Fitness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
<div class="login-wrap">
    <section class="login-visual">
        <a class="brand brand-invert" href="login.php"><span class="brand-mark">F</span><span>forma<span class="brand-light">/fitness</span></span></a>
        <div class="visual-copy"><span class="eyebrow">DAHA GÜÇLÜ BİR SEN</span><h1>Her tekrar,<br>hedefine <em>bir adım.</em></h1><p>Üyeliğini takip et, programına odaklan, gelişimini hisset.</p></div>
        <div class="visual-stats"><div><strong>01</strong><span>BUGÜNÜN<br>EN İYİ HALİ</span></div><div class="visual-line"></div><div class="pulse">↗</div></div>
        <div class="decor-circle"></div>
    </section>
    <section class="login-panel">
        <div class="login-form-wrap">
            <span class="eyebrow green">ÜYE PORTALI</span><h2>Tekrar hoş geldin.</h2><p class="muted">Hesabına giriş yaparak antrenmanına devam et.</p>
            <?php if ($error !== ''): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
            <?php if ($flash): ?><div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <label>E-posta adresi<input type="email" name="email" autocomplete="username" placeholder="ornek@posta.com" required></label>
                <label>Şifre<input type="password" name="password" autocomplete="current-password" placeholder="Şifrenizi girin" required></label>
                <button class="button button-primary button-wide" type="submit">Giriş yap <span>→</span></button>
            </form>
            <p class="login-note">Hesabınız yok mu? Üyelik oluşturmak için salon yöneticinize başvurun.</p>
            <div class="login-course-note">Bu proje Dicle Üniversitesi Ergani MYO 2026-2027 Güz Dönemi İnternet Programcılığı 2 dersi kapsamında gerçekleştirilmiştir.</div>
        </div>
    </section>
</div>
</body>
</html>
