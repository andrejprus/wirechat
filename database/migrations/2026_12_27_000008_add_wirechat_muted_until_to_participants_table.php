<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::formatTableName('participants'), function (Blueprint $table) {
            // Until when this member is not notified of the chat.
            $table->timestamp('muted_until')->nullable();
        });
    }

    public function down(): void
    {
        $participants = Wirechat::formatTableName('participants');

        if (Schema::hasColumn($participants, 'muted_until')) {
            Schema::table($participants, function (Blueprint $table) {
                $table->dropColumn('muted_until');
            });
        }
    }
};
