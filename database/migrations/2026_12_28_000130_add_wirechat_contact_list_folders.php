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

        Schema::table($lists, function (Blueprint $table) use ($lists): void {
            $table->foreignId('parent_id')->nullable()->constrained($lists)->nullOnDelete();
        });

        // Chats put into a list by themselves, such as groups; people are members.
        Schema::create(Wirechat::formatTableName('contact_list_chats'), function (Blueprint $table) use ($lists): void {
            $table->id();
            $table->foreignId('contact_list_id')->constrained($lists)->cascadeOnDelete();
            if (Wirechat::usesUuid()) {
                $table->uuid('conversation_id');
            } else {
                $table->unsignedBigInteger('conversation_id');
            }
            $table->foreign('conversation_id')->references('id')->on(Wirechat::conversationModelTable())->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['contact_list_id', 'conversation_id'], Wirechat::formatTableName('contact_list_chat_unique'));
            $table->index('conversation_id', Wirechat::formatTableName('contact_list_chat_conversation'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('contact_list_chats'));

        Schema::table(Wirechat::formatTableName('contact_lists'), function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
