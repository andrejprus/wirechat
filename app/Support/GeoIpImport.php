<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PDO;
use RuntimeException;

/**
 * Loads the monthly city database into geoip_ranges and geoip_places. It is
 * written beside the tables in use, in short transactions, and takes their
 * place in one step. The pages the old pair held are used by the next release.
 */
class GeoIpImport
{
    private const string SOURCE = 'https://download.db-ip.com/free/dbip-city-lite-%s.csv.gz';

    private const int BATCH = 5000;

    private const int LEAST_ROWS = 1_000_000;

    /** @return array{release: string, read: int, ranges: int, places: int} */
    public function run(): array
    {
        $directory = storage_path('app/geoip');
        File::deleteDirectory($directory);
        File::ensureDirectoryExists($directory);

        try {
            $file = $directory.'/city.csv.gz';
            $release = $this->download($file);
            $this->drop('_next');
            GeoIp::createTables('_next');
            $counts = $this->load($file);

            if ($counts['read'] < self::LEAST_ROWS || GeoIp::find(GeoIp::key((string) inet_pton('8.8.8.8')), '_next')?->country !== 'US') {
                throw new RuntimeException('The downloaded database did not pass its checks.');
            }

            $this->swap();

            return ['release' => $release] + $counts;
        } finally {
            $this->drop('_next');
            $this->drop('_old');
            File::deleteDirectory($directory);
        }
    }

    /** This month's release, or the last one while it is not out yet. */
    private function download(string $file): string
    {
        foreach ([now(), now()->subMonthNoOverflow()] as $month) {
            $release = $month->format('Y-m');

            if (Http::timeout(900)->sink($file)->get(sprintf(self::SOURCE, $release))->successful()) {
                return $release;
            }
        }

        throw new RuntimeException('The database could not be downloaded.');
    }

    /** @return array{read: int, ranges: int, places: int} */
    private function load(string $file): array
    {
        $stream = gzopen($file, 'rb') ?: throw new RuntimeException('The database could not be opened.');
        $places = [];
        $newPlaces = $rows = [];
        $read = $ranges = 0;
        /** @var ?array{0: string, 1: string, 2: int} $open */
        $open = null;

        while (($line = fgetcsv($stream, null, ',', '"', '')) !== false) {
            [$from, $to, , $country, , $city] = $line;
            $first = @inet_pton((string) $from);
            $last = @inet_pton((string) $to);

            if ($first === false || $last === false) {
                continue;
            }

            $read++;
            $first = GeoIp::key($first);
            $last = GeoIp::key($last);
            $name = $country."\0".$city;

            if (! isset($places[$name])) {
                $places[$name] = count($places) + 1;
                $newPlaces[] = [$places[$name], $country, (string) $city];
            }

            // Ranges finer than an IPv6 /64 fall onto one key: the first one keeps it.
            if ($open !== null && strcmp($first, $open[1]) <= 0) {
                if (strcmp($last, $open[1]) <= 0) {
                    continue;
                }

                $first = $this->after($open[1]);
            }

            if ($open !== null && $open[2] === $places[$name] && $first === $this->after($open[1])) {
                $open[1] = $last;

                continue;
            }

            if ($open !== null) {
                $rows[] = $open;
                $ranges++;
            }

            $open = [$first, $last, $places[$name]];

            if (count($rows) >= self::BATCH) {
                $this->write($newPlaces, $rows);
                $newPlaces = $rows = [];
            }
        }

        gzclose($stream);

        if ($open !== null) {
            $rows[] = $open;
            $ranges++;
        }

        $this->write($newPlaces, $rows);

        return ['read' => $read, 'ranges' => $ranges, 'places' => count($places)];
    }

    /** The key that follows this one. */
    private function after(string $key): string
    {
        for ($i = strlen($key) - 1; $i > 0; $i--) {
            if ($key[$i] !== "\xff") {
                $key[$i] = chr(ord($key[$i]) + 1);

                return $key;
            }

            $key[$i] = "\0";
        }

        return $key;
    }

    /**
     * @param  list<array{0: int, 1: string, 2: string}>  $places
     * @param  list<array{0: string, 1: string, 2: int}>  $ranges
     */
    private function write(array $places, array $ranges): void
    {
        DB::transaction(static function () use ($places, $ranges): void {
            $pdo = DB::connection()->getPdo();
            $place = $pdo->prepare('insert into geoip_places_next (id, country, city) values (?, ?, ?)');

            foreach ($places as $row) {
                $place->execute($row);
            }

            $range = $pdo->prepare('insert into geoip_ranges_next (start_key, end_key, place_id) values (?, ?, ?)');

            foreach ($ranges as [$first, $last, $id]) {
                $range->bindValue(1, $first, PDO::PARAM_LOB);
                $range->bindValue(2, $last, PDO::PARAM_LOB);
                $range->bindValue(3, $id, PDO::PARAM_INT);
                $range->execute();
            }
        });
    }

    private function swap(): void
    {
        DB::transaction(static function (): void {
            foreach (['geoip_places', 'geoip_ranges'] as $table) {
                if (Schema::hasTable($table)) {
                    Schema::rename($table, $table.'_old');
                }

                Schema::rename($table.'_next', $table);
            }
        });
    }

    /** Emptied a piece at a time, so that the site can still write meanwhile. */
    private function drop(string $suffix): void
    {
        foreach (['geoip_ranges' => 'start_key', 'geoip_places' => 'id'] as $table => $key) {
            $table .= $suffix;

            if (! Schema::hasTable($table)) {
                continue;
            }

            do {
                $deleted = DB::delete("delete from {$table} where {$key} in (select {$key} from {$table} limit 20000)");
            } while ($deleted > 0);

            Schema::drop($table);
        }
    }
}
