<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class SedangMengetik implements ShouldBroadcastNow
{
    public function __construct(public int $dari, private int $kepada)
    {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('App.Models.User.' . $this->kepada);
    }

    public function broadcastAs(): string
    {
        return 'mengetik';
    }
}
