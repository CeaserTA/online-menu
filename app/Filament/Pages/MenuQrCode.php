<?php

namespace App\Filament\Pages;

use App\Services\MenuQrCodeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MenuQrCode extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $navigationLabel = 'QR Code';

    protected static ?string $title = 'Menu QR Code';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.menu-qr-code';

    public function getMenuPublicUrl(): string
    {
        return app(MenuQrCodeService::class)->publicUrl();
    }

    public function getQrSvg(): string
    {
        return app(MenuQrCodeService::class)->generateSvg(280);
    }

    public function supportsPng(): bool
    {
        return app(MenuQrCodeService::class)->supportsPng();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSvg')
                ->label('Download SVG')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (): StreamedResponse {
                    $service = app(MenuQrCodeService::class);
                    $svg = $service->generateSvg(1000);

                    return response()->streamDownload(
                        static function () use ($svg): void {
                            echo $svg;
                        },
                        $service->filename('svg'),
                        ['Content-Type' => 'image/svg+xml; charset=UTF-8'],
                    );
                }),

            Action::make('downloadPng')
                ->label('Download PNG')
                ->icon(Heroicon::OutlinedPhoto)
                ->color('gray')
                ->visible(fn (): bool => app(MenuQrCodeService::class)->supportsPng())
                ->action(function (): StreamedResponse {
                    $service = app(MenuQrCodeService::class);

                    abort_unless($service->supportsPng(), 404);

                    $png = $service->generatePng(1000);

                    return response()->streamDownload(
                        static function () use ($png): void {
                            echo $png;
                        },
                        $service->filename('png'),
                        ['Content-Type' => 'image/png'],
                    );
                }),
        ];
    }
}
