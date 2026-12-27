<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::formatTableName('presences'), function (Blueprint $table) {
            // The last time a client of this person confirmed receiving. Unlike
            // last_seen_at, a tab in the background moves it too.
            $table->timestamp('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        $presences = Wirechat::formatTableName('presences');

        if (Schema::hasColumn($presences, 'delivered_at')) {
            Schema::table($presences, function (Blueprint $table) {
                $table->dropColumn('delivered_at');
            });
        }
    }
};
