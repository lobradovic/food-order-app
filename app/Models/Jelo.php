<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jelo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['naziv_jela', 'cena', 'opis','stalna_ponuda','tip_jela_id'];

    public function stavkas()
    {
        return $this->hasMany(Stavka::class);
    }

    public function dnevnePonude()
    {
        return $this->belongsToMany(DnevnaPonuda::class, 'dnevna_ponuda_jelo')
            ->withPivot('cena', 'kolicina_dostupna')
            ->withTimestamps();
    }

    public function scopeStalna($query)
    {
        return $query->where('stalna_ponuda', true);
    }

    public function tipJela()
    {
        return $this->belongsTo(TipJela::class);
    }
}
