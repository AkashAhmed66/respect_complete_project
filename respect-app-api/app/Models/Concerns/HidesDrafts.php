<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Quizzes and satisfaction surveys are saved as drafts in the dashboard while their questions are being
 * added; workers must never see (or answer) one. Every query on the model skips drafts, the mobile
 * API's and the legacy routes' alike. The `draft` column is added by the dashboard's migrations.
 */
trait HidesDrafts
{
    protected static function bootHidesDrafts(): void
    {
        static::addGlobalScope('live', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.draft', false);
        });
    }
}
