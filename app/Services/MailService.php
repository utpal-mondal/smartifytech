<?php

namespace App\Services;

use App\Models\MailLog;
use App\Models\Setting;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MailService
{
    private const ENABLED_KEY = 'mail_enabled';

    public function isEnabled(): bool
    {
        try {
            return Setting::where('key', self::ENABLED_KEY)->value('value') !== '0';
        } catch (Throwable $e) {
            Log::error('Could not read the mail setting: ' . $e->getMessage());

            return true;
        }
    }

    public function setEnabled(bool $enabled): void
    {
        Setting::updateOrCreate(['key' => self::ENABLED_KEY], ['value' => $enabled ? '1' : '0']);
    }

    /**
     * Run $send unless mail is turned off. Never throws: a problem is recorded
     * in the admin mail log so the visitor's request can still complete.
     *
     * @return bool whether the mail was sent
     */
    public function attempt(string $type, string $recipient, Closure $send): bool
    {
        if (! $this->isEnabled()) {
            $this->record($type, $recipient, MailLog::SKIPPED, 'Mail sending is turned off.');

            return false;
        }

        try {
            // A slow SMTP server must not hit PHP's time limit, which cannot be caught.
            if (! app()->runningInConsole() && function_exists('set_time_limit')) {
                set_time_limit(120);
            }

            $send();

            return true;
        } catch (Throwable $e) {
            Log::error("Mail failed ({$type}): " . $e->getMessage());
            $this->record($type, $recipient, MailLog::FAILED, $e->getMessage());

            return false;
        }
    }

    private function record(string $type, string $recipient, string $status, string $error): void
    {
        try {
            MailLog::create([
                'type' => $type,
                'recipient' => Str::limit($recipient, 250),
                'status' => $status,
                'error' => Str::limit(mb_scrub($error), 5000),
            ]);
        } catch (Throwable $e) {
            Log::error('Could not write the mail log: ' . $e->getMessage());
        }
    }
}
