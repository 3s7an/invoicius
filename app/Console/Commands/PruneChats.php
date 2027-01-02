<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ChatService;
use Illuminate\Console\Command;

class PruneChats extends Command
{
    protected $signature = 'chat:prune';

    protected $description = 'Delete conversations with Bob that nobody has continued for a day';

    public function handle(ChatService $chat): int
    {
        $this->info("Deleted conversations: {$chat->deleteInactive()}");

        return self::SUCCESS;
    }
}
