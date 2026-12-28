<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How an account may be found: its phone number, encrypted, with a keyed
     * hash for the exact lookup, and whether number and address find it. The
     * hash is not unique: a number two accounts claim finds neither.
     */
    public function up(): void
    {
        if (! Schema::hasTable('account_discovery')) {
            Schema::create('account_discovery', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->text('phone')->nullable();
                $table->string('phone_index', 64)->nullable()->index();
                // Numbers are not verified, so nobody is found by one until they allow it.
                $table->boolean('hide_phone')->default(true);
                $table->boolean('hide_email')->default(false);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_discovery');
    }
};
