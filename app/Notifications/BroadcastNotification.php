<?php

namespace App\Notifications;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BroadcastNotification implements ShouldQueue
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
        public int $userId,
        public string $creatorName,
        public string $message,
        public ?string $creatorUsername,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Notification::create([
            'user_id' => $this->userId,
            'type' => 'BroadcastMessage',
            'title' => "Pesan dari {$this->creatorName}",
            'body' => $this->message,
            'data' => [
                'creator_name' => $this->creatorName,
                'creator_username' => $this->creatorUsername,
                'link' => $this->creatorUsername ? route('creators.show', $this->creatorUsername) : null,
            ],
        ]);
    }
}
