<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploader
{
    public function __construct(private string $uploadsDirectory)
    {
    }

    // Enregistre le fichier et retourne son nouveau nom
    public function upload(UploadedFile $file, string $subDir): string
    {
        // Extension déduite du vrai contenu du fichier, pas du nom envoyé par le navigateur
        $extension = $file->guessExtension() ?: 'bin';

        // Nom aléatoire : impossible à deviner, sans virgule, sans collision
        $newName = bin2hex(random_bytes(16)) . '.' . $extension;

        $file->move($this->uploadsDirectory . '/' . $subDir, $newName);

        return $newName;
    }

    public function remove(string $fileName, string $subDir): void
    {
        // basename() empêche toute tentative de sortir du dossier (../)
        $path = $this->uploadsDirectory . '/' . $subDir . '/' . basename($fileName);

        if (is_file($path)) {
            unlink($path);
        }
    }
}