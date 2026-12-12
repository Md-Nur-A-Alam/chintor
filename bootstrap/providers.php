<?php

use App\Providers\AppServiceProvider;
use Cse\CseServiceProvider;

return [
    AppServiceProvider::class,
    CseServiceProvider::class, // CSE Pathway (chintor.com/cse), a separate site in cse/
];
