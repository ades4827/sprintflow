# Livewire helpers

## `LivewireUtilsTrait`

Add it to every admin component (projects usually put it on a base class such as `App\Livewire\DefaultComponent`). It includes `AuthorizesRequests`.

### Permissions

```php
$this->checkPermission('posts.update');          // aborts 403 if the user lacks it
$this->checkPermission('pages.view', 'web');     // explicit guard
```

### Confirm dialog

```php
// from Blade: wire:click="confirm('removeItem')" or confirm('archive', {{ $row->id }})
$this->confirm('removeItem');
$this->confirm('archive', $id);

$this->confirmCallback('archive', [
    'title' => 'Archiviare?',
    'text' => 'Potrai ripristinarlo in seguito',
    'icon' => 'warning',
    'btnconfirm' => 'Archivia',
    'btncancel' => 'Annulla',
    // 'swal_params' => [...],
], $id);
```

Both dispatch a browser event `confirm` with `component_id`, `callback` and `argv`. The host app must listen to it (a confirm modal or SweetAlert) and, on confirmation, call `callback(...argv)` on the component. Check the project's layout for the existing listener before adding one.

### Feedback after an action (Flux)

```php
// redirect to a page with a session status (non-modal form)
return $this->feedbackAndClose('Post salvato', $this->is_modal, ['route_name' => 'admin.posts.index']);

// with route parameters / a different toast variant
return $this->feedbackAndClose($msg, false, ['route_name' => 'admin.posts.edit', 'route_parameters' => ['post' => $post->id]]);

// stay on the page and show a toast
$this->feedbackAndContinue('Salvato', false, ['type' => 'warning']);
```

- Modal (`$is_modal = true`): shows a `Flux::toast`, dispatches `closeModal` (only for `feedbackAndClose`) and `modelSaved`.
- Not modal: `feedbackAndClose` redirects to `route_name` (required, otherwise `RuntimeException`); `feedbackAndContinue` shows a toast.
- `type` option: `success` (default), `warning`, `danger`...
- `return()` is deprecated: do not use it in new code.

## Form component pattern

```php
class PostForm extends DefaultComponent
{
    public bool $is_modal = false;

    #[Locked]
    public ?Post $post = null;

    public array $state = [];

    protected function rules(): array
    {
        return [
            'state.title' => 'required|max:255',
            'state.content' => 'required',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['state.title' => __('fields.title')];
    }

    public function mount(): void
    {
        $this->checkPermission('posts.view');

        $this->state = [
            'title' => $this->post?->title,
            'content' => $this->post?->content,
        ];
    }

    public function submit()
    {
        $this->validate();

        if ($this->post === null) {
            $this->checkPermission('posts.create');
            $this->post = new Post;
        } else {
            $this->checkPermission('posts.update');
        }

        try {
            $this->post->fill($this->state)->save();

            $feedback = $this->post->wasRecentlyCreated ? 'Post creato correttamente' : 'Post aggiornato correttamente';

            return $this->feedbackAndClose($feedback, $this->is_modal, ['route_name' => 'admin.posts.index']);
        } catch (Exception $e) {
            report($e);
            $this->addError('exception', $e->getMessage());
        }
    }
}
```

Adapt to the project's existing forms (property names, how the model is passed, translations).

### Form footer

```blade
<form wire:submit.prevent="submit">
    {{-- fields --}}

    @include('sprintflow::livewire.form-footer', [
        'entity' => $post,                       // shows the delete button if the component has removeItem()
        'form_cancel_route' => 'admin.posts.index',
    ])
</form>
```

Parameters: `entity`, `form_cancel_route` or `form_cancel_url` (ignored when `$is_modal` is true: the cancel button dispatches `closeModal`), `save_and_edit` (adds a button calling `submit('edit')`), `hide_submit`, `submit_label`, `class` (wrapper class, default `mt-5`). It renders the Flux or WireUI version depending on the installed kit, plus validation errors.

## Paginated tables

`Ades4827\Sprintflow\Livewire\Tables\Table` is an abstract component with pagination, sorting and filters. Many projects have their own copy/extension (e.g. `App\Livewire\Table` with `HasSearchableOptions` and a `modelSaved` listener) and a custom Blade view per table: extend the project's base class and copy an existing table.

```php
class PostTable extends Table
{
    use LivewireUtilsTrait;

    public function mount(): void
    {
        $this->checkPermission('posts.view');
        $this->sortBy = 'publish_at';
        $this->filters = ['search' => null];
    }

    public function query(): Builder
    {
        return Post::query()
            ->when($this->filters['search'], fn ($query, $search) => $query->where('title', 'LIKE', "%{$search}%"))
            ->when(auth('admin')->user()->can('posts.restore'), fn ($query) => $query->withTrashed());
    }

    public function columns(): array
    {
        return [
            Column::make('title', 'Titolo')->orderable(),
            Column::make('publish_at', 'Pubblicazione')->orderable()->component('sprintflow::columns.date'),
            Column::make('status', 'Stato')
                ->formatter(fn (Post $post) => $post->status->label())
                ->skin('badge', fn (Post $post) => $post->is_published ? 'success' : 'warning'),
        ];
    }
}
```

Base class API:

- properties: `$perPage = 10`, `$sortBy`, `$sortDirection`, `$filters` (changing a filter resets the page), `$search` (texts of the searchable selects; `HasSearchableOptions` is included);
- `columns()` is optional: tables with their own `render()` view can skip it;
- re-renders on the `modelSaved` event (sent by `feedbackAndClose()`/`feedbackAndContinue()` in a modal);
- add `Livewire\WithoutUrlPagination` in the subclass to keep the page out of the URL;
- `data()` (computed): `query()` + sort + `paginate($perPage)`;
- `sort($key)`: toggles direction on the same key;
- default view `sprintflow::livewire.table.table` (generic markup, uses Font Awesome sort icons). With Flux, projects usually render their own view and use `<x-sprintflow::table.empty />` for the empty state.

`Column` (`Ades4827\Sprintflow\Livewire\Tables\Column`):

| Method | Purpose |
|:--|:--|
| `Column::make($key, $label)` | value from `data_get($model, $key)` (dot notation works) |
| `->orderable(?$sortBy)` | clickable header, optional different sort column |
| `->formatter(fn ($model) => ...)` | custom value |
| `->component('sprintflow::columns.date')` | Blade component receiving `value` and `class`; package ships `columns.column`, `columns.date`, `columns.excerpt`, `columns.human-diff` |
| `->skin('badge', fn ($model) => 'success'\|'info'\|'warning'\|'danger')` | coloured badge |
| `->class($class, $append = true)` | column class |
| `->set_component_classes($class)` | classes passed to the component |
| `Column::checkbox('id')` | selection column bound to `checkboxes.{id}` / `checkboxes.all` |
| `->livewireComponent($name)` | render a Livewire component in the cell |

## Searchable selects (`HasSearchableOptions`)

For selects on large tables: returns at most `$limit` rows matching the search, always including the selected one.

```php
use Ades4827\Sprintflow\Livewire\Concerns\HasSearchableOptions;

public array $search = ['city' => null];

#[Computed]
public function cities()
{
    return $this->searchableOptions(
        modelClass: City::class,
        searchFields: ['name'],
        idColumn: 'id',
        wireModel: 'state.city',      // property holding the selected id
        searchKey: 'search.city',     // property holding the search text
        orderBy: 'name',
        limit: 100,
        filters: fn (Builder $query) => $query->when($this->state['country'] ?? null, fn ($q, $country) => $q->where('country_iso2', $country)),
    );
}
```

```blade
<flux:select label="Città" wire:model.live="state.city" variant="combobox" :filter="false">
    <x-slot name="input">
        <flux:select.input wire:model.live="search.city" clearable placeholder="Cerca..." :invalid="$errors->has('state.city')" />
    </x-slot>
    @foreach ($this->cities() as $city)
        <flux:select.option value="{{ $city->id }}" wire:key="city_{{ $city->id }}">{{ $city->name }}</flux:select.option>
    @endforeach
</flux:select>
```

## Bundled Livewire components

```blade
<livewire:sf.settings />
<livewire:sf.admin-form :model_id="$admin->id" />
<livewire:sf.user-form :model_id="$user->id" />
<livewire:sf.user-edit-password />
```

Override one in a service provider: `Livewire::component('sf.admin-form', \App\Livewire\AdminForm::class);`.

## Edit in a modal (`sf.modal-edit`)

Requires `wire-elements/modal`. Renders the form `{component_folder}.{model}-form` with `is_modal = true`:

```php
$this->dispatch('openModal', 'sf.modal-edit', [
    'modal_title' => 'Modifica amministratore',
    'model' => Admin::classSlug(),
    'component_folder' => 'admin.forms',
    'load_entity' => true,        // pass the model as $admin, otherwise model_id
    'model_class' => Admin::class,
    'model_id' => $id,            // null to create
]);
```

The form ends with `feedbackAndClose($message, true)`; tables refresh on `modelSaved`.

## Settings page (`sf.settings`)

Builds an auto-saving form from the `spatie/laravel-settings` classes listed in `config('settings.settings')`. Requires the `settings.settings` permission. Each change is saved immediately with a toast.

Describe each field with docblock `@param` annotations:

```php
class GeneralSettings extends Settings
{
    /**
     * @param  string  $label  Nome del sito
     * @param  string  $description  Mostrato nel titolo delle pagine
     */
    public string $site_name;

    /**
     * @param  string  $label  Checkout attivo
     * @param  string  $formType  bool
     */
    public bool $checkout_enabled;

    /**
     * @param  string  $label  Privacy
     * @param  string  $formType  select
     * @param  string  $selectOptions  [{"id":"url", "name": "Url"}, {"id":"storage", "name": "File"}]
     */
    public string $privacy_method;

    /**
     * @param  string  $label  Url privacy
     * @param  string  $formType  url
     * @param  string  $visibility  [{"field": "privacy_method", "value": "url"}]
     */
    public string $privacy_url;

    public static function group(): string { return 'general'; }

    public static function title(): string { return 'Generale'; }   // section heading (default: ucfirst(group))

    public static function cols(): int { return 2; }                // columns of the section

    // public static function manual_edit(): bool { return true; }  // hide the group from the page
}
```

`formType` values: `string` (default from the PHP type), `textarea`, `float`, `bool`, `select` (+ `selectOptions` JSON), `url` (validated), and with WireUI `wireUiSelect` (+ `wireUiSelectRoute`) / `wireUiNativeSelect`. `visibility` shows the field only when other fields have the given values.

## Phone fields (`LivewirePhonesTrait`)

Requires `propaganistas/laravel-phone`. Provides `phone_prefixes()` (computed list of country prefixes), `explodePhoneNumber(?string $phone): array` and `implodePhoneNumber(...)` to split/join prefix and number in forms. Read the trait docblock for the validation rules example.
