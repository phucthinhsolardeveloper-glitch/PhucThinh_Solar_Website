<?php

namespace App\Filament\Resources\PostRevisions\Pages;

use App\Filament\Concerns\HasQuickTabs;
use App\Filament\Resources\PostRevisions\PostRevisionResource;
use App\Models\PostRevision;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

/** Edits of pages that are already on the website, by where they stand; "Lịch sử" keeps every published version. */
class ListPostRevisions extends ListRecords
{
    use HasQuickTabs;

    protected static string $resource = PostRevisionResource::class;

    public function getTabs(): array
    {
        return $this->quickTabs([
            'cho-duyet' => ['Chờ duyệt', fn (Builder $query) => $query->where('state', 'draft')->where('review_state', 'waiting')],
            'bi-tra-lai' => ['Bị trả lại', fn (Builder $query) => $query->where('state', 'draft')->where('review_state', 'returned')],
            'dang-viet' => ['Đang viết', fn (Builder $query) => $query->where('state', 'draft')->whereNull('review_state')],
            'lich-su' => ['Lịch sử', fn (Builder $query) => $query->where('state', 'published')],
        ]);
    }

    /** What needs a decision first: waiting, then returned, then drafts in progress; with nothing open, the history. */
    public function getDefaultActiveTab(): string|int|null
    {
        $open = fn (?string $review) => PostRevision::query()->where('state', 'draft')
            ->when($review === null, fn (Builder $q) => $q->whereNull('review_state'), fn (Builder $q) => $q->where('review_state', $review))->exists();

        return match (true) {
            $open('waiting') => 'cho-duyet',
            $open('returned') => 'bi-tra-lai',
            $open(null) => 'dang-viet',
            default => 'lich-su',
        };
    }
}
