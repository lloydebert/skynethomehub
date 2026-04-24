<?php

namespace App\Events;

use Carbon\CarbonInterface;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChoreAdded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly CarbonInterface $dueAt,
        public readonly string $source, // 'template' | 'ad_hoc'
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
            'choreId'    => $this->choreId,
            'assigneeId' => $this->assigneeId,
            'dueAt'      => $this->dueAt->toIso8601String(),
            'source'     => $this->source,
        ];
    }
}
