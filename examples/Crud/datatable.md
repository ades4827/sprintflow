# Crud system

Make Crud faster

## Requirements

The datatable method needs Yajra datatables, which is not installed by the package:

```bash
composer require yajra/laravel-datatables-oracle
```

## Usage

Enable method in config

```
'crud' => [
    'method' => 'datatable'
],
```

Add Model in sprintflow config:
```
'crud_entity' => [
    \App\Models\Admin::class => \App\Http\Controllers\Admin\AdminController::class,
    \App\Models\User::class => \App\Http\Controllers\Admin\UserController::class,
    \App\Models\Model::class => \App\Http\Controllers\Admin\ModelController::class, <--
],
```

The package binds the route parameters `{model_slug}` and `{deleted_model_slug}` (also soft-deleted) for every model in `crud_entity`.
To bind them yourself, set `'crud' => ['bind_route_models' => false]`.

Register the routes like this:
```
foreach (config('sprintflow.crud_entity') as $model => $controller) {
    Route::crud($model, $controller, ['name_prefix' => 'admin.']);
}
```
NB: put this code under auth middleware

In crud system all controller are similar. For this you can implement the CrudController or CrudEntityController like this:
```
<?php

namespace App\Http\Controllers\Admin;

use Ades4827\Sprintflow\Controllers\CrudDatatableController;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class BaseModelController extends CrudDatatableController
{
    public function __construct()
    {
        $this->model = BaseModel::class;
        parent::__construct();
    }

    public static function collection(Request $request): Builder
    {
        $entities = BaseModel::query();
        if ($request->has('filter') && $request->get('filter') != '') {
            $keywords = implode('%', explode(' ', strtolower($request->get('filter'))));
            $entities->where(function ($query) use ($keywords) {
                $query->where('name', 'LIKE', "%{$keywords}%");
            });
        }

        if (auth('admin')->user() && auth('admin')->user()->can('model_permission.restore')) {
            $entities = $entities->withTrashed();
        }

        return $entities->select('model_table.*');
    }

    public function datatable(Request $request)
    {
        $entities = self::collection($request)->newQuery();

        return DataTables::make($entities)
            ->addColumn('action', function ($model) {
                return view('sprintflow::datatable.actions.simple-crud-modal-edit', ['model' => $model]);
            })
            ->make(true);
    }
}

```
Feel free to override any methods if necessary like in UserController.php


## Utility

The "Route::crud" (SprintflowServiceProvider.php:boot) is a route macro to summarize the following code:
```
Route::controller(UserController::class)->group(function () {
    Route::get('users', 'index')->name('admin.users.index');
    Route::get('users/create', 'create')->name('admin.users.create');
    Route::get('users/{user}/edit', 'edit')->withTrashed()->name('admin.users.edit');
    Route::get('users/{deleted_user}/restore', 'restore')->withTrashed()->name('admin.users.restore');
    Route::get('users/{user}/delete', 'destroy')->name('admin.users.delete');

    // only with 'crud.has_show' => true
    Route::get('users/{user}/view', 'show')->withTrashed()->name('admin.users.view');

    // only with 'crud.method' => 'datatable'
    Route::get('users/datatable', 'datatable')->name('admin.users.datatable');
    Route::post('users/{user}/status', 'changeStatus')->name('admin.users.changeStatus');
});
```

The URL uses the plural slug of the model with dashes (`BlogPost` → `blog-posts`), the route names use underscores (`admin.blog_posts.index`).

The controllers redirect to `admin.{section}.index` after delete/restore, so use `'name_prefix' => 'admin.'`.

