<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHistoryPruneIndexes extends Migration
{
    /**
     * Index the columns the prune command filters on, so each batch reads only its own rows
     * instead of scanning (and on MariaDB, locking) the whole table.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('message_histories', function (Blueprint $table) {
            $table->index('payload_history_id');
        });

        Schema::table('payload_histories', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payload_histories', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('message_histories', function (Blueprint $table) {
            $table->dropIndex(['payload_history_id']);
        });
    }
}
