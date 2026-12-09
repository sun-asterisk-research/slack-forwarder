<?php

namespace App\Models\Concerns;

trait SearchesCaseInsensitively
{
    /**
     * Filter rows whose $column contains $value, ignoring case.
     *
     * PostgreSQL's LIKE is case-sensitive, unlike MySQL/MariaDB's default collations;
     * comparing LOWER() of both sides gives the same result on both.
     */
    public function scopeMatching($query, $column, $value)
    {
        return $query->whereRaw(
            'LOWER(' . $query->getQuery()->getGrammar()->wrap($column) . ') LIKE ?',
            ['%' . mb_strtolower((string) $value) . '%']
        );
    }

    /**
     * Filter on an exact integer status when one is given; an empty value matches all rows
     * and a non-numeric one matches none (PostgreSQL rejects comparing it to an integer).
     */
    public function scopeStatusIfGiven($query, $status, $column = 'status')
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return ctype_digit((string) $status)
            ? $query->where($column, (int) $status)
            : $query->whereRaw('1 = 0');
    }
}
