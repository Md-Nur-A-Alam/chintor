<?php

/*
 * CSE Pathway's own sign-in guard: session-based, its own user provider
 * (the cse_admins table), separate from Chintor's "web" guard.
 */
return [
    'driver' => 'session',
    'provider' => 'cse_admins',
];
