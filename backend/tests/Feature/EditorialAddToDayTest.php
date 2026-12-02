<?php

use App\Domain\Content\EditorialBoard;
use App\Filament\Pages\EditorialCalendarPage;
use App\Models\EditorialPlanItem;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

// Adding to a day of the calendar: a topic (plan only), a new hidden article, or an existing hidden article given an hour.

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 09:00:00');
    EditorialPlanItem::query()->delete();
});

function dayUser(array $permissions, string $role = User::ROLE_EDITOR): User
{
    $user = User::query()->create(['name' => 'Thử', 'username' => 'ad-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => $role, 'permissions' => $permissions, 'is_active' => true]);
    test()->actingAs($user, 'admin');

    return $user;
}

/** A fresh page per call: a refused action keeps its dialog open, like on screen. */
function addDay(array $data, string $date)
{
    return Livewire::test(EditorialCalendarPage::class)->callAction('addToDay', $data, ['date' => $date]);
}

function writtenHidden(string $title, ?string $at = null): Post
{
    return Post::query()->create(['kind' => 'article', 'title' => $title, 'slug' => str($title)->slug()->toString().'-'.bin2hex(random_bytes(2)),
        'summary' => 'Tóm tắt', 'body' => '<p>'.str_repeat('Nội dung bài thử. ', 40).'</p>', 'image' => 'pts-plan-022.webp', 'is_visible' => false, 'published_at' => $at]);
}

it('adds a topic to a day as a plan only: no article, nothing on the website', function () {
    dayUser(['content']);
    Livewire::test(EditorialCalendarPage::class)
        ->callAction('addToDay', ['mode' => 'topic', 'title' => '  Pin lưu trữ   là gì ', 'category' => 'tin-moi-nhat', 'time' => '12:00'], ['date' => '2026-11-30'])
        ->assertHasNoActionErrors();
    $plan = EditorialPlanItem::query()->firstOrFail();
    expect($plan->title)->toBe('Pin lưu trữ là gì')->and($plan->post_id)->toBeNull()->and($plan->stream)->toBe('manual')
        ->and(strlen($plan->plan_key))->toBe(36)->and($plan->scheduled_for->format('Y-m-d H:i'))->toBe('2026-11-30 12:00')
        ->and(Post::query()->where('title', 'like', 'Pin lưu trữ%')->exists())->toBeFalse();
});

it('refuses a past day, a past hour today and a duplicate title', function () {
    dayUser(['content']);
    addDay(['mode' => 'topic', 'title' => 'Quá khứ', 'category' => 'tin-moi-nhat', 'time' => '12:00'], '2026-11-26');
    addDay(['mode' => 'topic', 'title' => 'Sớm hơn giờ', 'category' => 'tin-moi-nhat', 'time' => '08:00'], '2026-11-27');
    expect(EditorialPlanItem::query()->count())->toBe(0);

    addDay(['mode' => 'topic', 'title' => 'Đề tài trùng', 'category' => 'tin-moi-nhat', 'time' => '12:00'], '2026-11-30');
    addDay(['mode' => 'topic', 'title' => 'ĐỀ TÀI TRÙNG', 'category' => 'kien-thuc-san-pham', 'time' => '19:30'], '2026-12-01');
    writtenHidden('Bài đã có');
    addDay(['mode' => 'write', 'title' => 'bài đã có', 'category' => 'tin-moi-nhat', 'time' => '12:00'], '2026-12-02');
    expect(EditorialPlanItem::query()->count())->toBe(1)->and(Post::query()->whereRaw('LOWER(title) = ?', ['bài đã có'])->count())->toBe(1);
});

it('writes a new article hidden and opens it, without scheduling it', function () {
    dayUser(['content']);
    Livewire::test(EditorialCalendarPage::class)
        ->callAction('addToDay', ['mode' => 'write', 'title' => 'Bài viết mới', 'category' => 'kien-thuc-san-pham', 'time' => '08:00'], ['date' => '2026-12-03'])
        ->assertHasNoActionErrors()->assertRedirect();
    $post = Post::query()->where('title', 'Bài viết mới')->firstOrFail();
    expect($post->is_visible)->toBeFalse()->and($post->kind)->toBe('article')
        ->and(EditorialPlanItem::query()->where('post_id', $post->id)->exists())->toBeTrue()
        ->and(app(EditorialBoard::class)->stateOf($post))->toBe(EditorialBoard::WRITING);
});

it('gives an existing hidden article an hour only to a publisher, through the publish checks', function () {
    dayUser(['content', 'content_publish']);
    $post = writtenHidden('Bài chờ hẹn giờ');
    $empty = Post::query()->create(['kind' => 'article', 'title' => 'Bài trống', 'slug' => 'bai-trong-'.bin2hex(random_bytes(2)), 'is_visible' => false]);
    $noImage = writtenHidden('Bài thiếu ảnh');
    $noImage->update(['image' => '']);

    addDay(['mode' => 'existing', 'post_id' => $post->id, 'time' => '12:00'], '2026-11-27'); // 12:00 today is still ahead
    expect(app(EditorialBoard::class)->stateOf($post->fresh()))->toBe(EditorialBoard::SCHEDULED)
        ->and((string) $post->fresh()->published_at)->toBe('2026-11-27 12:00:00');

    $other = writtenHidden('Bài thứ hai');
    addDay(['mode' => 'existing', 'post_id' => $other->id, 'time' => '12:00'], '2026-11-27'); // same minute: refused
    expect($other->fresh()->is_visible)->toBeFalse();

    addDay(['mode' => 'existing', 'post_id' => $other->id, 'time' => '08:00'], '2026-11-27'); // already past
    expect($other->fresh()->is_visible)->toBeFalse();

    addDay(['mode' => 'existing', 'post_id' => $empty->id, 'time' => '19:30'], '2026-11-27'); // not offered: no text
    expect($empty->fresh()->is_visible)->toBeFalse();

    addDay(['mode' => 'existing', 'post_id' => $noImage->id, 'time' => '19:30'], '2026-11-27'); // the publish checks refuse: no picture
    expect($noImage->fresh()->is_visible)->toBeFalse();

    // A live article is never offered and never changed.
    $live = writtenHidden('Bài đang hiện');
    $live->update(['is_visible' => true, 'published_at' => '2026-11-01 08:00:00']);
    addDay(['mode' => 'existing', 'post_id' => $live->id, 'time' => '19:30'], '2026-11-27');
    expect((string) $live->fresh()->published_at)->toBe('2026-11-01 08:00:00');
});

it('does not offer or run scheduling for an account without publish rights', function () {
    dayUser(['content']);
    $post = writtenHidden('Bài của biên tập viên');
    Livewire::test(EditorialCalendarPage::class)
        ->callAction('addToDay', ['mode' => 'existing', 'post_id' => $post->id, 'time' => '19:30'], ['date' => '2026-11-27'])
        ->assertHasActionErrors();
    expect($post->fresh()->is_visible)->toBeFalse()->and($post->fresh()->published_at)->toBeNull();
});

it('lets the plan form list the third category and never publishes from the plan', function () {
    dayUser([], User::ROLE_OWNER);
    $plan = app(EditorialBoard::class)->addTopic('Truyền thông', 'tin-truyen-thong', Carbon::parse('2026-12-05 12:00'), auth('admin')->user());
    $post = app(EditorialBoard::class)->createDraft($plan, ['body' => '<p>x</p>']);
    $plan->update(['scheduled_for' => '2026-12-09 08:00:00']);
    expect($post->fresh()->is_visible)->toBeFalse()->and(EditorialBoard::CATEGORY_LABELS)->toHaveKey('tin-truyen-thong');
});

it('keeps a hidden article switched off when only its planned day is moved', function () {
    dayUser(['content']);
    $plan = app(EditorialBoard::class)->addTopic('Dời ngày', 'tin-moi-nhat', Carbon::parse('2026-12-05 12:00'), auth('admin')->user());
    $post = app(EditorialBoard::class)->createDraft($plan, ['body' => '<p>'.str_repeat('Nội dung bài thử. ', 40).'</p>']);
    app(EditorialBoard::class)->move('post', $post->id, Carbon::parse('2026-12-08'), auth('admin')->user());
    expect($post->fresh()->is_visible)->toBeFalse()->and($plan->fresh()->scheduled_for->format('Y-m-d'))->toBe('2026-12-08');
});

it('does not offer an article that was on the website before, and rejects an impossible day', function () {
    dayUser(['content', 'content_publish']);
    $old = writtenHidden('Bài từng đăng');
    $old->revisions()->create(['state' => 'published', 'version' => 1, 'payload' => []]);
    expect(app(EditorialBoard::class)->schedulable()->whereKey($old->id)->exists())->toBeFalse();
    addDay(['mode' => 'topic', 'title' => 'Ngày ảo', 'category' => 'tin-moi-nhat', 'time' => '12:00'], '2026-02-31');
    expect(EditorialPlanItem::query()->count())->toBe(0);
});
