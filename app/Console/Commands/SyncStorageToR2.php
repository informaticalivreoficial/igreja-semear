<?php

namespace App\Console\Commands;

use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;

class SyncStorageToR2 extends Command
{
    protected $signature = 'storage:sync-r2
                            {--dry-run : Apenas lista o que seria enviado}
                            {--force : Reenvia também os arquivos que já existem no bucket}';

    protected $description = 'Envia os arquivos de storage/app/public que ainda não estão no bucket R2';

    public function handle()
    {
        $r2 = Storage::disk('public');

        if (config('filesystems.disks.public.driver') !== 's3') {
            $this->error('O disco "public" não está apontando para o R2 (R2_BUCKET / R2_ACCESS_KEY_ID vazios?).');

            return Command::FAILURE;
        }

        $source = storage_path('app/public');

        if (! is_dir($source)) {
            $this->error("Diretório não encontrado: {$source}");

            return Command::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        // Pastas que são só cache/temporários locais e não devem ir ao bucket.
        $ignore = ['livewire-tmp', 'cache'];

        $files = Finder::create()
            ->files()
            ->ignoreDotFiles(false)
            ->in($source)
            ->exclude($ignore);

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            if (str_starts_with($path, '.')) {
                continue;
            }

            if (! $force && $r2->exists($path)) {
                Uploads::markExists($path, true);
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $this->line("enviaria: {$path}");
                $sent++;

                continue;
            }

            $handle = fopen($file->getRealPath(), 'r');

            try {
                $ok = $r2->put($path, $handle);
            } finally {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }

            if ($ok) {
                Uploads::markExists($path, true);
                $sent++;
                $this->line("enviado: {$path}");
            } else {
                $failed++;
                $this->error("falhou: {$path}");
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Simulação: ' : '')."{$sent} enviado(s), {$skipped} já existia(m), {$failed} falha(s).");

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
