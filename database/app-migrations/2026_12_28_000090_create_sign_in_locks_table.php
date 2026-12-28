<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Failed password attempts and the locks that follow (see SignInLocks).
        Schema::create('sign_in_locks', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('scope', 10);
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->text('email')->nullable();
            $table->text('ip')->nullable();
            $table->unsignedInteger('failures')->default(0);
            $table->timestamp('locked_until')->nullable()->index();
            $table->timestamp('last_failed_at');
            $table->timestamp('notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_in_locks');
    }
};
