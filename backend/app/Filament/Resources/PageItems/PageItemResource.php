<?php

namespace App\Filament\Resources\PageItems;

use App\Filament\Concerns\RequiresPermission;
use App\Filament\Support\Fields;
use App\Filament\Support\InlineEdit;
use App\Filament\Support\NavGroups;
use App\Filament\Support\PublicLink;
use App\Models\PageItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Small editable blocks of the fixed pages: home steps, about history, dealer benefits, page intros and CTAs. */
class PageItemResource extends Resource
{
    use RequiresPermission;

    protected static string $permission = 'content';

    protected static ?string $model = PageItem::class;

    protected static ?string $modelLabel = 'mục nội dung';

    protected static ?string $pluralModelLabel = 'Nội dung các trang';

    protected static ?string $navigationLabel = 'Nội dung trang';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::WEBSITE;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    /**
     * section => [label, fields shown]; sections not listed show every field. Show a field only when the page
     * uses it (assembler and Nuxt component), so nothing staff type is silently ignored.
     */
    public const SECTIONS = [
        'home.process' => ['Trang chủ · Quy trình làm việc', ['title', 'summary', 'figure']],
        'home.about' => ['Trang chủ · Giới thiệu ngắn', ['title', 'summary', 'extra']],
        'home.about_points' => ['Trang chủ · Điểm nổi bật giới thiệu', ['title', 'summary', 'image']],
        'home.dealer' => ['Trang chủ · Khối đại lý', ['title', 'summary']],
        'home.dealer_points' => ['Trang chủ · Quyền lợi đại lý (tối đa 4 dòng)', ['title']],
        'home.energy_chain' => ['Trang chủ · Chuỗi năng lượng', ['title', 'subtitle', 'summary', 'figure', 'image']],
        'about.history' => ['Giới thiệu · Nội dung mở đầu (mốc lịch sử dùng giao diện riêng)', ['title', 'body', 'image']],
        'about.compass' => ['Giới thiệu · Sứ mệnh, tầm nhìn', ['title', 'body', 'image']],
        'about.reasons' => ['Giới thiệu · Lý do chọn chúng tôi', ['title', 'summary', 'image']],
        'about.principles' => ['Giới thiệu · Nguyên tắc', ['title', 'summary', 'image']],
        'about.team' => ['Giới thiệu · Đội ngũ', ['title', 'summary', 'body', 'image']],
        'contact.intro' => ['Liên hệ · Lời giới thiệu (trang chưa hiển thị)', ['title', 'body']],
        'dealer.intro' => ['Đại lý · Phần mở đầu', ['title', 'summary']],
        'dealer.overview' => ['Đại lý · Tổng quan', ['title', 'summary']],
        'dealer.benefits' => ['Đại lý · Quyền lợi', ['title', 'summary', 'image']],
        'dealer.stats' => ['Đại lý · Số liệu', ['title', 'figure']],
        'dealer.support' => ['Đại lý · Hỗ trợ', ['title', 'summary']],
        'dealer.testimonials' => ['Đại lý · Phản hồi đại lý', ['title', 'summary', 'body', 'image']],
        'product.commitments' => ['Trang sản phẩm · Cam kết', ['title', 'image']],
        'catalog.benefits' => ['Danh mục · Lợi ích', ['title', 'summary']],
        'search.suggestions' => ['Tìm kiếm · Gợi ý', ['title']],
        'solutions.intro' => ['Giải pháp · Phần mở đầu', ['title', 'summary', 'body', 'image']],
        'solutions.cta' => ['Giải pháp · Lời mời tư vấn', ['title', 'subtitle', 'summary', 'image']],
        'news.intro' => ['Tin tức · Phần mở đầu', ['title', 'summary']],
        'news.cta' => ['Tin tức · Lời mời tư vấn', ['title', 'summary', 'extra', 'image']],
        'projects.intro' => ['Dự án · Phần mở đầu', ['title', 'summary']],
        'projects.benefits' => ['Dự án · Lợi ích', ['title', 'image']],
        'projects.trust' => ['Dự án · Cam kết', ['title', 'image']],
        'projects.cta' => ['Dự án · Lời mời tư vấn', ['title', 'summary', 'extra', 'image']],
        'site.footer' => ['Chân trang · Giới thiệu công ty', ['title', 'body']],
    ];

    private const FIELD_LABELS = ['title' => 'Tiêu đề', 'subtitle' => 'Tiêu đề phụ', 'summary' => 'Mô tả ngắn', 'body' => 'Nội dung',
        'extra' => 'Chữ trên nút', 'figure' => 'Con số', 'image' => 'Ảnh', 'link' => 'Liên kết'];

    /** @return array<string, string> */
    public static function sectionOptions(): array
    {
        return array_map(fn ($section) => $section[0], self::SECTIONS);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('section', array_keys(self::SECTIONS));
    }

    private static function shows(string $field): \Closure
    {
        return fn (Get $get) => in_array($field, self::SECTIONS[$get('section')][1] ?? array_keys(self::FIELD_LABELS), true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('section')->label('Thuộc phần')->options(fn () => self::sectionOptions())->required()->searchable()->live()->columnSpanFull()
                // A new row made from a list filtered to one section starts in that section.
                ->default(fn ($livewire) => $livewire->tableFilters['section']['value'] ?? null),
            TextInput::make('title')->label(self::FIELD_LABELS['title'])->visible(self::shows('title')),
            TextInput::make('subtitle')->label(fn (Get $get) => $get('section') === 'solutions.cta' ? 'Chữ trên nút' : self::FIELD_LABELS['subtitle'])
                ->visible(self::shows('subtitle')),
            TextInput::make('figure')->label(self::FIELD_LABELS['figure'])->visible(self::shows('figure')),
            TextInput::make('link')->label(self::FIELD_LABELS['link'])->visible(self::shows('link')),
            TextInput::make('extra')->label(self::FIELD_LABELS['extra'])->visible(self::shows('extra')),
            Textarea::make('summary')->label(self::FIELD_LABELS['summary'])->rows(3)->columnSpanFull()->visible(self::shows('summary')),
            Fields::rich('body', self::FIELD_LABELS['body'])->columnSpanFull()->visible(self::shows('body')),
            Fields::image('image', 'news')->visible(self::shows('image')),
            Fields::visible('Bật dữ liệu')->helperText('Bật để trang có thể lấy dòng này. Dấu bật không xác nhận nội dung đang xuất hiện trên giao diện.'),
            Fields::sort(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $edit = InlineEdit::on($table, static::class);

        return $table
            ->defaultSort('section')
            ->defaultGroup('section')
            ->columns([
                ImageColumn::make('image')->label('Ảnh')->disk('upload_news')->height(36),
                $edit ? TextInputColumn::make('title')->label('Tiêu đề')->placeholder('—')->rules(['nullable', 'string', 'max:255']) : TextColumn::make('title')->label('Tiêu đề')->searchable()->limit(60)->placeholder('—'),
                TextColumn::make('section')->label('Phần')->formatStateUsing(fn ($state) => self::sectionOptions()[$state] ?? $state)->toggleable(),
                IconColumn::make('is_visible')->label('Bật dữ liệu')->boolean()
                    ->tooltip('Chỉ cho biết dòng dữ liệu được bật. Nội dung lên trang còn phụ thuộc bố cục và cách trang sử dụng dữ liệu.'),
                $edit ? TextInputColumn::make('sort_order')->label('Thứ tự')->type('number')->sortable()->rules(['required', 'integer', 'min:0']) : TextColumn::make('sort_order')->label('Thứ tự')->sortable(),
            ])
            ->groups([Group::make('section')->label('Phần')->getTitleFromRecordUsing(fn (PageItem $record) => self::sectionOptions()[$record->section] ?? $record->section)])
            ->filters([
                SelectFilter::make('section')->label('Phần')->options(fn () => self::sectionOptions())->searchable(),
                SelectFilter::make('is_visible')->label('Trạng thái')->options([1 => 'Đang bật', 0 => 'Đã lưu trữ'])->default('1'),
            ])
            ->recordActions([PublicLink::row(), EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePageItems::route('/')];
    }
}
