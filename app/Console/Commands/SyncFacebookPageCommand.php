<?php

namespace App\Console\Commands;

use App\Services\FacebookPageSyncService;
use Illuminate\Console\Command;

class SyncFacebookPageCommand extends Command
{
    protected $signature = 'facebook:sync {--limit=10 : Number of recent posts to inspect} {--all : Bypass AI product filter and sync all image posts}';

    protected $description = 'Sync new product posts and high-res images from the configured Facebook Page';

    public function handle(FacebookPageSyncService $fbService): int
    {
        $config = $fbService->getConfig();
        if (!$config['enabled']) {
            $this->info('Facebook Auto-Sync is currently disabled in Store Settings.');
            return self::SUCCESS;
        }

        $limit = (int) $this->option('limit');
        $ignoreFilter = (bool) $this->option('all');

        $this->info("Fetching up to {$limit} recent posts from Facebook Page ID: {$config['page_id']}...");
        $result = $fbService->syncRecentPosts($limit, $ignoreFilter);

        if (!$result['success']) {
            $this->error($result['message'] ?? 'Facebook sync failed.');
            return self::FAILURE;
        }

        $this->info($result['message']);
        foreach ($result['details'] as $item) {
            $this->line(sprintf(' - [%s] %s (%s)', strtoupper($item['status']), $item['title'] ?? $item['fb_post_id'], $item['message'] ?? ''));
        }

        return self::SUCCESS;
    }
}
