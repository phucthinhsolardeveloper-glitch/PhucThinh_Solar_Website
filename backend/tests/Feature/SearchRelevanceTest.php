<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

function relevanceIds($test, string $query): array
{
    return collect($test->getJson('/api/v1/search?'.$query)->assertOk()->json('products'))->pluck('id')->all();
}

it('lists the products that carry the words in their own name before those that only mention them', function () {
    $tag = bin2hex(random_bytes(3));
    // The lamp would win the starting order (it has a photo and a lower sort number); it only mentions the battery in its text.
    $lamp = Product::query()->create(['name' => 'Đèn pha '.$tag, 'slug' => 'den-pha-'.$tag, 'summary' => 'Dùng pin lưu trữ '.$tag, 'image' => 'x.jpg', 'sort_order' => 1, 'regular_price' => 100000, 'is_visible' => true]);
    $battery = Product::query()->create(['name' => 'Pin lưu trữ '.$tag, 'slug' => 'pin-luu-tru-'.$tag, 'sort_order' => 9, 'regular_price' => 100000, 'is_visible' => true]);

    $ids = relevanceIds($this, 'keyword='.urlencode('pin lưu trữ '.$tag));
    expect($ids)->toContain($lamp->id, $battery->id)
        ->and(array_search($battery->id, $ids, true))->toBeLessThan(array_search($lamp->id, $ids, true));
});

it('also recognises the name under another name of the same thing, and leaves explicit sorting alone', function () {
    $tag = bin2hex(random_bytes(3));
    $lamp = Product::query()->create(['name' => 'Bóng đèn pha '.$tag, 'slug' => 'bong-den-pha-'.Str::lower($tag), 'summary' => 'Có biến tần '.$tag, 'image' => 'x.jpg', 'sort_order' => 1, 'regular_price' => 100000, 'is_visible' => true]);
    $inverter = Product::query()->create(['name' => 'Inverter '.$tag, 'slug' => 'inverter-'.$tag, 'sort_order' => 9, 'regular_price' => 100000, 'is_visible' => true]);

    $ids = relevanceIds($this, 'keyword='.urlencode('biến tần '.$tag));
    expect(array_search($inverter->id, $ids, true))->toBeLessThan(array_search($lamp->id, $ids, true));
    // A sort the visitor chose is kept as asked: by name, "Bóng…" comes before "Inverter…" whatever the relevance.
    expect(relevanceIds($this, 'sort=abc&keyword='.urlencode('biến tần '.$tag)))->toBe([$lamp->id, $inverter->id]);
});
