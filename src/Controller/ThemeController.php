<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Security;
use App\Core\Theme;

class ThemeController extends Controller
{
    /**
     * Switch the visitor's active frontend theme via cookie and redirect back.
     */
    public function switch(): void
    {
        $slug = trim((string) ($_POST['theme'] ?? ''));

        if ($slug === '' || $slug === 'site-default') {
            Theme::setVisitorTheme(null);
        } elseif (Theme::exists($slug)) {
            Theme::setVisitorTheme($slug);
        }

        $target = Security::safeRedirectPath($_SERVER['HTTP_REFERER'] ?? '/', '/');
        $this->redirect($target);
    }
}
