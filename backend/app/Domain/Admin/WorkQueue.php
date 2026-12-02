<?php

namespace App\Domain\Admin;

use App\Domain\Analytics\CountedOrders;
use App\Domain\Catalog\Health\CatalogHealth;
use App\Domain\Content\EditorialBoard;
use App\Domain\Media\MediaInventory;
use App\Domain\Outbox\Outbox;
use App\Domain\Shipping\NhatTin\NtlStatus;
use App\Filament\Pages\EditorialCalendarPage;
use App\Filament\Pages\IntegrationsPage;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PostRevisions\PostRevisionResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Everything waiting for someone, by kind, each row linking to where it is handled. Only what the user may see;
 * "mine" keeps enquiries assigned to them (or nobody) and drafts they wrote.
 */
final class WorkQueue
{
    /**
     * @return list<array{key: string, title: string, tone: string, count: int, more: ?string, items: list<array{label: string, meta: string, url: string}>, refs?: list<string>}>
     */
    public function sections(User $user, bool $mine = false, bool $withSystem = true): array
    {
        $sections = [];
        if ($user->hasPermission('orders')) {
            $transfer = Order::query()->whereNotNull('transfer_reported_at')->where('payment_status', 'unpaid')->where('status', '!=', 'cancelled');
            $sections[] = $this->section('transfer', 'Khách báo đã chuyển khoản, chờ đối chiếu', 'danger', $transfer->clone()->oldest('transfer_reported_at'),
                fn (Order $o) => [$o->code.' · '.$o->customer_name, $this->money($o->total).' · báo lúc '.$this->when($o->transfer_reported_at), OrderResource::getUrl('edit', ['record' => $o])],
                OrderResource::getUrl('index', ['tab' => 'bao-ck']));
            $sections[] = $this->section('shipment_trouble', 'Vận đơn có sự cố, đang hoàn hoặc chưa rõ kết quả', 'danger',
                self::orderTodo(Order::query(), 'trouble')->with('latestShipment')->oldest('updated_at'),
                fn (Order $o) => [$o->code.' · '.$o->customer_name.' · '.$o->phone,
                    (NtlStatus::LABELS[$o->latestShipment->status] ?? '').' · '.($o->latestShipment->bill_code ?? $o->latestShipment->ref_code), OrderResource::getUrl('edit', ['record' => $o])],
                OrderResource::getUrl().'?filters[todo][value]=trouble');
            $sections[] = $this->section('cod', 'Đã giao, chờ đối soát tiền thu hộ', 'warning',
                self::orderTodo(Order::query(), 'cod')->with('latestShipment')->oldest('updated_at'),
                fn (Order $o) => [$o->code.' · '.$o->customer_name, 'thu hộ '.$this->money($o->latestShipment->cod_amount).' · vận đơn '.$o->latestShipment->bill_code, OrderResource::getUrl('edit', ['record' => $o])],
                OrderResource::getUrl().'?filters[todo][value]=cod');
            $sections[] = $this->section('orders', 'Đơn hàng mới chưa xử lý', 'warning', self::newOrders()->oldest(),
                fn (Order $o) => [$o->code.' · '.$o->customer_name.' · '.$o->phone, $this->money($o->total).' · đặt '.$this->when($o->created_at), OrderResource::getUrl('edit', ['record' => $o])],
                OrderResource::getUrl('index', ['tab' => 'moi']));
            $sections[] = $this->section('unshipped', 'Đơn đã xác nhận quá 24 giờ, chưa có vận đơn', 'warning',
                self::orderTodo(Order::query(), 'unshipped')->oldest('updated_at'),
                fn (Order $o) => [$o->code.' · '.$o->customer_name, 'xác nhận '.$this->when($o->updated_at), OrderResource::getUrl('edit', ['record' => $o])],
                OrderResource::getUrl().'?filters[todo][value]=unshipped');
        }
        if ($user->hasPermission('leads')) {
            $scope = fn ($q) => $mine ? $q->where(fn ($q) => $q->where('assigned_to', $user->id)->orWhereNull('assigned_to')) : $q;
            $sections[] = $this->section('overdue', 'Liên hệ quá hạn hẹn gọi lại', 'danger',
                Lead::query()->whereNotIn('status', ['done', 'spam'])->where('follow_up_at', '<', now())->tap($scope)->oldest('follow_up_at'),
                fn (Lead $l) => [$l->name.' · '.$l->phone, 'hẹn '.$this->when($l->follow_up_at).($l->assignee ? ' · '.$l->assignee->getAttribute('name') : ' · chưa phân công'), LeadResource::getUrl().'?search='.urlencode((string) $l->phone)],
                LeadResource::getUrl().'?filters[overdue][isActive]=1');
            $sections[] = $this->section('leads', 'Liên hệ / tư vấn mới chưa gọi', 'warning',
                Lead::query()->where('status', 'new')->tap($scope)->oldest(),
                fn (Lead $l) => [$l->name.' · '.$l->phone, (LeadResource::KINDS[$l->kind] ?? $l->kind).' · gửi '.$this->when($l->created_at), LeadResource::getUrl().'?search='.urlencode((string) $l->phone)],
                LeadResource::getUrl().'?filters[status][value]=new');
        }
        if ($user->hasPermission('reviews')) {
            $sections[] = $this->section('reviews', 'Đánh giá chờ duyệt', 'info', Review::query()->whereNull('parent_id')->where('status', 'pending')->oldest(),
                fn (Review $r) => [(string) ($r->name ?? 'Khách'), str((string) $r->content)->limit(80)->toString(), ReviewResource::getUrl().'?filters[status][value]=pending'],
                ReviewResource::getUrl().'?filters[status][value]=pending');
        }
        if ($user->hasPermission('content')) {
            if ($user->canPerform('content_publish')) {
                $sections[] = $this->section('review', 'Bản nháp chờ duyệt', 'warning',
                    PostRevision::query()->with('post', 'requester')->where('state', 'draft')->where('review_state', 'waiting')->oldest('review_requested_at'),
                    fn (PostRevision $r) => [(string) $r->post?->title, 'gửi bởi '.($r->requester->name ?? '—').' '.$this->when($r->review_requested_at), PostRevisionResource::getUrl('edit', ['record' => $r])],
                    PostRevisionResource::getUrl('index', ['tab' => 'cho-duyet']));
            }
            $sections[] = $this->section('returned', 'Bản nháp bị trả lại', 'danger',
                PostRevision::query()->with('post')->where('state', 'draft')->where('review_state', 'returned')
                    ->when($mine, fn ($q) => $q->where(fn ($q) => $q->where('review_requested_by', $user->id)->orWhere('updated_by', $user->id))),
                fn (PostRevision $r) => [(string) $r->post?->title, (string) $r->review_note, PostRevisionResource::getUrl('edit', ['record' => $r])],
                PostRevisionResource::getUrl('index', ['tab' => 'bi-tra-lai']));
            if ($user->canPerform('content_publish')) {
                $sections[] = $this->section('waiting_articles', 'Bài đã viết, chờ duyệt', 'warning', app(EditorialBoard::class)->waiting(),
                    fn (Post $p) => [(string) $p->title, 'lịch '.$this->when($p->published_at), EditorialCalendarPage::getUrl(['month' => $p->published_at ? Carbon::parse($p->published_at)->format('Y-m') : '', 'state' => 'waiting'])],
                    EditorialCalendarPage::getUrl(['state' => 'waiting']));
            }
            $sections[] = $this->section('scheduled', 'Bài hẹn giờ đăng trong 7 ngày', 'info',
                self::scheduledThisWeek(Post::query()->where('kind', 'article'))->orderBy('published_at'),
                fn (Post $p) => [(string) $p->title, 'đăng lúc '.Carbon::parse($p->published_at)->format('H:i d/m'), ArticleResource::getUrl('edit', ['record' => $p])],
                ArticleResource::getUrl().'?filters[scheduled_week][isActive]=1');
        }
        $alerts = $withSystem ? $this->systemAlerts($user) : [];
        if ($alerts !== []) {
            $sections[] = ['key' => 'system', 'title' => 'Cảnh báo hệ thống', 'tone' => 'danger', 'count' => count($alerts), 'more' => null, 'items' => $alerts, 'refs' => []];
        }
        if ($user->hasPermission('catalog')) {
            $issues = app(CatalogHealth::class)->cached();
            // One line per product, with everything wrong with it, so the count matches the filtered product list.
            $broken = [];
            foreach (CatalogHealth::CHECKS as $key => [$severity, $label]) {
                if ($severity !== 'error') {
                    continue;
                }
                foreach ($issues[$key] ?? [] as $product) {
                    if (($id = CatalogHealth::productId($product)) !== null) {
                        $broken[$id]['name'] ??= $key === 'duplicate_slug' ? null : $product['name'];
                        $broken[$id]['labels'][] = $label;
                    }
                }
            }
            $names = Product::query()->whereKey(array_keys($broken))->pluck('name', 'id');
            $items = [];
            foreach ($broken as $id => $row) {
                $items[] = ['label' => (string) ($row['name'] ?? $names[$id] ?? ''), 'meta' => implode(' · ', $row['labels']),
                    'url' => ProductResource::getUrl('edit', ['record' => $id])];
            }
            $sections[] = ['key' => 'products', 'title' => 'Sản phẩm đang hiện nhưng có lỗi', 'tone' => 'danger', 'count' => count($items),
                'more' => ProductResource::getUrl('index', ['filters' => ['health' => ['value' => 'errors']]]), 'items' => array_slice($items, 0, 10), 'refs' => []];
        }

        return array_values(array_filter($sections, fn ($s) => $s['count'] > 0));
    }

    /**
     * Failures nobody is looking at until a customer complains: notification e-mail, leads that could not be passed on, and
     * pictures the website still points to. Each row opens where it can be looked into, and only for who may see it.
     *
     * @return list<array{label: string, meta: string, url: string}>
     */
    private function systemAlerts(User $user): array
    {
        $rows = [];
        $mail = Outbox::health();
        if ($user->hasPermission('settings') && ($failed = $mail['failed'] + $mail['failed_jobs']) > 0) {
            $rows[] = ['label' => $failed.' email thông báo gửi thất bại', 'meta' => 'Kiểm tra cấu hình mail trên server', 'url' => IntegrationsPage::getUrl()];
        }
        if ($user->hasPermission('leads') && $mail['crm_failed'] > 0) {
            $rows[] = ['label' => $mail['crm_failed'].' liên hệ chưa chuyển được sang CRM', 'meta' => 'Vẫn xem được trong mục Liên hệ', 'url' => LeadResource::getUrl()];
        }
        if ($user->hasPermission('media') && ($broken = MediaInventory::health()['broken']) > 0) {
            $rows[] = ['label' => $broken.' chỗ trên website trỏ tới ảnh không còn', 'meta' => 'Mở tệp bị mất để thay ảnh', 'url' => MediaFileResource::getUrl().'?filters[on_disk][value]=0'];
        }

        return $rows;
    }

    /**
     * New orders someone has to handle, the same set the dashboard counts: an unpaid online (VNPay) order is a payment
     * that has not gone through, not work yet.
     *
     * @return Builder<Order>
     */
    public static function newOrders(): Builder
    {
        return Order::query()->where('status', 'new')->where(fn (Builder $q) => CountedOrders::apply($q->getQuery()));
    }

    /**
     * Switched-on articles that go live within seven days: the count and the list it opens share this condition.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function scheduledThisWeek(Builder $query): Builder
    {
        return $query->where('is_visible', true)->whereBetween('published_at', [now(), now()->addDays(7)]);
    }

    /** Order queues with their own filter on the order list, so a section and the list it opens count the same orders. */
    public const ORDER_TODOS = ['trouble' => 'Vận đơn cần xử lý', 'cod' => 'Chờ đối soát tiền thu hộ', 'unshipped' => 'Xác nhận quá 24 giờ, chưa có vận đơn'];

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function orderTodo(Builder $query, string $todo): Builder
    {
        return match ($todo) {
            'trouble' => $query->whereHas('latestShipment', fn (Builder $q) => $q->whereIn('status', ['failed', 'returning', 'unknown'])),
            'cod' => $query->where('payment_status', 'unpaid')->whereHas('latestShipment', fn (Builder $q) => $q->where('status', 'delivered')->where('cod_amount', '>', 0)),
            'unshipped' => $query->where('status', 'confirmed')->where('updated_at', '<', now()->subDay())->whereDoesntHave('shipments'),
            default => $query,
        };
    }

    /** Sections that count toward the menu badge. */
    private const URGENT = ['transfer', 'orders', 'shipment_trouble', 'overdue', 'leads', 'review'];

    /**
     * Count shown on the menu: distinct orders, enquiries and drafts a customer or colleague is waiting on.
     * A record in two sections (a new order whose transfer was reported, an overdue enquiry that is also new)
     * is counted once; each section on the page still shows its own count.
     */
    public function urgentCount(User $user): int
    {
        return collect($this->sections($user, false, false))->whereIn('key', self::URGENT)->flatMap(fn ($s) => $s['refs'] ?? [])->unique()->count();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<*>  $query
     * @param  callable(mixed): array{0: string, 1: string, 2: string}  $row
     * @return array{key: string, title: string, tone: string, count: int, more: ?string, items: list<array{label: string, meta: string, url: string}>}
     */
    private function section(string $key, string $title, string $tone, $query, callable $row, ?string $more): array
    {
        $count = $query->clone()->count();
        $refs = $count === 0 || ! in_array($key, self::URGENT, true) ? [] : $query->clone()->reorder()->pluck($query->getModel()->getQualifiedKeyName())
            ->map(fn ($id) => class_basename($query->getModel()).':'.$id)->all();
        $items = $count === 0 ? [] : $query->limit(10)->get()->map(function ($record) use ($row) {
            [$label, $meta, $url] = $row($record);

            return ['label' => $label, 'meta' => $meta, 'url' => $url];
        })->all();

        return ['key' => $key, 'title' => $title, 'tone' => $tone, 'count' => $count, 'more' => $more, 'items' => $items, 'refs' => $refs];
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.').'đ';
    }

    private function when(mixed $at): string
    {
        return $at ? Carbon::parse($at)->format('H:i d/m') : '—';
    }
}
