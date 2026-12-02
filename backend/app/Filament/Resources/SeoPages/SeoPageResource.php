<?php

namespace App\Filament\Resources\SeoPages;

use App\Filament\Concerns\RequiresPermission;
use App\Filament\Support\Fields;
use App\Filament\Support\InlineEdit;
use App\Filament\Support\NavGroups;
use App\Filament\Support\PublicLink;
use App\Models\SeoMeta;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Title, description and share picture of the fixed pages (home, catalog, news hub…). */
class SeoPageResource extends Resource
{
    use RequiresPermission;

    protected static string $permission = 'settings';

    protected static ?string $model = SeoMeta::class;

    protected static ?string $modelLabel = 'SEO trang';

    protected static ?string $pluralModelLabel = 'SEO các trang chính';

    protected static ?string $navigationLabel = 'SEO trang';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::WEBSITE;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    public const PAGES = ['home' => 'Trang chủ', 'gioi-thieu' => 'Giới thiệu', 'san-pham' => 'Sản phẩm', 'giai-phap' => 'Giải pháp',
        'du-an' => 'Dự án', 'tin-tuc' => 'Tin tức', 'thu-vien-anh' => 'Thư viện ảnh', 'video' => 'Video', 'dai-ly' => 'Đại lý', 'lien-he' => 'Liên hệ'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('page');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Tiêu đề SEO')->maxLength(255)->helperText('Dòng tiêu đề trên Google. Khoảng 50–60 ký tự, đặt cụm khách hay tìm lên đầu, không viết hoa toàn bộ; mỗi trang một tiêu đề riêng.'),
            Textarea::make('description')->label('Mô tả SEO')->rows(3)->maxLength(500)->helperText('Đoạn chữ dưới tiêu đề trên Google. Khoảng 120–155 ký tự, nêu đúng nội dung trang. Google có thể tự chọn đoạn khác.'),
            TextInput::make('keywords')->label('Từ khóa chủ đề')->helperText('Ghi chú chủ đề của trang. Google không dùng ô này để xếp hạng.'),
            Fields::image('image', 'seopage', 'Ảnh chia sẻ'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $edit = InlineEdit::on($table, static::class);

        return $table
            ->columns([
                TextColumn::make('page')->label('Trang')->formatStateUsing(fn ($state) => self::PAGES[$state] ?? $state),
                $edit ? TextInputColumn::make('title')->label('Tiêu đề SEO')->rules(['nullable', 'string', 'max:255']) : TextColumn::make('title')->label('Tiêu đề SEO')->limit(60),
                $edit ? TextInputColumn::make('description')->label('Mô tả')->rules(['nullable', 'string', 'max:500']) : TextColumn::make('description')->label('Mô tả')->limit(60)->toggleable(),
            ])
            ->recordActions([PublicLink::row(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSeoPages::route('/')];
    }
}
