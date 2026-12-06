<?php

declare(strict_types=1);

namespace app\controllers\studio;

use app\controllers\ApiController;
use app\models\Writer;
use app\services\WriterSession;
use core\Application;

class AuthStudioController extends ApiController
{
    public function showLogin()
    {
        if (WriterSession::check()) {
            header('Location: /studio');
            exit;
        }

        $this->renderLogin();
    }

    public function login($request)
    {
        $body = $request->getBody();
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        $writer = Writer::findOne(['email' => $email]);

        if (!$writer || !password_verify($password, (string) $writer->password)) {
            $this->renderLogin('Those details did not match any writer account.', $email);
        }

        if ($writer->status !== 'active') {
            $this->renderLogin('This writer account is not active yet.', $email);
        }

        WriterSession::login($writer);

        header('Location: /studio');
        exit;
    }

    public function logout()
    {
        WriterSession::logout();
        header('Location: /studio/login');
        exit;
    }

    private function renderLogin(?string $error = null, string $email = ''): never
    {
        http_response_code($error ? 422 : 200);
        $viewFile = Application::$ROOT_DIR . '/app/views/studio/login.php';

        ob_start();
        include $viewFile;
        echo (string) ob_get_clean();
        exit;
    }
}
