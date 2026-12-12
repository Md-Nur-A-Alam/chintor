<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A past lecturer post: shows which universities hire CSE lecturers and in
 * which months. Dates are kept as printed ("Nov 2025", "2025-11-20").
 */
class JobHistory extends Model
{
    protected $connection = 'cse';

    protected $table = 'cse_job_history';

    protected $fillable = ['university', 'title', 'posted', 'deadline', 'url'];
}
