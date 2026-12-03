<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SuratKeluarNotificationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $title,
        public string $message,
        public string $url,
        public string $group = 'surat_keluar',
        public int $count_increment = 1
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('sipadi.user.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'surat-keluar.notification.updated';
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
