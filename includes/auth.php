<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        flash('error', 'Devam etmek için giriş yapmalısınız.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Bu sayfayı görüntüleme yetkiniz bulunmuyor.');
    }
}

function current_user(): array
{
    return [
        'id' => (int) ($_SESSION['user_id'] ?? 0),
        'name' => (string) ($_SESSION['user_name'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? ''),
    ];
}
