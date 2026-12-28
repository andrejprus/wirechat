<?php

namespace App\Admin;

/** What a chart of the administration is given: totals by day or category, never who or what. */
class Chart
{
    /**
     * @param  array<array-key, int>  $values  label => total
     * @param  array<array-key, string>  $written  label => the total as written, where the number alone does not say it
     * @return array{title: string, type: string, rows: list<array{string, int, string}>}
     */
    public static function of(string $title, array $values, string $type = 'column', array $written = []): array
    {
        $rows = [];

        foreach ($values as $label => $value) {
            $rows[] = [(string) $label, $value, $written[$label] ?? (string) $value];
        }

        return ['title' => $title, 'type' => $type, 'rows' => $rows];
    }
}
