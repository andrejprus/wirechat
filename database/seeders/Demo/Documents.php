<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** Short notes plus single-page, plain PDF 1.4 handouts. No remote fonts, scripts or links. */
final class Documents
{
    private const array NOTES = [
        1 => ['vilnius-walk', 'Vilnius on foot', 'Old Town courtyards / walk to the Neris / allow time for coffee', 'Берём термос, заходим во дворы, вдоль реки возвращаемся в центр. На случай дождя рядом галерея.'],
        2 => ['laravel-performance-report', 'Livewire component review', 'Fix the filter / separate cold and warm runs / compare rows and payload', 'Сравнить одинаковые фильтры в Livewire. Записать число запросов, размер ответа, время первой отрисовки. Убрать повторную загрузку связей.'],
        3 => ['road-trip-list', 'Before the drive', 'Map and documents / charging cable and adaptor / glasses, water, snack', 'Документы положить отдельно. Скачать карту заранее, взять воду и очки. Переходник и запасной кабель в бардачке.'],
        4 => ['travel-plan', 'A day in the old town', 'Morning walk / market and lunch / optional gallery / waterfront at dusk', 'Начинаем с площади. Выбираем два обязательных места, оставляем время на обед. Музей по желанию, вечером прогулка у воды.'],
        5 => ['renovation-estimate', 'Kitchen materials estimate', 'Sample boards 18 EUR / paint 52 EUR / light fittings 85 EUR / total 155 EUR', 'Образцы 18 €, краска 52 €, светильники 85 €. Всего 155 € без монтажа. Проверить оттенки утром и при вечернем освещении.'],
        6 => ['park-notes', 'Walk with the dogs', 'Quiet entrance / short loop on grass / water break / meet back at the gate', 'Начинаем у бокового входа. На поляне играем с мячом. Взять воду, полотенце и запасные пакеты.'],
        7 => ['photo-walk', 'Photo walk contact sheet', 'Wide view / reflections / architectural detail / compare two print sizes', 'Снять общий план и пару деталей. На разбор принести исходник и обработанную версию, записать фокусное расстояние.'],
        8 => ['shopping-list', 'Weekend brunch', 'Curd cheese, flour and eggs / seasonal berries / bread / coffee for the table', 'Заехать на рынок за творогом, яйцами и ягодами. Дома проверить муку, кофе и ваниль. Соус подать отдельно.'],
        9 => ['local-model-review', 'Offline evaluation worksheet', 'Same prompts / fixed context / log memory and latency / review errors by hand', 'Одинаковые вопросы и длина контекста. Замерить память до и после запуска. Для проверки взять вымышленные документы.'],
        10 => ['comparison', 'Second-hand checklist', 'Dimensions and condition / missing parts / compare notes / agree on pickup', 'Сравнить размеры, следы использования и комплектацию. Сфотографировать дефекты при дневном свете. Уточнить самовывоз.'],
    ];

    /** A recorded source includes every input needed to reproduce the exact bytes. */
    public static function fromSource(string $source): array
    {
        Dataset::ensure((bool) preg_match('~\Adocuments/(10|[1-9])/(\d{4}-(\d{2})-(\d{2}))/(pdf|txt)(?:/(ru|lt|en|pl|uk)/([0-9]{1,6}))?\z~', $source, $match)
            && checkdate((int) $match[3], (int) $match[4], (int) substr($match[2], 0, 4)), 'Invalid demo document source.');
        $topic = (int) $match[1];
        $date = $match[2];
        $pdf = $match[5] === 'pdf';
        if (! isset($match[6])) {
            return self::make($topic, $date, $pdf);
        }
        $edition = (int) $match[7];
        $name = self::NOTES[$topic][0].'-'.$date;
        if (! $pdf) {
            return [$name.'.txt', 'text/plain', Handouts::checklist($topic, $match[6], $edition, $date)];
        }

        return [$name.'.pdf', 'application/pdf', self::pdf(Handouts::page($topic, $edition, $date), true)];
    }

    /** Original format for earlier manifests without an edition and language. */
    public static function make(int $topic, string $date, bool $pdf): array
    {
        [$name, $title, $points, $notes] = self::NOTES[$topic];
        if (! $pdf) {
            return ["{$name}-{$date}.txt", 'text/plain', $date."\n\n".str_replace('. ', ".\n", $notes)."\n"];
        }

        $text = "0.09 0.22 0.31 rg 0 684 595 158 re f\n0.14 0.66 0.62 rg 0 675 595 9 re f\n";
        $text .= "BT 1 1 1 rg /F1 11 Tf 52 788 Td (FIELD NOTES    /    {$date}) Tj 0 -63 Td /F1 25 Tf ({$title}) Tj ET\n";
        foreach (explode(' / ', $points) as $i => $item) {
            $y = 590 - 62 * $i;
            $num = '0'.($i + 1);
            $text .= "BT /F1 14 Tf 0.08 0.48 0.49 rg 52 {$y} Td ({$num}) Tj 0.1 0.2 0.28 rg 45 0 Td ({$item}) Tj ET\n";
        }
        $text .= "0.85 0.88 0.91 RG 52 135 m 543 135 l S\nBT /F1 11 Tf 0.28 0.36 0.44 rg 52 105 Td (Working draft    /    Vilnius    /    {$date}) Tj ET\n";

        return ["{$name}-{$date}.pdf", 'application/pdf', self::pdf($text, false)];
    }

    private static function pdf(string $text, bool $bold): string
    {
        $fonts = '/F1 4 0 R'.($bold ? ' /F2 6 0 R' : '');
        $blocks = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << {$fonts} >> >> /Contents 5 0 R >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n".$text.'endstream',
        ];
        if ($bold) {
            $blocks[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        }
        $size = count($blocks) + 1;
        $bytes = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $table = "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($blocks as $index => $block) {
            $table .= sprintf("%010d 00000 n \n", strlen($bytes));
            $bytes .= ($index + 1)." 0 obj\n".$block."\nendobj\n";
        }

        return $bytes.$table."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n".strlen($bytes)."\n%%EOF\n";
    }
}
