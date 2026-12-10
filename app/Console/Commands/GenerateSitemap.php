<?php

namespace App\Console\Commands;

use App\Services\Sitemap\SitemapService;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Gera o sitemap.xml do site';

    public function handle(SitemapService $sitemap)
    {
        $this->info('Gerando sitemap...');

        $xml = $sitemap->generateFile();

        $this->info('Sitemap gerado com sucesso em: '.public_path('sitemap.xml'));
        $this->line(substr_count($xml, '<url>').' URLs.');

        return Command::SUCCESS;
    }
}
