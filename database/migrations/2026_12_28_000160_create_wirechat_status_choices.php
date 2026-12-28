<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('status_choices'), function (Blueprint $table): void {
            $table->id();
            $table->morphs('owner');
            // "own" and "recent" are statuses to use again, "hidden" a ready one taken off the list.
            $table->string('kind', 10);
            // Tells two alike apart, as encrypted texts cannot be compared.
            $table->string('fingerprint', 64);
            $table->text('text')->nullable();
            $table->string('emoji', 40)->nullable();
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id', 'kind', 'fingerprint'], Wirechat::formatTableName('status_choice_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('status_choices'));
    }
};
