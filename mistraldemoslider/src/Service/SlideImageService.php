<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Service;

use PrestaShop\Module\Mistraldemoslider\Exception\InvalidImageException;

/**
 * Traitement des images de slides.
 *
 * Règles appliquées :
 *  - upload local uniquement, JPEG ou PNG, 5 Mio max ;
 *  - chaque axe entre 1 et 4096 px, au plus 8 000 000 pixels au total ;
 *  - vérification de l'état de l'upload, de la taille réelle, du type détecté
 *    par Fileinfo, des dimensions (getimagesize, avant décodage complet) puis
 *    du décodage complet via GD ;
 *  - re-encodage systématique avec GD dans le format validé (transparence PNG
 *    préservée) ; le fichier original n'est jamais conservé tel quel ;
 *  - nom de fichier aléatoire généré côté serveur, extension choisie côté
 *    serveur, stockage hors de la racine web servie uniquement par le
 *    contrôleur du module ;
 *  - budget mémoire vérifié avant décodage.
 */
final class SlideImageService
{
    public const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 Mio
    public const MAX_DIMENSION = 4096;
    public const MAX_PIXELS = 8000000;

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public static function storageBaseDir(): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/mistraldemoslider';
    }

    public static function createStorageDir(): bool
    {
        $base = self::storageBaseDir();
        if (!is_dir($base) && !@mkdir($base, 0750, true) && !is_dir($base)) {
            return false;
        }
        // Protection minimale si le répertoire est malgré tout exposé.
        $guard = $base . '/index.php';
        if (!file_exists($guard)) {
            @file_put_contents($guard, "<?php\nhttp_response_code(403);\nexit;\n");
        }

        return is_dir($base);
    }

    public static function removeStorageDir(): void
    {
        $base = self::storageBaseDir();
        if (!is_dir($base)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if ($file->isDir()) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($base);
    }

    public static function shopDir(int $idShop): string
    {
        return self::storageBaseDir() . '/' . $idShop;
    }

    /**
     * Valide un upload et produit une image réencodée (GD) dans un fichier
     * temporaire du stockage. Le fichier temporaire doit être « finalisé »
     * (finalize) après succès de l'écriture en base, ou supprimé sinon.
     *
     * @param array<string, mixed> $file entrée $_FILES
     *
     * @return array{tmp_path: string, mime: string, width: int, height: int}
     *
     * @throws InvalidImageException
     */
    public function processUpload(array $file, int $idShop): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidImageException('upload_error_' . $error);
        }
        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new InvalidImageException('upload_not_post');
        }
        $size = (int) ($file['size'] ?? 0);
        $realSize = filesize($tmpName);
        if ($realSize === false || $realSize > self::MAX_FILE_SIZE || $size > self::MAX_FILE_SIZE) {
            throw new InvalidImageException('file_too_large');
        }

        // Type détecté par Fileinfo (contenu réel, pas le nom navigateur).
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        if (!is_string($mime) || !isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidImageException('mime_not_allowed');
        }

        // Dimensions lues dans l'en-tête, avant décodage complet.
        $info = @getimagesize($tmpName);
        if ($info === false) {
            throw new InvalidImageException('not_an_image');
        }
        [$width, $height] = $info;
        $width = (int) $width;
        $height = (int) $height;
        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new InvalidImageException('dimensions_out_of_range');
        }
        if ($width * $height > self::MAX_PIXELS) {
            throw new InvalidImageException('too_many_pixels');
        }
        // Cohérence entre le type Fileinfo et le type détecté par getimagesize.
        $expectedMime = image_type_to_mime_type((int) $info[2]);
        if ($expectedMime !== $mime) {
            throw new InvalidImageException('mime_mismatch');
        }

        // Budget mémoire avant décodage complet (~4 octets/px décodé + tampons).
        $required = $width * $height * 4 * 6;
        $limit = self::memoryLimitBytes();
        if ($limit !== null && (memory_get_usage(true) + $required) > $limit) {
            throw new InvalidImageException('not_enough_memory');
        }

        // Décodage complet avec GD ; le résultat du décodage est vérifié.
        $contents = @file_get_contents($tmpName);
        if ($contents === false || $contents === '') {
            throw new InvalidImageException('unreadable');
        }
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw new InvalidImageException('decode_failed');
        }
        if (imagesx($image) !== $width || imagesy($image) !== $height) {
            imagedestroy($image);
            throw new InvalidImageException('decode_mismatch');
        }

        // Re-encodage dans le format validé, transparence PNG préservée.
        $shopDir = self::shopDir($idShop);
        if (!is_dir($shopDir) && !@mkdir($shopDir, 0750, true) && !is_dir($shopDir)) {
            imagedestroy($image);
            throw new InvalidImageException('storage_unavailable');
        }
        $tmpOut = $shopDir . '/tmp_' . bin2hex(random_bytes(16));
        if ($mime === 'image/png') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagepng($image, $tmpOut, 6);
        } else {
            $ok = imagejpeg($image, $tmpOut, 90);
        }
        imagedestroy($image);
        if (!$ok || !is_file($tmpOut)) {
            @unlink($tmpOut);
            throw new InvalidImageException('reencode_failed');
        }
        @chmod($tmpOut, 0640);

        return [
            'tmp_path' => $tmpOut,
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Nom de fichier final aléatoire, généré côté serveur (extension choisie
     * d'après le type validé, jamais d'après le nom fourni par le navigateur).
     */
    public function generateFilename(string $mime): string
    {
        $extension = self::ALLOWED_MIMES[$mime] ?? 'bin';

        return bin2hex(random_bytes(16)) . '.' . $extension;
    }

    /**
     * Déplace le fichier temporaire réencodé vers son nom final.
     */
    public function finalizeTo(string $tmpPath, int $idShop, string $finalName): void
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $finalName) !== 1) {
            throw new InvalidImageException('bad_filename');
        }
        $finalPath = self::shopDir($idShop) . '/' . $finalName;
        if (!@rename($tmpPath, $finalPath)) {
            throw new InvalidImageException('move_failed');
        }
        @chmod($finalPath, 0640);
    }

    public function discardTemp(string $tmpPath): void
    {
        if (is_string($tmpPath) && $tmpPath !== '' && is_file($tmpPath)) {
            @unlink($tmpPath);
        }
    }

    /**
     * Supprime le fichier image d'une slide (sans toucher aux autres).
     */
    public function deleteImage(int $idShop, string $filename): void
    {
        if ($filename === '' || preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $filename) !== 1) {
            return;
        }
        $path = self::shopDir($idShop) . '/' . $filename;
        $real = realpath($path);
        $base = realpath(self::shopDir($idShop));
        if ($real !== false && $base !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real)) {
            @unlink($real);
        }
    }

    /**
     * Chemin absolu résolu côté serveur pour une slide (jamais à partir d'un
     * nom fourni par le navigateur).
     */
    public function resolvePath(int $idShop, string $filename): ?string
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $filename) !== 1) {
            return null;
        }
        $path = self::shopDir($idShop) . '/' . $filename;
        $real = realpath($path);
        $base = realpath(self::shopDir($idShop));
        if ($real === false || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return null;
        }

        return $real;
    }

    public function mimeForFilename(string $filename): string
    {
        return str_ends_with($filename, '.png') ? 'image/png' : 'image/jpeg';
    }

    private static function memoryLimitBytes(): ?int
    {
        $limit = ini_get('memory_limit');
        if ($limit === false || $limit === '' || $limit === '-1') {
            return null;
        }
        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;
        $mult = match ($unit) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };

        return $value * $mult;
    }
}
