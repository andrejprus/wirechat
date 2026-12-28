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
            // When this member set the chat back to unread. Read markers stay as they are.
            $table->timestamp('marked_unread_at')->nullable();
        });
    }

    public function down(): void
    {
        $participants = Wirechat::formatTableName('participants');

        if (Schema::hasColumn($participants, 'marked_unread_at')) {
            Schema::table($participants, function (Blueprint $table) {
                $table->dropColumn('marked_unread_at');
            });
        }
    }
};
