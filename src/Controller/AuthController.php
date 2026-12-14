<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\AppKey;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Password;
use App\Core\Security;
use App\Core\Session;
use App\Model\User;
use Throwable;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect('/admin');
            return;
        }

        if (Auth::needsPasswordSetup()) {
            $this->redirect('/admin/setup-password');
            return;
        }

        $this->renderAdmin('admin/login', [
            'title'      => 'Sign In',
            'error'      => null,
            'success'    => Session::getFlash('auth_success'),
            'configured' => Auth::isConfigured(),
        ], 'auth/layout');
    }

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('/admin');
            return;
        }

        if (Auth::needsPasswordSetup()) {
            $this->redirect('/admin/setup-password');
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
            'success'    => null,
            'configured' => Auth::isConfigured(),
        ], 'auth/layout');
    }

    public function setupPasswordForm(): void
    {
        if (!Auth::needsPasswordSetup()) {
            http_response_code(403);
            $this->renderAdmin('errors/403', [
                'title'   => '403 Forbidden',
                'message' => 'Admin password setup is already complete and locked.',
            ], 'auth/layout');
            return;
        }

        $this->renderAdmin('admin/setup-password', [
            'title'  => 'Create Admin Password',
            'errors' => [],
            'old'    => [
                'username' => trim((string) env('ADMIN_USER', '')),
                'email'    => '',
            ],
        ], 'auth/layout');
    }

    public function setupPassword(): void
    {
        if (!Auth::needsPasswordSetup()) {
            http_response_code(403);
            $this->renderAdmin('errors/403', [
                'title'   => '403 Forbidden',
                'message' => 'Admin password setup is already complete and locked.',
            ], 'auth/layout');
            return;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];

        if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username)) {
            $errors[] = 'Admin username must be 3-50 characters (letters, numbers, _, -).';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Admin email must be a valid email address.';
        }

        foreach (Password::validate($password, $username, $email) as $pwErr) {
            $errors[] = $pwErr;
        }

        if ($password !== $confirm) {
            $errors[] = 'Password confirmation does not match.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAdmin('admin/setup-password', [
                'title'  => 'Create Admin Password',
                'errors' => $errors,
                'old'    => [
                    'username' => $username,
                    'email'    => $email,
                ],
            ], 'auth/layout');
            return;
        }

        try {
            $hash = Password::hash($password);

            // Persist to users table when database is available
            try {
                $existing = User::findByUsername($username);
                if ($existing !== null) {
                    User::update((int) $existing['id'], ['password_hash' => $hash, 'role' => 'admin']);
                } else {
                    $resolvedEmail = $email !== '' ? $email : ($username . '@localhost.localdomain');
                    User::create([
                        'username'      => $username,
                        'email'         => $resolvedEmail,
                        'password_hash' => $hash,
                        'role'          => 'admin',
                    ]);
                }
            } catch (Throwable $dbErr) {
                Security::logError('AuthController::setupPassword DB sync skipped: ' . $dbErr->getMessage());
            }

            // Persist to .env with restrictive 0600 permissions
            AppKey::upsertEnvKey('ADMIN_USER', $username);
            AppKey::upsertEnvKey('ADMIN_PASSWORD_HASH', $hash, true);

            Session::flash('auth_success', 'OWASP-compliant admin password created. You can now sign in.');
            $this->redirect('/admin/login');
        } catch (Throwable $e) {
            Security::logError('AuthController::setupPassword failed: ' . $e->getMessage());
            http_response_code(500);
            $this->renderAdmin('admin/setup-password', [
                'title'  => 'Create Admin Password',
                'errors' => ['Unable to save admin password. Verify .env permissions and APP_KEY.'],
                'old'    => [
                    'username' => $username,
                    'email'    => $email,
                ],
            ], 'auth/layout');
        }
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/admin/login');
    }
}
