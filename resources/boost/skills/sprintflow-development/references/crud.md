# CRUD system

A CRUD section is made of five pieces. Add all of them.

1. A model using `BaseModelTrait` (usually through the project's `App\Models\BaseModel`).
2. An entry in `config/sprintflow.php` → `crud_entity`: `Model::class => Controller::class`.
3. A controller extending `Ades4827\Sprintflow\Controllers\CrudLivewireEntityController`.
4. Permissions for the section in `permissions_seeder`, then `php artisan permission:refresh` (see [permissions.md](permissions.md)).
5. Two views, `resources/views/admin/{section_slug}/index.blade.php` and `form.blade.php`, plus the Livewire table and form they render (see [livewire.md](livewire.md)).

## Naming

`BaseModelTrait` derives every name from the class basename:

| Method | `Post` | `BlogPost` |
|:--|:--|:--|
| `getClassSlug()` / `Model::classSlug()` | `post` | `blog_post` |
| `getClassSlug(true)` / `Model::classSlug(true)` | `posts` | `blog_posts` |
| URL segment | `posts` | `blog-posts` |

Override an irregular plural with `protected $class_plural = 'People';` on the model (used by `getClassSlug(true)`).

## Wiring (done once per project)

Route model binding is automatic: the package binds `{model_slug}` and `{deleted_model_slug}` (with trashed) for every model in `crud_entity` (`crud.bind_route_models`, default `true`). Remove old `Route::bind()` loops from the project's service providers.

Routes, inside the admin auth middleware group:

```php
foreach (config('sprintflow.crud_entity') as $model => $controller) {
    Route::crud($model, $controller, ['name_prefix' => 'admin.']);
}
```

Usually only the `crud_entity` entry is needed for a new section.

## Routes registered by `Route::crud()`

For `Post` with `name_prefix => 'admin.'`:

| Method | URL | Action | Name |
|:--|:--|:--|:--|
| GET | `posts` | `index` | `admin.posts.index` |
| GET | `posts/create` | `create` | `admin.posts.create` |
| GET | `posts/{post}/edit` | `edit` (with trashed) | `admin.posts.edit` |
| GET | `posts/{deleted_post}/restore` | `restore` | `admin.posts.restore` |
| GET | `posts/{post}/delete` | `destroy` | `admin.posts.delete` |
| GET | `posts/{post}/view` | `show` (only if `crud.has_show`) | `admin.posts.view` |
| GET | `posts/datatable` | `datatable` (only if `crud.method = datatable`) | `admin.posts.datatable` |
| POST | `posts/{post}/status` | `changeStatus` (only if `crud.method = datatable`) | `admin.posts.changeStatus` |

The controllers redirect to `admin.{section}.index` after restore/delete: always use the `admin.` prefix.

## Livewire controller (default, `crud.method = livewire`)

```php
namespace App\Http\Controllers\Admin;

use Ades4827\Sprintflow\Controllers\CrudLivewireEntityController;
use App\Models\Post;

class PostController extends CrudLivewireEntityController
{
    public function __construct()
    {
        $this->model = Post::class;
        parent::__construct();
    }
}
```

What the parent gives you:

- Middleware: `role_or_permission:{section}.view` on everything; `permission:{section}.create` on `create`; `.update` on `edit`/`changeStatus`; `.restore` on `restore`; `.delete` on `destroy`.
- With `crud.verify_gates = true` and a policy registered for the model, `authorizeResource()` is applied too, and `restore` calls `Gate::authorize('restore', $entity)`.
- `index` → view `admin.{section}.index` (no data: the Livewire table loads it).
- `create` / `edit` / `show` → view `admin.{section}.form` with `${model_slug}` (`null` on create, the model otherwise) and `$method` (`create`, `edit`, `show`).
- `destroy` / `restore` run in a DB transaction and redirect to the index with `status` or `error` in the session.

Override any method when a section needs something different (extra data for the views, a different redirect). `delete()` is deprecated: use `destroy()`.

## Views

`index.blade.php`: page heading, a create button guarded by `@can('{section}.create')`, and the Livewire table.

`form.blade.php`: heading that switches on `$post` (null = create), back button to `route('admin.posts.index')`, and the Livewire form receiving the model: `<livewire:admin.forms.post-form :post="$post" />`.

Follow the layout component and markup of the existing sections in the project.

## Datatable variant (legacy, `crud.method = datatable`)

Uses Yajra datatables with server-side JSON. Prefer the Livewire variant for new projects; use this one only if the project already does. It needs `yajra/laravel-datatables-oracle` (`^12.0|^13.0`), which is not installed by the package: `composer require yajra/laravel-datatables-oracle`.

- `CrudDatatableController`: the form view receives `{model_slug}_id` (null on create).
- `CrudDatatableEntityController`: the form view receives the model as `${model_slug}`.
- Both are abstract on `datatable(Request $request)` and expect a static `collection(Request $request): Builder` with filters; `changeStatus()` toggles `is_enabled`.

```php
class PostController extends CrudDatatableController
{
    public function __construct()
    {
        $this->model = Post::class;
        parent::__construct();
    }

    public static function collection(Request $request): Builder
    {
        return Post::query()
            ->when($request->filled('filter'), fn ($query) => $query->where('title', 'LIKE', '%'.$request->get('filter').'%'))
            ->select('posts.*');
    }

    public function datatable(Request $request)
    {
        return DataTables::make(self::collection($request))
            ->addCrud('action', true, 'fa-solid')
            ->make(true);
    }
}
```

### `EloquentDataTable` macros

Register the engine in `config/datatables.php`: `'engines' => ['eloquent' => Ades4827\Sprintflow\DataTables\EloquentDataTable::class]`.

| Method | Adds column | Notes |
|:--|:--|:--|
| `addCrud($name = 'action', $edit_in_modal = false, $fa_base = 'fa-light')` | `$name` | edit/delete/restore buttons by id |
| `addEntityCrud(...)` | `$name` | same, working on the entity |
| `addFormattedName(?$relation)` | `name_formatted` | relation in dot notation |
| `addFormattedField($field = 'name', ?$relation)` | `{relation_}{field}_formatted` | `-` when the relation is missing |
| `addDate($field, $format = 'Y-m-d')` | `{field}_date_formatted` | `-` when empty |
| `addPeriod($from, $to, $format, $separator, ?$col)` | `{from}_{to}_period_formatted` | |
| `addBoolean($field, ?$false_fallback)` | `{field}_formatted` | |
| `addMoney($field, $currency = 'EUR')` | `{field}_formatted` | `-` when zero |
