<?php

namespace App\Services;

/**
 * Pulls the latest code from the git remote on the server (the same as
 * typing "git pull" in the terminal). Needs PHP to be allowed to run
 * programs; shared hosts sometimes forbid it, which is reported back.
 */
class CodeUpdater
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function pull(): array
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        if (! function_exists('exec') || in_array('exec', $disabled, true)) {
            return ['ok' => false, 'message' => 'এই সার্ভারে ওয়েব থেকে প্রোগ্রাম চালানো বন্ধ, তাই git pull টার্মিনালে দিতে হবে।'];
        }

        $lines = [];
        $code = 1;
        @exec('cd '.escapeshellarg(base_path()).' && GIT_TERMINAL_PROMPT=0 git pull --ff-only 2>&1', $lines, $code);

        $summary = trim(implode(' ', array_slice($lines, -3)));

        return ['ok' => $code === 0, 'message' => $summary !== '' ? $summary : 'git থেকে কোনো উত্তর আসেনি।'];
    }
}
