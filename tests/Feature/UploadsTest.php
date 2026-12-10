<?php

namespace Tests\Feature;

use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Uploads::DISK);
    }

    public function test_url_cai_no_placeholder_quando_o_arquivo_nao_existe(): void
    {
        $this->assertSame(asset(Uploads::PLACEHOLDER), Uploads::url('slides/inexistente.webp'));
        $this->assertSame(asset(Uploads::PLACEHOLDER), Uploads::url(null));
        $this->assertSame('https://exemplo.test/f.png', Uploads::url('', 'https://exemplo.test/f.png'));
    }

    public function test_url_usa_o_disco_quando_o_arquivo_existe(): void
    {
        Storage::disk(Uploads::DISK)->put('slides/foto.webp', 'conteudo');

        $this->assertTrue(Uploads::exists('slides/foto.webp'));
        $this->assertSame(Storage::disk(Uploads::DISK)->url('slides/foto.webp'), Uploads::url('slides/foto.webp'));
    }

    public function test_store_salva_com_nome_unico_e_extensao_original(): void
    {
        $path = Uploads::store(UploadedFile::fake()->image('capa.png'), 'ministries');

        $this->assertStringStartsWith('ministries/', $path);
        $this->assertStringEndsWith('.png', $path);
        Storage::disk(Uploads::DISK)->assertExists($path);
        $this->assertTrue(Uploads::exists($path));
    }

    public function test_delete_remove_o_arquivo_e_invalida_o_cache(): void
    {
        $path = Uploads::store(UploadedFile::fake()->image('foto.jpg'), 'users');

        Uploads::delete($path);

        Storage::disk(Uploads::DISK)->assertMissing($path);
        $this->assertFalse(Uploads::exists($path));
    }

    public function test_forget_forca_nova_checagem(): void
    {
        $this->assertFalse(Uploads::exists('posts/novo.webp'));

        // arquivo aparece no disco (upload externo) mas o cache ainda diz que não existe
        Storage::disk(Uploads::DISK)->put('posts/novo.webp', 'x');
        $this->assertFalse(Uploads::exists('posts/novo.webp'));

        Uploads::forget('posts/novo.webp');
        $this->assertTrue(Uploads::exists('posts/novo.webp'));
    }

    public function test_sync_aborta_quando_o_disco_public_nao_e_o_r2(): void
    {
        $this->artisan('storage:sync-r2')
            ->expectsOutputToContain('não está apontando para o R2')
            ->assertExitCode(1);
    }
}
