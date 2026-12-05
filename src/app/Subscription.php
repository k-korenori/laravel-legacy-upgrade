<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo('App\Product');
    }

    public function cycle()
    {
        return $this->belongsTo('App\SubscriptionCycle', 'cycle_id');
    }
}
