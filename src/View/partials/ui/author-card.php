<?php

declare(strict_types=1);

use App\Core\View;

$site = $site ?? [];
$displayUsername = (string) ($adminUsername ?? '');
$avatar = (string) ($site['admin_avatar'] ?? '');
$about = (string) ($site['admin_about'] ?? '');

$socials = array_filter([
    'GitHub'  => (string) ($site['social_github'] ?? ''),
    'Bluesky' => (string) ($site['social_bluesky'] ?? ''),
    'X'       => (string) ($site['social_x'] ?? ''),
    'CodePen' => (string) ($site['social_codepen'] ?? ''),
    'Website' => (string) ($site['social_website'] ?? ''),
], static fn(string $v): bool => $v !== '');

$email = (string) ($site['social_email'] ?? '');
?>
<?php if ($avatar !== '' || $about !== '' || $socials !== [] || $email !== ''): ?>
<section class="card author-card" aria-label="Author profile">
    <header class="author-card-header">
        <?php if ($avatar !== ''): ?>
            <figure class="author-avatar-wrap">
                <img class="author-avatar" src="<?= View::e($avatar) ?>" alt="<?= View::e($displayUsername) ?> avatar" width="68" height="68">
            </figure>
        <?php endif; ?>
        <div class="author-info">
            <?php if ($displayUsername !== ''): ?>
                <h2 class="author-name"><?= View::e($displayUsername) ?></h2>
            <?php endif; ?>
            <?php if ($about !== ''): ?>
                <p class="author-about"><?= nl2br(View::e($about)) ?></p>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($socials !== [] || $email !== ''): ?>
        <nav class="cluster author-socials" aria-label="Author social links">
            <?php foreach ($socials as $label => $url): ?>
                <a class="badge" href="<?= View::e($url) ?>" target="_blank" rel="noopener noreferrer"><?= View::e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($email !== ''): ?>
                <a class="badge" href="mailto:<?= View::e($email) ?>">Email</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php endif; ?>
