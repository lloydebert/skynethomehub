<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class RewardFulfilled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $redemptionId,
        public readonly int $userId,
        public readonly int $decidedByUserId,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('household')];
    }

    public function broadcastAs(): string
    {
        return class_basename($this);
    }

    public function broadcastWith(): array
    {
        return [
            'redemptionId'    => $this->redemptionId,
            'userId'          => $this->userId,
            'decidedByUserId' => $this->decidedByUserId,
        ];
    }
}
