<?php

namespace Tests\Feature\Hub\Concerns;

/**
 * Checks data against the hub protocol's JSON schemas (protocol/schemas in the hub repository, normative). The hub
 * repository is expected next to this project; where it is missing (CI) the check is skipped, never faked.
 *
 * A small checker for what these schemas use (type, required, properties, additionalProperties: false, items,
 * maxLength, minimum, maximum, enum, pattern), so no JSON-schema package is needed in this app.
 */
trait AssertsHubSchemas
{
    protected function hubSchemaDirectory(): ?string
    {
        // The SDK ships the protocol since 0.2.1 (Protocol::schemas()), so the tests need no hub checkout. HUB_SCHEMAS
        // still wins (a protocol change in the works), then the SDK, then a hub checkout next to this one.
        if (($env = getenv('HUB_SCHEMAS')) && is_dir($env)) {
            return $env;
        }
        if (class_exists(\NothingToDo\HubClient\Protocol::class) && is_dir($sdk = \NothingToDo\HubClient\Protocol::schemas())) {
            return $sdk;
        }
        $hub = is_dir(base_path('../nothing-to-do_hub')) ? base_path('../nothing-to-do_hub') : dirname(base_path(), 4).'/nothing-to-do_hub';
        $candidates = [getenv('HUB_SCHEMAS') ?: '', ...(glob($hub.'/.claude/worktrees/family-*/protocol/schemas') ?: []), $hub.'/protocol/schemas'];
        foreach ($candidates as $dir) {
            if ($dir !== '' && is_dir($dir)) {
                return $dir;
            }
        }

        return null;
    }

    protected function assertMatchesHubSchema(string $schema, mixed $data): void
    {
        $dir = $this->hubSchemaDirectory();
        if ($dir === null) {
            $this->markTestSkipped('The hub repository (protocol/schemas) is not next to this project.');
        }

        $data = json_decode(json_encode(is_object($data) && method_exists($data, 'getContent') ? json_decode($data->getContent(), true) : $data), true);
        $problems = [];
        $this->checkAgainst(json_decode(file_get_contents("{$dir}/{$schema}.json"), true), $data, '$', $problems);

        $this->assertSame([], $problems, "Does not match {$schema}.json");
    }

    private function checkAgainst(array $schema, mixed $value, string $path, array &$problems): void
    {
        $type = $schema['type'] ?? null;
        $ok = match ($type) {
            'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            null => true,
            default => true,
        };
        if (! $ok) {
            $problems[] = "{$path}: not {$type}";

            return;
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            $problems[] = "{$path}: not one of ".implode(', ', $schema['enum']);
        }
        if (is_string($value)) {
            if (isset($schema['maxLength']) && mb_strlen($value) > $schema['maxLength']) {
                $problems[] = "{$path}: longer than {$schema['maxLength']}";
            }
            if (isset($schema['pattern']) && ! preg_match('/'.str_replace('/', '\/', $schema['pattern']).'/u', $value)) {
                $problems[] = "{$path}: does not match {$schema['pattern']}";
            }
        }
        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && $value < $schema['minimum']) {
                $problems[] = "{$path}: below {$schema['minimum']}";
            }
            if (isset($schema['maximum']) && $value > $schema['maximum']) {
                $problems[] = "{$path}: above {$schema['maximum']}";
            }
        }
        if ($type === 'object') {
            foreach ($schema['required'] ?? [] as $key) {
                if (! array_key_exists($key, $value)) {
                    $problems[] = "{$path}.{$key}: missing";
                }
            }
            foreach ($value as $key => $item) {
                if (isset($schema['properties'][$key])) {
                    $this->checkAgainst($schema['properties'][$key], $item, "{$path}.{$key}", $problems);
                } elseif (($schema['additionalProperties'] ?? true) === false) {
                    $problems[] = "{$path}.{$key}: not allowed";
                }
            }
        }
        if ($type === 'array' && isset($schema['items']) && is_array($schema['items'])) {
            foreach ($value as $i => $item) {
                $this->checkAgainst($schema['items'], $item, "{$path}[{$i}]", $problems);
            }
        }
    }
}
