# Roles and permissions

Built on `spatie/laravel-permission`. The source of truth is `config/sprintflow.php`; the database is synced from it.

## Config structure

```php
'permissions_seeder' => [
    'admin' => [                       // guard
        'posts' => [                   // permission group = section slug of the model
            'view' => ['admin', 'supervisor'],   // permission => roles that get it
            'create' => ['admin', 'supervisor'],
            'update' => ['admin', 'supervisor'],
            'delete' => ['admin'],
            'restore' => ['admin'],
        ],
    ],
    'web' => [
        'pages' => [
            'view' => ['customer'],
        ],
    ],
],

// roles that have no permission yet
'roles_seeder' => [
    'admin' => ['api'],
],

'permission_readable_names' => ['settings.status' => 'Stato sistema'],
'role_readable_names' => ['admin' => 'Amministratore', 'supervisor' => 'Supervisore'],
```

Permission names are `{group}.{permission}`, e.g. `posts.update`. A CRUD section needs at least `view`, `create`, `update`, `delete`, `restore` under its section slug (see [crud.md](crud.md)); add extra ones (e.g. `password`, `export`) as needed.

## Sync

```bash
php artisan permission:refresh   # alias: php artisan pr
```

Or from a seeder: `Artisan::call('permission:refresh');`

What it does, per guard:

- creates missing permissions and roles (roles come from `permissions_seeder` and `roles_seeder`), and sets the role `readable_name` from `role_readable_names` (the roles table needs a `readable_name` column);
- **deletes** permissions and roles that are no longer in the config, detaching them first;
- syncs each role's permissions to exactly what the config lists;
- clears the permission cache;
- fires `Ades4827\Sprintflow\Events\RefreshPermissionsUpdating` before and `RefreshPermissionsUpdated` after: hook listeners there for custom logic.

Because it deletes what is not in config, never create permissions elsewhere (migrations, manual seeders, tinker): they would be removed at the next refresh.

## Per-project changes without editing the config

Change the config at runtime in a service provider `register()`:

```php
$permissions = config('sprintflow.permissions_seeder');
unset($permissions['web']['orders']);
config(['sprintflow.permissions_seeder' => $permissions]);
```

## Checking permissions

- Controllers: CRUD controllers add the middleware automatically.
- Blade: `@can('posts.create')`.
- Livewire: `$this->checkPermission('posts.update')` from `LivewireUtilsTrait` (aborts 403; pass a guard as second argument when needed).
- Queries: e.g. `->when(auth('admin')->user()->can('posts.restore'), fn ($q) => $q->withTrashed())` to show trashed rows only to who can restore them.

## Models

`Ades4827\Sprintflow\Models\Role` extends the Spatie role with `scopeGuard($guard)` and `scopeNotAdmin()`. The package also ships `Models\User` and `Models\Admin` (with notifications and observers). To use the project's own classes wherever the package resolves them, bind them in a service provider:

```php
$this->app->bind(\Ades4827\Sprintflow\Models\Admin::class, \App\Models\Admin::class);
$this->app->bind(\Ades4827\Sprintflow\Models\Role::class, \App\Models\Role::class);
$this->app->bind(\Ades4827\Sprintflow\Models\User::class, \App\Models\User::class);
```
