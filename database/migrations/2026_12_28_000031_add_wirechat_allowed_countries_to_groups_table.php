<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        // ISO 3166-1 codes of the countries that may join; empty means everyone.
        Schema::table(Wirechat::formatTableName('groups'), function (Blueprint $table) {
            $table->json('allowed_countries')->nullable();
        });
    }

    public function down(): void
    {
        $groups = Wirechat::formatTableName('groups');

        if (Schema::hasColumn($groups, 'allowed_countries')) {
            Schema::table($groups, function (Blueprint $table) {
                $table->dropColumn('allowed_countries');
            });
        }
    }
};
