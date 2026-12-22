<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MenuQrCodeService
{
    public function publicUrl(): string
    {
        return (string) config('restaurant.menu_public_url');
    }

    public function supportsPng(): bool
    {
        return extension_loaded('imagick');
    }

    public function generateSvg(int $size = 320): string
    {
        return (string) QrCode::format('svg')
            ->size($size)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($this->publicUrl());
    }

    public function generatePng(int $size = 1000): string
    {
        if (! $this->supportsPng()) {
            throw new RuntimeException('PNG QR code generation requires the imagick PHP extension.');
        }

        return (string) QrCode::format('png')
            ->size($size)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($this->publicUrl());
    }

    public function filename(string $extension): string
    {
        $slug = Str::slug((string) config('restaurant.name', 'amahoro-restaurant'));

        return "{$slug}-menu-qr.{$extension}";
    }
}
