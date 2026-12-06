# AGENTS — Models (`App\Model`)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

Database entities via **flightphp/active-record** only. One table (or clear mapping) per class. Example: `App\Model\Boutique\Produit`.

## Flight / ActiveRecord nuances (easy to get wrong)

1. **Extend `flight\ActiveRecord`**, not Eloquent, not a custom static base.
2. **Constructor receives the DB connection** (PDO / SimplePdo-compatible):

   ```php
   public function __construct($databaseConnection)
   {
       parent::__construct($databaseConnection, 'produit');
   }
   ```

3. **Controllers inject `SimplePdo`**, then `new Produit($this->db)`. Do not hide a global PDO inside the model.
4. **Table name** is the second constructor argument (or options array) — keep it explicit.
5. **Columns are magic properties.** PHPStan accepts them (`universalObjectCratesClasses` in `phpstan.neon.dist`), so no `@property` block is required.
6. **Find / save:** `$model->find($id)`, `$model->findAll()`, `$model->save()`, `$model->insert()`, `$model->update()`, `$model->delete()`. Prefer library helpers (`eq`, `like`, `orderBy`) over string-concatenated SQL.
7. **`isHydrated()`** — check after `find()` before trusting properties (see `Boutique\ProduitController`).
8. **Dirty data / mass assign:** use `copyFrom` / `dirty` carefully; never mass-assign untrusted request arrays without allowlisting fields.
9. **Relationships** — define `$relations` per ActiveRecord docs; do not invent Laravel-style `hasMany()` method APIs unless they exist in this library.
10. **Schema changes** belong in `migrations/*.sql`, not in model constructors.
11. **Raw SQL** for reports/migrations: inject `SimplePdo` in the controller/command — models stay ActiveRecord-centric.
12. **Joined columns** (`eq('produit.nom', …)`): `BaseModel::escapeIdentifier()` quotes them as `"produit"."nom"`. The library alone quotes `"produit.nom"` as one name; SQLite then reads it as a string and the filter silently matches nothing.
13. **Lists:** a model exposes `lister(array $filtres, int $debut, int $nombre)` + `compter(array $filtres)` sharing a private `filtrer()`. Sort columns come from a whitelist inside `lister()`; the DB does COUNT + ORDER BY + LIMIT/OFFSET. Group functions by blocks: LISTE, CRUD (`trouver`, `creer`, `modifier`, `supprimer`), ACTIONS, OUTILS.
14. **Beginner-level code:** short functions with explicit French names, few comments (only the essential ones), native types instead of `@var` docblocks.

Docs: https://docs.flightphp.com/awesome-plugins/active-record

## Do not

- Create a parallel `app/Models` + Eloquent story.
- Use deprecated `PdoWrapper` as the documented connection type (use `SimplePdo`).
- Interpolate user input into `where("id = {$id}")`.

## Organisation par module

Models of one feature live in a subfolder + sub-namespace: `app/Model/Auth/User.php` → `namespace App\Model\Auth;`.
Extend `App\Model\BaseModel` (injected connection + `tableName()`); it stays in `App\Model`.
