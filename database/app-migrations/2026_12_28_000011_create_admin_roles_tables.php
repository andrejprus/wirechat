<?php

declare(strict_types=1);

use App\Admin\Abilities;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->nullable()->unique();
            $table->string('name', 60);
            $table->string('description', 500)->nullable();
            $table->json('abilities');
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['role_id', 'user_id']);
        });

        if (! Schema::hasColumn('users', 'is_staff')) {
            // Accounts without a role are never looked up in the roles.
            Schema::table('users', fn (Blueprint $table) => $table->boolean('is_staff')->default(false));
        }

        foreach (Abilities::ROLES as $key => $abilities) {
            DB::table('admin_roles')->insert([
                'key' => $key, 'name' => ucfirst($key), 'abilities' => json_encode($abilities), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('admin_roles');

        if (Schema::hasColumn('users', 'is_staff')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_staff'));
        }
    }
};
