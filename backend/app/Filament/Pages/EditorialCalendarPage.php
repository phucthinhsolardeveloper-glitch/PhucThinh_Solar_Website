<?php

namespace App\Filament\Pages;

use App\Domain\Content\EditorialBoard;
use App\Domain\Content\PostRevisions;
use App\Domain\Routing\PublicUrls;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\EditorialPlanItems\EditorialPlanItemResource;
use App\Filament\Resources\PostRevisions\PostRevisionResource;
use App\Filament\Support\AdminActor;
use App\Filament\Support\NavGroups;
use App\Models\EditorialPlanItem;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use UnitEnum;

/** "Lịch bài viết": the one screen for planning, reading, approving, scheduling and moving articles. */
class EditorialCalendarPage extends Page
{
    protected static ?string $title = 'Lịch bài viết';

    protected static ?string $slug = 'lich-bien-tap';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::CONTENT;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.pages.editorial-calendar';

    #[Url]
    public string $month = '';

    /** Show one state only; empty shows everything. */
    #[Url]
    public string $state = '';

    /** The item open in the side panel, as "post:12" or "plan:34". */
    public string $open = '';

    /** Value of the "hẹn giờ" field in the side panel. */
    public string $when = '';

    public const KINDS = ['article' => 'Bài viết', 'project' => 'Dự án', 'solution' => 'Giải pháp', 'policy' => 'Chính sách', 'plan' => 'Đề tài'];

    public function mount(): void
    {
        // A "chờ duyệt" link without a month opens where the oldest waiting article is, not on an empty month.
        if ($this->state === EditorialBoard::WAITING && $this->month === '') {
            $oldest = app(EditorialBoard::class)->waiting()->first()?->published_at;
            $this->month = $oldest ? Carbon::parse($oldest)->format('Y-m') : '';
        }
    }

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof User && $user->hasPermission('content');
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = app(EditorialBoard::class)->waiting()->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Bài đã viết, chờ duyệt';
    }

    public function start(): Carbon
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) ? Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay() : now()->startOfMonth();
    }

    public function shift(int $months): void
    {
        $this->month = $this->start()->addMonthsNoOverflow($months)->format('Y-m');
    }

    public function today(): void
    {
        $this->month = '';
    }

    public function filter(string $state): void
    {
        $this->state = $this->state === $state || ! isset(EditorialBoard::STATES[$state]) ? '' : $state;
    }

    /** @return list<list<array{date: Carbon, inMonth: bool, items: list<array<string, mixed>>}>> weeks, Monday first */
    public function weeks(): array
    {
        $start = $this->start();
        $from = $start->copy()->startOfWeek(Carbon::MONDAY);
        $to = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $byDay = [];
        foreach (app(EditorialBoard::class)->items($from, $to) as $item) {
            if ($this->state === '' || $item['state'] === $this->state) {
                $byDay[$item['at']->toDateString()][] = $item;
            }
        }
        $weeks = [];
        for ($day = $from->copy(); $day <= $to; $day->addDay()) {
            $weeks[intdiv((int) $from->diffInDays($day), 7)][] = ['date' => $day->copy(), 'inMonth' => $day->month === $start->month, 'items' => $byDay[$day->toDateString()] ?? []];
        }

        return $weeks;
    }

    /** @return array<string, int> */
    public function totals(): array
    {
        return app(EditorialBoard::class)->totals();
    }

    public function show(string $type, int $id): void
    {
        $this->resetValidation();
        $this->open = ($type === 'plan' ? 'plan:' : 'post:').$id;
        $this->refreshWhen();
    }

    private function refreshWhen(): void
    {
        $record = $this->selected();
        $at = $record instanceof Post ? ($record->published_at ? Carbon::parse($record->published_at) : null)
            : ($record instanceof EditorialPlanItem ? Carbon::parse($record->scheduled_for) : null);
        // A scheduled post shows its hour; anything else is offered the first free publishing hour.
        $keep = $record instanceof Post && $record->is_visible && $at && $at->isFuture();
        $this->when = ($keep ? $at : app(EditorialBoard::class)->nextFreeSlot())->format('Y-m-d\TH:i');
    }

    public function close(): void
    {
        $this->open = '';
    }

    public function selected(): Post|EditorialPlanItem|null
    {
        [$type, $id] = array_pad(explode(':', $this->open, 2), 2, '');

        return match ($type) {
            'post' => Post::query()->find((int) $id),
            'plan' => EditorialPlanItem::query()->find((int) $id),
            default => null,
        };
    }

    /**
     * The open post on the website: its public page when live, otherwise a preview of the saved article.
     *
     * @return array{label: string, url: string}|null
     */
    public function siteLink(Post $post, string $state): ?array
    {
        if ($state === EditorialBoard::LIVE) {
            $url = PublicUrls::url($post);

            return $url === null ? null : ['label' => 'Xem trên website', 'url' => $url];
        }
        if ($post->kind !== 'article' || trim(strip_tags((string) $post->body, '<img><iframe>')) === '') {
            return null;
        }

        return ['label' => 'Xem trước trên web', 'url' => app(PostRevisions::class)->savedPreviewUrl($post)];
    }

    public function publishNow(): void
    {
        $this->onPost(fn (Post $post, EditorialBoard $board) => $board->publish($post, null, AdminActor::current()), 'Bài đã lên website', [
            EditorialBoard::WAITING, EditorialBoard::WRITING, EditorialBoard::HIDDEN, EditorialBoard::SCHEDULED,
        ]);
    }

    public function schedule(): void
    {
        $this->validate(['when' => ['required', 'date_format:Y-m-d\TH:i']], attributes: ['when' => 'giờ hẹn']);
        $at = Carbon::createFromFormat('Y-m-d\TH:i', $this->when);
        $this->onPost(fn (Post $post, EditorialBoard $board) => $board->publish($post, $at, AdminActor::current()), 'Đã hẹn giờ đăng '.$at->format('H:i d/m/Y'), [
            EditorialBoard::WAITING, EditorialBoard::WRITING, EditorialBoard::HIDDEN, EditorialBoard::SCHEDULED,
        ]);
    }

    public function hidePost(): void
    {
        $this->onPost(fn (Post $post, EditorialBoard $board) => $board->hide($post, AdminActor::current()), 'Đã ẩn bài khỏi website', [
            EditorialBoard::LIVE, EditorialBoard::SCHEDULED,
        ]);
    }

    public function write(): mixed
    {
        $plan = $this->selected();
        abort_unless($plan instanceof EditorialPlanItem, 404);
        $post = app(EditorialBoard::class)->createDraft($plan);

        return redirect(ArticleResource::getUrl('edit', ['record' => $post]));
    }

    public function move(string $type, int $id, string $date): void
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, 422);
        try {
            app(EditorialBoard::class)->move($type, $id, Carbon::parse($date), AdminActor::current());
            Notification::make()->success()->title('Đã dời sang '.Carbon::parse($date)->format('d/m'))->send();
        } catch (ValidationException $e) {
            Notification::make()->warning()->title($e->getMessage())->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('review')->label('Duyệt lần lượt')->icon('heroicon-o-book-open')
                ->visible(fn () => AdminActor::current()->canPerform('content_publish') && app(EditorialBoard::class)->waiting()->exists())
                ->action(fn () => $this->reviewNext()),
            Action::make('requeue')->label('Xếp lại đề tài chưa viết')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => AdminActor::current()->canPerform('content_publish') && $this->totals()[EditorialBoard::LATE] > 0)
                ->modalDescription('Mọi đề tài chưa có bài được xếp lại nối tiếp nhau từ ngày chọn, giữ nguyên thứ tự. Bài đã viết không bị đụng tới.')
                ->schema([
                    DatePicker::make('from')->label('Bắt đầu từ ngày')->default(now()->addDay())->minDate(today())->required(),
                    Select::make('per_day')->label('Số bài mỗi ngày')->options([1 => '1 bài', 2 => '2 bài', 3 => '3 bài'])->default(3)->required()->native(false),
                ])
                ->action(function (array $data): void {
                    $moved = app(EditorialBoard::class)->requeue(Carbon::parse($data['from']), (int) $data['per_day']);
                    Notification::make()->success()->title('Đã xếp lại '.$moved.' đề tài')->send();
                }),
            $this->addToDayAction()->arguments([])->label('Thêm vào lịch')->icon('heroicon-o-plus'),
            Action::make('plans')->label('Danh sách đề tài')->icon('heroicon-o-clipboard-document-list')->color('gray')
                ->url(fn () => EditorialPlanItemResource::getUrl()),
            PostRevisionResource::contextAction(),
        ];
    }

    /**
     * A day of the calendar (or the header button, which asks for the day) turns into one of three things: a topic for the plan,
     * a new hidden article to write now, or an existing hidden article given a publishing hour. Only the third reaches the website,
     * and only for accounts that may publish; it goes through the same checks as "Hẹn giờ đăng" in the side panel.
     */
    public function addToDayAction(): Action
    {
        return Action::make('addToDay')->label('Thêm vào ngày')->icon('heroicon-o-plus')
            ->modalHeading(fn (array $arguments) => ($day = self::dayOf($arguments)) ? 'Thêm vào ngày '.$day->format('d/m/Y') : 'Thêm vào lịch')
            ->modalSubmitActionLabel('Thực hiện')
            ->schema(fn (array $arguments) => [
                DatePicker::make('day')->label('Ngày')->minDate(today())->default(today())->required()->visible(! isset($arguments['date'])),
                Radio::make('mode')->label('Bạn muốn')->required()->live()->default('topic')
                    ->options(array_filter([
                        'topic' => 'Thêm đề tài (chỉ lên kế hoạch, chưa có bài)',
                        'write' => 'Viết bài mới (tạo bài đang ẩn và mở trang soạn)',
                        'existing' => self::mayPublish() ? 'Chọn bài đã viết để hẹn giờ đăng' : null,
                    ]))
                    ->descriptions(array_filter([
                        'topic' => 'Không hiện gì trên website.',
                        'write' => 'Bài ở trạng thái ẩn cho tới khi được duyệt và đăng.',
                        'existing' => self::mayPublish() ? 'Bài sẽ tự lên website đúng giờ chọn, sau khi qua các kiểm tra trước khi đăng.' : null,
                    ])),
                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255)
                    ->visible(fn (Get $get) => in_array($get('mode'), ['topic', 'write'], true)),
                Select::make('category')->label('Chuyên mục')->options(EditorialBoard::CATEGORY_LABELS)->default('kien-thuc-san-pham')->required()->native(false)
                    ->visible(fn (Get $get) => in_array($get('mode'), ['topic', 'write'], true)),
                Select::make('post_id')->label('Bài đã viết (đang ẩn)')->required()->searchable()->native(false)
                    ->visible(fn (Get $get) => $get('mode') === 'existing' && self::mayPublish())
                    ->options(fn () => app(EditorialBoard::class)->schedulable()->orderBy('title')->limit(50)->pluck('title', 'id')->all())
                    ->getSearchResultsUsing(fn (string $search) => app(EditorialBoard::class)->schedulable()->where('title', 'like', '%'.$search.'%')->orderBy('title')->limit(50)->pluck('title', 'id')->all())
                    ->helperText('Chỉ liệt kê bài viết đã có nội dung và chưa lên website.'),
                Select::make('time')->label('Giờ')->options(array_combine(EditorialBoard::SLOTS, EditorialBoard::SLOTS))->default(EditorialBoard::SLOTS[0])->required()->native(false),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                $day = self::dayOf($arguments, $data);
                $board = app(EditorialBoard::class);
                $actor = AdminActor::current();
                try {
                    if ($day === null || $day->lt(today())) {
                        throw ValidationException::withMessages(['day' => 'Chọn ngày từ hôm nay trở đi.']);
                    }
                    $at = $day->copy()->setTimeFromTimeString((string) $data['time']);
                    match ($data['mode']) {
                        'topic' => $this->addTopicNotice($board->addTopic((string) $data['title'], (string) $data['category'], $at, $actor)),
                        'write' => $this->writeNew($board, (string) $data['title'], (string) $data['category'], $at, $actor),
                        'existing' => $this->scheduleExisting($board, (int) $data['post_id'], $at, $actor),
                        default => throw ValidationException::withMessages(['mode' => 'Chọn việc cần làm.']),
                    };
                } catch (ValidationException $e) {
                    Notification::make()->warning()->title('Chưa thực hiện được')->body(implode(' ', collect($e->errors())->flatten()->all()))->persistent()->send();
                    $action->halt();
                }
            });
    }

    private static function mayPublish(): bool
    {
        return AdminActor::current()->canPerform('content_publish');
    }

    /** @param array<string, mixed> $arguments @param array<string, mixed> $data */
    private static function dayOf(array $arguments, array $data = []): ?Carbon
    {
        $day = (string) ($arguments['date'] ?? $data['day'] ?? '');

        $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1 ? Carbon::createFromFormat('!Y-m-d', $day) : false;

        return $parsed instanceof Carbon && $parsed->format('Y-m-d') === $day ? $parsed : null;
    }

    private function addTopicNotice(EditorialPlanItem $plan): void
    {
        $this->month = Carbon::parse($plan->scheduled_for)->format('Y-m');
        Notification::make()->success()->title('Đã thêm đề tài vào '.Carbon::parse($plan->scheduled_for)->format('d/m/Y'))->body('Đề tài chỉ là kế hoạch, chưa có bài và chưa lên website.')->send();
    }

    private function writeNew(EditorialBoard $board, string $title, string $category, Carbon $at, User $actor): void
    {
        $post = DB::transaction(fn () => $board->createDraft($board->addTopic($title, $category, $at, $actor)));
        $this->redirect(ArticleResource::getUrl('edit', ['record' => $post]));
    }

    private function scheduleExisting(EditorialBoard $board, int $postId, Carbon $at, User $actor): void
    {
        abort_unless($actor->canPerform('content_publish'), 403);
        $post = $board->schedulable()->findOrFail($postId);
        if ($at->lte(now())) {
            throw ValidationException::withMessages(['time' => 'Giờ hẹn phải ở tương lai.']);
        }
        if ($board->slotTaken($at, (int) $post->id)) {
            throw ValidationException::withMessages(['time' => 'Đã có bài hẹn giờ đúng lúc '.$at->format('H:i d/m/Y').'. Chọn giờ khác.']);
        }
        $board->publish($post, $at, $actor);
        $this->month = $at->format('Y-m');
        $this->show('post', (int) $post->id);
        Notification::make()->success()->title('Đã hẹn giờ đăng '.$at->format('H:i d/m/Y'))->send();
    }

    /** @return list<array{title: string, state: string, note: string, url: string}> edits of existing posts waiting to be published */
    public function drafts(): array
    {
        return PostRevision::query()->with('post')->where('state', 'draft')->latest('updated_at')->limit(30)->get()
            ->map(fn (PostRevision $r) => [
                'title' => (string) $r->post?->title,
                'state' => match ($r->review_state) {
                    'waiting' => 'Chờ duyệt', 'returned' => 'Bị trả lại', default => 'Đang viết'
                },
                'note' => (string) $r->review_note, 'url' => PostRevisionResource::getUrl('edit', ['record' => $r]),
            ])->all();
    }

    /**
     * Runs one action on the open post and keeps that post open, so the panel shows what happened to it.
     * A repeated click (state already past the action) does nothing.
     *
     * @param  callable(Post, EditorialBoard): void  $do
     * @param  list<string>  $from  states the post may be in for the action to apply
     */
    private function onPost(callable $do, string $done, array $from): void
    {
        $post = $this->selected();
        abort_unless($post instanceof Post, 404);
        $board = app(EditorialBoard::class);
        if (! in_array($board->stateOf($post), $from, true)) {
            return;
        }
        $do($post, $board);
        $this->refreshWhen();
        Notification::make()->success()->title($done)->send();
    }

    /** Whether another article is still waiting for approval besides the open one. */
    public function hasNextWaiting(): bool
    {
        return $this->nextWaiting() !== null;
    }

    private function nextWaiting(): ?Post
    {
        [$type, $id] = array_pad(explode(':', $this->open, 2), 2, '');

        return app(EditorialBoard::class)->waiting()->when($type === 'post', fn ($q) => $q->where('posts.id', '!=', (int) $id))->first();
    }

    public function reviewNext(): void
    {
        if ($next = $this->nextWaiting()) {
            $this->month = $next->published_at ? Carbon::parse($next->published_at)->format('Y-m') : $this->month;
            $this->show('post', (int) $next->id);
        }
    }
}
