<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImageService
{
    public static function makeThumb(string $path, int $width, ?int $height = null)
    {
        // Se o arquivo não existe no bucket
        if (! Uploads::exists($path)) {
            return asset(Uploads::PLACEHOLDER);
        }

        $fileName = 'thumbs/'.md5($path.$width.$height).'.jpg';

        if (Uploads::exists($fileName)) {
            return Uploads::disk()->url($fileName);
        }

        // Lê arquivo binário do bucket
        $original = Uploads::disk()->get($path);

        // Inicializa o Intervention v3
        $manager = new ImageManager(new Driver);

        // Carrega imagem (binário)
        $image = $manager->read($original);

        // Redimensiona
        if ($height) {
            $image = $image->scale($width, $height);
        } else {
            // Mantém proporção
            $image = $image->scale($width);
        }

        // Gera o binário JPEG
        $binary = $image->toJpeg(85);

        // Salva thumb no bucket
        Uploads::put($fileName, $binary);

        // Retorna a URL pública
        return Uploads::disk()->url($fileName);
    }

    public static function storeWebp(UploadedFile|TemporaryUploadedFile $file, string $folder, int $maxWidth = 1600, int $quality = 82): string
    {
        $manager = new ImageManager(new Driver);
        $image = $manager->read($file->getRealPath())
            ->scale(width: $maxWidth);

        $filename = trim($folder, '/').'/'.Str::uuid().'.webp';

        Uploads::put($filename, (string) $image->toWebp($quality));

        return $filename;
    }
}
