<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    public function scopeFilterByDate(Builder $query, $from = null, $to = null)
    {
        if ($from) $query->whereDate('date', '>=', $from);
        if ($to) $query->whereDate('date', '<=', $to);
        return $query;
    }

    public function scopeSearchByTitle(Builder $query, $term = null)
    {
        if ($term) $query->where('title', 'like', "%{$term}%");
        return $query;
    }
}