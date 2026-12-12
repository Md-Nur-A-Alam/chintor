<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A job site worth checking for lecturer posts (bdjobs, LinkedIn, ...).
 */
class Aggregator extends Model
{
    protected $connection = 'cse';

    protected $table = 'cse_aggregators';

    protected $fillable = ['name', 'url', 'tip', 'position'];
}
