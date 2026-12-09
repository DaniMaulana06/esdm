<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class KontrakFilter
{
    public function __construct(protected Request $request)
    {
    }

    public function apply(Builder $query): Builder
    {
        return $query
            ->when(
                $this->request->filled('search'),
                fn(Builder $q) => $q->where(
                    'nama',
                    'like',
                    '%' . $this->request->str('search')->trim()->value() . '%'
                )
            );
    }
}
