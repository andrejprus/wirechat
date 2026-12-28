<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Whose link a member came in through. Kept as it was, so it reads after the link is gone.
        Schema::create('group_member_invites', function (Blueprint $table): void {
            $table->unsignedBigInteger('participant_id')->primary();
            $table->unsignedBigInteger('invite_id')->nullable();
            $table->string('invited_by_type')->nullable();
            $table->unsignedBigInteger('invited_by_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_member_invites');
    }
};
