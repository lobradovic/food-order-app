<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Rezervacija extends Model
{
    use HasFactory;

    protected $fillable = ['datum', 'termin', 'adresa', 'napomena', 'user_id', 'status_id'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function stavkas()
    {
        return $this->hasMany(Stavka::class);
    }
}
