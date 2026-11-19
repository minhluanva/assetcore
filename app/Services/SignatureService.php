<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class SignatureService
{
    public function storeForUser(User $user, string $signature, bool $saveAsDefault = true): string
    {
        if (trim($signature) === '') {
            throw new InvalidArgumentException('Signature data is empty.');
        }

        if ($this->isStoredSignaturePath($signature)) {
            return $signature;
        }

        [$bytes, $extension] = $this->decodeSignature($signature);
        $directory = 'signatures/' . $this->employeeKey($user);
        $disk = Storage::disk('public');

        foreach ($disk->files($directory) as $existingPath) {
            if (hash('sha256', $disk->get($existingPath)) === hash('sha256', $bytes)) {
                $this->syncUserDefault($user, $existingPath, $saveAsDefault);
                return $existingPath;
            }
        }

        $version = $this->nextVersion($directory);
        $path = "{$directory}/v{$version}.{$extension}";

        $disk->put($path, $bytes);
        $this->syncUserDefault($user, $path, $saveAsDefault);

        return $path;
    }

    public function toDataUri(?string $signature): ?string
    {
        if (! $signature) {
            return null;
        }

        if (str_starts_with($signature, 'data:image/')) {
            return $signature;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($signature)) {
            return null;
        }

        $mime = $disk->mimeType($signature) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($disk->get($signature));
    }

    protected function decodeSignature(string $signature): array
    {
        if (preg_match('/^data:image\/(?P<type>[a-zA-Z0-9.+-]+);base64,(?P<data>.+)$/', $signature, $matches)) {
            $bytes = base64_decode($matches['data'], true);

            if ($bytes === false) {
                throw new InvalidArgumentException('Invalid base64 signature data.');
            }

            return [$bytes, $this->normalizeExtension($matches['type'])];
        }

        $disk = Storage::disk('public');

        if ($disk->exists($signature)) {
            return [
                $disk->get($signature),
                $this->normalizeExtension(pathinfo($signature, PATHINFO_EXTENSION) ?: 'png'),
            ];
        }

        if (is_file($signature)) {
            return [
                file_get_contents($signature),
                $this->normalizeExtension(pathinfo($signature, PATHINFO_EXTENSION) ?: 'png'),
            ];
        }

        throw new InvalidArgumentException('Unsupported signature input.');
    }

    protected function employeeKey(User $user): string
    {
        $key = (string) ($user->manv ?: $user->id);
        $key = preg_replace('/[^A-Za-z0-9_-]/', '', $key);

        return $key ?: (string) $user->id;
    }

    protected function nextVersion(string $directory): int
    {
        $versions = collect(Storage::disk('public')->files($directory))
            ->map(function (string $path) {
                preg_match('/\/v(?P<version>\d+)\.[^.]+$/', $path, $matches);

                return isset($matches['version']) ? (int) $matches['version'] : 0;
            });

        return $versions->max() + 1;
    }

    protected function syncUserDefault(User $user, string $path, bool $saveAsDefault): void
    {
        preg_match('/\/v(?P<version>\d+)\.[^.]+$/', $path, $matches);
        $version = isset($matches['version']) ? (int) $matches['version'] : null;

        $updates = ['default_signature_version' => $version];

        if ($saveAsDefault) {
            $updates['default_signature'] = $path;
        }

        $user->forceFill($updates)->save();
    }

    protected function isStoredSignaturePath(string $signature): bool
    {
        return str_starts_with($signature, 'signatures/')
            && Storage::disk('public')->exists($signature);
    }

    protected function normalizeExtension(string $extension): string
    {
        $extension = strtolower($extension);

        return match ($extension) {
            'jpeg', 'jpg' => 'jpg',
            'svg+xml' => 'svg',
            default => preg_replace('/[^a-z0-9]/', '', $extension) ?: 'png',
        };
    }
}
