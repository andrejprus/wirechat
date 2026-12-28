<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reminders of birthdays and anniversaries: the account's switches, and what
     * it has done with one occasion. No date is kept here.
     */
    public function up(): void
    {
        if (! Schema::hasTable('occasion_settings')) {
            Schema::create('occasion_settings', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->boolean('show_birthday')->default(true);
                $table->boolean('birthday_reminders')->default(true);
                $table->boolean('anniversary_reminders')->default(true);
            });
        }

        if (! Schema::hasTable('occasion_marks')) {
            Schema::create('occasion_marks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('peer_id')->constrained('users')->cascadeOnDelete();
                $table->string('kind', 20);
                $table->unsignedSmallInteger('year');
                $table->timestamp('dismissed_at')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->unique(['user_id', 'peer_id', 'kind', 'year']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('occasion_marks');
        Schema::dropIfExists('occasion_settings');
    }
};
