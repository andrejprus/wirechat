<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        // The age an account must have to take part; empty means no limit.
        Schema::table(Wirechat::formatTableName('groups'), function (Blueprint $table) {
            $table->unsignedTinyInteger('minimum_age')->nullable();
        });
    }

    public function down(): void
    {
        $groups = Wirechat::formatTableName('groups');

        if (Schema::hasColumn($groups, 'minimum_age')) {
            Schema::table($groups, function (Blueprint $table) {
                $table->dropColumn('minimum_age');
            });
        }
    }
};
