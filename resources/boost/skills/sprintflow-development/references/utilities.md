# Utilities

## Blade components (`x-sf::`)

### Money

Uses `brick/money`. Default currency `EUR`, locale from the app, automatic precision (`10,00` → `10`).

```blade
<x-sf::money number="120" />                          {{-- 120 € --}}
<x-sf::money :number="$order->total" in="USD" locale="en" />   {{-- $120 --}}
<x-sf::money number="20000.65254" :precision="3" :roundingMode="\Brick\Math\RoundingMode::Down" />
<x-sf::money number="0" replace-zero="-" />
<x-sf::money inline="true">{{ $subtotal + $shipping }}</x-sf::money>
```

Attributes: `in` (currency), `locale`, `precision` (fixed decimals instead of the automatic scale), `roundingMode` (default `HalfUp`), `replace-zero`, `inline` (span instead of div), extra HTML attributes.

### Number formatter

```blade
<x-sf::number-formatter number="20000" />                     {{-- 20.000,00 --}}
<x-sf::number-formatter number="20000.65254" precision="4" /> {{-- 20.000,6525 --}}
<x-sf::number-formatter number="20000.00" max-precision="4" />{{-- 20.000 --}}
<x-sf::number-formatter number="120" uom="LT" />              {{-- 120,00 LT --}}
```

Attributes: `locale`, `precision`, `max-precision`, `replace-zero`, `uom`, `uom-prefix`, `inline`.

### Tabs and accordion (Alpine)

```blade
<x-sf::tabs active="profile">
    <x-slot name="headers">
        <x-sf::tab-header index="profile">Profilo</x-sf::tab-header>
        <x-sf::tab-header index="settings">Impostazioni</x-sf::tab-header>
    </x-slot>
    <x-sf::tab index="profile">...</x-sf::tab>
    <x-sf::tab index="settings">...</x-sf::tab>
</x-sf::tabs>

<x-sf::accordion multi-open="true" opened-item-name="two">
    <x-sf::accordionItem name="one">
        <x-slot:title>Domanda</x-slot>
        Risposta
    </x-sf::accordionItem>
</x-sf::accordion>
```

Tabs are unstyled: the project imports `vendor/ades4827/sprintflow/resources/css/sf-tabs.css` or its own styles.

### Anonymous views

`<x-sprintflow::table.empty />` (empty state of a table), `<x-sprintflow::action-btn label="..." icon="..." />` (submit button for the installed UI kit).

## Model casts (`Ades4827\Sprintflow\Casts`)

| Cast | Behaviour |
|:--|:--|
| `DateCast::class` | DB `Y-m-d` ↔ attribute `d/m/Y` (accepts both formats when setting; empty → `''`) |
| `TrimCast::class` | trims strings, empty string → `null` |
| `TrimCast::class.':empty'` | trims strings, keeps empty string |
| `YesBooleanCast::class` | DB boolean ↔ `'yes'` / `''` (for checkbox values) |
| `DateAndTimeCast::class` | datetime ↔ `['carbon' => Carbon, 'date' => 'Y-m-d', 'time' => 'H:i:s']`; accepts that array (time `H:i` or `H:i:s`), Carbon or string. Bind `state.field.date` / `state.field.time` to a date and a time picker |

## Query scopes (`Ades4827\Sprintflow\Traits\Eloquent`)

| Trait | Scope |
|:--|:--|
| `HasAdditionalScopes` | `Model::enabled()` → `where('is_enabled', true)` |
| `HasAfterDateScope` | `Model::afterDate($date)` → created/updated (and deleted with SoftDeletes) on or after the date |
| `HasRangeScope` | `Model::whereRange(start: $s, end: $e, inclusive: true, start_field: 'from', end_field: 'to')` → periods overlapping the range |

## Helpers (`Ades4827\Sprintflow\Helpers`)

`NumberHelper`:

- `getPercentage(float $total, float $partial, bool $limit_100 = true): float`
- `applyVat(float $value, int $vat, bool $reverse = false, int $precision = 2): float` (`reverse` removes the VAT)
- `getDiscountOf(float $partial, float $discount): float`
- `applyDiscountPercentage(float $partial, float $discount): float`
- `isEffectivelyZero(mixed $value, float $epsilon = 1e-10): bool` (float-safe zero check)
- `isMultiple(...)`

`ColorHelper`: `generateShades(string $hex, int $baseShade = 500): array` (Tailwind-like 50–900 palette, values as "r g b"), `colorIsDarker(string $hex): bool`, `hexToRgb(string $hex): string`, `HTMLToRGB()`, `RGBToHSL()`, `percent2Color(int $value): string`.

`ExcelHelper::toDateTime($value)`: Excel serial date → Carbon (requires `maatwebsite/excel`).

## Validation rule

`new \Ades4827\Sprintflow\Rules\ValidFluxIcon` — checks that a Flux icon name exists (Flux's bundled Heroicons or `resources/views/flux/icon/*.blade.php`). Cached for an hour.

## PDF (`ToPdfTrait`)

Requires `carlos-meneses/laravel-mpdf`.

```php
use Ades4827\Sprintflow\Traits\ToPdfTrait;

class InvoiceController extends Controller
{
    use ToPdfTrait;

    public function pdf(Invoice $invoice)
    {
        return self::generate_pdf('pdf.invoice', ['invoice' => $invoice], self::PDF_BROWSER, ['filename' => 'fattura.pdf']);
    }
}
```

Modes: `PDF_BROWSER` (inline), `PDF_DOWNLOAD`, `PDF_STORE` (with `disk_name`, `directory`), `PDF_STRING`, `BLADE_VIEW` (returns the Blade view, useful to debug the layout).

Configuration keys: `filename`, `directory`, `disk_name`, `format` (`A4` or `[w, h]`), `orientation`, `margin_left|right|top|bottom|header|footer` (defaults from `config('pdf.*')`), `inject_css` + `css_path` (inline a Vite-built CSS, default `resources/css/pdf.css`).

To write on an existing PDF template: `makePdf()`, `$pdf->SetSourceFile($path)`, `set_default_style($pdf)`, `import_page($pdf, $n)`, `add_string($pdf, 'text', [$x, $y], $options)`, `base64ToImage($base64)` (for signatures), `debug_grid($pdf, $size)` to find coordinates.

## Userstamps for several guards

Requires `mattiverse/laravel-userstamps`. Use `PolymorphicUserstamps` (stores the user id **and** type, so `creator`/`editor`/`destroyer` work with users from different guards, also in console). `MultiguardUserstamps` is deprecated.

```php
use Ades4827\Sprintflow\Traits\PolymorphicUserstamps;

class Packing extends Model
{
    use PolymorphicUserstamps, SoftDeletes;
}
```

Migration columns:

```php
$table->userstamps();
$table->string('created_by_type')->nullable();
$table->string('updated_by_type')->nullable();
$table->userstampSoftDeletes();
$table->string('deleted_by_type')->nullable();
```

- Query the relation with `whereHasMorph('creator', [Admin::class, User::class], ...)`, not `whereHas`.
- If you set `created_by` manually, set `created_by_type` too.
- The type column stores `getMorphClass()`: adding a morph map later changes the stored values.

## API for WireUI async selects

Extend `Ades4827\Sprintflow\Controllers\ApiController` in the project and expose one method per select:

```php
class ApiController extends \Ades4827\Sprintflow\Controllers\ApiController
{
    public function roles(Request $request)
    {
        $this->checkPermissions(['users.view'], 'admin');

        return $this->simple($request, Role::class, 'readable_name', [
            'order_by' => 'readable_name',
            'max_result_limit' => 50,
        ]);
    }
}
```

- `simple($request, $model, $name_field = 'name', $options)`: options `max_result_limit` (100), `field_id_name` (`id`), `select`, `order_by` / `order_by_desc` / `disable_order_by`, `case_sensitive`, `search_method` (`slow`), `additional_search_fields`, `additional_search_method` (`like`). Handles the `search`, `selected` (ids to return, used by WireUI to show the current value) and `exclude` request parameters.
- `translated(...)`: same for `spatie/laravel-translatable` fields; the label is returned with the `_translated` suffix.
- `getFromArray($request, array $entries)`, `getFromCollection($request, $entries)`, `getFromEnums($request, Enum::class, ?$metadata_label)`.
- `checkPermissions($permissions, $guard)`: 401 if not logged in, 403 without any of the permissions.

Blade side: `<x-select :async-data="route('api.roles.index')" option-label="readable_name" option-value="id" />`.

## Monthly log rotation

```php
// config/logging.php
'channels' => [
    'payments' => [
        'driver' => 'custom',
        'via' => Ades4827\Sprintflow\Logging\MonthlyLoggerFactory::class,
        'days' => 12,  // files to keep (one per month)
        'path' => storage_path('logs/payments.log'),
        'level' => env('LOG_LEVEL', 'debug'),
    ],
],
```

## Admin layout

### Messages

`<x-sprintflow::messages />` once in the admin layout: validation errors plus session `status` / `error` (set by the CRUD controllers and `feedbackAndClose()`). `<x-sprintflow::validation-errors class="mb-5" />` for the errors only. Flux callouts, plain Tailwind without Flux.

### Theme colors

`<x-sf::theme-colors />` in the `<head>` prints `--color-{name}-50 … 900` for every color in `config('sprintflow.theme.colors')` (`['primary' => ['hex' => '#6b7280', 'base_shade' => 500], ...]`, hex from `THEME_PRIMARY_COLOR` / `THEME_SECONDARY_COLOR`).

### Menu

Entries live in the project (e.g. `App\Main\Menu::admin()`), listed in `config('sprintflow.menus')` as `'admin_menu' => [\App\Main\Menu::class, 'admin']`. Register `View::composer('*app.sidebar', \Ades4827\Sprintflow\Views\Composers\MenuComposer::class)`: the layout gets one variable per menu plus `$first_level_active_index`, `$second_level_active_index`, `$page_name`. Entry keys: `title`, `icon`, `route_name`, `params`, `permission`, `order`, `sub_menu`.

### Permissions summary, settings and status pages

```php
use Ades4827\Sprintflow\Controllers\AdminPageController;

Route::get('/permission-list', [AdminPageController::class, 'permission_list'])->name('admin.permission_list');
Route::get('/settings', [AdminPageController::class, 'settings'])->name('admin.settings');
Route::get('/status', [AdminPageController::class, 'status'])->name('admin.status');
```

Flux views, permissions `settings.permission_list|settings|status`, layout from `config('sprintflow.admin_pages.layout')` (default `layouts::admin`).

### Notify the admins

`AdminNotification::sendToAdmins(['Import fallito', 'File: clienti.csv'], 'error', role: 'admin', guard: 'admin')`: one email to the first user with the role, the others in cc. Rows are escaped, one per line; pass an `HtmlString` for trusted HTML.
