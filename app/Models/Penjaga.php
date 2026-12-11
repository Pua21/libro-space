<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penjaga extends Model
{
    use HasFactory;

    protected $table = 'penjaga';

    protected $fillable = [
        'user_id',
        'nip',
        'jabatan',
        'divisi',
        'no_telepon',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
