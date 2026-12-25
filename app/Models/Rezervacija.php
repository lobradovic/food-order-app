<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Rezervacija extends Model
{
    use HasFactory;

    protected $fillable = ['datum', 'termin', 'adresa', 'napomena', 'user_id', 'firma_id', 'status_id'];

    public function scopeZaPeriod($query, string $od, string $do)
    {
        return $query->whereBetween('datum', [$od, $do]);
    }

    public function nazivTermina(): string
    {
        return $this->termin === null ? 'po dogovoru' : "{$this->termin}:00";
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function firma()
    {
        return $this->belongsTo(Firma::class);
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
