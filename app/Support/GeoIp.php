<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Locale;
use PDO;

/**
 * The approximate place of an address, looked up in the application's own
 * database (see GeoIpImport). No address ever leaves the server.
 */
class GeoIp
{
    /** "City, Country", "Local network", or null when it cannot be told. */
    public static function describe(?string $address): ?string
    {
        $packed = $address === null ? false : @inet_pton($address);

        if ($packed === false) {
            return null;
        }

        // An IPv4 visitor as a dual stack socket reports it.
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            $packed = substr($packed, 12);
        }

        if (! filter_var(inet_ntop($packed), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return __('account::devices.local_network');
        }

        $found = self::find(self::key($packed));

        if ($found === null || $found->country === 'ZZ') {
            return null;
        }

        $country = class_exists(Locale::class)
            ? Locale::getDisplayRegion('-'.$found->country, app()->getLocale())
            : $found->country;

        return implode(', ', array_filter([$found->city, $country]));
    }

    /** The address family, then an IPv4 address or the network half of an IPv6 one. */
    public static function key(string $packed): string
    {
        return strlen($packed) === 4 ? "\x04".$packed : "\x06".substr($packed, 0, 8);
    }

    /** @return ?object{country: string, city: string} */
    public static function find(string $key, string $suffix = ''): ?object
    {
        if (! Schema::hasTable('geoip_ranges'.$suffix)) {
            return null;
        }

        // Bound as blobs: SQLite never finds text equal to or above one.
        $query = DB::connection()->getPdo()->prepare(
            "select r.end_key, p.country, p.city from geoip_ranges{$suffix} r join geoip_places{$suffix} p on p.id = r.place_id
             where r.start_key <= ? order by r.start_key desc limit 1"
        );
        $query->bindValue(1, $key, PDO::PARAM_LOB);
        $query->execute();
        $row = $query->fetch(PDO::FETCH_OBJ);

        return $row !== false && strcmp((string) $row->end_key, $key) >= 0 ? $row : null;
    }

    /** The two tables, or under a suffix the pair a new release is loaded into. */
    public static function createTables(string $suffix = ''): void
    {
        DB::statement("create table geoip_places{$suffix} (id integer primary key, country text not null, city text not null)");
        DB::statement("create table geoip_ranges{$suffix} (start_key blob primary key, end_key blob not null, place_id integer not null) without rowid");
    }
}
