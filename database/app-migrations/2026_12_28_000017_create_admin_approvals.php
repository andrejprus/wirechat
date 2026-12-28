<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_approvals', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 30);
            $table->string('ability', 40);
            $table->string('label', 500);
            $table->json('payload');
            $table->unsignedBigInteger('requested_by');
            $table->timestamp('created_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable()->index();
            $table->boolean('approved')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_approvals');
    }
};
