<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The filters, sorting and columns an administrator keeps for one list.
        Schema::create('admin_saved_views', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('list', 30);
            $table->string('name', 60);
            $table->json('state');
            $table->timestamps();
            $table->unique(['user_id', 'list', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_saved_views');
    }
};
