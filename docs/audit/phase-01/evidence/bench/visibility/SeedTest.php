<?php

require_once __DIR__.'/Support.php';

uses(BenchCase::class);

it('seeds', function () {
    benchSeed((int) (getenv('BENCH_MESSAGES') ?: 200000));
    expect(true)->toBeTrue();
});
