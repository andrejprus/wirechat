<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('presences'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            // Who may see the exact last seen time and online state.
            $table->string('visibility', 16)->default('everybody');
            $table->timestamp('last_seen_at')->nullable();
            // Expiry time by browser tab, and the latest of them.
            $table->json('leases')->nullable();
            $table->timestamp('online_until')->nullable();
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id'], Wirechat::formatTableName('presence_owner_unique'));
        });

        Schema::create(Wirechat::formatTableName('presence_exceptions'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            $table->morphs('peer');
            // True: always share with the peer. False: never share.
            $table->boolean('allowed');
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id', 'peer_type', 'peer_id'], Wirechat::formatTableName('presence_exception_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('presence_exceptions'));
        Schema::dropIfExists(Wirechat::formatTableName('presences'));
    }
};
