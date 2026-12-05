<?php
/**
 * @var callable $e
 * @var string $base_url
 * @var string|null $message
 * @var string $env
 * @var bool $debug
 */
$title = 'Welcome — FlightPHP Skeleton';
require __DIR__ . '/layout/header.php';
?>
<div class="card">
    <h1>Welcome to FlightPHP</h1>
    <?php if (!empty($message)): ?>
        <p><?= $e($message) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environment: <code><?= $e($env) ?></code>
        · Debug: <code><?= $debug ? 'on' : 'off' ?></code>
    </p>
</div>
<div class="card">
    <h2>Next steps</h2>
    <ol>
        <li>Read <code>AGENTS.md</code> for AI-friendly project rules</li>
        <li>Configurez la base dans <code>.env</code> puis lancez <code>php runway migrate</code> pour créer les tables de la boutique</li>
        <li>Add a route in <code>app/config/routes.php</code> and a controller under <code>App\Controller</code></li>
    </ol>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
