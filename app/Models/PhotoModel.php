<?php

class PhotoModel
{
    private const MAX_BYTES = 2097152;
    private const MAX_PIXELS = 25000000;
    private const MAX_SIDE = 1200;
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const NAME_RE = '/^[a-f0-9]{32}\.(jpg|png|webp)$/';

    private static function dir(): string
    {
        return __DIR__ . '/../Views/assets/uploads/places';
    }

    public static function url(?string $name): ?string
    {
        return $name !== null && preg_match(self::NAME_RE, $name) === 1 ? asset('uploads/places/' . $name) : null;
    }

    public static function fromRequest(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'La photo est trop volumineuse (2 Mo maximum).'];
        }
        $tmp = (string) ($f['tmp_name'] ?? '');
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            return [null, 'L’envoi de la photo a échoué. Réessayez.'];
        }
        return self::store($tmp);
    }

    private static function store(string $path): array
    {
        $size = @filesize($path);
        if ($size === false || $size <= 0) {
            return [null, 'Le fichier est vide.'];
        }
        if ($size > self::MAX_BYTES) {
            return [null, 'La photo est trop volumineuse (2 Mo maximum).'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!is_string($mime) || !isset(self::MIME[$mime])) {
            return [null, 'Format non accepté : JPG, PNG ou WebP uniquement.'];
        }
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            return [null, 'Ce fichier n’est pas une image valide.'];
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            return [null, 'Les dimensions de la photo sont trop grandes.'];
        }
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return [null, 'Impossible d’enregistrer la photo (dossier uploads non accessible en écriture).'];
        }

        $base = bin2hex(random_bytes(16));
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $img = @imagecreatefromstring((string) file_get_contents($path));
            if ($img === false) {
                return [null, 'Ce fichier n’est pas une image valide.'];
            }
            $w = imagesx($img);
            $h = imagesy($img);
            $canvas = imagecreatetruecolor($w, $h);
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $img, 0, 0, 0, 0, $w, $h);
            $max = max($w, $h);
            if ($max > self::MAX_SIDE) {
                $ratio = self::MAX_SIDE / $max;
                $scaled = imagescale($canvas, max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)));
                $canvas = $scaled !== false ? $scaled : $canvas;
            }
            $name = $base . '.jpg';
            if (!@imagejpeg($canvas, $dir . '/' . $name, 82)) {
                return [null, 'Impossible d’enregistrer la photo.'];
            }
        } else {
            $name = $base . '.' . self::MIME[$mime];
            if (!@copy($path, $dir . '/' . $name)) {
                return [null, 'Impossible d’enregistrer la photo.'];
            }
        }
        @chmod($dir . '/' . $name, 0644);
        return [$name, null];
    }

    public static function delete(?string $name): void
    {
        if ($name !== null && preg_match(self::NAME_RE, $name) === 1) {
            @unlink(self::dir() . '/' . $name);
        }
    }
}
