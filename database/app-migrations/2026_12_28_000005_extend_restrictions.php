<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restrictions', function (Blueprint $table): void {
            $table->json('actions')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->boolean('appealable')->default(true);
            $table->timestamp('appeal_until')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
        });

        Schema::create('appeals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('restriction_id')->index();
            $table->text('body');
            $table->string('status', 16)->default('new')->index();
            $table->text('answer')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // What may not register again while it lasts.
        Schema::create('registration_bans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('restriction_id')->index();
            $table->string('kind', 8);
            $table->string('value');
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['kind', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_bans');
        Schema::dropIfExists('appeals');
        Schema::table('restrictions', fn (Blueprint $table) => $table->dropColumn(['actions', 'acknowledged_at', 'appealable', 'appeal_until', 'evidence_path', 'evidence_name']));
    }
};
