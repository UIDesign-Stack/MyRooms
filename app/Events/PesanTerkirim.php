<?php

namespace App\Events;

use App\Models\Pesan;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class PesanTerkirim implements ShouldBroadcastNow
{
    public function __construct(public Pesan $pesan)
    {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('App.Models.User.' . $this->pesan->penerima_id);
    }

    public function broadcastAs(): string
    {
        return 'pesan';
    }

    public function broadcastWith(): array
    {
        return $this->pesan->ringkas();
    }
}
