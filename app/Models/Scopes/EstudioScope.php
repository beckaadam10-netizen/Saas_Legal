<?php

namespace App\Models\Scopes;

use App\Support\EstudioActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class EstudioScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $estudioId = EstudioActual::id();

        if ($estudioId !== null) {
            $builder->where($model->qualifyColumn('estudio_id'), $estudioId);
        } elseif ($model->ocultarSinEstudio()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
