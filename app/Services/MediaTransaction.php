<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MediaTransaction
{
    private array $created = [];

    private array $obsolete = [];

    public function run(Closure $operation): mixed
    {
        $committed = false;
        try {
            return DB::transaction(function () use ($operation, &$committed) {
                $result = $operation($this);
                $obsolete = $this->obsolete;
                DB::afterCommit(function () use ($obsolete, &$committed) {
                    $committed = true;
                    $this->deleteFiles($obsolete);
                });

                return $result;
            });
        } catch (Throwable $exception) {
            if (! $committed) {
                $this->deleteFiles($this->created);
            }
            throw $exception;
        }
    }

    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');
        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }
        $this->created[] = $path;

        return $path;
    }

    public function deleteAfterCommit(?string $path): void
    {
        if ($path) {
            $this->obsolete[] = $path;
        }
    }

    private function deleteFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! preg_match('#\A(?:avatars|categories|services|products/(?:covers|brochures|gallery))/[^/\\\\]+\z#', $path)
                || str_contains($path, '..')) {
                Log::warning('Skipped media deletion outside the managed upload directories.');

                continue;
            }
            try {
                if (! Storage::disk('public')->delete($path)) {
                    Log::warning('Media cleanup could not be completed.');
                }
            } catch (Throwable $exception) {
                Log::warning('Media cleanup could not be completed.', ['exception_type' => $exception::class]);
            }
        }
    }
}
