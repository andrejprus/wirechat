<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('statuses'), function (Blueprint $table): void {
            $table->id();
            $table->morphs('owner');
            // Encrypted, like other things a person writes about themselves.
            $table->text('text');
            $table->string('emoji', 40)->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id'], Wirechat::formatTableName('status_owner_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('statuses'));
    }
};
