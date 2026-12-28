<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Each is one encrypted value: no query searches, sorts or compares them. */
    private const array COLUMNS = ['education', 'workplaces', 'social_links', 'marital_status'];

    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table): void {
            foreach (self::COLUMNS as $column) {
                $table->text($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
    }
};
