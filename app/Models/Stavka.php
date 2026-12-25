<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stavka extends Model
{
    use HasFactory;

    protected $fillable = ['trenutna_cena', 'kolicina', 'rezervacija_id', 'jelo_id', 'combo_obrok_id'];

    // Naziv i sastav se ispisuju svuda gde i stavka, pa se njihove relacije uvek učitavaju.
    protected $with = ['jelo', 'comboObrok', 'delovi.jelo'];

    protected $appends = ['naziv', 'sastav', 'porcije'];

    public function rezervacija()
    {
        return $this->belongsTo(Rezervacija::class);
    }

    public function jelo()
    {
        return $this->belongsTo(Jelo::class)->withTrashed();
    }

    public function comboObrok()
    {
        return $this->belongsTo(ComboObrok::class)->withTrashed();
    }

    public function delovi(): HasMany
    {
        return $this->hasMany(StavkaDeo::class)->orderBy('id');
    }

    protected function naziv(): Attribute
    {
        return Attribute::get(fn () => $this->comboObrok?->naziv ?? $this->jelo?->naziv_jela ?? 'Nepoznato jelo');
    }

    /**
     * Izabrana jela iz combo obroka, npr. „½ Musaka, ½ Šopska salata, Lepinja“. Za obično jelo je null.
     */
    protected function sastav(): Attribute
    {
        return Attribute::get(fn () => $this->delovi
            ->map(fn (StavkaDeo $deo) => ($deo->porcija === 0.5 ? '½ ' : '').$deo->jelo->naziv_jela)
            ->implode(', ') ?: null);
    }

    /**
     * Koliko porcija kog jela kuhinja sprema za ovu stavku.
     */
    protected function porcije(): Attribute
    {
        return Attribute::get(fn () => $this->combo_obrok_id === null
            ? [['jelo' => $this->naziv, 'kolicina' => $this->kolicina]]
            : $this->delovi->map(fn (StavkaDeo $deo) => [
                'jelo' => $deo->jelo->naziv_jela,
                'kolicina' => $deo->porcija * $this->kolicina,
            ])->all());
    }
}
