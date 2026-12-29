<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$count = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    flash('error', 'İlk yönetici hesabı zaten oluşturulmuş. Kurulum dosyasını sunucudan kaldırın.');
    redirect('login.php');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Ad soyad 2–120 karakter arasında olmalı.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi girin.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Yönetici şifresi en az 10 karakter olmalı.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Şifreler birbiriyle eşleşmiyor.';
    }
    if (!$errors) {
        $stmt = db()->prepare("INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
        try {
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Yönetici hesabınız hazır. Güvenliğiniz için setup.php dosyasını sunucudan kaldırın.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
        }
    }
}
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>İlk kurulum · Forma Fitness</title><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="login-page"><div class="setup-shell"><a class="brand" href="login.php"><span class="brand-mark">F</span><span>forma<span class="brand-light">/fitness</span></span></a><span class="eyebrow green">İLK KURULUM</span><h1>Yönetici hesabını oluştur.</h1><p class="muted">Bu form yalnızca sistemde henüz kullanıcı yokken kullanılabilir.</p>
<?php if ($errors): ?><div class="alert error"><?= h(implode(' ', $errors)) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><label>Ad soyad<input name="full_name" maxlength="120" required></label><label>E-posta<input type="email" name="email" required></label><label>Şifre<input type="password" name="password" minlength="10" required autocomplete="new-password"></label><label>Şifre tekrar<input type="password" name="password_confirm" minlength="10" required autocomplete="new-password"></label><button class="button button-primary button-wide" type="submit">Yönetici hesabını oluştur →</button></form><p class="login-note">Hesap oluşturulduktan sonra bu dosyayı sunucudan silin.</p></div></body></html>
