<?php

use App\Models\User;
use Filament\Facades\Filament;

// Every registered Admin screen, opened by its address as editors with one area each and with none.

it('lets an editor open exactly the screens of the area they were given', function () {
    // null: any signed-in account; []: owner only; otherwise the areas that open the screen.
    $screens = [
        'Dashboard' => null, 'WorkQueuePage' => null,
        'AuditEventResource' => [], 'UserResource' => [],
        // Needs the bulk action permission on top of the catalog area.
        'ProductBulkPage' => [],
        'BrandResource' => ['catalog'], 'CategoryResource' => ['catalog'], 'ContentSectionResource' => ['catalog'],
        'ProductCampaignResource' => ['catalog'], 'ProductResource' => ['catalog'],
        'ArticleResource' => ['content'], 'EditorialPlanItemResource' => ['content'], 'PageItemResource' => ['content'],
        'PolicyResource' => ['content'], 'PostCategoryResource' => ['content'], 'PostRevisionResource' => ['content'],
        'ProjectResource' => ['content'], 'SolutionResource' => ['content'], 'EditorialCalendarPage' => ['content'], 'PageLayoutsPage' => ['content'],
        'DataQualityPage' => ['catalog', 'content'],
        'AlbumResource' => ['media'], 'BannerResource' => ['media'], 'MediaFileResource' => ['media'], 'VideoResource' => ['media'],
        'OrderResource' => ['orders'], 'PaymentMethodResource' => ['orders'], 'ProvinceResource' => ['orders'], 'WardResource' => ['orders'],
        'LeadResource' => ['leads'], 'ReviewResource' => ['reviews'],
        'RedirectResource' => ['settings'], 'SeoPageResource' => ['settings'], 'StoreLocationResource' => ['settings'],
        'IntegrationsPage' => ['settings'], 'MailTemplatesPage' => ['settings'], 'SiteSettingsPage' => ['settings'], 'SolarEstimatorPage' => ['settings'],
    ];
    $panel = Filament::getPanel('admin');
    Filament::setCurrentPanel($panel);
    $registered = [...$panel->getResources(), ...$panel->getPages()];
    expect(collect($registered)->map(fn (string $class) => class_basename($class))->diff(array_keys($screens))->values()->all())
        ->toBe([], 'A new Admin screen has to state which editor area opens it.');

    $creates = ['AlbumResource', 'ArticleResource', 'BrandResource', 'CategoryResource', 'PolicyResource', 'ProductResource', 'ProjectResource', 'ProvinceResource', 'SolutionResource'];
    $wrong = [];
    foreach ([null, 'catalog', 'content', 'media', 'orders', 'leads', 'reviews', 'settings'] as $area) {
        $editor = User::query()->create(['name' => 'Biên tập thử', 'username' => 'mx-'.bin2hex(random_bytes(5)), 'password' => 'mat-khau-thu',
            'role' => User::ROLE_EDITOR, 'permissions' => $area === null ? [] : [$area], 'is_active' => true]);
        $this->flushSession();
        $this->actingAs($editor, 'admin');
        foreach ($registered as $class) {
            app()->forgetScopedInstances();
            $name = class_basename($class);
            $allowed = $screens[$name] === null || ($area !== null && in_array($area, $screens[$name], true));
            $urls = [$class::getUrl()];
            if (in_array($name, $creates, true)) {
                $urls[] = $class::getUrl('create');
            }
            foreach ($urls as $url) {
                $status = $this->get($url)->getStatusCode();
                if ($status !== ($allowed ? 200 : 403)) {
                    $wrong[] = ($area ?? 'none')." {$url} {$status}";
                }
            }
        }
    }
    expect($wrong)->toBe([]);
});
