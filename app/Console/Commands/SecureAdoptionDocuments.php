<?php

namespace App\Console\Commands;

use App\Models\Adoption;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureAdoptionDocuments extends Command
{
    protected $signature = 'adoptions:secure-documents {--dry-run : Report legacy public documents without moving them}';

    protected $description = 'Move existing adoption documents from public storage to private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $counts = ['moved' => 0, 'already_private' => 0, 'missing' => 0, 'failed' => 0];

        Adoption::query()->select(['id', 'document_path'])->chunkById(100, function ($adoptions) use ($public, $private, &$counts) {
            foreach ($adoptions as $adoption) {
                $paths = json_decode((string) $adoption->document_path, true);
                if (! is_array($paths) || ! array_is_list($paths)) {
                    continue;
                }

                foreach ($paths as $path) {
                    if (! is_string($path)
                        || preg_match('/\\Aadoption-documents\\/[A-Za-z0-9]{40}\\.(?:pdf|jpe?g|png)\\z/i', $path) !== 1) {
                        continue;
                    }
                    if ($private->exists($path)) {
                        $counts['already_private']++;
                        continue;
                    }
                    if (! $public->exists($path)) {
                        $counts['missing']++;
                        continue;
                    }
                    if ($this->option('dry-run')) {
                        $counts['moved']++;
                        continue;
                    }

                    $stream = $public->readStream($path);
                    if ($stream === false) {
                        $counts['failed']++;
                        continue;
                    }

                    try {
                        $copied = $private->writeStream($path, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }

                    if ($copied && $private->exists($path) && $public->delete($path)) {
                        $counts['moved']++;
                    } else {
                        $counts['failed']++;
                    }
                }
            }
        });

        $this->table(['Result', 'Files'], collect($counts)->map(fn ($count, $label) => [$label, $count])->values()->all());

        return $counts['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
