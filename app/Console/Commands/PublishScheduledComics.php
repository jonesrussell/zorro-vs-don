<?php

namespace App\Console\Commands;

use App\Enums\ComicStatus;
use App\Models\Comic;
use Illuminate\Console\Command;

class PublishScheduledComics extends Command
{
    protected $signature = 'comics:publish-scheduled';

    protected $description = 'Publish all scheduled comics that are due';

    public function handle(): int
    {
        $comics = Comic::scheduledAndDue()->get();

        foreach ($comics as $comic) {
            $comic->update(['status' => ComicStatus::Published]);
        }

        $this->info("Published {$comics->count()} comic(s).");

        return self::SUCCESS;
    }
}
