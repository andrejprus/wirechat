<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ready answers and comments, with a text for each language that has one.
        Schema::create('admin_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20)->index();
            $table->string('title', 80);
            $table->json('texts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_templates');
    }
};
