<?php

namespace App\Filament\Pages;

use App\Domain\Integrations\IntegrationReadiness;
use App\Filament\Resources\PaymentMethods\PaymentMethodResource;
use App\Filament\Resources\StoreLocations\StoreLocationResource;
use App\Filament\Resources\Wards\WardResource;
use App\Filament\Support\NavGroups;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class IntegrationsPage extends Page
{
    protected static ?string $title = 'Tích hợp';

    protected static ?string $navigationLabel = 'Tích hợp';

    protected static ?string $slug = 'tich-hop';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::OPERATIONS;

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected string $view = 'filament.pages.integrations';

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof User && $user->hasPermission('settings');
    }

    /** Where each thing shown here is changed; this page only reports the state of the server. @return list<array{label:string,url:?string}> */
    public function places(): array
    {
        $link = fn (string $label, string $class) => ['label' => $label, 'url' => $class::canViewAny() ? $class::getUrl() : null];

        return [
            ['label' => 'Email khách: tự động gửi và nội dung', 'url' => MailTemplatesPage::canAccess() ? MailTemplatesPage::getUrl() : null],
            $link('Hình thức thanh toán', PaymentMethodResource::class),
            $link('Phí giao hàng', WardResource::class),
            $link('Kho gửi hàng', StoreLocationResource::class),
            ['label' => 'Mã Google Analytics / Tag Manager, hotline, công tắc bán hàng', 'url' => SiteSettingsPage::canAccess() ? SiteSettingsPage::getUrl() : null],
        ];
    }

    /** @return list<array{label:string,state:string,detail:string}> */
    public function statuses(): array
    {
        return app(IntegrationReadiness::class)->all();
    }
}
