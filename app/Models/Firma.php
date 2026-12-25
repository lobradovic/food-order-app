<?php

namespace App\Models;

use Database\Factories\FirmaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Firma extends Model
{
    /** @use HasFactory<FirmaFactory> */
    use HasFactory;

    public const NA_CEKANJU = 'na_cekanju';

    public const ODOBRENA = 'odobrena';

    public const BLOKIRANA = 'blokirana';

    protected $table = 'firme';

    protected $fillable = ['naziv', 'pib', 'maticni_broj', 'email', 'adresa'];

    protected $attributes = ['status' => self::NA_CEKANJU];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function administratori()
    {
        return $this->users()->whereHas('role', fn ($q) => $q->where('naziv_role', 'Firma admin'));
    }

    public function rezervacije()
    {
        return $this->hasMany(Rezervacija::class);
    }

    public function jeOdobrena(): bool
    {
        return $this->status === self::ODOBRENA;
    }
}
