<?php

namespace App\Filament\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sorting for admin table columns that Filament cannot sort on its own.
 */
class Sorting
{
    /**
     * Sort a translatable (JSON) column by its Indonesian text. The query builder turns the arrow into
     * the JSON path syntax of whichever database is in use, so no raw SQL is involved.
     *
     * @return Closure(Builder<*>, string): Builder<*>
     */
    public static function translated(string $column): Closure
    {
        return fn (Builder $query, string $direction): Builder => $query->orderBy("{$column}->id", $direction === 'desc' ? 'desc' : 'asc');
    }
}
