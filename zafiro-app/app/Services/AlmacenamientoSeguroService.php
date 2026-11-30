<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AlmacenamientoSeguroService
{
    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];
    private const TIPOS_MIME = ['image/jpeg', 'image/png', 'image/webp'];
    private const TAMANO_MAXIMO = 4 * 1024 * 1024;   // 4 MB en bytes

    // Revisa los 4 candados, guarda la imagen y devuelve su ruta (ejem. "insumos/uuid.jpg")
    public function guardarImagen(UploadedFile $archivo, string $carpeta, string $campo = 'imagen'): string
    {
        // C1: lista blanca de extensiones
        $extension = strtolower($archivo->getClientOriginalExtension());
        if (! in_array($extension, self::EXTENSIONES, true)) {
            throw ValidationException::withMessages([$campo => 'Solo se permiten imágenes JPG, PNG o WEBP.']);
        }

        // C2: tipo MIME real, leido del contenido del archivo
        if (! in_array($archivo->getMimeType(), self::TIPOS_MIME, true)) {
            throw ValidationException::withMessages([$campo => 'El archivo no es una imagen válida.']);
        }

        // C3: tamaño max de 4 MB
        if ($archivo->getSize() > self::TAMANO_MAXIMO) {
            throw ValidationException::withMessages([$campo => 'La imagen no puede pesar más de 4 MB.']);
        }

        // C4: nombre unico e irrepetible en una carpeta controlada
        $nombre = Str::uuid() . '.' . $extension;

        return $archivo->storeAs($carpeta, $nombre, 'public');
    }

    // Borra una imagen anterior al reemplazarla
    public function eliminar(?string $ruta): void
    {
        if ($ruta && Storage::disk('public')->exists($ruta)) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
