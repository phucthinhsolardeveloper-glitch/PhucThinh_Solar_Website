<?php

use App\Domain\Commerce\ManualPayment;
use App\Domain\Content\EditorialBoard;
use App\Domain\Content\PostRevisions;
use App\Domain\Shipping\Shipments;
use App\Filament\Pages\ProductBulkPage;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Sensitive actions are refused by the service, not only hidden on the screen: an account that holds the
 * area (orders, content, catalog) but not the matching action permission is turned away even when it calls
 * the service directly. Mock shipping mode and Http::preventStrayRequests() keep every call local.
 */

function accountWith(array $permissions): User
{
    return User::query()->create(['name' => 'Thử quyền', 'username' => 'perm-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_EDITOR, 'permissions' => $permissions, 'is_active' => true]);
}

beforeEach(function () {
    Http::preventStrayRequests();
    config(['shipping.nhattin.mode' => 'mock']);
});

it('keeps payment confirmation and refunds behind orders_payment', function () {
    $order = ntlOrder();
    $order->update(['payment_code' => 'manual', 'payment_status' => 'unpaid']);

    $clerk = accountWith(['orders']);
    expect(fn () => app(ManualPayment::class)->confirm($order, $clerk, 'FT1', (int) $order->total))->toThrow(HttpException::class);
    expect($order->fresh()->payment_status)->toBe('unpaid');

    $this->actingAs($clerk, 'admin');
    Livewire::test(EditOrder::class, ['record' => $order->id])->assertActionHidden('confirmManualPayment');

    $accountant = accountWith(['orders', 'orders_payment']);
    $this->actingAs($accountant, 'admin');
    Livewire::test(EditOrder::class, ['record' => $order->id])->assertActionVisible('confirmManualPayment');
    app(ManualPayment::class)->confirm($order, $accountant, 'FT1', (int) $order->total);
    expect($order->fresh()->payment_status)->toBe('paid');

    $this->actingAs($clerk, 'admin');
    Livewire::test(EditOrder::class, ['record' => $order->id])->assertActionHidden('recordManualRefund');
    expect(fn () => app(ManualPayment::class)->recordRefund($order->fresh(), $clerk, 'RF1'))->toThrow(HttpException::class);
    expect($order->fresh()->payment_status)->toBe('paid');
});

it('does not let the permission to ship also confirm money, and the reverse', function () {
    $orderOnlyPayment = accountWith(['orders_payment']);
    $order = ntlOrder();

    expect($orderOnlyPayment->canPerform('orders_payment'))->toBeFalse()
        ->and(fn () => app(Shipments::class)->create($order, ['weight_kg' => 1, 'service_id' => '91', 'payer_id' => '10', 'cod_amount' => 0], $orderOnlyPayment))
        ->toThrow(HttpException::class);
    expect($order->shipments()->count())->toBe(0);
});

it('keeps bulk product changes and the import page behind catalog_bulk', function () {
    $viewer = accountWith(['catalog']);
    $this->actingAs($viewer, 'admin');
    expect(ProductResource::canBulkImport())->toBeFalse()->and(ProductBulkPage::canAccess())->toBeFalse();

    $manager = accountWith(['catalog', 'catalog_bulk']);
    $this->actingAs($manager, 'admin');
    expect(ProductResource::canBulkImport())->toBeTrue()->and(ProductBulkPage::canAccess())->toBeTrue();

    $this->actingAs(accountWith(['catalog_bulk']), 'admin');
    expect(ProductResource::canBulkImport())->toBeFalse();
});

it('keeps publishing, scheduling and restoring behind content_publish', function () {
    $writer = accountWith(['content']);
    $post = Post::query()->where('is_visible', false)->first() ?? Post::query()->firstOrFail();
    $before = $post->fresh()->only(['is_visible', 'published_at']);

    expect(fn () => app(EditorialBoard::class)->publish($post, now()->addDay(), $writer))->toThrow(HttpException::class);
    expect($post->fresh()->only(['is_visible', 'published_at']))->toBe($before);

    $revision = PostRevision::query()->first();
    if ($revision !== null) {
        expect(fn () => app(PostRevisions::class)->publish($revision, $writer))->toThrow(HttpException::class)
            ->and(fn () => app(PostRevisions::class)->restoreAsDraft($revision, $writer))->toThrow(HttpException::class);
    }

    expect(accountWith(['content', 'content_publish'])->canPerform('content_publish'))->toBeTrue()
        ->and(accountWith(['content_publish'])->canPerform('content_publish'))->toBeFalse();
});

it('does not turn a permission it was not given into a validation error that hides the refusal', function () {
    $clerk = accountWith(['orders']);
    $order = ntlOrder();
    $order->update(['payment_code' => 'manual', 'payment_status' => 'unpaid']);

    expect(fn () => app(ManualPayment::class)->confirm($order, $clerk, '', 0))->toThrow(HttpException::class)
        ->and(fn () => app(ManualPayment::class)->confirm($order, $clerk, '', 0))->not->toThrow(ValidationException::class);
});
