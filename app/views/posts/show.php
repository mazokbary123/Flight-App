<?php
/**
 * @var callable $e
 * @var string $base_url
 * @var \App\Model\Post $post
 */
$title = $post->title . ' — FlightPHP Skeleton';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
    <p class="muted"><a href="<?= $e($base_url) ?>posts">← All posts</a></p>
    <h1><?= $e($post->title) ?></h1>
    <p><?= $e($post->content) ?></p>
    <?php if ($post->created_at): ?>
        <p class="muted">Created <?= $e($post->created_at) ?></p>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
