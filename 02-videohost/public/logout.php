<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf(request_csrf_token())) {
        flash_set('danger', 'Неверный CSRF-токен при выходе.');
        redirect('/index.php');
    }
    logout_user();
    // Короткий старт сессии только ради flash-сообщения
    session_start();
    flash_set('success', 'Вы вышли из аккаунта.');
    redirect('/index.php');
}

redirect('/index.php');
