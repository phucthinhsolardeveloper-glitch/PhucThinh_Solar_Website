<?php

use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\ProductDetail\ProductSpecs;
use App\Domain\Leads\LeadSource;
use App\Mail\AdminNotification;
use App\Models\User;
use App\Support\FormToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

// Every insert is rolled back after the test.
beforeEach(function () {
    config(['mail.admin_to' => 'sales@example.test']);
    Mail::fake();
    RateLimiter::clear('form:contact|127.0.0.1');
    RateLimiter::clear('form:newsletter-dealer|127.0.0.1');
});

function lead(array $body)
{
    return test()->postJson('/api/v1/lead-form', $body);
}

it('refuses a missing or forged form token with 419', function () {
    lead(['kind' => 'contact', 'csrfToken' => 'x', 'data' => []])->assertStatus(419)->assertJsonPath('error.code', 'INVALID_SESSION');
    lead(['kind' => 'contact', 'csrfToken' => str_pad(dechex(time()), 8, '0', STR_PAD_LEFT).str_repeat('a', 56), 'data' => []])->assertStatus(419);
});

it('refuses unknown kinds and broken bodies', function () {
    lead(['kind' => 'spam'])->assertStatus(400)->assertJsonPath('error.code', 'BAD_KIND');
    test()->call('POST', '/api/v1/lead-form', [], [], [], ['CONTENT_TYPE' => 'application/json'], 'not json')->assertStatus(400);
});

it('lists every validation problem in Vietnamese', function () {
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => ['phone' => '123', 'email' => 'x']])
        ->assertStatus(422)->assertJsonPath('error.message', 'Họ tên không được trống. Số điện thoại không hợp lệ. Email không hợp lệ. Nội dung không được trống.');
});

it('saves a contact request as a lead and mails the admin', function () {
    $before = DB::table('leads')->count();
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => ['fullname' => 'Khách <Thử>', 'phone' => '0912345678', 'content' => 'Cần tư vấn']])
        ->assertOk()->assertJsonPath('ok', true);
    $row = DB::table('leads')->orderByDesc('id')->first();
    expect(DB::table('leads')->count())->toBe($before + 1)
        ->and($row->kind)->toBe('contact')
        ->and($row->name)->toBe('Khách <Thử>')
        ->and($row->status)->toBe('new')
        ->and($row->subject)->toBe('Yêu cầu tư vấn từ website');
    Mail::assertSent(AdminNotification::class, fn ($mail) => $mail->copy['subject'] === '[Liên hệ mới] Yêu cầu tư vấn từ website');
});

it('writes back to a customer who left an email, and stays quiet when there is none', function () {
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Trần Minh', 'phone' => '0912345678', 'email' => 'khach@example.test', 'content' => 'Báo giá giúp tôi']])
        ->assertOk();
    $lead = DB::table('leads')->orderByDesc('id')->value('id');
    $sent = DB::table('outbox_messages')->where('dedupe_key', 'lead:'.$lead.':contact_customer')->first();
    expect($sent)->not->toBeNull()
        ->and($sent->recipient)->toBe('khach@example.test');
    Mail::assertSent(AdminNotification::class, fn ($mail) => $mail->copy['heading'] === 'Cảm ơn Quý khách đã tin tưởng Phúc Thịnh Solar');

    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Không email', 'phone' => '0912345679', 'content' => 'Gọi lại giúp tôi']])
        ->assertOk();
    $second = DB::table('leads')->orderByDesc('id')->value('id');
    expect(DB::table('outbox_messages')->where('dedupe_key', 'lead:'.$second.':contact_customer')->exists())->toBeFalse();
});

it('keeps safe page attribution and connects product-page leads to the product', function () {
    $product = DB::table('products')->where('is_visible', true)->first();
    $source = '/san-pham/'.$product->slug.'/?utm_source=google&utm_campaign=solar-2026&email=private%40example.vn';
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách thử', 'phone' => '0912345678', 'content' => 'Cần tư vấn', 'source_url' => $source,
    ]])->assertOk();
    $saved = DB::table('leads')->orderByDesc('id')->first();
    expect($saved->source_url)->toBe('/san-pham/'.$product->slug.'/?utm_source=google&utm_campaign=solar-2026')
        ->and((int) $saved->product_id)->toBe((int) $product->id);

    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách thử', 'phone' => '0912345678', 'content' => 'Cần tư vấn', 'source_url' => 'https://other.example/san-pham/'.$product->slug,
    ]])->assertOk();
    $external = DB::table('leads')->orderByDesc('id')->first();
    expect($external->source_url)->toBeNull()->and($external->product_id)->toBeNull();
    expect(LeadSource::normalize('/admin/users'))->toBeNull()
        ->and(LeadSource::normalize('/san-pham/%2E%2E/'))->toBeNull();

    $owner = User::query()->create(['name' => 'Chủ', 'username' => 'lead-source-owner', 'password' => 'test-password',
        'role' => User::ROLE_OWNER, 'permissions' => [], 'is_active' => true]);
    $this->actingAs($owner, 'admin')->get('/admin/leads')->assertOk()
        ->assertSee('Trang nguồn')->assertSee('/san-pham/'.$product->slug);
});

it('stops the sixth submission in ten minutes from one address', function () {
    foreach (range(1, 5) as $i) {
        lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => []])->assertStatus(422);
    }
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => []])->assertStatus(429);
});

it('requires a real province for dealer sign-ups', function () {
    lead(['kind' => 'dealer', 'csrfToken' => FormToken::issue(), 'data' => ['fullname' => 'A', 'phone' => '0912345678', 'email' => 'a@b.vn', 'company' => 'C', 'city_id' => '999999']])
        ->assertStatus(422)->assertJsonPath('error.message', 'Vui lòng chọn tỉnh/thành phố hợp lệ.');
});

it('issues tokens in the 64-hex shape the Nuxt contracts accept', function () {
    expect(FormToken::issue())->toMatch('/^[a-f0-9]{64}$/');
});

it('expires form tokens after two hours', function () {
    expect(FormToken::valid(FormToken::issue(time() - 7201)))->toBeFalse()
        ->and(FormToken::valid(FormToken::issue(time() - 60)))->toBeTrue();
});

it('saves a product consultation with the profile the product page sent', function () {
    RateLimiter::clear('form:newsletter-consulting|127.0.0.1');
    $product = DB::table('products')->where('is_visible', true)->whereNotNull('category_id')->first();
    $root = app(CategoryTree::class)->atDepth((int) $product->category_id, 1);
    $profile = app(ProductSpecs::class)->profileKey(['pdp_profile' => $product->pdp_profile], ['pdp_profile' => $root['pdp_profile'] ?? '', 'slug' => $root['slug'] ?? '']);
    $data = ['fullname' => 'Khách thử', 'phone' => '0912345678', 'product_id' => (string) $product->id, 'profile_key' => $profile,
        'source_url' => '/san-pham/'.$product->slug];

    lead(['kind' => 'product', 'csrfToken' => FormToken::issue(), 'data' => ['profile_key' => 'sai'] + $data])->assertStatus(422);
    lead(['kind' => 'product', 'csrfToken' => FormToken::issue(), 'data' => $data])->assertOk();
    $row = DB::table('leads')->orderByDesc('id')->first();
    expect($row->kind)->toBe('consultation')->and((int) $row->product_id)->toBe((int) $product->id)->and($row->profile_key)->toBe($profile)
        ->and($row->source_url)->toBe('/san-pham/'.$product->slug);
});

it('keeps ad click ids on the lead source, Google first, within 255 characters', function () {
    $gclid = 'Cj0KCQiA'.str_repeat('x', 80);
    expect(LeadSource::normalize("/lien-he/?fbclid=FB_1&utm_source=google&gclid={$gclid}&phone=0912345678"))
        ->toBe("/lien-he/?gclid={$gclid}&utm_source=google&fbclid=FB_1");
    $long = str_repeat('y', 190);
    expect(LeadSource::normalize("/lien-he/?gclid={$long}&fbclid={$long}"))->toBe("/lien-he/?gclid={$long}");
});

it('transfers a quote cart from server session to the sales lead and notification', function () {
    $products = DB::table('products')->where('is_visible', true)->whereNotNull('code')->where('code', '<>', '')->orderBy('id')->limit(2)->get(['id', 'name', 'code', 'slug']);
    expect($products)->toHaveCount(2);
    $lines = [];
    foreach ($products as $index => $product) {
        $lines[] = ['product_id' => (int) $product->id, 'quantity' => $index + 2, 'color' => 0, 'size' => 0, 'code' => md5($product->id.'00')];
    }
    test()->withSession(['cart' => $lines]);
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách báo giá', 'phone' => '0912345678',
        'subject' => 'Giỏ hàng: Yêu cầu báo giá', 'content' => 'Giao tại công trình',
        'quote_cart' => '1', 'source_url' => '/gio-hang/',
        'items' => [['product_id' => 999999, 'quantity' => 999]],
    ]])->assertOk()->assertJsonPath('ok', true);

    $lead = DB::table('leads')->orderByDesc('id')->first();
    expect($lead->kind)->toBe('contact')
        ->and($lead->source_url)->toBe('/gio-hang/')
        ->and($lead->subject)->toBe('Giỏ hàng: Yêu cầu báo giá')
        ->and($lead->message)->toContain('Giao tại công trình', 'Danh sách thiết bị cần báo giá', 'Mã:', 'SL: 2', 'SL: 3');
    foreach ($products as $product) {
        expect($lead->message)->toContain((string) $product->code, '/san-pham/'.$product->slug);
    }
    expect($lead->message)->not->toContain('999999');
    Mail::assertSent(AdminNotification::class, fn ($mail) => str_contains((string) $mail->copy['subject'], 'Giỏ hàng: Yêu cầu báo giá'));
});

it('does not accept a quote from an empty or stale cart', function () {
    test()->withSession(['cart' => []]);
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách báo giá', 'phone' => '0912345678', 'content' => 'Báo giá', 'quote_cart' => '1',
    ]])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');

    test()->withSession(['cart' => [
        ['product_id' => 99999999, 'quantity' => 2, 'color' => 0, 'size' => 0, 'code' => md5('9999999900')],
    ]]);
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách báo giá', 'phone' => '0912345678', 'content' => 'Báo giá', 'quote_cart' => '1',
    ]])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
});

it('keeps ordinary consultations independent of an existing quote cart', function () {
    $product = DB::table('products')->where('is_visible', true)->first(['id']);
    test()->withSession(['cart' => [
        ['product_id' => (int) $product->id, 'quantity' => 3, 'color' => 0, 'size' => 0, 'code' => md5($product->id.'00')],
    ]]);
    lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => [
        'fullname' => 'Khách tư vấn', 'phone' => '0912345678', 'content' => 'Chỉ hỏi về mái nhà',
    ]])->assertOk();
    expect(DB::table('leads')->orderByDesc('id')->value('message'))->toBe('Chỉ hỏi về mái nhà');
});

it('stores a typed phone number as 10 digits for every kind of lead', function () {
    $product = DB::table('products')->where('is_visible', true)->first();
    $profile = app(ProductSpecs::class)->profileKey(
        ['pdp_profile' => (string) $product->pdp_profile, 'category_profile' => ProductSpecs::categoryProfile(app(CategoryTree::class), (int) $product->category_id)],
        (function () use ($product) {
            $root = app(CategoryTree::class)->atDepth((int) $product->category_id, 1);

            return ['pdp_profile' => $root['pdp_profile'] ?? '', 'slug' => $root['slug'] ?? ''];
        })());
    $city = DB::table('provinces')->where('is_visible', true)->value('id');
    $forms = [
        'contact' => ['fullname' => 'Khách thử', 'content' => 'Cần tư vấn'],
        'product' => ['fullname' => 'Khách thử', 'product_id' => $product->id, 'profile_key' => $profile],
        'dealer' => ['fullname' => 'Khách thử', 'email' => 'daily@example.test', 'city_id' => $city, 'company' => 'Cửa hàng thử'],
    ];
    RateLimiter::clear('form:newsletter-consulting|127.0.0.1');
    foreach ($forms as $kind => $data) {
        lead(['kind' => $kind, 'csrfToken' => FormToken::issue(), 'data' => $data + ['phone' => '+84 944.555-957']])->assertOk();
        expect(DB::table('leads')->orderByDesc('id')->value('phone'))->toBe('0944555957');
    }
});

it('does not save a lead whose phone number has letters or hides them after a long run of spaces', function () {
    $before = DB::table('leads')->count();
    foreach (['0944 555 95x', '0944555957                    abc'] as $phone) {
        lead(['kind' => 'contact', 'csrfToken' => FormToken::issue(), 'data' => ['fullname' => 'Khách thử', 'phone' => $phone, 'content' => 'x']])->assertStatus(422);
    }
    expect(DB::table('leads')->count())->toBe($before);
});
