<?php

namespace Tests\Feature;

use App\Models\Config;
use App\Services\Sitemap\SitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private ?string $backup = null;

    protected function setUp(): void
    {
        parent::setUp();

        $file = public_path('sitemap.xml');
        $this->backup = file_exists($file) ? file_get_contents($file) : null;
    }

    protected function tearDown(): void
    {
        $file = public_path('sitemap.xml');

        if ($this->backup === null) {
            @unlink($file);
        } else {
            file_put_contents($file, $this->backup);
        }

        parent::tearDown();
    }

    public function test_comando_gera_o_arquivo_com_as_rotas_reais(): void
    {
        // Regressão: o comando referenciava rotas inexistentes (web.privacy,
        // web.blog.show...) e estourava RouteNotFoundException no cron.
        $this->artisan('sitemap:generate')->assertExitCode(0);

        $xml = file_get_contents(public_path('sitemap.xml'));

        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString(url('/ministerios'), $xml);
        $this->assertStringContainsString(url('/blog'), $xml);
    }

    public function test_o_servico_nao_usa_urls_fixas_erradas(): void
    {
        $xml = app(SitemapService::class)->build();

        $this->assertStringContainsString(url('/doacoes'), $xml);
        $this->assertStringNotContainsString('/pagina/doacoes', $xml);
    }

    public function test_rota_sitemap_responde_xml(): void
    {
        $this->get('/sitemap')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml');
    }

    public function test_sitemap_continua_acessivel_no_modo_manutencao(): void
    {
        Config::create([
            'app_name' => 'Semear',
            'template' => 'default',
            'maintenance_mode' => true,
        ]);

        // A home redireciona, mas o sitemap (metadado de SEO) segue no ar.
        $this->get('/')->assertRedirect(route('web.manutencao'));
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    }
}
