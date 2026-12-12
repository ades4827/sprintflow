# Admin layout tools

Pieces to build the admin area around the CRUD system.

## Flash messages and validation errors

Shows validation errors and the session `status` / `error` messages set by the CRUD controllers and by
`feedbackAndClose()`. Flux callouts when Flux is installed, plain Tailwind boxes otherwise.

```blade
{{-- once in the admin layout --}}
<flux:main>
    <x-sprintflow::messages />
    {{ $slot }}
</flux:main>

{{-- only the validation errors --}}
<x-sprintflow::validation-errors class="mb-5" />
```

## Theme colors

Generates the CSS variables `--color-{name}-50` ... `--color-{name}-900` from the colors in the config.

```php
// config/sprintflow.php
'theme' => [
    'colors' => [
        'primary' => ['hex' => env('THEME_PRIMARY_COLOR', '#6b7280'), 'base_shade' => 500],
        'secondary' => ['hex' => env('THEME_SECONDARY_COLOR', '#cbd5e1'), 'base_shade' => 500],
    ],
],
```

```blade
{{-- in the <head> --}}
<x-sf::theme-colors />
```

Map the variables in the Tailwind theme to use classes like `bg-primary-500`.

## Menu

The menu entries stay in the project; the package shares them with the layout and finds the active entry.

```php
// config/sprintflow.php
'menus' => [
    'admin_menu' => [\App\Main\Menu::class, 'admin'],
    'debug_menu' => [\App\Main\Menu::class, 'debug'],
],

// AppServiceProvider::boot()
View::composer('*app.sidebar', \Ades4827\Sprintflow\Views\Composers\MenuComposer::class);
```

Each method returns entries like:

```php
[
    'posts' => ['order' => 20, 'icon' => 'table-cells', 'route_name' => 'admin.posts.index', 'params' => [], 'title' => 'Posts', 'permission' => 'posts.view'],
    'admin' => ['order' => 90, 'icon' => 'cog-6-tooth', 'title' => 'Admin', 'permission' => 'settings.menu', 'sub_menu' => [
        'users' => ['icon' => 'users', 'route_name' => 'admin.users.index', 'params' => [], 'title' => 'Utenti', 'permission' => 'users.view'],
    ]],
]
```

The layout receives `$admin_menu`, `$debug_menu` (one variable per config key), `$first_level_active_index`,
`$second_level_active_index` and `$page_name`.

## Permissions summary, settings and status pages

Flux pages served by `Ades4827\Sprintflow\Controllers\AdminPageController`, inside the admin auth group:

```php
use Ades4827\Sprintflow\Controllers\AdminPageController;

Route::get('/permission-list', [AdminPageController::class, 'permission_list'])->name('admin.permission_list');
Route::get('/settings', [AdminPageController::class, 'settings'])->name('admin.settings');
Route::get('/status', [AdminPageController::class, 'status'])->name('admin.status');
```

They need the permissions `settings.permission_list`, `settings.settings` and `settings.status` and use the
layout component in `sprintflow.admin_pages.layout` (default `layouts::admin`). The status page reads the
optional `version.json` in the project root (`version`, `commit`, `buildDate`).

## Edit in a modal

Requires `wire-elements/modal`. `sf.modal-edit` renders the form `{folder}.{model}-form` with `is_modal = true`:

```php
$this->dispatch('openModal', 'sf.modal-edit', [
    'modal_title' => 'Modifica amministratore',
    'model' => Admin::classSlug(),
    'component_folder' => 'admin.forms',
    'load_entity' => true,        // pass the model as $admin, otherwise model_id
    'model_class' => Admin::class,
    'model_id' => $id,
]);
```

The form ends with `feedbackAndClose($message, true)`: the modal closes and tables extending
`Livewire\Tables\Table` refresh on `modelSaved`.

## Notify the admins

```php
use Ades4827\Sprintflow\Notifications\AdminNotification;

AdminNotification::sendToAdmins(['Import fallito', 'File: clienti.csv']);          // error email
AdminNotification::sendToAdmins('Backup completato', 'info');                       // generic notice
AdminNotification::sendToAdmins('...', 'error', role: 'supervisor', guard: 'admin');
```

One email to the first user with the role, the others in cc. Rows are escaped and sent one per line;
pass an `HtmlString` to send trusted HTML.
