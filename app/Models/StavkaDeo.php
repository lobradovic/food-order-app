<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StavkaDeo extends Model
{
    protected $table = 'stavka_delovi';

    protected $fillable = ['jelo_id', 'porcija'];

    protected $casts = ['porcija' => 'float'];

    public function jelo(): BelongsTo
    {
        return $this->belongsTo(Jelo::class)->withTrashed();
    }
}
