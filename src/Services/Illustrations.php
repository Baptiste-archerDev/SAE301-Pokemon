<?php
declare(strict_types=1);

final class Illustrations
{
    private const DOSSIER = __DIR__ . '/../../public/assets/images';

    public static function liste(string $type): array
    {
        $choix = [];
        foreach ([$type, 'imports'] as $dossier) {
            foreach (glob(self::DOSSIER . '/' . $dossier . '/*.webp') ?: [] as $fichier) {
                if (!preg_match('/-(640|960)\.webp$/', $fichier)) {
                    $choix[] = '/assets/images/' . $dossier . '/' . basename($fichier);
                }
            }
        }
        return $choix;
    }

    public static function verifier(mixed $chemin, string $type): string
    {
        if (!in_array($chemin, self::liste($type), true)) {
            throw new ErreurSite('Sélectionne une image disponible dans la bibliothèque.');
        }
        return $chemin;
    }

    public static function importer(?array $fichier): string
    {
        if (!$fichier || !is_string($fichier['tmp_name'] ?? null) || $fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])
            || $fichier['size'] > 2 * 1024 * 1024) {
            throw new ErreurSite('Sélectionne une image WebP de 2 Mo maximum.');
        }
        $source = $fichier['tmp_name'];
        $mesures = @getimagesize($source);
        if (!$mesures || $mesures[2] !== IMAGETYPE_WEBP || $mesures[0] * $mesures[1] > 6000000) {
            throw new ErreurSite('Format attendu : WebP fixe de 6 millions de pixels maximum.');
        }
        // On réencode les pixels pour ne jamais servir le contenu brut ni le nom reçu.
        if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
            throw new ErreurSite('Active GD avec WebP pour importer une image.', 503);
        }
        $image = @imagecreatefromwebp($source);
        if (!$image) {
            throw new ErreurSite('Ce WebP ne peut pas être lu. Utilise une image fixe.');
        }
        // Le dossier peut manquer sur une nouvelle installation.
        $dossier = self::DOSSIER . '/imports';
        if (!is_dir($dossier) && !@mkdir($dossier, 0755) && !is_dir($dossier)) {
            throw new ErreurSite('Impossible de créer le dossier des illustrations.', 500);
        }
        $nom = bin2hex(random_bytes(16)) . '.webp';
        $chemin = self::DOSSIER . '/imports/' . $nom;
        imagesavealpha($image, true);
        if (!@imagewebp($image, $chemin, 90) || !is_file($chemin) || filesize($chemin) === 0) {
            throw new ErreurSite('Impossible d’écrire dans le dossier des illustrations.', 500);
        }
        return '/assets/images/imports/' . $nom;
    }
}
