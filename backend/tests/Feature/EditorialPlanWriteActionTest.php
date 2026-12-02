<?php

use App\Filament\Resources\EditorialPlanItems\Pages\EditEditorialPlanItem;
use App\Models\EditorialPlanItem;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

// The plan screen offers the same "write this topic" step as the calendar panel.

function planTopic(): EditorialPlanItem
{
    $user = User::query()->create(['name' => 'Thử', 'username' => 'ad-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_EDITOR, 'permissions' => ['content'], 'is_active' => true]);
    test()->actingAs($user, 'admin');
    Filament::setCurrentPanel('admin');

    return EditorialPlanItem::query()->create(['plan_key' => 'PTS-T-'.bin2hex(random_bytes(3)), 'title' => 'Đề tài thử', 'stage' => 'review',
        'category_slug' => 'kien-thuc-san-pham', 'scheduled_for' => now()->addDays(3), 'priority' => 'P2', 'stream' => 'Thử', 'suggested_slug' => 'de-tai-thu-'.bin2hex(random_bytes(2))]);
}

it('creates a hidden article from a topic and links it', function () {
    $plan = planTopic();

    Livewire::test(EditEditorialPlanItem::class, ['record' => $plan->getKey()])->assertActionVisible('write')->assertActionHidden('openPost')
        ->callAction('write')->assertRedirect();

    $post = Post::query()->findOrFail($plan->fresh()->post_id);
    expect($post->is_visible)->toBeFalse()->and($post->title)->toBe('Đề tài thử')->and($plan->fresh()->stage)->toBe('writing');
});

it('opens the existing article instead of creating a second one', function () {
    $plan = planTopic();
    $post = Post::query()->create(['kind' => 'article', 'title' => 'Đã có', 'slug' => 'da-co-'.bin2hex(random_bytes(2)), 'is_visible' => false]);
    $plan->update(['post_id' => $post->id]);

    $before = Post::query()->where('kind', 'article')->count();

    Livewire::test(EditEditorialPlanItem::class, ['record' => $plan->getKey()])->assertActionHidden('write')->assertActionVisible('openPost');
    expect(Post::query()->where('kind', 'article')->count())->toBe($before);
});
