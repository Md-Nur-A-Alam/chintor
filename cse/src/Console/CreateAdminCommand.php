<?php

namespace Cse\Console;

use Cse\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates (or resets the password of) a CSE Pathway admin. Everything is
 * passed as options because hosting without proc_open cannot show prompts.
 * Without --password a random one is generated and shown once.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'cse:create-admin
        {--name= : Full name}
        {--email= : Sign-in email}
        {--password= : Password (leave out to generate one)}';

    protected $description = 'Create a CSE Pathway admin, or reset the password of an existing one';

    public function handle(): int
    {
        $name = (string) $this->option('name');
        $email = (string) $this->option('email');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Give --name and a valid --email.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: Str::password(16, symbols: false));

        if (strlen($password) < 10) {
            $this->components->error('The password must be at least 10 characters.');

            return self::FAILURE;
        }

        $admin = Admin::query()->where('email', $email)->first();

        if ($admin === null) {
            Admin::create(['name' => $name, 'email' => $email, 'password' => $password]);
        } else {
            $admin->update(['name' => $name, 'password' => $password]);
        }

        $this->components->info($admin === null ? "Admin {$email} created." : "Password of {$email} reset.");

        if (! $this->option('password')) {
            $this->line("Password: {$password}");
            $this->components->warn('Shown once. Save it now.');
        }

        return self::SUCCESS;
    }
}
