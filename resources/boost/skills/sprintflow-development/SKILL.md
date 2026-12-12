---
name: sprintflow-development
description: "Use this skill in Laravel projects that require ades4827/sprintflow, before writing admin/back-office code by hand. Trigger when creating or changing a CRUD section (controller, routes, index/form views, Livewire form or table), roles and permissions in config/sprintflow.php or the permission:refresh command, Livewire forms with confirm dialogs and toast feedback, paginated Livewire tables with filters and searchable selects, Spatie Medialibrary uploads and protected media download routes, spatie/laravel-settings pages, money/number formatting in Blade, PDF generation with mPDF, userstamps on multi-guard apps, WireUI async select APIs, or Yajra datatables. Also trigger when code references Ades4827\\Sprintflow, BaseModelTrait, CrudLivewireEntityController, LivewireUtilsTrait, Route::crud, <x-sf::...>, <livewire:sf.*>, or sprintflow:: views and translations. Do not use for projects that do not require the package."
license: MIT
metadata:
  author: ades4827
---

# Sprintflow development

Sprintflow is a toolkit for Laravel admin panels: config-driven roles and permissions, a CRUD system (route macro + abstract controllers), Livewire helpers (forms, tables, media, settings), Blade components and small utilities.

**Rule of thumb:** before writing a controller, a permission seeder, a table, a form footer, a media upload or a formatter by hand, check whether Sprintflow already provides it. Reuse it and follow how the project already uses it.

## Before you start

1. Read the project's `config/sprintflow.php`: `crud.method` (`livewire` or `datatable`), `crud.has_show`, `crud.verify_gates`, `crud_entity`, `permissions_seeder`.
2. Look at an existing CRUD section in the project (controller in `crud_entity`, its `resources/views/admin/{section}/` views, its Livewire form and table) and copy its structure. Projects often wrap package classes in their own base classes (e.g. `App\Models\BaseModel`, `App\Livewire\DefaultComponent`, `App\Livewire\Table`): extend those, not the package class directly.
3. Detect the UI kit: with `livewire/flux` installed the package uses Flux (`sprintflow_fluxui::` views, `Flux::toast`); with `wireui/wireui` it uses WireUI (`sprintflow_wireui::`).
4. Some features need optional packages (see table below). Do not use a feature whose package is not installed; ask before adding dependencies.

## What to use

| Need | Use | Reference |
|:--|:--|:--|
| New admin CRUD section | `Route::crud()` + controller extending `CrudLivewireEntityController` + entry in `crud_entity` | [crud.md](references/crud.md) |
| Slugs, route names, permission prefix of a model | `BaseModelTrait` (`getClassSlug()`, `classSlug()`, `$class_plural`) | [crud.md](references/crud.md) |
| Roles and permissions | `permissions_seeder` / `roles_seeder` in `config/sprintflow.php`, then `php artisan permission:refresh` | [permissions.md](references/permissions.md) |
| Permission check in Livewire | `$this->checkPermission('posts.update')` (`LivewireUtilsTrait`) | [livewire.md](references/livewire.md) |
| Confirm dialog before an action | `confirm('method', ...$args)` / `confirmCallback()` | [livewire.md](references/livewire.md) |
| Feedback after save | `feedbackAndClose()` / `feedbackAndContinue()` | [livewire.md](references/livewire.md) |
| Form buttons (cancel / save / delete) | `@include('sprintflow::livewire.form-footer', [...])` | [livewire.md](references/livewire.md) |
| Paginated, sortable, filterable list | extend `Livewire\Tables\Table` with `query()` + `columns()` (`Column::make()`) | [livewire.md](references/livewire.md) |
| Searchable select on large tables | `HasSearchableOptions::searchableOptions()` + Flux combobox | [livewire.md](references/livewire.md) |
| Settings page | `<livewire:sf.settings />` + docblock annotations on spatie settings classes | [livewire.md](references/livewire.md) |
| File upload with Medialibrary | `LivewireMediaTrait` + `LivewireFileValidationTrait` + `sprintflow::livewire.medias.media` | [media.md](references/media.md) |
| Protected media download/serve URLs | `medias.inject_route` + custom `FileAccessController::verifyPermission()` | [media.md](references/media.md) |
| Money / number formatting in Blade | `<x-sf::money>`, `<x-sf::number-formatter>` | [utilities.md](references/utilities.md) |
| Tabs / accordion (Alpine) | `<x-sf::tabs>`, `<x-sf::accordion>` | [utilities.md](references/utilities.md) |
| Casts, query scopes, math/color helpers | `DateCast`, `TrimCast`, `YesBooleanCast`, `HasRangeScope`, `NumberHelper`, `ColorHelper`... | [utilities.md](references/utilities.md) |
| PDF from Blade or from a PDF template | `ToPdfTrait` | [utilities.md](references/utilities.md) |
| created_by / updated_by with several guards | `PolymorphicUserstamps` (not the deprecated `MultiguardUserstamps`) | [utilities.md](references/utilities.md) |
| JSON for WireUI async selects | extend `Controllers\ApiController` (`simple()`, `translated()`, `getFromEnums()`...) | [utilities.md](references/utilities.md) |
| Yajra datatables (legacy `crud.method = datatable`) | `CrudDatatableController` + `DataTables\EloquentDataTable` macros | [crud.md](references/crud.md) |
| Monthly log files | `Logging\MonthlyLoggerFactory` channel | [utilities.md](references/utilities.md) |
| Flash messages / validation errors in the layout | `<x-sprintflow::messages />`, `<x-sprintflow::validation-errors />` | [utilities.md](references/utilities.md) |
| Primary/secondary palette from a hex color | `<x-sf::theme-colors />` + `theme` config | [utilities.md](references/utilities.md) |
| Sidebar menu with permissions and active entry | `Views\Composers\MenuComposer` + `menus` config | [utilities.md](references/utilities.md) |
| Permissions summary, settings, status pages | `Controllers\AdminPageController` | [utilities.md](references/utilities.md) |
| Edit form in a modal | `sf.modal-edit` (wire-elements/modal) | [livewire.md](references/livewire.md) |
| Email to all admins | `AdminNotification::sendToAdmins()` | [utilities.md](references/utilities.md) |
| Date + time pickers on one datetime column | `DateAndTimeCast` | [utilities.md](references/utilities.md) |

## Conventions the package relies on

- **Naming chain.** For model `BlogPost`: model slug `blog_post`, section slug `blog_posts`, URL `blog-posts`, route names `admin.blog_posts.index|create|edit|delete|restore`, permissions `blog_posts.view|create|update|delete|restore`, views `resources/views/admin/blog_posts/index.blade.php` and `form.blade.php`. Override the plural with `protected $class_plural = 'People';` on the model.
- **CRUD routes use the `admin.` prefix.** The CRUD controllers redirect to `admin.{section}.index`, so register `Route::crud()` with `['name_prefix' => 'admin.']`.
- **Route model binding is automatic** for the models in `crud_entity` (`{model_slug}` and `{deleted_model_slug}`); do not add `Route::bind()` loops in the app.
- **Permissions live in config.** Never create permissions/roles in migrations or ad-hoc seeders: add them to `permissions_seeder` and run `php artisan permission:refresh`.
- **Livewire forms keep their data in `public array $state`**, validate `state.*` keys, check permissions in `mount()` and again in `submit()` (create vs update), and end with `feedbackAndClose()`.
- **Translations** of package strings are under `sprintflow::view.*`, `sprintflow::crud.*`, `sprintflow::fields.*`.

## Optional dependencies

| Package | Needed for |
|:--|:--|
| `livewire/flux` | `sprintflow_fluxui::` views, `feedbackAndClose()`/`feedbackAndContinue()` toasts, `ValidFluxIcon` |
| `wireui/wireui` | `sprintflow_wireui::` views, WireUI selects fed by `ApiController` |
| `wire-elements/modal` | `sf.modal-edit` |
| `spatie/laravel-medialibrary` | media routes, `FileAccessController`, `LivewireMediaTrait`, `CustomUrlGenerator`, `Models\Media` |
| `carlos-meneses/laravel-mpdf` | `ToPdfTrait` |
| `maatwebsite/excel` | `ExcelHelper` |
| `propaganistas/laravel-phone` | `LivewirePhonesTrait` |
| `mattiverse/laravel-userstamps` | `PolymorphicUserstamps`, `MultiguardUserstamps` |
| `yajra/laravel-datatables-oracle` | datatable CRUD (`CrudDatatableController`, `CrudDatatableEntityController`) and `EloquentDataTable` |

## Artisan commands

| Command | Alias | Purpose |
|:--|:--|:--|
| `php artisan permission:refresh` | `pr` | Sync roles/permissions from `config/sprintflow.php` |
| `php artisan app:command-picker` | `cp` | List the project commands and run the selected one |
| `php artisan cache:test {driver}` | | Benchmark a cache driver |

## Common mistakes

- Writing a plain resource controller and routes instead of `Route::crud()` + `CrudLivewireEntityController`.
- Forgetting one of the three pieces of a new CRUD: `crud_entity` entry, permissions in `permissions_seeder` (+ `permission:refresh`), the two views `admin/{section}/index` and `admin/{section}/form`.
- Forgetting `BaseModelTrait` on the model (the CRUD code calls `getClassSlug()` and `classSlug()`).
- Leaving the default `FileAccessController`: any logged-in user can open any media. Define `verifyPermission()`.
- Calling `feedbackAndClose()` outside a modal without `['route_name' => ...]`: it throws a `RuntimeException`.
- Using the deprecated `return()` method of `LivewireUtilsTrait`, `delete()` on CRUD controllers (use `destroy()`), `getTableName()`, or `MultiguardUserstamps` in new code.
