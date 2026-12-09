<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

trait CountsByDay
{
    /**
     * Count rows per calendar day of $column, oldest day first.
     *
     * DATE() exists on both MySQL/MariaDB and PostgreSQL. Grouping and ordering by the
     * date itself (not by a formatted string) keeps days in order across months.
     *
     * @return \Illuminate\Support\Collection quantities keyed by 'd-m-Y'
     */
    public function scopeCountByDay($query, $column)
    {
        $day = DB::raw("DATE($column)");

        return $query
            ->select(DB::raw("DATE($column) as date"), DB::raw('count(*) as quantity'))
            ->groupBy($day)
            ->orderBy($day, 'ASC')
            ->pluck('quantity', 'date')
            ->mapWithKeys(function ($quantity, $date) {
                return [date('d-m-Y', strtotime($date)) => $quantity];
            });
    }
}
