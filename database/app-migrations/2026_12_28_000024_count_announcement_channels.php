<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where "I have read it" was said: what exists was said on a banner.
        Schema::table('announcement_reads', function (Blueprint $table): void {
            $table->string('channel', 10)->default('banner');
        });

        // The message each account got, so that the chat channel can be counted.
        Schema::create('announcement_messages', function (Blueprint $table): void {
            $table->unsignedBigInteger('announcement_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('message_id');
            $table->primary(['announcement_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_messages');
        Schema::table('announcement_reads', function (Blueprint $table): void {
            $table->dropColumn('channel');
        });
    }
};
