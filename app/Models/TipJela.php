<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipJela extends Model
{
    protected $table = 'tipovi_jela';
    protected $fillable = ['naziv_tipa'];

    public function jelos()
    {
        return $this->hasMany(Jelo::class);
    }
}
