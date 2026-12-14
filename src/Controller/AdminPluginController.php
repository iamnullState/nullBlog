<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\PluginManager;
use App\Core\Security;
use App\Core\Session;
use Throwable;

class AdminPluginController extends Controller
{
    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $this->redirect('/admin/settings?tab=plugins');
    }

    public function install(string $slug): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        try {
            PluginManager::install($slug);
            $this->redirect('/admin/settings?tab=plugins&plugin_status=installed');
        } catch (Throwable $e) {
            Security::logError("Plugin install failed ({$slug}): " . $e->getMessage());
            Session::flash('plugin_error', $e->getMessage());
            $this->redirect('/admin/settings?tab=plugins');
        }
    }

    public function activate(string $slug): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        try {
            PluginManager::activate($slug);
            $this->redirect('/admin/settings?tab=plugins&plugin_status=activated');
        } catch (Throwable $e) {
            Security::logError("Plugin activate failed ({$slug}): " . $e->getMessage());
            Session::flash('plugin_error', $e->getMessage());
            $this->redirect('/admin/settings?tab=plugins');
        }
    }

    public function deactivate(string $slug): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        try {
            PluginManager::deactivate($slug);
            $this->redirect('/admin/settings?tab=plugins&plugin_status=deactivated');
        } catch (Throwable $e) {
            Security::logError("Plugin deactivate failed ({$slug}): " . $e->getMessage());
            Session::flash('plugin_error', $e->getMessage());
            $this->redirect('/admin/settings?tab=plugins');
        }
    }

    public function uninstall(string $slug): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        try {
            PluginManager::uninstall($slug);
            $this->redirect('/admin/settings?tab=plugins&plugin_status=uninstalled');
        } catch (Throwable $e) {
            Security::logError("Plugin uninstall failed ({$slug}): " . $e->getMessage());
            Session::flash('plugin_error', $e->getMessage());
            $this->redirect('/admin/settings?tab=plugins');
        }
    }
}
