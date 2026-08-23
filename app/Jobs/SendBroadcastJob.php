<?php

namespace App\Jobs;

use App\Models\Follow;
use App\Models\User;
use App\Notifications\BroadcastNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $creatorId,
        public string $message,
    ) {}

    /**
     * Execute the job.
     *
     * Send broadcast message to all followers of the creator asynchronously.
     */
    public function handle(): void
    {
        /** @var User|null $creator */
        $creator = User::find($this->creatorId);

        if (! $creator) {
            return;
        }

        $followerIds = Follow::where('followable_id', $creator->id)
            ->where('followable_type', User::class)
            ->pluck('follower_id');

        // Chunk through followers to avoid memory issues with large audiences
        $followerIds->chunk(100)->each(function ($chunk) use ($creator) {
            foreach ($chunk as $followerId) {
                BroadcastNotification::dispatch(
                    $followerId,
                    $creator->name,
                    $this->message,
                    $creator->username,
                );
            }
        });
    }
}
