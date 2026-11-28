<?php
/**
 * Construit dist/mistral-demo-slider.zip à partir du dossier mistraldemoslider/
 * du repo. Usage depuis la racine du repo : php tools/build_zip.php
 *
 * - chemins d'archive en séparateurs / (POSIX), la racine de l'archive est
 *   le dossier du module (mistraldemoslider/...) ;
 * - exclut .git et tout fichier de cache ;
 * - reproductible : le zip ne dépend que du contenu du repo.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$moduleDir = $root . '/mistraldemoslider';
$distDir = $root . '/dist';
$zipPath = $distDir . '/mistral-demo-slider.zip';

if (!is_dir($moduleDir)) {
    fwrite(STDERR, "Dossier module introuvable: $moduleDir\n");
    exit(1);
}
if (!is_dir($distDir) && !mkdir($distDir, 0755, true) && !is_dir($distDir)) {
    fwrite(STDERR, "Impossible de créer $distDir\n");
    exit(1);
}

if (file_exists($zipPath)) {
    unlink($zipPath);
}

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Impossible de créer $zipPath\n");
    exit(1);
}

$excludedDirs = ['.git', '.github', '.idea', '.vscode', 'node_modules'];
$count = 0;
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($moduleDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($iterator as $file) {
    $pathname = $file->getPathname();
    $relative = substr($pathname, strlen($root) + 1);
    $relative = str_replace('\\', '/', $relative);
    $parts = explode('/', $relative);
    if (array_intersect($excludedDirs, $parts) !== []) {
        continue;
    }
    if ($file->isDir()) {
        continue;
    }
    $zip->addFile($pathname, $relative);
    $count++;
}
$zip->close();

echo "Zip généré: $zipPath ($count fichiers)\n";
