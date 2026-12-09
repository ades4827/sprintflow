<?php

namespace Ades4827\Sprintflow\Traits;

use Ades4827\Sprintflow\Support\PolymorphicUserstampsScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Mattiverse\Userstamps\Traits\Userstamps;
use Mattiverse\Userstamps\Userstamps as UserstampsResolver;

/**
 * Userstamps with polymorphic creator/editor/destroyer: each stamp stores the
 * user id and its morph class (`created_by_type`, `updated_by_type`, `deleted_by_type`),
 * so records stamped by users of different guards can be eager loaded together.
 *
 * Requires nullable string columns `created_by_type`, `updated_by_type` and `deleted_by_type`:
 * see examples/Userstamps/README.md.
 */
trait PolymorphicUserstamps
{
    use Userstamps {
        registerListeners as registerBaseUserstampsListeners;
    }

    public static function bootUserstamps(): void
    {
        static::addGlobalScope(new PolymorphicUserstampsScope);

        static::registerListeners();
    }

    public static function registerListeners(): void
    {
        // Registered before the base listeners: they read the same "is null" state the base listeners
        // check, and the base Deleting listener saves the model itself.
        static::creating(function (Model $model): void {
            if (! $model->isUserstamping() || is_null($type = static::getUserstampType())) {
                return;
            }

            foreach ([$model->getCreatedByColumn(), $model->getUpdatedByColumn()] as $column) {
                if (! is_null($column) && is_null($model->{$column})) {
                    $model->{$column.'_type'} = $type;
                }
            }
        });

        static::updating(function (Model $model): void {
            if (! $model->isUserstamping() || is_null($model->getUpdatedByColumn()) || is_null(UserstampsResolver::getUserId())) {
                return;
            }

            $model->{$model->getUpdatedByColumn().'_type'} = static::getUserstampType();
        });

        if (static::usingSoftDeletes()) {
            static::deleting(function (Model $model): void {
                if (! $model->isUserstamping() || is_null($column = $model->getDeletedByColumn()) || ! is_null($model->{$column})) {
                    return;
                }

                if (! is_null($type = static::getUserstampType())) {
                    $model->{$column.'_type'} = $type;
                }
            });

            static::restoring(function (Model $model): void {
                if (! $model->isUserstamping() || is_null($column = $model->getDeletedByColumn()) || is_null($model->{$column.'_type'})) {
                    return;
                }

                $model->{$column.'_type'} = null;
            });
        }

        static::registerBaseUserstampsListeners();
    }

    /**
     * Morph class of the user whose id Userstamps writes (the guard in use for the request).
     */
    public static function getUserstampType(): ?string
    {
        return is_null(UserstampsResolver::getUserId()) ? null : Auth::user()?->getMorphClass();
    }

    public function creator(): MorphTo
    {
        return $this->morphTo('creator', $this->getCreatedByColumn().'_type', $this->getCreatedByColumn());
    }

    public function editor(): MorphTo
    {
        return $this->morphTo('editor', $this->getUpdatedByColumn().'_type', $this->getUpdatedByColumn());
    }

    public function destroyer(): MorphTo
    {
        return $this->morphTo('destroyer', $this->getDeletedByColumn().'_type', $this->getDeletedByColumn());
    }
}
