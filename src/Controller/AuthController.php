<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Controller;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/admin');
            return;
        }

        $this->renderAdmin('admin/login', [
            'title'      => 'Sign In',
            'error'      => null,
            'configured' => Auth::isConfigured(),
        ], 'auth/layout');
    }

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('/admin');
            return;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $result = Auth::attempt($username, $password);

        if ($result['ok']) {
            $this->redirect('/admin');
            return;
        }

        http_response_code(Auth::isLockedOut() ? 429 : 401);
        $this->renderAdmin('admin/login', [
            'title'      => 'Sign In',
            'error'      => $result['error'],
            'configured' => Auth::isConfigured(),
        ], 'auth/layout');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/admin/login');
    }
}
