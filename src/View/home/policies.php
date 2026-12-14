<?php

declare(strict_types=1);

use App\Core\ContentRenderer;
use App\Core\View;
use App\Model\Post;

$site = $site ?? [];
$policyData = trim((string) ($site['policy_data'] ?? ''));
$policyUse = trim((string) ($site['policy_use'] ?? ''));
$policyContact = trim((string) ($site['policy_contact'] ?? ''));
$postedAt = Post::formatTimestamp((string) ($site['policy_posted_at'] ?? ''));
$revisedAt = Post::formatTimestamp((string) ($site['policy_revised_at'] ?? ''));
$hasAny = ($policyData !== '' || $policyUse !== '' || $policyContact !== '');
?>
<article class="post-article">
    <header>
        <h1>Policies</h1>
        <?php if ($postedAt !== '' || $revisedAt !== ''): ?>
            <p class="post-meta">
                <?php if ($postedAt !== ''): ?>
                    <span>Posted: <time datetime="<?= View::e($postedAt) ?>"><?= View::e($postedAt) ?></time></span>
                <?php endif; ?>
                <?php if ($revisedAt !== ''): ?>
                    <span>Last Revised: <time datetime="<?= View::e($revisedAt) ?>"><?= View::e($revisedAt) ?></time></span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </header>

    <?php if (!$hasAny): ?>
        <?php View::partial('partials/ui/empty-state', [
            'title'       => 'No policies published yet',
            'message'     => 'Data, usage, and contact policies have not been configured yet.',
            'actionHref'  => '/',
            'actionLabel' => 'Return Home',
        ]); ?>
    <?php else: ?>
        <?php if ($policyData !== ''): ?>
            <section aria-labelledby="policy-data-heading" style="margin-top: 1.5rem;">
                <h2 id="policy-data-heading">Data &amp; Privacy Policy</h2>
                <div class="post-body">
                    <?= ContentRenderer::render($policyData, 'markdown') ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($policyUse !== ''): ?>
            <section aria-labelledby="policy-use-heading" style="margin-top: 1.5rem;">
                <h2 id="policy-use-heading">Terms of Use</h2>
                <div class="post-body">
                    <?= ContentRenderer::render($policyUse, 'markdown') ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($policyContact !== ''): ?>
            <section aria-labelledby="policy-contact-heading" style="margin-top: 1.5rem;">
                <h2 id="policy-contact-heading">Contact for Queries</h2>
                <div class="post-body">
                    <?= ContentRenderer::render($policyContact, 'markdown') ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</article>
