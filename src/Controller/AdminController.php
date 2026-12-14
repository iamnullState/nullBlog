<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\AppKey;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Hooks;
use App\Core\MediaUploader;
use App\Core\Password;
use App\Core\PluginManager;
use App\Core\Security;
use App\Core\Session;
use App\Core\Theme;
use App\Model\Category;
use App\Model\Media;
use App\Model\Post;
use App\Model\Setting;
use App\Model\Tag;
use App\Model\User;
use Throwable;

class AdminController extends Controller
{
    public function dashboard(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $siteTheme = Theme::siteTheme();
        $themes = Theme::available();
        $postCount = 0;
        $publishedCount = 0;
        $draftCount = 0;
        $mediaCount = 0;
        $categoryCount = 0;
        $site = Setting::site();

        try {
            $postCount = Post::count();
            $publishedCount = Post::count('status', 'published');
            $draftCount = Post::count('status', 'draft');
            $mediaCount = Media::count();
            $categoryCount = Category::count();
        } catch (Throwable) {
            // DB may not be migrated yet
        }

        $pluginWidgets = Hooks::applyFilter('admin.dashboard.widgets', []);

        $this->renderAdmin('admin/dashboard', [
            'title'           => 'Dashboard',
            'activeNav'       => 'dashboard',
            'siteTheme'       => $siteTheme,
            'activeThemeMeta' => $themes[$siteTheme] ?? Theme::meta($siteTheme),
            'themeCount'      => count($themes),
            'postCount'       => $postCount,
            'publishedCount'  => $publishedCount,
            'draftCount'      => $draftCount,
            'mediaCount'      => $mediaCount,
            'categoryCount'   => $categoryCount,
            'editorMode'      => $site['editor_mode'] ?? 'markdown',
            'pluginWidgets'   => is_array($pluginWidgets) ? $pluginWidgets : [],
        ]);
    }

    public function themes(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $this->redirect('/admin/settings?tab=blog#themes');
    }

    public function activateTheme(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $slug = trim((string) ($_POST['theme'] ?? ''));

        if (Theme::exists($slug)) {
            Theme::setSiteTheme($slug);
            Theme::setVisitorTheme(null);
            try {
                Setting::setValue('active_theme', $slug);
            } catch (Throwable) {
                // Non-fatal if settings table is not yet created
            }
        }

        $this->redirect('/admin/settings?saved=1&tab=blog#themes');
    }

    public function settings(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $catMsg = match ($_GET['cat'] ?? '') {
            'created' => 'Category created.',
            'updated' => 'Category updated.',
            'deleted' => 'Category deleted.',
            'pruned'  => 'Unused tags removed.',
            default   => null,
        };

        $pluginMsg = match ($_GET['plugin_status'] ?? '') {
            'installed'   => 'Plugin installed and database tables applied.',
            'activated'   => 'Plugin activated.',
            'deactivated' => 'Plugin deactivated.',
            'uninstalled' => 'Plugin uninstalled.',
            default       => null,
        };
        $pluginErr = Session::getFlash('plugin_error');

        $rawTab = trim((string) ($_GET['tab'] ?? 'blog'));
        $activeTab = in_array($rawTab, ['blog', 'profile', 'policies', 'categories', 'plugins'], true) ? $rawTab : 'blog';

        $this->renderSettingsView(
            Setting::site(),
            [],
            isset($_GET['saved']) ? 'Preferences and profile saved.' : Session::getFlash('profile_success'),
            [],
            $catMsg,
            $activeTab,
            $pluginErr,
            $pluginMsg
        );
    }

    public function saveSettings(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $current = Setting::site();
        $errors = [];

        $siteName = self::cleanSingleLine((string) ($_POST['site_name'] ?? ''), 100);
        if ($siteName === '') {
            $errors[] = 'Blog name is required.';
        }

        $siteTagline = self::cleanSingleLine((string) ($_POST['site_tagline'] ?? ''), 200);

        $homeView = trim((string) ($_POST['home_view'] ?? 'landing'));
        if (!in_array($homeView, ['landing', 'posts'], true)) {
            $homeView = 'landing';
        }

        $editorMode = trim((string) ($_POST['editor_mode'] ?? 'markdown'));
        if (!in_array($editorMode, ['markdown', 'richtext'], true)) {
            $editorMode = 'markdown';
        }

        $requestedTheme = trim((string) ($_POST['site_theme'] ?? ''));
        $siteTheme = Theme::exists($requestedTheme) ? $requestedTheme : Theme::siteTheme();

        $adminAbout = trim(str_replace("\0", '', (string) ($_POST['admin_about'] ?? '')));
        if (mb_strlen($adminAbout) > 1000) {
            $adminAbout = mb_substr($adminAbout, 0, 1000);
        }

        $policyData = trim(str_replace("\0", '', (string) ($_POST['policy_data'] ?? '')));
        if (mb_strlen($policyData) > 20000) {
            $policyData = mb_substr($policyData, 0, 20000);
        }

        $policyUse = trim(str_replace("\0", '', (string) ($_POST['policy_use'] ?? '')));
        if (mb_strlen($policyUse) > 20000) {
            $policyUse = mb_substr($policyUse, 0, 20000);
        }

        $policyContact = trim(str_replace("\0", '', (string) ($_POST['policy_contact'] ?? '')));
        if (mb_strlen($policyContact) > 5000) {
            $policyContact = mb_substr($policyContact, 0, 5000);
        }

        $policyChanged =
            $policyData !== (string) ($current['policy_data'] ?? '') ||
            $policyUse !== (string) ($current['policy_use'] ?? '') ||
            $policyContact !== (string) ($current['policy_contact'] ?? '');

        $hasAnyPolicy = ($policyData !== '' || $policyUse !== '' || $policyContact !== '');
        $now24 = date('Y-m-d H:i:s');

        $policyPostedAt = (string) ($current['policy_posted_at'] ?? '');
        if ($hasAnyPolicy && $policyPostedAt === '') {
            $policyPostedAt = $now24;
        }

        $policyRevisedAt = (string) ($current['policy_revised_at'] ?? '');
        if ($policyChanged && $hasAnyPolicy) {
            $policyRevisedAt = $now24;
        }

        $socialEmail = trim((string) ($_POST['social_email'] ?? ''));
        if ($socialEmail !== '' && !filter_var($socialEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Social email must be a valid email address.';
        }

        $urlFields = [
            'social_github'  => 'GitHub URL',
            'social_bluesky' => 'Bluesky URL',
            'social_x'       => 'X URL',
            'social_codepen' => 'CodePen URL',
            'social_website' => 'Personal Website URL',
        ];
        $cleanUrls = [];
        foreach ($urlFields as $key => $label) {
            $raw = trim((string) ($_POST[$key] ?? ''));
            if ($raw === '') {
                $cleanUrls[$key] = '';
                continue;
            }
            $validated = self::validateExternalUrl($raw);
            if ($validated === null) {
                $errors[] = "{$label} must start with http:// or https://.";
                $cleanUrls[$key] = $raw;
            } else {
                $cleanUrls[$key] = $validated;
            }
        }

        // Handle optional admin avatar upload using the shared MediaUploader pipeline
        $avatarPath = $current['admin_avatar'] ?? '';
        if (!empty($_POST['remove_avatar'])) {
            $avatarPath = '';
        }

        $avatarFile = $_FILES['avatar'] ?? null;
        if (
            $errors === [] &&
            is_array($avatarFile) &&
            (int) ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            try {
                $processed = MediaUploader::upload($avatarFile, 'Admin avatar');
                $avatarPath = $processed['relative_path'];

                $userId = null;
                $username = Auth::user();
                if ($username !== null) {
                    $user = User::findByUsername($username);
                    if ($user !== null) {
                        $userId = (int) $user['id'];
                    }
                }

                Media::create([
                    'user_id'       => $userId,
                    'filename'      => $processed['filename'],
                    'relative_path' => $processed['relative_path'],
                    'mime_type'     => $processed['mime_type'],
                    'file_size'     => $processed['file_size'],
                    'width'         => $processed['width'],
                    'height'        => $processed['height'],
                    'alt_text'      => $processed['alt_text'],
                ]);
            } catch (Throwable $e) {
                Security::logError('AdminController::saveSettings avatar upload failed: ' . $e->getMessage());
                $errors[] = 'Avatar upload failed: ' . $e->getMessage();
            }
        }

        $updated = array_merge($current, $cleanUrls, [
            'site_name'         => $siteName !== '' ? $siteName : ($current['site_name'] ?? 'nullBlog'),
            'site_tagline'      => $siteTagline,
            'home_view'         => $homeView,
            'editor_mode'       => $editorMode,
            'admin_avatar'      => $avatarPath,
            'admin_about'       => $adminAbout,
            'social_email'      => $socialEmail,
            'policy_data'       => $policyData,
            'policy_use'        => $policyUse,
            'policy_contact'    => $policyContact,
            'policy_posted_at'  => $policyPostedAt,
            'policy_revised_at' => $policyRevisedAt,
        ]);

        $rawTab = trim((string) ($_POST['active_tab'] ?? 'blog'));
        $activeTab = in_array($rawTab, ['blog', 'profile', 'policies'], true) ? $rawTab : 'blog';

        if ($errors !== []) {
            http_response_code(422);
            $this->renderSettingsView($updated, $errors, null, [], null, $activeTab);
            return;
        }

        try {
            if (Theme::exists($siteTheme)) {
                Theme::setSiteTheme($siteTheme);
                Theme::setVisitorTheme(null);
                $updated['active_theme'] = $siteTheme;
            }

            $keysToSave = [
                'site_name',
                'site_tagline',
                'home_view',
                'editor_mode',
                'active_theme',
                'admin_avatar',
                'admin_about',
                'social_github',
                'social_bluesky',
                'social_x',
                'social_email',
                'social_codepen',
                'social_website',
                'policy_data',
                'policy_use',
                'policy_contact',
                'policy_posted_at',
                'policy_revised_at',
            ];
            foreach ($keysToSave as $key) {
                Setting::setValue($key, (string) ($updated[$key] ?? ''));
            }
            $this->redirect('/admin/settings?saved=1&tab=' . $activeTab);
        } catch (Throwable $e) {
            Security::logError('AdminController::saveSettings failed: ' . $e->getMessage());
            http_response_code(500);
            $this->renderSettingsView(
                $updated,
                ['Unable to save preferences. Ensure database tables are migrated.'],
                null,
                [],
                null,
                $activeTab
            );
        }
    }

    public function changePassword(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $username = Auth::user() ?? '';
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['new_password_confirm'] ?? '');

        $errors = [];
        if (!Auth::verifyCurrentPassword($username, $currentPassword)) {
            $errors[] = 'Current password is incorrect.';
        }

        $email = '';
        $dbUser = null;
        try {
            $dbUser = User::findByUsername($username);
            if ($dbUser !== null) {
                $email = (string) ($dbUser['email'] ?? '');
            }
        } catch (Throwable) {
            // DB may be unavailable
        }

        foreach (Password::validate($newPassword, $username, $email) as $pwErr) {
            $errors[] = $pwErr;
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password confirmation does not match.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderSettingsView(Setting::site(), $errors, null, [], null, 'profile');
            return;
        }

        try {
            $hash = Password::hash($newPassword);

            if ($dbUser !== null) {
                User::update((int) $dbUser['id'], ['password_hash' => $hash]);
            }

            $envUser = trim((string) env('ADMIN_USER', ''));
            if ($envUser !== '' && hash_equals($envUser, $username)) {
                AppKey::upsertEnvKey('ADMIN_PASSWORD_HASH', $hash, true);
            }

            Session::regenerate();
            Session::flash('profile_success', 'Admin password updated with APP_KEY-peppered Argon2id.');
            $this->redirect('/admin/settings?tab=profile');
        } catch (Throwable $e) {
            Security::logError('AdminController::changePassword failed: ' . $e->getMessage());
            http_response_code(500);
            $this->renderSettingsView(
                Setting::site(),
                ['Unable to update admin password. Verify APP_KEY and storage permissions.'],
                null,
                [],
                null,
                'profile'
            );
        }
    }

    public function createCategory(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        [$data, $errors] = $this->validateCategoryInput($_POST, null);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderSettingsView(Setting::site(), [], null, $errors, null, 'categories');
            return;
        }

        Category::create($data);
        $this->redirect('/admin/settings?cat=created&tab=categories');
    }

    public function updateCategory(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $catId = ctype_digit($id) ? (int) $id : 0;
        if ($catId <= 0 || Category::find($catId) === null) {
            $this->redirect('/admin/settings?tab=categories');
            return;
        }

        [$data, $errors] = $this->validateCategoryInput($_POST, $catId);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderSettingsView(Setting::site(), [], null, $errors, null, 'categories');
            return;
        }

        Category::update($catId, $data);
        $this->redirect('/admin/settings?cat=updated&tab=categories');
    }

    public function deleteCategory(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $catId = ctype_digit($id) ? (int) $id : 0;
        if ($catId > 0) {
            Category::delete($catId);
        }

        $this->redirect('/admin/settings?cat=deleted&tab=categories');
    }

    public function pruneTags(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        try {
            Tag::pruneUnused();
        } catch (Throwable $e) {
            Security::logError('AdminController::pruneTags failed: ' . $e->getMessage());
        }

        $this->redirect('/admin/settings?cat=pruned&tab=categories');
    }

    /**
     * @param array<string, string> $settings
     * @param array<int, string>    $errors
     * @param array<int, string>    $catErrors
     */
    private function renderSettingsView(
        array $settings,
        array $errors = [],
        ?string $success = null,
        array $catErrors = [],
        ?string $catSuccess = null,
        string $activeTab = 'blog',
        ?string $pluginError = null,
        ?string $pluginSuccess = null
    ): void {
        $categories = [];
        try {
            $categories = Category::all('name', 'ASC');
        } catch (Throwable) {
            // Table may not be migrated yet
        }

        $this->renderAdmin('admin/settings', [
            'title'         => 'Settings',
            'activeNav'     => 'settings',
            'settings'      => $settings,
            'adminUsername' => Auth::user() ?? (string) env('ADMIN_USER', 'admin'),
            'errors'        => $errors,
            'success'       => $success,
            'categories'    => $categories,
            'catErrors'     => $catErrors,
            'catSuccess'    => $catSuccess,
            'activeTab'     => $activeTab,
            'themes'        => Theme::available(),
            'siteTheme'     => Theme::siteTheme(),
            'plugins'       => PluginManager::discover(),
            'pluginError'   => $pluginError,
            'pluginSuccess' => $pluginSuccess,
        ]);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function validateCategoryInput(array $input, ?int $ignoreId): array
    {
        $errors = [];
        $name = self::cleanSingleLine((string) ($input['name'] ?? ''), 100);
        $rawSlug = self::cleanSingleLine((string) ($input['slug'] ?? ''), 120);
        $slug = self::slugify($rawSlug !== '' ? $rawSlug : $name);
        $description = trim(str_replace("\0", '', (string) ($input['description'] ?? '')));
        if (mb_strlen($description) > 500) {
            $description = mb_substr($description, 0, 500);
        }

        if ($name === '') {
            $errors[] = 'Category name is required.';
        }

        if ($slug === '') {
            $errors[] = 'A valid category slug could not be generated.';
        }

        if ($errors === []) {
            $byName = Category::findBy('name', $name);
            if ($byName !== null && (int) $byName['id'] !== $ignoreId) {
                $errors[] = "Category name '{$name}' already exists.";
            }

            $bySlug = Category::findBySlug($slug);
            if ($bySlug !== null && (int) $bySlug['id'] !== $ignoreId) {
                $errors[] = "Category slug '{$slug}' already exists.";
            }
        }

        return [
            [
                'name'        => $name,
                'slug'        => $slug,
                'description' => $description !== '' ? $description : null,
            ],
            $errors,
        ];
    }

    private static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);

        return substr(trim($slug, '-'), 0, 120);
    }

    private static function cleanSingleLine(string $value, int $maxLength): string
    {
        $clean = trim(str_replace(["\r", "\n", "\0"], '', $value));

        return mb_substr($clean, 0, $maxLength);
    }

    private static function validateExternalUrl(string $url): ?string
    {
        if (strlen($url) > 255 || preg_match('/[\r\n\x00]/', $url)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }
}
