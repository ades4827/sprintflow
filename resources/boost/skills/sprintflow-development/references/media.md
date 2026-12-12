# Media (Spatie Medialibrary)

Requires `spatie/laravel-medialibrary`. Check it is installed before using anything here.

## Model

Register collections with the accepted mime types: the upload validation reads them.

```php
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Post extends BaseModel implements HasMedia
{
    use InteractsWithMedia;

    public const COLLECTION_ATTACHMENT = 'attachment';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_ATTACHMENT)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'application/pdf'])
            ->onlyKeepLatest(1);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::FillMax, 150, 150)->nonQueued();
    }
}
```

## Livewire upload

Use `LivewireMediaTrait` (includes `WithFileUploads`) together with `LivewireFileValidationTrait`.

State shape:

- `$this->medias['uploads'][$collection][...]` — temporary uploads, filled by the upload view;
- `$this->medias['collections'][$model_id][$collection][$media_id]` — media already stored, filled by `getMedia()` (`id`, `name`, `created_at`, `mime_type`, `is_image`, `original.url/path`, `conversions.{name}.url/path`).

```php
use Ades4827\Sprintflow\Traits\LivewireFileValidationTrait;
use Ades4827\Sprintflow\Traits\LivewireMediaTrait;

class PostForm extends DefaultComponent
{
    use LivewireFileValidationTrait, LivewireMediaTrait;

    public array $medias = [];

    protected function rules(): array
    {
        $rules = ['state.title' => 'required|max:100'];

        if (! $this->post) {
            $rules['medias.uploads.'.Post::COLLECTION_ATTACHMENT] = 'required|min:1';
        }

        return $rules;
    }

    public function mount(): void
    {
        $this->initMedia([Post::COLLECTION_ATTACHMENT]);

        if ($this->post) {
            $this->getMedia($this->post, ['collections' => [Post::COLLECTION_ATTACHMENT]]);
        }
    }

    public function updated($name, $value): void
    {
        if (str_starts_with($name, 'medias.uploads')) {
            $this->validateMediaCollections(new Post, Post::COLLECTION_ATTACHMENT);
        }
    }

    // called by the delete button of the media list view
    public function removeMedia($media_id, $collection_name): void
    {
        $this->checkPermission('posts.update');

        if ($id = $this->removeMediaItem($media_id, $this->post->id, $collection_name)) {
            unset($this->medias['collections'][$this->post->id][$collection_name][$id]);
        }
    }

    public function submit()
    {
        $this->validate();
        $this->validateMediaCollections(new Post, Post::COLLECTION_ATTACHMENT);

        // ... save $this->post ...

        foreach ($this->medias['uploads'] as $collection_name => $positions) {
            foreach ($positions as $uploads) {
                foreach ($uploads as $upload) {
                    $this->post->addMedia($upload->path())->toMediaCollection($collection_name);
                }
            }
        }
    }
}
```

Notes:

- `initMedia()` and `getMedia()` fall back to a `$media_collections` property when it is defined on the component.
- `getMedia()` options: `collections`, `conversion` (default `['thumb']`).
- `removeMedia()` is not in the trait: the component must define it (the list view calls `removeMedia(id, collection)`).
- `getFirstMediaOfCollection()` and `getAllMediaOfCollection()` are deprecated.

Template:

```blade
@include('sprintflow::livewire.medias.media', [
    'medias' => $this->medias,
    'collection' => \App\Models\Post::COLLECTION_ATTACHMENT,
    'key' => $post?->id,
    'multiple' => false,
    'can_delete_all' => true,
    'disabled' => false,
])
```

## File validation (`LivewireFileValidationTrait`)

Call right before `addMedia()`; throws a `ValidationException` on the upload.

- `validateMediaCollections(Model $model, string $collection)` — validates `medias.uploads.{collection}` against the collection's `acceptsMimeTypes`.
- `validateImage(TemporaryUploadedFile $upload)` — default image rules.
- `validateByMimeType(TemporaryUploadedFile $upload, array $options)`, options:
  - `mime_groups`: `image`, `image_extended`, `pdf`, `zip`, `xls`, `ppt`, `doc`
  - `mime_types`: explicit list, e.g. `['image/png', 'image/jpeg']`
  - `error_prefered`: `generic` | `extension` | `type`
  - `valid_extensions`, `valid_types`: lists shown in the error message
  - `error_message`: custom message

## Download / serve routes

Enable in `config/sprintflow.php`:

```php
'medias' => [
    'inject_route' => true,
    'file_access_controller' => \App\Http\Controllers\FileAccessController::class,
    'find_method' => 'uuid', // or 'id'
],
```

Routes (in the `web` group):

- `media.getter`: `media/{method}/{media}/{conversion?}` with `method` = `download` | `serve`
- `media.downloader`: `media/download/{media}/as/{filename}/{conversion?}`

**Security:** the default controller only checks that someone is logged in (`web` or `admin` guard), so every logged-in user can open every file. Unless files are really public to all users, always extend the controller and define `verifyPermission()`. It replaces the default check entirely, so include the login check yourself:

```php
namespace App\Http\Controllers;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

class FileAccessController extends \Ades4827\Sprintflow\Controllers\FileAccessController
{
    public function verifyPermission(string $method, Media $media): void
    {
        if (auth('admin')->user()) {
            return;
        }

        $user = auth()->user();
        if (! $user || $media->model?->user_id !== $user->id) {
            abort(403);
        }
    }
}
```

Keep `find_method` on `uuid`: sequential ids are easy to enumerate.

## URLs from the Media model

In `config/media-library.php`:

```php
'media_model' => \Ades4827\Sprintflow\Models\Media::class,
'url_generator' => \Ades4827\Sprintflow\Support\CustomUrlGenerator::class,
```

Then URLs go through the protected routes:

```php
$post->getFirstMedia()->getUrl();                    // serve inline
$post->getFirstMedia()->getDownloadUrl();            // download with the original name
$post->getFirstMedia()->getDownloadUrlAs('a.pdf');   // download with a custom name
```
