<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChoreUncompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $uncompletedByUserId,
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
            'choreId'             => $this->choreId,
            'assigneeId'          => $this->assigneeId,
            'uncompletedByUserId' => $this->uncompletedByUserId,
        ];
    }
}
