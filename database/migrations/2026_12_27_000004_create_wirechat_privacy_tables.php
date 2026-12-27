<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('privacy_rules'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            $table->string('setting', 32);
            // everybody, contacts or nobody.
            $table->string('audience', 16);
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id', 'setting'], Wirechat::formatTableName('privacy_rule_unique'));
        });

        Schema::create(Wirechat::formatTableName('privacy_exceptions'), function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            // A setting, or "blocked": the list of blocked people.
            $table->string('setting', 32);
            $table->morphs('peer');
            $table->boolean('allowed');
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id', 'setting', 'peer_type', 'peer_id'], Wirechat::formatTableName('privacy_exception_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('privacy_exceptions'));
        Schema::dropIfExists(Wirechat::formatTableName('privacy_rules'));
    }
};
