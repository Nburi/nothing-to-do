<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Support\PushKeys;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Read-only check of everything on the server side that Web Push needs, with one exact fix line
 * per problem. Run it when "Mitteilungen erlauben" does nothing or fails. It writes nothing, not
 * even with --generate (that only prints a fresh key pair and the .env lines to paste).
 */
class PushDoctor extends Command
{
    protected $signature = 'app:push-doctor {--generate : Print a fresh VAPID key pair and the .env lines for it (writes nothing)}';

    protected $description = 'Check the VAPID keys, HTTPS and subscriptions for Web Push (read-only)';

    public function handle(): int
    {
        if ($this->option('generate')) {
            return $this->generate();
        }

        $this->line('Push doctor (read-only)');
        $this->newLine();

        $problems = 0;
        $report = PushKeys::inspect();

        $problems += $this->reportKey('VAPID_PUBLIC_KEY', $report['public'], 'a 65 byte P-256 point');
        $problems += $this->reportKey('VAPID_PRIVATE_KEY', $report['private'], '32 bytes');
        $problems += $this->reportMatch($report);
        $problems += $this->reportSubject($report['subject']);
        $problems += $this->reportHttps();
        $problems += $this->reportServiceWorkerFile();
        $this->reportConfigCache();
        $this->reportSubscriptions();

        $this->newLine();

        if ($problems === 0) {
            $this->info('No problem found on the server. If subscribing still fails, the cause is in the browser (blocked permission, no HTTPS, iPhone without Home Screen app).');

            return self::SUCCESS;
        }

        $this->error($problems === 1 ? '1 problem found.' : "{$problems} problems found.");

        return self::FAILURE;
    }

    /** @param array{set: bool, valid: bool, bytes: ?int, detail: ?string} $key */
    private function reportKey(string $name, array $key, string $expected): int
    {
        if (! $key['set']) {
            $this->bad($name, 'is empty');
            $this->hint('php artisan app:push-doctor --generate   then paste the three lines into .env and run: php artisan config:clear');

            return 1;
        }

        if (! $key['valid']) {
            $this->bad($name, "is set but unusable: {$key['detail']}");
            $this->hint("paste the key again without quotes or spaces (it must decode to {$expected}), or generate a new pair: php artisan app:push-doctor --generate");

            return 1;
        }

        $this->good($name, "set, {$key['bytes']} bytes");

        return 0;
    }

    /** @param array{match: ?bool, public: array{valid: bool}, private: array{valid: bool}} $report */
    private function reportMatch(array $report): int
    {
        if ($report['match'] === null) {
            $this->line('      private key matches public key: not checked (needs both keys valid and the PHP openssl extension)');

            return 0;
        }

        if ($report['match'] === false) {
            $this->bad('Key pair', 'the private key does not belong to the public key');
            $this->hint('both keys must come from the same pair; generate one with php artisan app:push-doctor --generate and replace BOTH. Existing browser subscriptions are tied to the old public key and must be re-enabled.');

            return 1;
        }

        $this->good('Key pair', 'private key matches public key');

        return 0;
    }

    /** @param array{set: bool, valid: bool, placeholder: bool, value: ?string} $subject */
    private function reportSubject(array $subject): int
    {
        if (! $subject['set']) {
            $this->bad('VAPID_SUBJECT', 'is empty');
            $this->hint('set VAPID_SUBJECT="mailto:your-real-address@your-domain" in .env, then php artisan config:clear');

            return 1;
        }

        if (! $subject['valid']) {
            $this->bad('VAPID_SUBJECT', "\"{$subject['value']}\" is neither a mailto: address nor an https:// URL");
            $this->hint('set VAPID_SUBJECT="mailto:your-real-address@your-domain" in .env, then php artisan config:clear');

            return 1;
        }

        if ($subject['placeholder']) {
            $this->bad('VAPID_SUBJECT', 'still the placeholder from .env.example; some push services (Apple) reject it');
            $this->hint('set VAPID_SUBJECT="mailto:your-real-address@your-domain" in .env, then php artisan config:clear');

            return 1;
        }

        $this->good('VAPID_SUBJECT', $subject['value']);

        return 0;
    }

    /** Browsers only offer push on https:// pages (and on localhost). */
    private function reportHttps(): int
    {
        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (Str::startsWith($url, 'https://')) {
            $this->good('APP_URL', $url);

            return 0;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || Str::endsWith($host, '.localhost')) {
            $this->good('APP_URL', "{$url} (localhost counts as secure)");

            return 0;
        }

        $this->bad('APP_URL', "{$url} is not https://, browsers hide push on plain http pages");
        $this->hint('serve the site over HTTPS and set APP_URL=https://... in .env, then php artisan config:clear');

        return 1;
    }

    private function reportServiceWorkerFile(): int
    {
        if (is_file(public_path('sw.js'))) {
            $this->good('public/sw.js', 'present');

            return 0;
        }

        $this->bad('public/sw.js', 'missing, the browser has no service worker to receive pushes');
        $this->hint('deploy the whole public/ folder (git pull), sw.js is a static file');

        return 1;
    }

    private function reportConfigCache(): void
    {
        if (app()->configurationIsCached()) {
            $this->line('      note: the config is cached. After every .env change run: php artisan config:clear (or config:cache again)');
        }
    }

    private function reportSubscriptions(): void
    {
        try {
            $subscriptions = PushSubscription::count();
            $users = PushSubscription::distinct()->count('user_id');
        } catch (\Throwable) {
            $this->line('      subscriptions: could not be counted (database not reachable or not migrated)');

            return;
        }

        $this->line("      subscriptions: {$subscriptions} on {$users} account(s)");

        if ($subscriptions === 0) {
            $this->line('      (none yet: nobody has pressed "Mitteilungen erlauben" successfully on this server)');
        }
    }

    private function generate(): int
    {
        try {
            $keys = PushKeys::generate();
        } catch (\Throwable $e) {
            $this->error('Could not generate keys: '.$e->getMessage());
            $this->line('PHP needs a working openssl extension (on Windows set OPENSSL_CONF to the openssl.cnf of the PHP install).');

            return self::FAILURE;
        }

        $this->line('Fresh VAPID key pair. Nothing was written. Paste into .env on the server, then run php artisan config:clear:');
        $this->newLine();
        $this->line('VAPID_SUBJECT="mailto:your-real-address@your-domain"');
        $this->line("VAPID_PUBLIC_KEY={$keys['public']}");
        $this->line("VAPID_PRIVATE_KEY={$keys['private']}");
        $this->newLine();
        $this->warn('Production must keep its own pair for good: changing keys later makes every existing browser subscription useless, everyone has to press "Mitteilungen erlauben" again.');

        return self::SUCCESS;
    }

    private function good(string $name, string $detail): void
    {
        $this->line("[ OK ] {$name}: {$detail}");
    }

    private function bad(string $name, string $detail): void
    {
        $this->line("[FAIL] {$name}: {$detail}");
    }

    private function hint(string $line): void
    {
        $this->line("       Fix: {$line}");
    }
}
