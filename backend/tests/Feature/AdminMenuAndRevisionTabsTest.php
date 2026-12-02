<?php

use App\Domain\Content\PostReview;
use App\Domain\Content\PostRevisions;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Policies\Pages\ListPolicies;
use App\Filament\Resources\PostRevisions\Pages\ListPostRevisions;
use App\Filament\Resources\PostRevisions\PostRevisionResource;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Solutions\Pages\ListSolutions;
use App\Filament\Support\NavGroups;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

function menuUser(array $permissions, string $role = User::ROLE_EDITOR): User
{
    $user = User::query()->create(['name' => 'Thử', 'username' => 'mn-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => $role, 'permissions' => $permissions, 'is_active' => true]);
    test()->actingAs($user, 'admin');

    return $user;
}

it('places every screen in a named group with a number that is unique inside its group', function () {
    menuUser([], User::ROLE_OWNER);
    $panel = Filament::getPanel('admin');
    Filament::setCurrentPanel($panel);
    $seen = [];
    foreach ([...$panel->getResources(), ...$panel->getPages()] as $class) {
        $group = $class::getNavigationGroup();
        $name = class_basename($class);
        if ($group === null) {
            expect(['Dashboard', 'WorkQueuePage'])->toContain($name); // overview: the only two screens outside a group

            continue;
        }
        expect(in_array($group, NavGroups::all(), true))->toBeTrue("{$name} is in an unknown group");
        $key = $group.'#'.$class::getNavigationSort();
        expect(isset($seen[$key]))->toBeFalse("{$name} shares its place with ".($seen[$key] ?? ''));
        $seen[$key] = $name;
    }
    expect(array_values(array_unique(array_map(fn ($k) => explode('#', $k)[0], array_keys($seen)))))->toEqualCanonicalizing(NavGroups::all());
});

it('keeps drafts and history out of the sidebar but one tap away from the four lists, the calendar and the work queue', function () {
    menuUser(['content']);
    expect(PostRevisionResource::shouldRegisterNavigation())->toBeFalse();
    foreach ([ListArticles::class, ListSolutions::class, ListProjects::class, ListPolicies::class] as $list) {
        Livewire::test($list)->assertActionVisible('revisions');
    }
    $this->get('/admin/lich-bien-tap')->assertOk()->assertSee('Bản sửa &amp; lịch sử', false);
    $this->get('/admin/ban-nhap')->assertOk();
    $this->flushSession();
    menuUser(['orders']);
    $this->get('/admin/ban-nhap')->assertForbidden();
});

it('sorts edits of live pages into waiting, returned, writing and history tabs for all four kinds', function () {
    $editor = menuUser(['content']);
    $publisher = User::query()->create(['name' => 'Duyệt', 'username' => 'mn-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => User::ROLE_EDITOR, 'permissions' => ['content', 'content_publish'], 'is_active' => true]);
    $workflow = app(PostRevisions::class);
    $review = app(PostReview::class);
    PostRevision::query()->where('state', 'draft')->delete();
    $drafts = [];
    foreach (['article', 'solution', 'project', 'policy'] as $kind) {
        $post = Post::query()->where('kind', $kind)->where('is_visible', true)->firstOrFail();
        $drafts[$kind] = $workflow->draft($post, $editor);
    }
    $review->request($drafts['article'], $editor, 'xem giúp');
    $review->request($drafts['solution'], $editor, null);
    $review->returnToWriter($drafts['solution']->refresh(), $publisher, 'Sửa lại mô tả');
    // project: still being written; policy: still being written
    $history = PostRevision::query()->where('state', 'published')->first();

    $ids = fn (string $tab) => Livewire::test(ListPostRevisions::class)->set('activeTab', $tab);
    $ids('cho-duyet')->assertCanSeeTableRecords([$drafts['article']])->assertCanNotSeeTableRecords([$drafts['solution'], $drafts['project'], $drafts['policy']]);
    $ids('bi-tra-lai')->assertCanSeeTableRecords([$drafts['solution']])->assertCanNotSeeTableRecords([$drafts['article'], $drafts['project']]);
    $ids('dang-viet')->assertCanSeeTableRecords([$drafts['project'], $drafts['policy']])->assertCanNotSeeTableRecords([$drafts['article'], $drafts['solution']]);
    if ($history) {
        $ids('lich-su')->assertCanSeeTableRecords([$history])->assertCanNotSeeTableRecords(array_values($drafts));
    }
    $ids('all')->assertCanSeeTableRecords(array_values($drafts));
    // default: what needs a decision first
    Livewire::test(ListPostRevisions::class)->assertSet('activeTab', 'cho-duyet');
    foreach (['article', 'solution', 'project', 'policy'] as $kind) {
        $ids('all')->filterTable('kind', $kind)->assertCanSeeTableRecords([$drafts[$kind]]);
    }
});

it('shows the history of one page with its own link, including published versions', function () {
    menuUser(['content', 'content_publish']);
    $post = Post::query()->where('kind', 'article')->where('is_visible', true)->firstOrFail();
    $draft = app(PostRevisions::class)->draft($post, auth('admin')->user());
    $url = PostRevisionResource::getUrl('index', ['tab' => 'all', 'filters' => ['post_id' => ['value' => $post->id]]]);
    $this->get($url)->assertOk()->assertSee((string) $draft->post->title);
});
