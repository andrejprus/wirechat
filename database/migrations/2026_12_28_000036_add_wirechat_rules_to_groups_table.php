<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::formatTableName('groups'), function (Blueprint $table): void {
            $table->text('rules')->nullable();
        });
    }

    public function down(): void
    {
        $groups = Wirechat::formatTableName('groups');

        if (Schema::hasColumn($groups, 'rules')) {
            Schema::table($groups, function (Blueprint $table) {
                $table->dropColumn('rules');
            });
        }
    }
};
