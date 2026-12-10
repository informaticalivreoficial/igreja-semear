<?php

namespace App\Services\Sitemap;

use App\Models\Post;
use Carbon\Carbon;

class SitemapService
{
    public function build(): string
    {
        // URLs montadas pelas rotas nomeadas para o sitemap não sair do ar
        // quando alguma página muda de caminho.
        $items = [
            [route('web.home'), Carbon::now()->toDateString(), 'daily', '1.0'],
            [route('web.ministerios'), null, 'monthly', '0.8'],
            [route('web.eventos'), null, 'weekly', '0.7'],
            [route('web.blog.artigos'), null, 'daily', '0.9'],
            [route('web.noticias'), null, 'daily', '0.9'],
            [route('web.cultos'), null, 'daily', '0.7'],
            [route('web.pregacoes'), null, 'daily', '0.7'],
            [route('web.pedido-oracao'), null, 'monthly', '0.6'],
            [route('web.doacoes'), null, 'monthly', '0.6'],
            [route('web.atendimento'), null, 'monthly', '0.5'],
            [route('web.politica'), null, 'yearly', '0.3'],
        ];

        $posts = Post::where('status', 1)
            ->whereIn('type', ['artigo', 'noticia', 'pagina'])
            ->get();

        foreach ($posts as $post) {
            [$route, $freq, $priority] = match ($post->type) {
                'noticia' => ['web.noticia', 'daily', '0.7'],
                'pagina' => ['web.pagina', 'monthly', '0.8'],
                default => ['web.blog.artigo', 'weekly', '0.7'],
            };

            $items[] = [
                route($route, ['slug' => $post->slug]),
                optional($post->publish_at)->toDateString(),
                $freq,
                $priority,
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($items as [$loc, $lastmod, $freq, $priority]) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            if ($lastmod) {
                $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            }
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>{$priority}</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }

    public function generateFile(): string
    {
        $xml = $this->build();

        file_put_contents(public_path('sitemap.xml'), $xml);

        return $xml;
    }
}