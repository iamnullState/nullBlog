<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Model\Setting;
use App\Model\User;
use Throwable;

class HomeController extends Controller
{
    public function index(): void
    {
        $site = Setting::site();

        if (($site['home_view'] ?? 'landing') === 'posts') {
            (new PostController())->index();
            return;
        }

        $this->render('home/landing', [
            'title'         => 'Home',
            'siteName'      => $site['site_name'],
            'tagline'       => $site['site_tagline'],
            'site'          => $site,
            'adminUsername' => $this->resolveAdminDisplayUsername(),
        ]);
    }

    public function about(): void
    {
        $site = Setting::site();

        $this->render('home/about', [
            'title'         => 'About',
            'siteName'      => $site['site_name'],
            'tagline'       => $site['site_tagline'],
            'site'          => $site,
            'adminUsername' => $this->resolveAdminDisplayUsername(),
        ]);
    }

    public function policies(): void
    {
        $site = Setting::site();

        $this->render('home/policies', [
            'title'    => 'Policies',
            'siteName' => $site['site_name'],
            'site'     => $site,
        ]);
    }

    private function resolveAdminDisplayUsername(): string
    {
        try {
            $admins = User::where('role', 'admin', 'id', 'ASC', 1);
            if ($admins !== [] && !empty($admins[0]['username'])) {
                return (string) $admins[0]['username'];
            }
        } catch (Throwable) {
            // Fall back to .env
        }

        return (string) env('ADMIN_USER', 'admin');
    }
}
