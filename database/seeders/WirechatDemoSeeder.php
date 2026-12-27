<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Demo\DemoRunner;
use Illuminate\Database\Seeder;
use RuntimeException;
use Throwable;

final class WirechatDemoSeeder extends Seeder
{
    public function run(DemoRunner $runner): void
    {
        try {
            $runner->run('seed', [], $this->command);
        } catch (Throwable $e) {
            throw new RuntimeException(DemoRunner::error($e));
        }
    }
}
