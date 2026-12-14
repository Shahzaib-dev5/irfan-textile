<?php

namespace App\Modules\Core\Services;

use App\Models\CompanySetting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

class CompanyBranding
{
    public const ICON = 'branding/ib-fashion-icon.png';

    public function webUrl(): string
    {
        $attributes = request()->attributes;
        if (! $attributes->has(self::class)) {
            $path = $this->path();
            $attributes->set(self::class, $path
                ? route('core.branding.logo', ['v' => hash('sha256', $path)])
                : asset(self::ICON));
        }

        return $attributes->get(self::class);
    }

    /** @return array{bytes: string, mime: string}|null */
    public function uploadedImage(): ?array
    {
        $path = $this->path();
        $disk = Storage::disk('local');
        if (! $path || ! $disk->exists($path) || $disk->size($path) > 2097152) {
            return null;
        }
        $bytes = $disk->get($path);
        $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
        if (! $info || $info[0] > 4096 || $info[1] > 4096 || ! in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return ['bytes' => $bytes, 'mime' => $info['mime']];
    }

    public function documentLogo(): ?string
    {
        $image = $this->uploadedImage();
        if ($image && $image['mime'] === 'image/webp') {
            // Dompdf needs a PNG when the uploaded image is WebP.
            $decoded = function_exists('imagecreatefromstring') ? @imagecreatefromstring($image['bytes']) : false;
            $image = null;
            if ($decoded) {
                ob_start();
                $written = imagepng($decoded);
                $png = ob_get_clean();
                if ($written) {
                    $image = ['bytes' => $png, 'mime' => 'image/png'];
                }
            }
        }
        if ($image && ($image['mime'] === 'image/jpeg' || function_exists('imagecreatefromstring'))) {
            return 'data:'.$image['mime'].';base64,'.base64_encode($image['bytes']);
        }

        $fallback = public_path('branding/ib-fashion-logo.png');

        return is_file($fallback) ? 'data:image/png;base64,'.base64_encode(file_get_contents($fallback)) : null;
    }

    private function path(): ?string
    {
        try {
            $path = CompanySetting::where('setting_key', 'company.logo')->first()?->value_json['path'] ?? null;
        } catch (QueryException) {
            // The error page can still show the default artwork if the database is unavailable.
            return null;
        }

        return is_string($path) && preg_match('#^company/branding/[A-Za-z0-9][A-Za-z0-9._-]*$#D', $path) ? $path : null;
    }
}
