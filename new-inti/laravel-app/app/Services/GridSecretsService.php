<?php

namespace App\Services;

use RuntimeException;

class GridSecretsService
{
    /**
     * Load DataForSEO and Google Static Maps credentials from secrets.env or .env.
     *
     * @return array{DFS_LOGIN?: string, DFS_PASSWORD?: string, GMAPS_KEY?: string}
     */
    public function all(): array
    {
        $fromEnv = array_filter([
            'DFS_LOGIN' => config('grids.credentials.DFS_LOGIN') ?: env('DFS_LOGIN'),
            'DFS_PASSWORD' => config('grids.credentials.DFS_PASSWORD') ?: env('DFS_PASSWORD'),
            'GMAPS_KEY' => config('grids.credentials.GMAPS_KEY') ?: env('GMAPS_KEY'),
        ], static fn ($v) => is_string($v) && $v !== '');

        if (count($fromEnv) === 3) {
            return $fromEnv;
        }

        $candidates = array_filter([
            config('grids.secrets_path'),
            base_path('secrets.env'),
            base_path('../secrets.env'),
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && is_file($path)) {
                $parsed = $this->parseEnvFile($path);
                $merged = array_merge($parsed, $fromEnv);
                if (! empty($merged)) {
                    return $merged;
                }
            }
        }

        if (! empty($fromEnv)) {
            return $fromEnv;
        }

        throw new RuntimeException(
            'secrets.env not found. Copy secrets.env.example to secrets.env (DFS_LOGIN, DFS_PASSWORD, GMAPS_KEY) or set them in .env.'
        );
    }

    public function get(string $key): string
    {
        $secrets = $this->all();

        if (empty($secrets[$key])) {
            throw new RuntimeException("Missing credential key '{$key}' in secrets.env or .env.");
        }

        return $secrets[$key];
    }

    public function has(string $key): bool
    {
        try {
            $secrets = $this->all();

            return ! empty($secrets[$key]);
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * @return array<string, string>
     */
    private function parseEnvFile(string $path): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $result = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $k = trim($k);
            $v = trim($v);
            if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                $v = substr($v, 1, -1);
            }
            if ($k !== '' && $v !== '') {
                $result[$k] = $v;
            }
        }

        return $result;
    }
}

