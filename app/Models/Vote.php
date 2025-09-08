<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    protected $fillable=[
        'poll_option_id'
    ];


    public function poll_option():BelongsTo
    {
        return $this->belongsTo(PollOption::class,'poll_option_id');
    }
}
