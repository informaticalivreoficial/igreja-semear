<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Ponto único de acesso aos uploads públicos (disco "public", que em
 * produção é o bucket R2).
 *
 * No R2 cada Storage::exists() é uma requisição HTTP (~200ms), então as
 * checagens de existência passam por cache. O caminho guardado no banco é
 * sempre relativo ("slides/abc.webp"); a pasta do site no bucket
 * (R2_ROOT) é aplicada pelo próprio disco.
 */
class Uploads
{
    public const DISK = 'public';

    /** Imagem usada quando o arquivo não existe. */
    public const PLACEHOLDER = 'theme/images/image.jpg';

    private const TTL = 604800; // 7 dias

    public static function disk()
    {
        return Storage::disk(self::DISK);
    }

    /**
     * O arquivo existe no disco? (cacheado)
     */
    public static function exists(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        return (bool) Cache::remember(self::cacheKey($path), self::TTL, fn () => self::disk()->exists($path));
    }

    /**
     * URL pública do arquivo. Se ele não existir, devolve o placeholder.
     */
    public static function url(?string $path, ?string $fallback = null): string
    {
        if (! self::exists($path)) {
            return $fallback ?? asset(self::PLACEHOLDER);
        }

        return self::disk()->url($path);
    }

    /**
     * URL pública sem checar se o arquivo existe (usar quando já se sabe
     * que ele está lá, como em previews logo após o upload).
     */
    public static function urlOrNull(?string $path): ?string
    {
        return empty($path) ? null : self::disk()->url($path);
    }

    /**
     * Grava o conteúdo e garante que o arquivo foi para o bucket.
     */
    public static function put(string $path, mixed $contents): void
    {
        self::forget($path);

        if (! self::disk()->put($path, $contents)) {
            throw new RuntimeException("Não foi possível salvar o arquivo [{$path}] no disco [".self::DISK.'].');
        }

        self::forget($path);
    }

    /**
     * Salva um upload em $folder com nome único e devolve o caminho.
     */
    public static function store(UploadedFile $file, string $folder): string
    {
        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
        $path = trim($folder, '/').'/'.Str::uuid().'.'.strtolower($extension);

        self::forget($path);

        if (! self::disk()->putFileAs(trim($folder, '/'), $file, basename($path))) {
            throw new RuntimeException("Não foi possível salvar o arquivo [{$path}] no disco [".self::DISK.'].');
        }

        self::forget($path);

        return $path;
    }

    /**
     * Remove o arquivo (sem erro se não existir).
     */
    public static function delete(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        self::disk()->delete($path);
        self::forget($path);
    }

    /**
     * Grava no cache o resultado de uma checagem já feita.
     */
    public static function markExists(string $path, bool $exists): void
    {
        Cache::put(self::cacheKey($path), $exists, self::TTL);
    }

    /**
     * Descarta o resultado cacheado de exists() para este caminho.
     */
    public static function forget(?string $path): void
    {
        if (! empty($path)) {
            Cache::forget(self::cacheKey($path));
        }
    }

    private static function cacheKey(string $path): string
    {
        return 'uploads:exists:'.self::DISK.':'.sha1($path);
    }
}
