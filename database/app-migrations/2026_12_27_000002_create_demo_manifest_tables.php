<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_datasets', function (Blueprint $table): void {
            $table->string('name', 32)->primary();
            $table->string('instance', 32)->unique();
            $table->json('spec');
            $table->string('state');
            $table->timestamp('created_at');
            $table->timestamp('completed_at')->nullable();
        });

        Schema::create('demo_records', function (Blueprint $table): void {
            $table->string('dataset', 32);
            $table->string('kind', 24);
            $table->string('fixture');
            $table->string('record_id');
            $table->string('digest', 64);
            $table->string('language', 8)->nullable();
            $table->primary(['dataset', 'kind', 'fixture']);
            $table->unique(['kind', 'record_id']);
            $table->foreign('dataset')->references('name')->on('demo_datasets')->cascadeOnDelete();
        });

        Schema::create('demo_files', function (Blueprint $table): void {
            $table->string('dataset', 32);
            $table->string('fixture');
            $table->string('disk');
            $table->string('path');
            $table->string('source');
            $table->string('sha256', 64);
            $table->unsignedBigInteger('bytes');
            $table->string('mime');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unique(['disk', 'path']);
            $table->primary(['dataset', 'fixture']);
            $table->foreign('dataset')->references('name')->on('demo_datasets')->cascadeOnDelete();
        });

        Schema::create('demo_checkpoints', function (Blueprint $table): void {
            $table->string('dataset', 32);
            $table->string('step');
            $table->json('result');
            $table->primary(['dataset', 'step']);
            $table->foreign('dataset')->references('name')->on('demo_datasets')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_checkpoints');
        Schema::dropIfExists('demo_files');
        Schema::dropIfExists('demo_records');
        Schema::dropIfExists('demo_datasets');
    }
};
