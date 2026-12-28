<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cases are history: they stay when the account or the group is gone.
        Schema::create('restrictions', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id');
            $table->string('type', 32);
            $table->string('reason_code', 64);
            $table->string('custom_reason', 500)->nullable();
            $table->text('comment')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->unsignedBigInteger('lifted_by')->nullable();
            $table->string('lift_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id', 'lifted_at', 'ends_at']);
        });

        // Accounts blocked with the earlier, plain block stay blocked.
        DB::table('users')->whereNotNull('blocked_at')->orderBy('id')->each(function (object $user): void {
            DB::table('restrictions')->insert([
                'subject_type' => 'user', 'subject_id' => $user->id, 'type' => 'permanent', 'reason_code' => 'other.other',
                'starts_at' => $user->blocked_at, 'created_at' => $user->blocked_at, 'updated_at' => $user->blocked_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restrictions');
    }
};
