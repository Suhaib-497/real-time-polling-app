<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PollOption extends Model
{
    protected $fillable=[
        'poll_id',
        'option_text'
    ];


    public function poll():BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function votes() :HasMany
    {
        return $this->hasMany(Vote::class);
    }


}
