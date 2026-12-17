<?php

namespace Tests\Feature\Refactor;

use Tests\TestCase;

/**
 * Niels' glossary (CONVENTIONS.md › Glossar, 2026-12-17): one word per thing. The retired words must not come back
 * into `lang/de`. Every exception is listed with its reason.
 */
class GlossaryTest extends TestCase
{
    /** Retired word (regex) => what replaces it. */
    private const RETIRED = [
        '/Sitzung/u' => 'Session',
        '/Arbeitsblock|Arbeitsblöcke/u' => 'Fokuszeit',
        '/Arbeitszeit/u' => 'Fokuszeit',
        '/Pomodoro(?!-Rhythmus)/u' => 'Pomodoro-Rhythmus (only in the settings) or Fokuszeit',
        '/Frist/u' => 'Deadline',
        '/Eingang/u' => 'Inbox',
        '/Abschalten/u' => 'Feierabend',
        '/To-do/u' => 'To-Do',
    ];

    /**
     * "file.key" => reason. Keep this list short.
     *
     * @var array<string, string>
     */
    private const EXCEPTIONS = [];

    public function test_lang_de_uses_the_glossary(): void
    {
        $found = [];
        foreach (glob(lang_path('de/*.php')) as $file) {
            $name = basename($file, '.php');
            foreach ($this->flatten(require $file) as $key => $text) {
                if (isset(self::EXCEPTIONS["{$name}.{$key}"])) {
                    continue;
                }
                foreach (self::RETIRED as $pattern => $instead) {
                    if (preg_match($pattern, $text, $m)) {
                        $found[] = "{$name}.{$key}: „{$m[0]}“ → {$instead}";
                    }
                }
            }
        }

        $this->assertSame([], $found, "Retired words in lang/de (CONVENTIONS.md › Glossar):\n".implode("\n", $found));
    }

    public function test_the_exceptions_still_exist(): void
    {
        foreach (array_keys(self::EXCEPTIONS) as $key) {
            $this->assertTrue(trans()->has($key, 'de', false), "Exception {$key} no longer exists: remove it.");
        }
        $this->addToAssertionCount(1);
    }

    /** @return array<string, string> */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];
        foreach ($lines as $key => $value) {
            if (is_array($value)) {
                $flat += $this->flatten($value, "{$prefix}{$key}.");
            } elseif (is_string($value)) {
                $flat["{$prefix}{$key}"] = $value;
            }
        }

        return $flat;
    }
}
