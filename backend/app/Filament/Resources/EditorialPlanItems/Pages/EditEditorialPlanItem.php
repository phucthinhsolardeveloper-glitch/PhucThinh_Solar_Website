<?php

namespace App\Filament\Resources\EditorialPlanItems\Pages;

use App\Domain\Content\EditorialBoard;
use App\Filament\Concerns\SavesAndStays;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\EditorialPlanItems\EditorialPlanItemResource;
use App\Models\EditorialPlanItem;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditEditorialPlanItem extends EditRecord
{
    use SavesAndStays;

    protected static string $resource = EditorialPlanItemResource::class;

    /** A topic is only a plan line. This turns it into a hidden article (or opens the one already written). */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('write')->label('Viết bài từ đề tài này')->icon('heroicon-o-pencil-square')->color('primary')
                ->visible(fn () => ! $this->plan()->post_id)
                ->requiresConfirmation()->modalHeading('Tạo bài viết từ đề tài này?')
                ->modalDescription('Bài được tạo ở trạng thái ẩn, chưa lên website. Bạn sẽ được chuyển tới trang soạn bài.')
                ->action(function () {
                    $post = app(EditorialBoard::class)->createDraft($this->plan());

                    return redirect(ArticleResource::getUrl('edit', ['record' => $post]));
                }),
            Action::make('openPost')->label('Mở bài viết')->icon('heroicon-o-arrow-top-right-on-square')
                ->visible(fn () => (bool) $this->plan()->post_id)
                ->url(fn () => ArticleResource::getUrl('edit', ['record' => $this->plan()->post_id])),
        ];
    }

    private function plan(): EditorialPlanItem
    {
        $record = $this->getRecord();
        assert($record instanceof EditorialPlanItem);

        return $record;
    }

    protected function afterSave(): void
    {
        $item = $this->getRecord();
        if ($item instanceof EditorialPlanItem && $item->wasChanged('scheduled_for') && $item->post_id) {
            // A changed editorial slot also updates the matching *hidden* article's date.
            // Public content is never re-scheduled by a planning-only editor.
            Post::query()->whereKey($item->post_id)->where('kind', 'article')->where('is_visible', false)
                ->update(['published_at' => $item->scheduled_for]);
        }
    }

    public function getSubheading(): ?string
    {
        return 'Điều chỉnh lịch biên tập không tự động đăng bài. Chỉ bài đã duyệt và bật hiển thị mới được hẹn giờ thực tế.';
    }
}
