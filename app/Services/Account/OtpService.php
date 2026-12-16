<?php

namespace App\Services\Account;

use App\Mail\CustomerOtp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Six-digit email codes for verifying a new account and for resetting a password.
 * Only a hash is kept (in the cache), a code works once, expires after 10 minutes and
 * is thrown away after 5 wrong tries.
 */
class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_TRIES = 5;
    public const RESEND_SECONDS = 60;

    /** Sends a fresh code. Returns false if one was sent too recently (or mail failed). */
    public function send(string $purpose, string $email, string $name): bool
    {
        $key = $this->key($purpose, $email);
        if (Cache::has($key.':sent')) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($key, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(self::TTL_MINUTES));
        Cache::put($key.':sent', true, now()->addSeconds(self::RESEND_SECONDS));

        try {
            Mail::to($email, $name)->send(new CustomerOtp($code, $purpose, $name));
        } catch (Throwable $e) {
            report($e);
            Cache::forget($key.':sent');

            return false;
        }

        // Local development with the log mailer: let the developer see the code without opening the log.
        if (app()->isLocal() && config('mail.default') === 'log') {
            session()->flash('dev_otp', $code);
        }

        return true;
    }

    /** 'ok', 'wrong' (try again), or 'expired' (no code, or too many wrong tries: send a new one). */
    public function check(string $purpose, string $email, string $code): string
    {
        $key = $this->key($purpose, $email);
        $entry = Cache::get($key);
        if (! $entry) {
            return 'expired';
        }

        if (preg_match('/^\d{6}$/', $code) && Hash::check($code, $entry['hash'])) {
            Cache::forget($key);

            return 'ok';
        }

        $entry['tries']++;
        if ($entry['tries'] >= self::MAX_TRIES) {
            Cache::forget($key);

            return 'expired';
        }
        Cache::put($key, $entry, now()->addMinutes(self::TTL_MINUTES));

        return 'wrong';
    }

    private function key(string $purpose, string $email): string
    {
        return 'otp:'.$purpose.':'.hash('sha256', mb_strtolower(trim($email)));
    }
}
