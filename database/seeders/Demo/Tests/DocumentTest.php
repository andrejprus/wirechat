<?php

declare(strict_types=1);

use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\Documents;
use Database\Seeders\Demo\Tests\DemoTestCase;
use Illuminate\Support\Facades\Storage;

uses(DemoTestCase::class);

it('reconstructs existing sheets and rejects malformed document identifiers', function () {
    foreach (['pdf' => '87a711ee86af47b08cfaae055d70ea01d78c11b3a204857f185ce7dfbbb4f931',
        'txt' => '6615e6997cbe24238fd6398f645bb21e6c9c5b914bf04b4f7c3cfed6bc4ce2c3'] as $type => $hash) {
        expect(hash('sha256', Documents::fromSource("documents/2/2025-11-29/{$type}")[2]))->toBe($hash);
    }
    foreach (['documents/0/2025-11-29/txt', 'documents/1/2025-02-29/pdf', 'documents/1/2025-03-19/zip', 'documents/1/../txt', 'documents/4/2025-12-01/txt/ru/3/extra'] as $source) {
        expect(fn () => Documents::fromSource($source))->toThrow(InvalidArgumentException::class);
    }
});

it('prints ten distinct handouts with real cross-reference tables and localized useful notes', function () {
    $subjects = [];
    foreach (range(1, 10) as $topic) {
        $base = "documents/{$topic}/2026-05-04/";
        $variants = [];
        foreach ([0, 1, 2, 3, 5, 6, 12, 31] as $edition) {
            $source = "{$base}pdf/ru/{$edition}";
            [$name, $mime, $pdf] = Documents::fromSource($source);
            expect($pdf)->toBe(Documents::fromSource($source)[2])->toStartWith('%PDF-1.4')
                ->toContain('2026-05-04', '/Helvetica-Bold', '/Type /Page ')
                ->not->toContain('/JavaScript', '/OpenAction', '/URI', '/Launch')
                ->and($mime)->toBe('application/pdf')
                ->and($name)->toEndWith('.pdf');
            expect(preg_match('/startxref\n(\d+)\n%%EOF\n\z/', $pdf, $offset))->toBe(1);
            $trailer = substr($pdf, (int) $offset[1]);
            expect($trailer)->toStartWith("xref\n0 7\n");
            preg_match_all('/^(\d{10}) 00000 n $/m', $trailer, $positions);
            expect($positions[1])->toHaveCount(6);
            foreach ($positions[1] as $i => $position) {
                expect(substr($pdf, (int) $position, 7))->toBe(($i + 1).' 0 obj');
            }
            $variants[] = hash('sha256', $pdf);
        }
        expect(count(array_unique($variants)))->toBeGreaterThanOrEqual(4);
        $subjects[] = $variants[0];
        $languages = [];
        foreach (array_keys(Dataset::LANGUAGES) as $locale) {
            [$name, $mime, $text] = Documents::fromSource("{$base}txt/{$locale}/7");
            expect($name)->toEndWith('.txt')->and($mime)->toBe('text/plain')
                ->and(mb_check_encoding($text, 'UTF-8'))->toBeTrue()
                ->and($text)->toContain('2026-05-04')->not->toContain('|', '~', '<script')
                ->and(mb_strlen($text))->toBeGreaterThan(110);
            $languages[] = $text;
        }
        expect(array_unique($languages))->toHaveCount(5);
    }
    expect(array_unique($subjects))->toHaveCount(10);
});

it('uses the stored language and edition to repair a missing document byte for byte', function () {
    $runner = new DemoRunner;
    // This small allocation has both formats with seed 1, but only four text files with 2026.
    $runner->run('seed', $this->micro(['seed' => 1, 'without-media' => false, 'messages' => 1000, 'locales' => 'lt=100']));
    $m = $this->manifest();
    foreach (['pdf', 'txt'] as $type) {
        $row = $m->files()->where('source', 'like', "documents/%/{$type}/lt/%")->first();
        expect($row)->not->toBeNull();
        $disk = Storage::disk($row->disk);
        expect(hash('sha256', Documents::fromSource($row->source)[2]))->toBe($row->sha256);
        $disk->delete($row->path);
    }
    $runner->run('seed', ['resume' => true]);
    $runner->run('verify');
    foreach ($m->files()->where('source', 'like', 'documents/%')->get() as $row) {
        expect(hash('sha256', Storage::disk($row->disk)->get($row->path)))->toBe($row->sha256);
    }
});
