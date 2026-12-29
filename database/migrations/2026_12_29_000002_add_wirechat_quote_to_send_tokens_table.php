<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::formatTableName('send_tokens'), function (Blueprint $table) {
            // The quoted part of the reply, as a keyed hash: another part is another send.
            $table->string('quote_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(Wirechat::formatTableName('send_tokens'), function (Blueprint $table) {
            $table->dropColumn('quote_hash');
        });
    }
};
