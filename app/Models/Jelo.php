<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Jelo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['naziv_jela', 'cena', 'opis', 'stalna_ponuda', 'tip_jela_id'];

    public function stavkas()
    {
        return $this->hasMany(Stavka::class);
    }

    public function dnevnePonude()
    {
        return $this->belongsToMany(DnevnaPonuda::class, 'dnevna_ponuda_jelo')
            ->withPivot('cena', 'kolicina_dostupna', 'specijalitet')
            ->withTimestamps();
    }

    public function scopeStalna($query)
    {
        return $query->where('stalna_ponuda', true);
    }

    /**
     * Sva jela koja danas mogu da se poruče, po id-u. Dnevna ponuda ima prednost nad stalnom,
     * a iz stalne se izostavlja ono čega danas nema.
     *
     * @return Collection<int, Jelo>
     */
    public static function dostupnaDanas(): Collection
    {
        $ponuda = DnevnaPonuda::where('datum', now()->toDateString())
            ->where('aktivna', true)
            ->with(['jelos.tipJela', 'izuzetaJela'])
            ->first();

        return static::stalna()->with('tipJela')->get()
            ->except($ponuda?->izuzetaJela->modelKeys() ?? [])
            ->merge($ponuda?->jelos ?? [])
            ->keyBy('id');
    }

    public function jeNaDnevnojPonudi(): bool
    {
        return $this->pivot !== null;
    }

    public function cenaDanas(): float
    {
        return (float) ($this->pivot->cena ?? $this->cena);
    }

    public function jeSpecijalitetDana(): bool
    {
        return (bool) $this->pivot?->specijalitet;
    }

    public function tipJela()
    {
        return $this->belongsTo(TipJela::class);
    }
}
