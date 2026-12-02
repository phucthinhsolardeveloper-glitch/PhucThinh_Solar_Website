<?php

namespace App\Filament\Resources\Albums;

use App\Filament\Concerns\RequiresPermission;
use App\Filament\Support\Fields;
use App\Filament\Support\InlineEdit;
use App\Filament\Support\NavGroups;
use App\Filament\Support\PublicStatusColumn;
use App\Models\Album;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class AlbumResource extends Resource
{
    use RequiresPermission;

    protected static string $permission = 'media';

    protected static ?string $model = Album::class;

    protected static ?string $modelLabel = 'album ảnh';

    protected static ?string $pluralModelLabel = 'Thư viện ảnh';

    protected static ?string $navigationLabel = 'Album ảnh';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::LIBRARY;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Fields::title('title', 'Tên album'),
                Fields::publicSlug('albums', 'title'),
                Textarea::make('summary')->label('Mô tả')->rows(3)->columnSpanFull(),
                Fields::image('image', 'product', 'Ảnh đại diện'),
                Section::make()->schema([Fields::visible()]),
            ]),
            Fields::bulkImages('product', 'images'),
            Repeater::make('images')->label('Ảnh trong album')->relationship()->orderColumn('sort_order')->reorderable()
                ->schema([Fields::image('path', 'product')->required(), TextInput::make('caption')->label('Chú thích'), Fields::visible('Hiển thị')])
                ->grid(3)->collapsible()->defaultItems(0)->addActionLabel('Thêm ảnh'),
            Fields::seo('product'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $edit = InlineEdit::on($table, static::class);

        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Ảnh')->disk('upload_product')->height(48),
                $edit ? TextInputColumn::make('title')->label('Album')->searchable()->rules(['required', 'string', 'max:255']) : TextColumn::make('title')->label('Album')->searchable(),
                TextColumn::make('images_count')->label('Số ảnh')->counts('images'),
                ToggleColumn::make('is_visible')->label('Hiển thị'),
                PublicStatusColumn::make(besideSwitch: true),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAlbums::route('/'),
            'create' => Pages\CreateAlbum::route('/create'),
            'edit' => Pages\EditAlbum::route('/{record}/edit'),
        ];
    }
}
