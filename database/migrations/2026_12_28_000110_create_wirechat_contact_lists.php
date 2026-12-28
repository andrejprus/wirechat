<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        $lists = Wirechat::formatTableName('contact_lists');

        Schema::create($lists, function (Blueprint $table): void {
            $table->id();
            $table->morphs('owner');
            // Encrypted: a list's name is as private as a message.
            $table->text('name');
            $table->string('icon', 16);
            $table->string('colour', 16);
            $table->timestamps();
        });

        Schema::create(Wirechat::formatTableName('contact_list_members'), function (Blueprint $table) use ($lists): void {
            $table->id();
            $table->foreignId('contact_list_id')->constrained($lists)->cascadeOnDelete();
            $table->morphs('peer');
            $table->timestamps();

            $table->unique(['contact_list_id', 'peer_type', 'peer_id'], Wirechat::formatTableName('contact_list_member_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('contact_list_members'));
        Schema::dropIfExists(Wirechat::formatTableName('contact_lists'));
    }
};
