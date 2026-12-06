<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TrackIdRequested implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChatMessage $request) {}

    /**
     * Shared channel all resident DJ dashboards subscribe to.
     */
    public function broadcastOn(): array
    {
        return [new Channel('dj-requests')];
    }

    public function broadcastAs(): string
    {
        return 'track-request';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->request->id,
            'name' => $this->request->displayName(),
            'body' => $this->request->body,
            'created_at' => $this->request->created_at?->toIso8601String(),
        ];
    }
}
