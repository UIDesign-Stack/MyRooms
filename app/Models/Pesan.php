<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesan extends Model
{
    protected $table = 'pesan';

    protected $fillable = ['pengirim_id', 'penerima_id', 'isi', 'dibaca_pada'];

    public function ringkas(): array
    {
        return [
            'id' => $this->id,
            'dari' => $this->pengirim_id,
            'isi' => $this->isi,
            'jam' => $this->created_at->format('d/m H:i'),
        ];
    }
}
