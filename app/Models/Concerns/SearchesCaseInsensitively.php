<?php

namespace App\Models\Concerns;

trait SearchesCaseInsensitively
{
    /**
     * Filter rows whose $column contains $value, ignoring case and accents.
     *
     * MySQL/MariaDB's utf8mb4_unicode_ci collation already ignores accents ("nguyen" finds
     * "Nguyễn"), so LOWER() on both sides is enough there. PostgreSQL's LIKE compares exactly,
     * so both sides go through unaccent() (installed by a migration) and then lower(), which
     * also folds "Đ" to "d".
     */
    public function scopeMatching($query, $column, $value)
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($column);
        $pattern = '%' . mb_strtolower((string) $value) . '%';

        if ($query->getConnection()->getDriverName() === 'pgsql') {
            return $query->whereRaw("lower(unaccent($wrapped)) LIKE lower(unaccent(?))", [$pattern]);
        }

        return $query->whereRaw("LOWER($wrapped) LIKE ?", [$pattern]);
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
