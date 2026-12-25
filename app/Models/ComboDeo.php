<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComboDeo extends Model
{
    protected $table = 'combo_delovi';

    protected $fillable = ['tip_jela_id', 'porcija'];

    protected $casts = ['porcija' => 'float'];

    public function tipJela(): BelongsTo
    {
        return $this->belongsTo(TipJela::class);
    }
}
