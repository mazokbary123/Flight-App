<?php
/**
 * @var callable $e
 * @var string $base_url
 * @var array<int, \App\Model\Post> $posts
 */
$title = 'Posts — FlightPHP Skeleton';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if (count($posts) === 0): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= $e($base_url) ?>posts/<?= $e($post->id) ?>"><strong><?= $e($post->title) ?></strong></a>
                    <div class="muted">#<?= $e($post->id) ?><?php if ($post->created_at): ?> · <?= $e($post->created_at) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
