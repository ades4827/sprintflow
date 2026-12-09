<?php

namespace Ades4827\Sprintflow\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Mattiverse\Userstamps\Userstamps;

/**
 * Same macros as Mattiverse\Userstamps\UserstampsScope, also writing the *_by_type column.
 */
class PolymorphicUserstampsScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        //
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('updateWithUserstamps', function (Builder $builder, $values) {
            $model = $builder->getModel();

            if ($model->isUserstamping() && ! is_null(Userstamps::getUserId())) {
                $values[$model->getUpdatedByColumn()] = Userstamps::getUserId();
                $values[$model->getUpdatedByColumn().'_type'] = $model::getUserstampType();
            }

            return $builder->update($values);
        });

        $builder->macro('deleteWithUserstamps', function (Builder $builder) {
            $model = $builder->getModel();

            if ($model->isUserstamping() && ! is_null(Userstamps::getUserId())) {
                $builder->update([
                    $model->getDeletedByColumn() => Userstamps::getUserId(),
                    $model->getDeletedByColumn().'_type' => $model::getUserstampType(),
                ]);
            }

            return $builder->delete();
        });
    }
}
