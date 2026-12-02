<?php

namespace App\Filament\Pages;

use App\Domain\Pages\PageLayouts;
use App\Domain\Routing\PublicUrls;
use App\Filament\Support\AdminActor;
use App\Filament\Support\NavGroups;
use App\Filament\Support\PageSectionSources;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Order, visibility and look of the sections of Home and About. Edits go to a draft; the public page
 * changes only on publish. Section texts and pictures live elsewhere; PageSectionSources links each one.
 *
 * @property-read Schema $form
 */
class PageLayoutsPage extends Page
{
    protected static ?string $title = 'Bố cục trang';

    protected static ?string $navigationLabel = 'Bố cục trang';

    protected static ?string $slug = 'bo-cuc-trang';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::WEBSITE;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    #[Url]
    public string $page = 'home';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof User && $user->hasPermission('content');
    }

    public function mount(): void
    {
        if (! isset(PageLayouts::PAGES[$this->page])) {
            $this->page = 'home';
        }
        $this->fillFromCurrent();
    }

    public function getSubheading(): ?string
    {
        $draft = $this->draftRow();
        $live = DB::table('page_layouts')->where('page', $this->page)->where('state', 'published')->orderByDesc('version')->first();

        return PageLayouts::PAGES[$this->page]['label'].': '.($live ? 'đang dùng bản '.$live->version : 'đang dùng bố cục gốc')
            .($draft ? ' · có bản nháp '.$draft->version.' chưa xuất bản' : '').'. Trang này quyết định khối nào hiện trên Trang chủ/Giới thiệu và thứ tự của chúng: kéo để đổi chỗ, bật/tắt từng khối, chọn kiểu hiển thị. Sửa xong lưu thành BẢN NHÁP; chỉ khi bấm "Xuất bản" thì website mới đổi (có "Xem trước" và có thể quay về bản cũ). Dưới mỗi khối ghi chữ và ảnh lấy từ đâu, kèm liên kết mở đúng chỗ sửa ở tab mới. Sửa ở đó có tác dụng ngay trên website, không đi qua bản nháp bố cục.';
    }

    public function form(Schema $schema): Schema
    {
        $sections = PageLayouts::PAGES[$this->page]['sections'];

        return $schema->statePath('data')->components([
            Repeater::make('sections')->hiddenLabel()->addable(false)->deletable(false)->reorderable()->reorderableWithButtons()
                ->itemLabel(fn (array $state) => $sections[$state['type'] ?? '']['label'] ?? '')
                ->columns(2)
                ->schema([
                    Hidden::make('type'),
                    View::make('filament.pages.page-section-source')->columnSpanFull()
                        ->viewData(fn (Get $get): array => [
                            'note' => PageSectionSources::note($this->page, (string) $get('type')),
                            'links' => PageSectionSources::links($this->page, (string) $get('type')),
                            'liveUrl' => PageSectionSources::liveUrl($this->page, (string) $get('type')),
                        ]),
                    Toggle::make('visible')->label('Cho phép hiện khối')
                        ->disabled(fn ($get) => ! empty($sections[$get('type')]['required']))
                        ->helperText(fn ($get) => ! empty($sections[$get('type')]['required']) ? 'Khối mở đầu: luôn hiện và luôn ở đầu trang.'
                            : ($this->page === 'about' && $get('type') === 'history' ? 'Mốc lịch sử hiện do giao diện mới hiển thị; công tắc này chỉ bật hoặc tắt cả khối.'
                                : 'Khối chỉ xuất hiện nếu trang có dữ liệu và đã xuất bản bố cục.')),
                    Select::make('variant')->label('Kiểu hiển thị')->selectablePlaceholder(false)
                        ->options(fn ($get) => $sections[$get('type')]['variants'] ?? [])
                        ->visible(fn ($get) => count($sections[$get('type')]['variants'] ?? []) > 1),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('saveDraft')
                ->footer([Actions::make([Action::make('saveDraft')->label('Lưu bản nháp')->submit('saveDraft')->keyBindings(['mod+s'])])]),
            Section::make('Các phiên bản đã xuất bản')->collapsed()->schema([
                View::make('filament.pages.page-layout-history')->viewData(['versions' => $this->history(), 'canRestore' => AdminActor::current()->canPerform('content_publish')]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $actions = [];
        foreach (PageLayouts::PAGES as $key => $page) {
            $actions[] = Action::make('page_'.$key)->label($page['label'])->color($key === $this->page ? 'primary' : 'gray')
                ->url(self::getUrl(['page' => $key]));
        }
        $seo = PageSectionSources::seoLink();
        $actions[] = Action::make('seo')->label($seo['label'])->icon(Heroicon::OutlinedMagnifyingGlass)->color('gray')
            ->visible($seo['url'] !== null)->url($seo['url']);
        $actions[] = Action::make('live')->label('Trang đang chạy')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
            ->url(PublicUrls::base().PageSectionSources::PAGES[$this->page]['path'], shouldOpenInNewTab: true);
        $actions[] = Action::make('preview')->label('Xem trước bản nháp')->icon(Heroicon::OutlinedEye)->color('gray')
            ->visible(fn () => $this->draftRow() !== null)->url(fn () => app(PageLayouts::class)->previewUrl($this->draftRow()))->openUrlInNewTab();
        $actions[] = Action::make('publish')->label('Xuất bản')->icon(Heroicon::OutlinedRocketLaunch)->requiresConfirmation()
            ->modalDescription('Trang công khai sẽ dùng bố cục của bản nháp ngay sau khi xuất bản.')
            ->visible(fn () => $this->draftRow() !== null && AdminActor::current()->canPerform('content_publish'))
            ->action(function (): void {
                $this->saveDraft(notify: false);
                app(PageLayouts::class)->publish((int) $this->draftRow()?->id, AdminActor::current());
                Notification::make()->success()->title('Đã xuất bản bố cục')->send();
                $this->fillFromCurrent();
            });
        $actions[] = Action::make('discard')->label('Bỏ bản nháp')->color('danger')->requiresConfirmation()
            ->visible(fn () => $this->draftRow() !== null)
            ->action(function (): void {
                DB::table('page_layouts')->where('page', $this->page)->where('state', 'draft')->delete();
                $this->fillFromCurrent();
            });

        return $actions;
    }

    public function saveDraft(bool $notify = true): void
    {
        $actor = AdminActor::current();
        $draft = app(PageLayouts::class)->draft($this->page, $actor);
        app(PageLayouts::class)->save((int) $draft->id, array_values($this->form->getState()['sections'] ?? []), $actor);
        if ($notify) {
            Notification::make()->success()->title('Đã lưu bản nháp')->body('Bấm "Xem trước" để kiểm tra, rồi "Xuất bản".')->send();
        }
    }

    public function restore(int $id): void
    {
        app(PageLayouts::class)->restoreAsDraft($id, AdminActor::current());
        Notification::make()->success()->title('Đã mở lại phiên bản thành bản nháp')->body('Xem trước rồi xuất bản để dùng lại.')->send();
        $this->fillFromCurrent();
    }

    /** @return list<array{id: int, version: int, state: string, at: string, by: string, hidden: string}> */
    private function history(): array
    {
        $labels = collect(PageLayouts::PAGES[$this->page]['sections'])->map(fn ($s) => $s['label']);

        return DB::table('page_layouts as l')->leftJoin('users as u', 'u.id', '=', 'l.published_by')->where('l.page', $this->page)
            ->whereIn('l.state', ['published', 'archived'])->orderByDesc('l.version')->limit(20)
            ->get(['l.id', 'l.version', 'l.state', 'l.published_at', 'l.sections', 'u.name'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'version' => (int) $r->version, 'state' => $r->state === 'published' ? 'Đang dùng' : 'Bản cũ',
                'at' => $r->published_at ? date('H:i d/m/Y', strtotime((string) $r->published_at)) : '', 'by' => (string) $r->name,
                'hidden' => collect(PageLayouts::normalise($this->page, json_decode((string) $r->sections, true)))->where('visible', false)
                    ->map(fn ($s) => $labels[$s['type']] ?? $s['type'])->implode(', ')])->all();
    }

    private function draftRow(): ?object
    {
        return DB::table('page_layouts')->where('page', $this->page)->where('state', 'draft')->first();
    }

    private function fillFromCurrent(): void
    {
        $row = $this->draftRow() ?? DB::table('page_layouts')->where('page', $this->page)->where('state', 'published')->orderByDesc('version')->first();
        $this->form->fill(['sections' => PageLayouts::normalise($this->page, $row ? json_decode((string) $row->sections, true) : null)]);
    }
}
