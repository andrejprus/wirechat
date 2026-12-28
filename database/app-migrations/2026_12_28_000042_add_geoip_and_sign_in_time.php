<?php

declare(strict_types=1);

use App\Support\GeoIp;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Filled and replaced by geoip:update.
        GeoIp::createTables();

        // When the password was last given on a device. Empty for those noted before: they count from their creation.
        Schema::table('trusted_devices', function (Blueprint $table): void {
            $table->timestamp('signed_in_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table): void {
            $table->dropColumn('signed_in_at');
        });
        Schema::dropIfExists('geoip_ranges');
        Schema::dropIfExists('geoip_places');
    }
};
