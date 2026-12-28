<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\AutoArchive;
use Wirechat\Wirechat\Services\ChatArchive;

class AutoArchiveChats extends Command
{
    #[\Override]
    protected $signature = 'wirechat:auto-archive';

    #[\Override]
    protected $description = 'Move inactive chats into the archive of members who asked for it';

    public function handle(AutoArchive $archive): int
    {
        if (! app(ChatArchive::class)->enabled()) {
            return self::SUCCESS;
        }

        $total = 0;

        Wirechat::settingModel()->newQuery()
            ->whereRaw("case when json_valid(data) then json_extract(data, '$.auto_archive_after') end is not null")
            ->with('owner')
            ->chunkById(100, function ($settings) use ($archive, &$total): void {
                // An account may be gone.
                foreach ($settings->pluck('owner')->filter() as $owner) {
                    $total += $archive->run($owner);
                }
            });

        $this->info($total.' chat(s) archived.');

        return self::SUCCESS;
    }
}
