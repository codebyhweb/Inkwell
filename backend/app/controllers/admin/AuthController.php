<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\controllers\ApiController;
use app\models\Admin;
use app\services\AdminSession;
use core\Application;

class AuthController extends ApiController
{
    public function showLogin()
    {
        if (AdminSession::check()) {
            header('Location: /admin');
            exit;
        }

        $this->renderLogin();
    }

    public function login($request)
    {
        $body = $request->getBody();
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        $admin = Admin::findOne(['email' => $email]);

        if (!$admin || !password_verify($password, (string) $admin->password)) {
            $this->renderLogin('Those details did not match any admin account.', $email);
        }

        if ($admin->status !== 'active') {
            $this->renderLogin('This admin account is not active.', $email);
        }

        AdminSession::login($admin);

        header('Location: /admin');
        exit;
    }

    public function logout()
    {
        AdminSession::logout();
        header('Location: /admin/login');
        exit;
    }

    private function renderLogin(?string $error = null, string $email = ''): never
    {
        http_response_code($error ? 422 : 200);

        ob_start();
        include Application::$ROOT_DIR . '/app/views/admin/login.php';
        echo (string) ob_get_clean();
        exit;
    }
}
