<?php

use App\Domain\Content\EditorialBoard;
use App\Filament\Pages\EditorialCalendarPage;
use App\Models\EditorialPlanItem;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 09:00:00');
    EditorialPlanItem::query()->delete();
    $this->owner = User::query()->create(['name' => 'Chủ', 'username' => 'eb-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_OWNER, 'permissions' => [], 'is_active' => true]);
    $this->actingAs($this->owner, 'admin');
});

function topic(string $key, string $at): EditorialPlanItem
{
    return EditorialPlanItem::query()->create(['plan_key' => $key, 'scheduled_for' => $at, 'title' => 'Đề tài thử '.$key,
        'suggested_slug' => 'de-tai-thu-'.strtolower($key), 'category_slug' => 'kien-thuc-san-pham', 'stream' => 'x', 'cover_file' => 'pts-plan-022.webp']);
}

function boardItems(): array
{
    return app(EditorialBoard::class)->items(Carbon::parse('2026-11-01'), Carbon::parse('2026-12-31'));
}

it('shows a topic with an article once, even when the post was published at another time', function () {
    $plan = topic('T-1', '2026-11-19 12:00:00');
    $post = app(EditorialBoard::class)->createDraft($plan);
    $post->update(['published_at' => '2026-11-19 08:19:00', 'is_visible' => true]);

    $mine = array_values(array_filter(boardItems(), fn (array $i) => str_contains($i['title'], 'T-1')));
    expect($mine)->toHaveCount(1)->and($mine[0]['type'])->toBe('post')->and($mine[0]['state'])->toBe('live');
});

it('creates one hidden draft per topic and keeps unwritten topics late or upcoming', function () {
    $late = topic('T-2', '2026-11-20 08:00:00');
    $soon = topic('T-3', '2026-11-28 08:00:00');
    expect(collect(boardItems())->where('type', 'plan')->pluck('state', 'id')->all())->toMatchArray([$late->id => 'late', $soon->id => 'todo']);

    $first = app(EditorialBoard::class)->createDraft($late);
    expect(app(EditorialBoard::class)->createDraft($late)->id)->toBe($first->id)
        ->and($first->is_visible)->toBeFalse()->and(app(EditorialBoard::class)->stateOf($first))->toBe('writing');
    $first->update(['body' => '<p>Đã viết</p>']);
    expect(app(EditorialBoard::class)->stateOf($first))->toBe('waiting');
});

it('approves from the calendar: schedule, publish now, hide', function () {
    $plan = topic('T-4', '2026-11-20 08:00:00');
    $post = app(EditorialBoard::class)->createDraft($plan, ['body' => '<p>'.str_repeat('Nội dung bài thử. ', 40).'</p>', 'summary' => 'Tóm tắt']);

    $page = Livewire::test(EditorialCalendarPage::class)->call('show', 'post', $post->id)->assertSee('Nội dung bài thử')
        ->set('when', '2026-11-30T12:00')->call('schedule')->assertHasNoErrors();
    expect(app(EditorialBoard::class)->stateOf($post->fresh()))->toBe('scheduled')->and($plan->fresh()->stage)->toBe('scheduled');

    $page->call('show', 'post', $post->id)->call('publishNow');
    expect(app(EditorialBoard::class)->stateOf($post->fresh()))->toBe('live')->and((string) $post->fresh()->published_at)->toStartWith('2026-11-27 09:00');

    $page->call('show', 'post', $post->id)->call('hidePost');
    expect($post->fresh()->is_visible)->toBeFalse();
});

it('refuses to publish an empty article and a time in the past', function () {
    $post = app(EditorialBoard::class)->createDraft(topic('T-5', '2026-11-28 08:00:00'));
    Livewire::test(EditorialCalendarPage::class)->call('show', 'post', $post->id)->call('publishNow')->assertHasErrors('when');
    Livewire::test(EditorialCalendarPage::class)->call('show', 'post', $post->id)->set('when', '2026-11-01T08:00')->call('schedule')->assertHasErrors('when');
    expect($post->fresh()->is_visible)->toBeFalse();
});

it('moves topics and drafts to a future day but never a live post', function () {
    $plan = topic('T-6', '2026-11-28 12:00:00');
    $board = app(EditorialBoard::class);
    $board->move('plan', $plan->id, Carbon::parse('2026-12-02'), $this->owner);
    expect($plan->fresh()->scheduled_for->format('Y-m-d H:i'))->toBe('2026-12-02 12:00');

    $live = Post::query()->create(['kind' => 'article', 'title' => 'Bài đang hiện thử', 'slug' => 'bai-dang-hien-thu', 'body' => 'x', 'is_visible' => true, 'published_at' => '2026-11-10 08:00:00']);
    Livewire::test(EditorialCalendarPage::class)->call('move', 'post', $live->id, '2026-12-03');
    Livewire::test(EditorialCalendarPage::class)->call('move', 'plan', $plan->id, '2026-11-01');
    expect((string) $live->fresh()->published_at)->toStartWith('2026-11-10')->and($plan->fresh()->scheduled_for->format('m-d'))->toBe('12-02');
});

it('requeues unwritten topics from a day, skipping hours already past', function () {
    $a = topic('T-7', '2026-11-20 08:00:00');
    $b = topic('T-8', '2026-11-20 12:00:00');
    $c = topic('T-9', '2026-11-21 08:00:00');
    expect(app(EditorialBoard::class)->requeue(Carbon::parse('2026-11-27'), 3))->toBe(3)
        ->and(collect([$a, $b, $c])->map(fn ($p) => $p->fresh()->scheduled_for->format('d H:i'))->all())->toBe(['27 12:00', '27 19:30', '28 08:00']);
});

it('imports written articles as hidden drafts once, without links to unpublished later articles', function () {
    $earlier = topic('PTS-KT-022', '2026-11-28 08:00:00');
    $later = topic('PTS-KT-023', '2026-11-28 12:00:00');
    $this->artisan('pts:editorial-drafts', ['batch' => '2026-11-27'])->assertSuccessful();
    expect($earlier->fresh()->post_id)->toBeNull();

    $this->artisan('pts:editorial-drafts', ['batch' => '2026-11-27', '--apply' => true])->assertSuccessful();
    $first = Post::query()->findOrFail($earlier->fresh()->post_id);
    $second = Post::query()->findOrFail($later->fresh()->post_id);
    expect($first->is_visible)->toBeFalse()->and($first->body)->not->toContain('[[')->not->toContain($second->slug)
        ->and($second->body)->not->toContain('[[')->toContain('/'.$first->slug.'/')
        ->and($first->summary)->not->toBe('');

    $this->artisan('pts:editorial-drafts', ['batch' => '2026-11-27', '--apply' => true])->assertSuccessful();
    expect($earlier->fresh()->post_id)->toBe($first->id);
});

function written(string $key, string $at): Post
{
    return app(EditorialBoard::class)->createDraft(topic($key, $at), ['body' => '<p>'.str_repeat('Nội dung bài thử. ', 40).'</p>', 'summary' => 'Tóm tắt']);
}

it('walks the approval queue and offers the next free hour', function () {
    Post::query()->where('is_visible', true)->where('published_at', '>', now())->update(['published_at' => '2026-11-01 08:00:00']);
    $first = written('Q-1', '2020-01-01 08:00:00');
    $second = written('Q-2', '2020-01-02 08:00:00');

    $page = Livewire::test(EditorialCalendarPage::class)->call('reviewNext')->assertSet('open', 'post:'.$first->id)->assertSet('when', '2026-11-27T12:00');
    $page->call('schedule')->assertSet('open', 'post:'.$first->id)->assertSee('Đổi giờ hẹn')->assertSee('Duyệt bài tiếp theo');
    expect($board = app(EditorialBoard::class))->and($board->stateOf($first->fresh()))->toBe('scheduled')->and($board->stateOf($second->fresh()))->toBe('waiting');
    $page->call('reviewNext')->assertSet('open', 'post:'.$second->id)->assertSet('when', '2026-11-27T19:30')->assertSet('month', '2020-01');
});

it('keeps the published article open with its real state, and leaves the next waiting one alone', function () {
    $board = app(EditorialBoard::class);
    $first = written('Q-5', '2020-01-01 08:00:00');
    $second = written('Q-6', '2020-01-02 08:00:00');

    $page = Livewire::test(EditorialCalendarPage::class)->call('reviewNext')->assertSet('open', 'post:'.$first->id)->assertSee('Đăng ngay');
    $page->call('publishNow')->assertSet('open', 'post:'.$first->id)
        ->assertSee('Đang hiện')->assertSee('09:00 27/11/2026')->assertSee('Xem trên website')->assertSee('Ẩn bài')->assertSee('Duyệt bài tiếp theo')
        ->assertDontSee('Đăng ngay')->assertDontSee('Hẹn giờ đăng')->assertDontSee('Giờ hẹn đăng');
    expect($board->stateOf($first->fresh()))->toBe('live')->and($board->stateOf($second->fresh()))->toBe('waiting');

    // A second click on the same panel (double click) changes nothing.
    $page->call('publishNow')->assertSet('open', 'post:'.$first->id);
    expect((string) $first->fresh()->published_at)->toStartWith('2026-11-27 09:00');

    $page->call('hidePost')->assertSet('open', 'post:'.$first->id)->assertSee('Đang ẩn')->assertSee('Đăng ngay');
    expect($first->fresh()->is_visible)->toBeFalse();
});

it('shows the scheduled hour after scheduling and no next button for the last waiting article', function () {
    $post = written('Q-7', '2020-01-01 08:00:00');
    Livewire::test(EditorialCalendarPage::class)->call('show', 'post', $post->id)->assertDontSee('Duyệt bài tiếp theo')
        ->set('when', '2026-11-30T12:00')->call('schedule')->assertSet('open', 'post:'.$post->id)->assertSet('when', '2026-11-30T12:00')
        ->assertSee('12:00 30/11/2026')->assertSee('Đổi giờ hẹn')->assertSee('Ẩn bài');
});

it('does not let an editor without publish rights publish or reach the calendar', function () {
    $post = written('Q-8', '2020-01-01 08:00:00');
    $editor = User::query()->create(['name' => 'BT', 'username' => 'eb-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_EDITOR, 'permissions' => [], 'is_active' => true]);
    expect(fn () => app(EditorialBoard::class)->publish($post, null, $editor))->toThrow(HttpException::class);
    expect($post->fresh()->is_visible)->toBeFalse();
});
