# AGENTS — Views (HTML + PHP)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

Pages HTML under `app/views/`, written as **plain HTML with a little PHP** (`.php` files), rendered by Flight's built-in `flight\template\View`. No Twig, no other template engine (project decision).

## How a page is written

```php
<?php
/**
 * @var callable $e
 * @var string $base_url
 * @var array{email: string} $old      ← data passed by the controller
 */
$title = 'Connexion';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
    <h1><?= $e($title) ?></h1>
    <p><?= $e($old['email']) ?></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
```

## Nuances (easy to get wrong)

1. **Rendering:** controllers call `$this->app->render('auth/login', $data)` → `app/views/auth/login.php` (extension omitted). Wired in `services.php` with `App\Utils\ViewFactory`.
2. **Layout:** every full page sets `$title`, then `require`s `layout/header.php` at the top and `layout/footer.php` at the bottom.
3. **Escaping is manual:** print **every** dynamic value with `<?= $e($value) ?>`. A bare `<?= $value ?>` is an XSS hole. Only developer-written literals (e.g. the `attrs` string of `auth/_field`) may be printed raw.
4. **Variables available everywhere:** `$e`, `$base_url` (always ends with `/`), `$csp_nonce`, `$app_env`, and per render `$csrf_token`, `$current_user`.
5. **Forms:** every POST form contains `<input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">`.
6. **Partials:** `<?php $this->render('auth/_field', [...]) ?>` (name starts with `_`). Partials receive only the data passed plus the globals above.
7. **No business logic:** no DB calls, no `$_ENV`, no `Flight::` in views. Small formatting (`date(...)`) is fine.
8. **Texts:** write French in `$e($t('…'))` and add the key to `app/lang/en.php` and `app/lang/mg.php` (ViewsTest checks it).
9. **CSP:** inline `<script>` / `<style>` need `nonce="<?= $e($csp_nonce) ?>"`.
9. **Variables:** one short comment at the top lists what the controller passes (`// Variables : $produits, $total…`). No `@var` blocks.
12. **Layout partials:** `layout/fil_ariane` (breadcrumb), `layout/pagination`, `layout/lien_tri` (sortable column header).
10. **Checks:** PHPStan does not analyse `app/views/`; `tests/Unit/ViewsTest.php` renders every view (no error, XSS escaped). Add a case there for each new view.
11. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Reintroduce Twig, Latte, Blade or another engine alongside these views.
- Print user data without `$e()`.
- Put secrets or env dumps in views.
