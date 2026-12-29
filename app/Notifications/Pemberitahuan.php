<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class Pemberitahuan extends Notification
{
    public function __construct(private string $judul, private string $isi, private string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'isi' => $this->isi, 'url' => $this->url];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        // Dikirim langsung, tanpa perlu menjalankan queue worker
        return (new BroadcastMessage($this->toArray($notifiable)))->onConnection('sync');
    }
}
