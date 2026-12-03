<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemorandumNotificationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public ?string $title = null,
        public ?string $message = null,
        public ?string $url = null,
        public string $group = 'memorandum',
        public int $count_increment = 1
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('sipadi.user.' . $this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'memorandum.notification.updated';
    }

    public function broadcastWhen(): bool
    {
        return (bool) config('sipadi.realtime_enabled', false);
    }

    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'group' => $this->group,
            'count_increment' => $this->count_increment,
        ];
    }
}