<?php

namespace App\Console\Commands;

use App\Models\BlogAuditLog;
use App\Models\BlogPost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledBlogPosts extends Command
{
    protected $signature = 'blog:publish-scheduled';

    protected $description = 'Automatically publish scheduled SIBHN blog articles whose publication time has arrived';

    public function handle(): int
    {
        $now = now();

        $duePosts = BlogPost::query()
            ->where('status', BlogPost::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', $now)
            ->get();

        $publishedCount = 0;

        foreach ($duePosts as $post) {
            DB::transaction(function () use ($post, &$publishedCount): void {
                $fresh = BlogPost::query()
                    ->whereKey($post->id)
                    ->where('status', BlogPost::STATUS_SCHEDULED)
                    ->first();

                if ($fresh === null) {
                    return;
                }

                $publishTimestamp = $fresh->published_at ?? $fresh->scheduled_for ?? now();

                $fresh->update([
                    'status' => BlogPost::STATUS_PUBLISHED,
                    'published_at' => $publishTimestamp,
                ]);

                BlogAuditLog::query()->create([
                    'blog_post_id' => $fresh->id,
                    'user_id' => null,
                    'action' => 'auto_published',
                    'from_status' => BlogPost::STATUS_SCHEDULED,
                    'to_status' => BlogPost::STATUS_PUBLISHED,
                    'notes' => 'Published automatically on scheduled timestamp.',
                    'created_at' => now(),
                ]);

                $publishedCount++;
            });
        }

        $this->info("Published {$publishedCount} scheduled blog article(s).");

        return self::SUCCESS;
    }
}
