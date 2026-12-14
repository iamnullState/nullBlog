<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Installer;
use App\Core\Security;
use Throwable;

class InstallController extends Controller
{
    public function show(): void
    {
        if (Installer::isInstalled()) {
            http_response_code(403);
            $this->render('errors/403', [
                'title'   => '403 Forbidden',
                'message' => 'Installation is already complete and locked.',
            ], 'layouts/main');
            return;
        }

        $this->renderAdmin('install/index', [
            'title'  => 'First-Time Install Wizard',
            'errors' => [],
            'old'    => [
                'db_host'    => (string) env('DB_HOST', 'db'),
                'db_port'    => (string) env('DB_PORT', '3306'),
                'db_name'    => (string) env('DB_NAME', 'db'),
                'db_user'    => (string) env('DB_USER', 'db'),
                'site_name'  => (string) env('APP_NAME', 'nullBlog'),
                'admin_user' => (string) env('ADMIN_USER', ''),
                'create_db'  => '1',
                'seed_sample' => '1',
            ],
        ], 'install/layout');
    }

    public function install(): void
    {
        if (Installer::isInstalled()) {
            http_response_code(403);
            $this->render('errors/403', [
                'title'   => '403 Forbidden',
                'message' => 'Installation is already complete and locked.',
            ], 'layouts/main');
            return;
        }

        $input = $_POST;
        $errors = Installer::validate($input);

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAdmin('install/index', [
                'title'  => 'First-Time Install Wizard',
                'errors' => $errors,
                'old'    => $this->safeOldInput($input),
            ], 'install/layout');
            return;
        }

        try {
            $result = Installer::run($input);
        } catch (Throwable $e) {
            Security::logError('Installer failed: ' . $e->getMessage());
            $debug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

            http_response_code(500);
            $this->renderAdmin('install/index', [
                'title'  => 'First-Time Install Wizard',
                'errors' => [
                    $debug
                        ? 'Installation failed: ' . $e->getMessage()
                        : 'Installation failed. Check database credentials and server logs.',
                ],
                'old' => $this->safeOldInput($input),
            ], 'install/layout');
            return;
        }

        $this->renderAdmin('install/complete', [
            'title' => 'Installation Complete',
            'steps' => $result['steps'],
        ], 'install/layout');
    }

    /**
     * Strip passwords before repopulating form fields (OWASP-DP-001).
     *
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function safeOldInput(array $input): array
    {
        return [
            'db_host'     => (string) ($input['db_host'] ?? ''),
            'db_port'     => (string) ($input['db_port'] ?? '3306'),
            'db_name'     => (string) ($input['db_name'] ?? ''),
            'db_user'     => (string) ($input['db_user'] ?? ''),
            'site_name'   => (string) ($input['site_name'] ?? ''),
            'admin_user'  => (string) ($input['admin_user'] ?? ''),
            'admin_email' => (string) ($input['admin_email'] ?? ''),
            'create_db'   => !empty($input['create_db']) ? '1' : '',
            'seed_sample' => !empty($input['seed_sample']) ? '1' : '',
        ];
    }
}
