<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class ComboObrok extends Model
{
    use SoftDeletes;

    protected $table = 'combo_obroci';

    protected $fillable = ['naziv', 'opis', 'cena', 'aktivan', 'dozvoljen_specijalitet'];

    protected $casts = ['aktivan' => 'boolean', 'dozvoljen_specijalitet' => 'boolean'];

    public function delovi(): HasMany
    {
        return $this->hasMany(ComboDeo::class)->orderBy('id');
    }

    /**
     * Jela iz današnje ponude koja kupac sme da izabere za dati deo obroka.
     *
     * @param  Collection<int, Jelo>  $dostupna
     * @return Collection<int, Jelo>
     */
    public function jelaZaDeo(ComboDeo $deo, Collection $dostupna): Collection
    {
        return $dostupna->filter(fn (Jelo $jelo) => $jelo->tip_jela_id === $deo->tip_jela_id
            && ($this->dozvoljen_specijalitet || ! $jelo->jeSpecijalitetDana()));
    }

    /**
     * Vrste jela kojih danas nema u ponudi, pa obrok ne može da se sastavi ni prikaže na meniju.
     *
     * @param  Collection<int, Jelo>  $dostupna
     * @return Collection<int, string>
     */
    public function vrsteBezJela(Collection $dostupna): Collection
    {
        return $this->delovi
            ->filter(fn (ComboDeo $deo) => $this->jelaZaDeo($deo, $dostupna)->isEmpty())
            ->map(fn (ComboDeo $deo) => $deo->tipJela->naziv_tipa)
            ->unique()
            ->values()
            ->toBase();
    }
}
