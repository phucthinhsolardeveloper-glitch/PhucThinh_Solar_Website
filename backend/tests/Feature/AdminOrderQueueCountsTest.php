<?php

use App\Domain\Admin\WorkQueue;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Livewire\Livewire;

function queueOrder(array $values): Order
{
    return Order::query()->create($values + ['code' => 'QC-'.bin2hex(random_bytes(4)), 'customer_name' => 'Khách hàng đợi', 'phone' => '0900000077',
        'address' => 'Địa chỉ thử', 'status' => 'new', 'payment_status' => 'unpaid', 'subtotal' => 1000, 'total' => 1000]);
}

beforeEach(function () {
    $this->owner = User::query()->create(['name' => 'Chủ', 'username' => 'qc-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_OWNER, 'permissions' => [], 'is_active' => true]);
    $this->actingAs($this->owner, 'admin');
    Shipment::query()->delete();
    Order::query()->delete();
});

it('counts the same new orders on the menu, the work queue and the list it opens', function () {
    $cod = queueOrder(['payment_code' => 'cod']);
    $abandoned = queueOrder(['payment_code' => 'vnpay']);

    expect(OrderResource::getNavigationBadge())->toBe('1');
    $section = collect(app(WorkQueue::class)->sections($this->owner))->firstWhere('key', 'orders');
    expect($section['count'])->toBe(1)->and($section['more'])->toContain('tab=moi');
    Livewire::withQueryParams(['tab' => 'moi'])->test(ListOrders::class)->assertCanSeeTableRecords([$cod])->assertCanNotSeeTableRecords([$abandoned]);
});

it('opens each order queue on exactly the orders it counted', function () {
    $late = queueOrder(['status' => 'confirmed']);
    $fresh = queueOrder(['status' => 'confirmed']);
    Order::query()->whereKey($late->id)->update(['updated_at' => now()->subDays(2)]);

    $section = collect(app(WorkQueue::class)->sections($this->owner))->firstWhere('key', 'unshipped');
    expect($section['count'])->toBe(1)->and($section['more'])->toContain('filters[todo][value]=unshipped');
    Livewire::test(ListOrders::class)->filterTable('todo', 'unshipped')->assertCanSeeTableRecords([$late])->assertCanNotSeeTableRecords([$fresh]);
    Livewire::test(ListOrders::class)->filterTable('todo', 'trouble')->assertCountTableRecords(0);
    Livewire::test(ListOrders::class)->filterTable('todo', 'cod')->assertCountTableRecords(0);
});
