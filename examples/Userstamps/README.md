# Userstamps

Traits that fill `created_by`, `updated_by` and `deleted_by` (via `mattiverse/laravel-userstamps`) and expose the
`creator`, `editor` and `destroyer` relations, for applications with more than one auth guard (e.g. `admin` and `web`).

| Trait                   | Status         | Relations   | Extra columns                                       |
|:------------------------|:---------------|:------------|:----------------------------------------------------|
| `PolymorphicUserstamps` | **use this**   | `MorphTo`   | `created_by_type`, `updated_by_type`, `deleted_by_type` |
| `MultiguardUserstamps`  | ⚠️ deprecated  | `BelongsTo` | none (`userstamp_guard` attribute in console)       |

## PolymorphicUserstamps

Each stamp stores the user id **and** the user's morph class, so every record knows which model (guard) stamped it.

- `with('creator')` works on records stamped by users of different guards (one query per user model).
- Works the same in HTTP requests and in console (cron, queue, tests): no `userstamp_guard`, no exceptions.
- The type is taken from `Auth::user()`, the user whose id Userstamps writes. With no authenticated user nothing is written.

### Model

```php
use Ades4827\Sprintflow\Traits\PolymorphicUserstamps;
use Illuminate\Database\Eloquent\SoftDeletes;

class Packing extends Model
{
    use PolymorphicUserstamps, SoftDeletes;
}
```

```php
Packing::with(['creator', 'editor'])->get();

$packing->creator; // App\Models\Admin or App\Models\User
```

### New table

```php
Schema::create('packings', function (Blueprint $table) {
    $table->id();
    // ...
    $table->userstamps();
    $table->string('created_by_type')->nullable();
    $table->string('updated_by_type')->nullable();
    $table->userstampSoftDeletes();
    $table->string('deleted_by_type')->nullable();
    $table->timestamps();
    $table->softDeletes();
});
```

### Migrating from MultiguardUserstamps

1. Add the type columns and fill them for the existing stamps with the model of the guard that wrote them
   (the old `userstamp_guard`):

    ```php
    use App\Models\Admin;

    return new class extends Migration
    {
        private array $tables = ['packings', 'movements'];

        private array $columns = ['created_by', 'updated_by', 'deleted_by'];

        public function up(): void
        {
            foreach ($this->tables as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    foreach ($this->columns as $column) {
                        $table->string($column.'_type')->nullable()->after($column);
                    }
                });

                foreach ($this->columns as $column) {
                    DB::table($tableName)
                        ->whereNotNull($column)
                        ->whereNull($column.'_type')
                        ->update([$column.'_type' => Admin::class]);
                }
            }
        }

        public function down(): void
        {
            foreach ($this->tables as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(array_map(fn (string $column) => $column.'_type', $this->columns));
                });
            }
        }
    };
    ```

    Skip `deleted_by` for tables without `userstampSoftDeletes()`.

2. Replace `MultiguardUserstamps` with `PolymorphicUserstamps` in the models.
3. Remove the `userstamp_guard` attribute/column from the models, if any.
4. Replace `whereHas('creator', ...)` with `whereHasMorph('creator', [Admin::class, User::class], ...)`.
   Joins or ordering on the creator's columns need an explicit join on the type column.

### Notes

- The type column stores `getMorphClass()`: the class name, or the alias if the model is in `Relation::morphMap()`.
  Adding a morph map later changes the stored value, so keep it in sync with the existing rows.
- If you set `created_by` manually, also set `created_by_type`, otherwise `creator` is `null`.
- `updateWithUserstamps()` and `deleteWithUserstamps()` also write the type column.

## MultiguardUserstamps (deprecated)

Resolves the user model from the guard authenticated in the request; in console it needs a `userstamp_guard`
attribute on the model and throws otherwise. `with('creator')` can only load users of one guard per query.
It keeps working unchanged: migrate to `PolymorphicUserstamps` when you can add the type columns.
