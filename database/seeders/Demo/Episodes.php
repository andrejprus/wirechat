<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Database\Seeders\Demo\Stories\Dialogue;
use Generator;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/** Select languages, scripts, recurring speakers and the media belonging to each scene. */
final class Episodes
{
    private readonly Timeline $timeline;

    private readonly Dataset $s;

    private readonly bool $albums;

    public function __construct(
        private readonly SocialGraph $graph,
        private readonly array $urls,
        private readonly bool $voiceMessages = false,
        private readonly bool $videoMessages = false,
    ) {
        $this->s = $graph->directory->spec;
        $this->albums = $this->s->usesBundledScenes();
        $this->timeline = new Timeline($this->s);
    }

    /** Sequential deck offsets are computed even when a checkpoint is skipped. */
    public function batches(array $chats, array $counts): Generator
    {
        $capacity = intdiv($this->s->batch, 8);
        $batch = [];
        $counters = [];
        $mediaOrder = [];
        $block = 0;
        foreach ($chats as $key => $chat) {
            [$kind] = explode('/', $key);
            $total = (int) ceil($counts[$key] / 8);
            $fixedLanguage = $kind === 'group' ? null : $this->graph->language($key, array_keys($chat['members']));
            // Start with the person's own interests, then rotate everyday
            // errands, walks, food and trips before revisiting a notebook.
            $subjects = $kind === 'self' ? array_values(array_unique([
                ...$this->graph->directory->topics(array_key_first($chat['members'])), 1, 8, 7, 4, 10, 5,
            ])) : [];
            $chapters = match (true) {
                $kind === 'group' => GroupProjects::schedule($this->s, $key, $total, array_keys($chat['members'])),
                $key === 'private/1' && ($this->s->locales['ru'] ?? 0) >= 50 => Correspondence::workshop($total),
                default => [],
            };
            if ($key === 'group/10') {
                $chapters += Marketplace::schedule($this->graph->directory, array_keys($chat['members']), $total, $chapters);
            }
            $exchanges = [];
            for ($n = 0; $n < $total; $n++) {
                $id = "{$key}/{$n}";
                $remaining = $total - 1 - $n;
                $topic = $subjects ? $subjects[$n % count($subjects)] : $chat['topic'];
                if ($kind === 'private' && $remaining > 2 && $total > 8 && $this->s->number("shared:{$id}", 3)) {
                    // Close friends have several common subjects.
                    $interests = [];
                    foreach (array_keys($chat['members']) as $friend) {
                        array_push($interests, ...$this->graph->directory->topics($friend));
                    }
                    $topic = $interests[$this->s->number("interest:{$id}", count($interests))];
                }
                // Elena's shared subjects with Andrey are the book, the city,
                // interiors, coffee, travel and photography.
                if ($key === 'private/1' && in_array($topic, [2, 9], true)) {
                    $topic = [1, 4, 7, 8][$this->s->number("shared-place:{$id}", 4)];
                }
                $language = $fixedLanguage ?? $this->s->locale($id);
                $chapter = $chapters[$n] ?? null;
                // A shuffled hundred gives a reproducible density even when
                // the chosen seed happens to produce very few video draws.
                $media = null;
                if ($this->s->media && ! $chapter) {
                    if ($mediaOrder === []) {
                        $seed = hash('sha256', "media/{$this->s->seed}/".$block++, true);
                        $mediaOrder = (new Randomizer(new Xoshiro256StarStar($seed)))->shuffleArray(range(1, 100));
                    }
                    $draw = array_pop($mediaOrder);
                    $media = match (true) {
                        $draw <= 2 => 'video',
                        $draw <= 6 => 'document',
                        $draw <= 25 => 'image',
                        default => null,
                    };
                }
                $deck = "{$topic}/{$language}/{$kind}/{$media}";
                $offset = $counters[$deck] ?? 0;
                $dialogue = $kind === 'private' && ! $chapter && ! $media && $this->s->number("pair/{$id}", 6)
                    ? PrivateDialogue::select($this->s, $language, $topic, $id, $counters) : null;
                // A favour or a shared errand happens once for this pair.
                // When a motif comes around again, pick up a topical thread.
                if ($dialogue) {
                    if (isset($exchanges[$dialogue['heading']])) {
                        $dialogue = null;
                    } else {
                        $exchanges[$dialogue['heading']] = true;
                    }
                }
                $counters[$deck] = $offset + (int) (! $chapter && ! $dialogue);
                if ($kind === 'private' && $language === 'ru' && $media === 'image') {
                    $dialogue = PrivateDialogue::photo($this->s, $topic, $offset);
                }
                $batch[] = compact('id', 'key', 'kind', 'n', 'total', 'remaining', 'topic', 'media', 'language', 'offset', 'chapter', 'dialogue')
                    + ['length' => min(8, $counts[$key] - $n * 8)];
                if (count($batch) === $capacity) {
                    yield $batch;
                    $batch = [];
                }
            }
        }
        if ($batch) {
            yield $batch;
        }
    }

    public function script(array $plan, array $chat): array
    {
        ['key' => $key, 'topic' => $topic, 'remaining' => $left, 'id' => $id, 'kind' => $kind, 'language' => $locale] = $plan;
        $members = array_keys($chat['members']);
        $lines = $plan['chapter'][1] ?? null;
        $scriptLanguage = $plan['chapter'][2] ?? 'ru';
        $first = $key === 'private/1' && $plan['n'] === 0 && $left > 2;
        if (($this->s->locales['ru'] ?? 0) > 0 && $plan['length'] === 8 && ($left <= 2 || $first)) {
            $lines = Highlights::lines($key, $first ? -1 : $left, $this->s->media, $this->urls, $this->s->reference);
        }
        if ($left === 5 && $kind === 'group' && $this->albums && ($this->s->locales['ru'] ?? 0) > 0) {
            $lines = PhotoStories::lines($key);
        }
        if (! $lines && $this->s->media && ($this->s->locales['en'] ?? 0) > 0
            && $kind === 'group' && $plan['length'] === 8 && ($left === 4 ? $this->videoMessages : $this->voiceMessages)) {
            $lines = RecordedNotes::lines($key, $left);
            $scriptLanguage = 'en';
        }
        if ($lines && ! array_diff(array_column($lines, 0), $members)
            && ($key !== 'group/10' || $left > 0 || ($this->graph->pairs[2]['b'] ?? null) === 16)) {
            $locale = $scriptLanguage;
            $rows = [];
            foreach ($lines as $line) {
                $rows[] = [
                    'person' => $line[0], 'body' => $line[1], 'reply' => $line[2] ?? null,
                    'media' => $line[3] ?? null, 'draft' => $line[4] ?? null, 'topic' => $line[5] ?? ($first ? 5 : $topic),
                    'emoji' => isset($line[3]) ? '❤️' : (preg_match('/😂|😅|😄/u', $line[1]) ? '😂' : '👍'),
                    'highlight' => true,
                ];
            }
            if ($this->s->replies > 0 && isset($plan['chapter'][3])) {
                $rows[0]['followup'] = $plan['chapter'][3];
            }
        } elseif ($plan['dialogue']) {
            $rows = PrivateDialogue::render($plan['dialogue'], $members, $this->graph->directory->people, $this->s, $locale, $id, $topic);
        } else {
            $rows = Dialogue::thread($topic, $plan['offset'], $locale, $kind, $this->s->seed, $plan['media']);
            $cast = $this->cast($members, $id, $kind, $locale, $topic, $rows[0]['media']);
            // Choose the matching alternate image after casting the pet's owner.
            if ($this->albums && $plan['media'] === 'image' && intdiv($plan['offset'], 8) % 2 === (int) ($kind === 'group')) {
                $rows[0]['media'] = 'album/'.$rows[0]['media'];
            }
            foreach ($rows as $j => $row) {
                $rows[$j] += ['person' => $cast[$row['speaker']], 'topic' => $topic];
            }
            if ($plan['media'] && $kind !== 'self') {
                $rows[2]['reply'] = 0;
            }
        }

        if ($kind === 'self' && $key === 'self/1') {
            if ($plan['n'] === 0 && ($this->s->locales['ru'] ?? 0) > 0) {
                $rows[0] = ['person' => 1, 'body' => self::brief(), 'reply' => null, 'topic' => 2, 'emoji' => '👍', 'media' => null];
            }
            if ($plan['n'] === 1 && $left > 0 && isset($this->urls['expired'])) {
                foreach (['expired', 'revoked'] as $i => $label) {
                    $rows[2 + $i] = ['person' => 1, 'body' => $this->urls[$label], 'reply' => null, 'topic' => 2, 'emoji' => '👍', 'media' => null];
                }
            }
        }

        $times = $this->timeline->burst($key, $plan['n'], $plan['total'], $topic);
        $candidates = count(array_filter($rows, fn ($row) => $row['reply'] !== null));
        foreach ($rows as $j => &$row) {
            $row['at'] = $times[$j];
            $row['language'] = $locale;
            $possible = $row['reply'] !== null;
            if ($possible && ($this->s->replies === 0 || (! isset($row['highlight'])
                && $this->s->number("reply:{$id}:{$j}", 100 * $candidates) >= $this->s->replies * 8))) {
                $row['reply'] = null;
            }
        }
        unset($row);

        return array_slice($rows, 0, $plan['length']);
    }

    /** Draw a handful of candidates per slot, favouring regulars and the thread's language. */
    private function cast(array $members, string $key, string $kind, string $locale, int $topic, ?string $file): array
    {
        if ($kind !== 'group') {
            return $this->s->number("speaker:{$key}", 2) ? array_reverse($members) : $members;
        }

        $owner = PhotoStories::owner($topic, $file);
        $cast = in_array($owner, $members, true) ? [$owner] : [];
        $count = count($members);
        for ($slot = count($cast); $slot < 4; $slot++) {
            $best = null;
            $score = -1;
            for ($j = 0; $j < 5; $j++) {
                $index = $this->s->number("voice:{$key}:{$slot}:{$j}", $count);
                $candidate = $members[$index];
                if (in_array($candidate, $cast, true)) {
                    continue;
                }
                $profile = $this->graph->directory->people[$candidate];
                $rank = $this->s->number("voice-rank:{$key}:{$candidate}", 100)
                    + ($profile['locale'] === $locale ? 45 : 0)
                    + ($index < 6 ? 14 : 0)
                    + (in_array($topic, $this->graph->directory->topics($candidate), true) ? 18 : 0);
                if ($rank > $score) {
                    $score = $rank;
                    $best = $candidate;
                }
            }
            $cast[] = $best ?? array_values(array_diff($members, $cast))[0];
        }

        return $cast;
    }

    /** A realistic long saved note, close to the test panel's 1,700 character limit. */
    private static function brief(): string
    {
        return <<<'NOTE'
Вечерний разбор интерфейса. Записать экран на телефоне и на ноутбуке, чтобы утром сравнить одно и то же действие.

1. Открыть список переписок с медленным соединением. Пока загружаются изображения, строки должны оставаться на месте. Проверить длинное имя, подпись к фотографии и последний ответ в группе. Если у человека нет фотографии, буквы должны быть читаемы на любом фоне.

2. В переписке с Леной найти варианты кухни и ответить на светлый. Отложить телефон на минуту, вернуться, отправить короткую фразу и посмотреть, осталась ли миниатюра в цитате. Нажать на неё, пролистать несколько дней вверх, потом вернуться к свежим сообщениям. Повторить с открытой клавиатурой.

3. Проверка с Томасом. Он присылает ссылку, я открываю соседний диалог. Попросить его изменить подпись и добавить реакцию. В списке должно быть видно последнее сообщение, а счётчик должен пропасть только после прочтения. Отдельно попробовать с выключенными отчётами о прочтении.

4. Проверить длинные названия документов на узком экране. В альбомной ориентации дать больше места самой картинке. Убедиться, что кнопка скачивания доступна с клавиатуры, подпись не наезжает на время, а системный размер шрифта не ломает переносы.

5. Зафиксировать результаты в таблице: действие, ожидаемое поведение, наблюдение, повторяется ли после перезагрузки. Сравнить количество запросов при открытии и при подгрузке. Не записывать содержимое чужих переписок. Для примеров хватит наших договорённостей о прогулке.

На следующей встрече начать с того, что можно повторить за минуту. Остальное разложить по отдельным задачам и добавить короткое описание условий, при которых возникает проблема.
NOTE;
    }
}
