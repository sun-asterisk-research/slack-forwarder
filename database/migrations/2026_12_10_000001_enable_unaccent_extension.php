<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class EnableUnaccentExtension extends Migration
{
    /**
     * PostgreSQL search folds accents with unaccent(), as utf8mb4_unicode_ci does on MySQL/MariaDB.
     * unaccent is a trusted extension, so the database owner can create it without superuser.
     * Nothing to do on other drivers.
     *
     * @return void
     */
    public function up()
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
        }
    }

    /**
     * The extension is left in place: dropping it could break other users of the database.
     *
     * @return void
     */
    public function down()
    {
    }
}
