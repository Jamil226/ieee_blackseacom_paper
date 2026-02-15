<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmergencyMessageReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $deviceId,
        public string $type,
        public float $lat,
        public float $lon,
        public int $timestamp
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('v2x-emergency'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'emergency.alert';
    }
}
