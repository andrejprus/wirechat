<?php

declare(strict_types=1);

use App\Auth\TrustedDevices;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sign-ins from a new device, until the owner of the account answers for them.
        Schema::create('sign_in_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('device_id');
            $table->text('agent')->nullable();
            $table->text('ip')->nullable();
            // Null while unanswered, then "mine" or "not_me".
            $table->string('answer', 10)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('closed_at')->nullable();
        });

        // The browsers an account had used before devices were noted: each is let in once without an alert.
        Schema::create('sign_in_baseline', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('label');
            $table->timestamp('created_at');
        });

        $this->baseline();
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_in_baseline');
        Schema::dropIfExists('sign_in_alerts');
    }

    private function baseline(): void
    {
        $known = [];

        foreach ([['sign_ins', 'succeeded'], ['user_sessions', null]] as [$table, $flag]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)->select(['id', 'user_id', 'device'])->whereNotNull('user_id')->whereNotNull('device')
                ->when($flag !== null, static fn ($query) => $query->where($flag, true))
                ->orderBy('id')->each(static function (object $row) use (&$known): void {
                    try {
                        $label = TrustedDevices::label(Crypt::decryptString($row->device));
                    } catch (DecryptException) {
                        return;
                    }

                    if ($label !== null) {
                        $known[$row->user_id][$label] = true;
                    }
                });
        }

        foreach ($known as $user => $labels) {
            foreach (array_keys($labels) as $label) {
                DB::table('sign_in_baseline')->insert(['user_id' => $user, 'label' => Crypt::encryptString($label), 'created_at' => now()]);
            }
        }
    }
};
