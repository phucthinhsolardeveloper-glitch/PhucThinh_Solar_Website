<?php

namespace App\Filament\Resources\Brands;

use App\Filament\Concerns\RequiresPermission;
use App\Filament\Support\Fields;
use App\Filament\Support\InlineEdit;
use App\Filament\Support\NavGroups;
use App\Filament\Support\PublicStatusColumn;
use App\Models\Brand;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class BrandResource extends Resource
{
    use RequiresPermission;

    protected static string $permission = 'catalog';

    protected static ?string $model = Brand::class;

    protected static ?string $modelLabel = 'thương hiệu';

    protected static ?string $pluralModelLabel = 'Thương hiệu';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::CATALOG;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Fields::title(),
                Fields::publicSlug('brands'),
                Textarea::make('summary')->label('Mô tả ngắn')->rows(3)->columnSpanFull(),
                Fields::rich('body', 'Giới thiệu')->columnSpanFull(),
                Fields::image('image', 'product', 'Logo'),
                Select::make('categories')->label('Danh mục liên quan')->relationship('categories', 'name', fn ($query) => $query->whereNull('parent_id')->orderBy('sort_order'))->multiple()->preload()
                    ->helperText('Logo thương hiệu hiện ở đầu trang các danh mục này, kể cả khi chưa có sản phẩm. Thương hiệu đã có sản phẩm trong danh mục thì luôn hiện.'),
                Section::make()->schema([Fields::visible()]),
            ]),
            Section::make('Khối mô tả dùng chung')->relationship('contentSection', Fields::keepRelation('contentSection', fn (array $state) => filled($state['blocks'] ?? null)))->collapsed()
                ->description('Sản phẩm của thương hiệu kế thừa các khối này khi sản phẩm không có mô tả riêng.')
                ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['mode' => 'own'])
                ->schema([Fields::visible('Dùng các khối này'), Fields::contentBlocks()]),
            Fields::seo('product'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $edit = InlineEdit::on($table, static::class);

        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Logo')->disk('upload_product')->height(36),
                $edit ? TextInputColumn::make('name')->label('Thương hiệu')->searchable()->sortable()->rules(['required', 'string', 'max:255']) : TextColumn::make('name')->label('Thương hiệu')->searchable()->sortable(),
                TextColumn::make('products_count')->label('Sản phẩm')->counts('products')->sortable(),
                ToggleColumn::make('is_visible')->label('Hiển thị'),
                PublicStatusColumn::make(besideSwitch: true),
                $edit ? TextInputColumn::make('sort_order')->label('Thứ tự')->type('number')->sortable()->rules(['required', 'integer', 'min:0']) : TextColumn::make('sort_order')->label('Thứ tự')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrands::route('/'),
            'create' => Pages\CreateBrand::route('/create'),
            'edit' => Pages\EditBrand::route('/{record}/edit'),
        ];
    }
}
