<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        // A hash; empty means nobody is asked for a password.
        Schema::table(Wirechat::formatTableName('groups'), function (Blueprint $table) {
            $table->string('password')->nullable();
        });
    }

    public function down(): void
    {
        $groups = Wirechat::formatTableName('groups');

        if (Schema::hasColumn($groups, 'password')) {
            Schema::table($groups, function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }
    }
};
