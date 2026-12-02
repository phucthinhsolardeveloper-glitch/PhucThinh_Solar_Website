<?php

namespace App\Filament\Resources\Orders;

use App\Domain\Admin\WorkQueue;
use App\Domain\Commerce\BankTransfer;
use App\Domain\Commerce\CustomerHistory;
use App\Domain\Commerce\OrderExporter;
use App\Domain\Commerce\OrderLifecycle;
use App\Domain\Shipping\NhatTin\NtlException;
use App\Domain\Shipping\NhatTin\NtlStatus;
use App\Domain\Shipping\ShipmentAutomation;
use App\Domain\Shipping\Shipments;
use App\Domain\Shipping\Warehouses;
use App\Filament\Concerns\RequiresPermission;
use App\Filament\Support\AdminActor;
use App\Filament\Support\NavGroups;
use App\Filament\Support\NewFeatures;
use App\Models\Order;
use App\Models\Shipment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

/** Orders placed on the site. Staff change the status and notes; what the customer ordered stays as placed. */
class OrderResource extends Resource
{
    use RequiresPermission;

    protected static string $permission = 'orders';

    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|UnitEnum|null $navigationGroup = NavGroups::SALES;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public const STATUSES = ['new' => 'Mới', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'done' => 'Hoàn tất', 'cancelled' => 'Đã hủy'];

    public const PAYMENT = ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'refunded' => 'Đã hoàn tiền'];

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'customer_name', 'phone', 'email'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Order $record */
        return ['Khách' => $record->customer_name.' · '.$record->phone, 'Trạng thái' => self::STATUSES[$record->status] ?? $record->status];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $new = WorkQueue::newOrders()->count();

        return $new > 0 ? (string) $new : null;
    }

    private static function money(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.').'đ';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Xử lý')->columnSpan(1)->schema([
                Select::make('status')->label('Trạng thái')->required()
                    ->options(fn (?Order $record) => $record ? OrderLifecycle::statusChoices((string) $record->status, self::STATUSES) : self::STATUSES),
                Select::make('warehouse_id')->label(NewFeatures::label('Kho xuất hàng', 'kho-don-hang'))->options(fn () => app(Warehouses::class)->options())->placeholder('Chưa chọn kho')
                    ->disabled(fn (?Order $record) => $record?->shipments()->exists() ?? false)
                    ->helperText(fn (?Order $record) => $record ? self::warehouseHint($record) : null),
                Textarea::make('notes')->label('Ghi chú nội bộ')->rows(4),
            ]),
            // Read-only facts as text, not greyed-out inputs: what was ordered stays as placed.
            Section::make('Khách hàng')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('customer_name')->label('Họ tên')->weight('bold')
                    ->helperText(fn (Order $record) => app(CustomerHistory::class)->label($record->phone, exceptOrder: (int) $record->id) ?: 'Khách mua lần đầu'),
                TextEntry::make('phone')->label('Điện thoại')->copyable()->copyMessage('Đã chép số')
                    ->suffixActions([
                        Action::make('call')->icon('heroicon-m-phone')->tooltip('Gọi')->url(fn (Order $record) => 'tel:'.CustomerHistory::normalise($record->phone)),
                        Action::make('zalo')->icon('heroicon-m-chat-bubble-left-ellipsis')->tooltip('Nhắn Zalo')
                            ->url(fn (Order $record) => 'https://zalo.me/'.CustomerHistory::normalise($record->phone), shouldOpenInNewTab: true),
                    ]),
                TextEntry::make('address_full')->label('Địa chỉ giao')->state(fn (Order $record) => OrderExporter::address($record->loadMissing('ward', 'province'))),
                TextEntry::make('email')->label('Email')->placeholder('—')->copyable(),
                TextEntry::make('code')->label('Mã đơn')->copyable()
                    ->helperText(fn (Order $record) => 'Đặt lúc '.Carbon::parse($record->created_at)->format('H:i d/m/Y')),
                TextEntry::make('payment_method')->label('Thanh toán')
                    ->state(fn (Order $record) => ($record->paymentMethod->name ?? ($record->payment_code === 'vnpay' ? 'VNPay' : '—')).' · '.(self::PAYMENT[$record->payment_status] ?? $record->payment_status))
                    ->helperText(fn (Order $record) => $record->payment_reference ? 'Mã giao dịch '.$record->payment_reference : null),
                TextEntry::make('transfer')->label('Chuyển khoản cần nhận')->columnSpanFull()
                    ->visible(fn (?Order $record) => $record && app(BankTransfer::class)->active((int) $record->id) !== null)
                    ->state(function (Order $record) {
                        $i = app(BankTransfer::class)->active((int) $record->id);

                        return $i ? self::money($i->amount).' · nội dung '.$i->reference.' · '.$i->bank_name.' '.$i->account_no
                            .($record->transfer_reported_at ? ' · khách báo đã chuyển lúc '.Carbon::parse($record->transfer_reported_at)->format('H:i d/m') : '') : '';
                    }),
                TextEntry::make('requirements')->label('Yêu cầu của khách')->placeholder('Không có')->columnSpanFull(),
                // Only for buyers who accepted cookies; most orders have none.
                TextEntry::make('campaign')->label('Nguồn quảng cáo')->columnSpanFull()->visible(fn (?Order $record) => filled($record?->campaign))
                    ->formatStateUsing(function ($state) {
                        parse_str((string) $state, $c);

                        return implode(' · ', array_filter([$c['utm_source'] ?? '', $c['utm_medium'] ?? '', $c['utm_campaign'] ?? '']));
                    }),
            ]),
            Section::make('Sản phẩm')->columnSpanFull()->schema([
                View::make('filament.order-items')->viewData(fn (?Order $record) => ['order' => $record?->loadMissing('items')]),
            ]),
            Section::make('Vận chuyển')->columnSpanFull()->visible(fn (?Order $record) => $record?->shipments()->exists() ?? false)->schema([
                Repeater::make('shipments')->hiddenLabel()->relationship()->disabled()->addable(false)->deletable(false)->reorderable(false)
                    ->schema([
                        TextInput::make('bill_code')->label('Mã vận đơn')->formatStateUsing(fn ($state, $record) => ($state ?: '—').($record?->environment === 'mock' ? ' (mô phỏng)' : '')),
                        TextInput::make('status')->label('Trạng thái')->formatStateUsing(fn ($state) => NtlStatus::LABELS[$state] ?? $state),
                        TextInput::make('fee')->label('Cước (đ)')->formatStateUsing(fn ($state) => $state === null ? '—' : self::money($state)),
                        TextInput::make('cod_amount')->label('Thu hộ (đ)')->formatStateUsing(fn ($state) => self::money($state)),
                        TextInput::make('ref_code')->label('Mã tham chiếu'),
                        TextInput::make('error')->label('Lỗi')->visible(fn ($state) => filled($state))->columnSpanFull(),
                        TextInput::make('history')->label('Hành trình')->columnSpanFull()->dehydrated(false)
                            ->formatStateUsing(fn ($record) => $record ? $record->events()->limit(5)->get()->map(fn ($e) => ($e->happened_at?->format('H:i d/m') ?? '').' '.$e->status_name)->implode(' · ') : ''),
                    ])->columns(5),
            ]),
            Section::make('Email và phiếu đơn hàng')->columnSpanFull()->collapsed()->schema([
                View::make('filament.order-messages')->viewData(fn (?Order $record) => ['order' => $record]),
            ]),
            Section::make('Lịch sử thanh toán')->columnSpanFull()->collapsed()->schema([
                Repeater::make('payments')->hiddenLabel()->relationship()->disabled()->addable(false)->deletable(false)->reorderable(false)
                    ->schema([
                        TextInput::make('status')->label('Trạng thái'),
                        TextInput::make('provider')->label('Nguồn'),
                        TextInput::make('provider_reference')->label('Mã tham chiếu'),
                        TextInput::make('amount')->label('Số tiền (đ)'),
                        TextInput::make('created_at')->label('Ghi nhận lúc'),
                    ])->columns(5),
            ]),
        ]);
    }

    /** What the order's products say about where it ships from, for the "Kho xuất hàng" field. */
    public static function warehouseHint(Order $order): string
    {
        $warehouses = app(Warehouses::class);
        $held = $warehouses->holdingForOrder($order);
        $names = $warehouses->options();
        $where = implode(', ', array_map(fn (int $id) => $names[$id] ?? '#'.$id, $held['ids']));
        $unassigned = $held['unassigned'] > 0 ? $held['unassigned'].' sản phẩm chưa gán kho' : '';
        if (count($held['ids']) > 1) {
            return 'Đơn có hàng ở nhiều kho ('.$where.'). Chọn kho sẽ xuất hàng trước khi tạo vận đơn.'.($unassigned !== '' ? ' '.$unassigned.'.' : '');
        }
        if (count($held['ids']) === 1) {
            return 'Hàng trong đơn đang ở '.$where.'.'.($unassigned !== '' ? ' '.$unassigned.'.' : '');
        }

        return $unassigned !== '' ? $unassigned.'. Chọn kho xuất hàng, hoặc để trống để dùng người gửi mặc định.' : 'Để trống để dùng người gửi mặc định.';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('latestShipment'))
            ->columns([
                TextColumn::make('code')->label('Mã đơn')->searchable()->weight('bold'),
                TextColumn::make('created_at')->label('Ngày đặt')->dateTime('H:i d/m/Y')->sortable()->visibleFrom('md'),
                TextColumn::make('customer_name')->label('Khách hàng')->searchable(['customer_name', 'phone', 'email'])
                    ->description(fn (Order $record) => trim($record->phone.(($h = app(CustomerHistory::class)->label($record->phone, exceptOrder: (int) $record->id)) !== '' ? ' · '.$h : ''))),
                TextColumn::make('total')->label('Tổng tiền')->visibleFrom('sm')->formatStateUsing(fn ($state) => self::money($state))->sortable(),
                TextColumn::make('status')->label('Trạng thái')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'new' => 'warning', 'done' => 'success', 'cancelled' => 'gray', default => 'info'
                    })
                    ->icon(fn (Order $record) => (OrderLifecycle::STATUS_TRANSITIONS[$record->status] ?? []) !== [] ? 'heroicon-m-pencil-square' : null)->iconPosition('after')
                    ->tooltip(fn (Order $record) => (OrderLifecycle::STATUS_TRANSITIONS[$record->status] ?? []) !== [] ? 'Bấm để đổi trạng thái' : null)
                    ->action(self::quickStatusAction('statusFromColumn')),
                TextColumn::make('shipping')->label('Vận chuyển')->badge()
                    ->state(fn (Order $record) => $record->latestShipment ? (NtlStatus::LABELS[$record->latestShipment->status] ?? $record->latestShipment->status)
                        : (in_array($record->status, ['new', 'confirmed'], true) ? 'Tạo vận đơn' : null))
                    ->placeholder('—')
                    ->description(fn (Order $record) => $record->latestShipment?->bill_code)
                    ->color(fn (Order $record) => match ($record->latestShipment?->status) {
                        'delivered' => 'success', 'failed', 'returning', 'returned', 'unknown' => 'danger', 'cancelled' => 'gray', null => 'primary', default => 'info',
                    })
                    ->icon(fn (Order $record) => $record->latestShipment ? 'heroicon-m-truck' : 'heroicon-m-plus')
                    ->tooltip('Bấm để tạo vận đơn hoặc xem hành trình')
                    ->action(self::shippingAction()),
                TextColumn::make('warehouse_id')->label('Kho')->visibleFrom('lg')->formatStateUsing(fn ($state) => $state ? (app(Warehouses::class)->options()[(int) $state] ?? '—') : '—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment_status')->label('Thanh toán')->visibleFrom('lg')->badge()->formatStateUsing(fn ($state) => self::PAYMENT[$state] ?? $state)
                    ->color(fn ($state) => $state === 'paid' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Trạng thái')->options(self::STATUSES),
                SelectFilter::make('payment_status')->label('Thanh toán')->options(self::PAYMENT),
                SelectFilter::make('todo')->label('Việc cần làm')->options(WorkQueue::ORDER_TODOS)
                    ->query(fn (Builder $query, array $data) => WorkQueue::orderTodo($query, (string) ($data['value'] ?? ''))),
                SelectFilter::make('shipping')->label('Vận chuyển')->options([
                    'none' => 'Chưa có vận đơn (đơn mới / đã xác nhận)', 'moving' => 'Đang trên đường', 'trouble' => 'Có sự cố / hoàn / chưa rõ', 'delivered' => 'Đã giao',
                ])->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'none' => $query->whereIn('status', ['new', 'confirmed'])->whereDoesntHave('shipments', fn (Builder $q) => $q->whereIn('status', Shipments::ACTIVE)),
                    'moving' => $query->whereHas('shipments', fn (Builder $q) => $q->whereIn('status', ['draft', 'waiting_pickup', 'in_transit', 'out_for_delivery'])),
                    'trouble' => $query->whereHas('shipments', fn (Builder $q) => $q->whereIn('status', ['failed', 'returning', 'returned', 'unknown'])),
                    'delivered' => $query->whereHas('shipments', fn (Builder $q) => $q->where('status', 'delivered')),
                    default => $query,
                }),
                SelectFilter::make('province_id')->label('Tỉnh / thành')->relationship('province', 'name')->searchable()->preload(),
                Filter::make('created')->columns(2)->columnSpan(2)->schema([
                    DatePicker::make('from')->label('Từ ngày'),
                    DatePicker::make('until')->label('Đến ngày'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                EditAction::make()->label('Xem / xử lý'),
                Action::make('print')->label('In')->icon(Heroicon::OutlinedPrinter)->iconButton()->tooltip('In đơn hàng')
                    ->url(fn (Order $record) => route('order.print', $record), true),
                Action::make('excel')->label('Excel')->icon(Heroicon::OutlinedArrowDownTray)->iconButton()->tooltip('Tải phiếu đơn hàng (Excel)')
                    ->action(fn (Order $record) => app(OrderExporter::class)->single($record)),
            ])
            ->toolbarActions([
                BulkAction::make('confirmSelected')->label('Xác nhận các đơn mới đã chọn')->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()->modalDescription('Chỉ đơn đang "Mới" được chuyển sang "Đã xác nhận"; đơn khác giữ nguyên.')
                    ->action(function (Collection $records) {
                        $done = 0;
                        foreach ($records as $order) {
                            if ($order instanceof Order && $order->status === 'new') {
                                app(OrderLifecycle::class)->update($order, 'confirmed', $order->notes);
                                $done++;
                            }
                        }
                        Notification::make()->success()->title('Đã xác nhận '.$done.' đơn')->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('shipSelected')->label('Tạo vận đơn Nhất Tín cho các đơn đã chọn')->icon(Heroicon::OutlinedTruck)
                    ->modalDescription('Mỗi đơn một vận đơn nháp. Cân nặng tính từ "Cân nặng khi đóng gói" của sản phẩm; dòng chưa có cân nặng dùng số kg bên dưới. Tiền thu hộ tự tính: đơn COD chưa thanh toán thu đúng tổng đơn. Đơn đã hủy, đã hoàn tất, đã giao hoặc còn vận đơn đang chạy/chưa rõ được bỏ qua và ghi lý do.')
                    ->schema([
                        Select::make('service_id')->label('Dịch vụ')->required()->default('91')->options(config('shipping.nhattin.services')),
                        Select::make('payer_id')->label('Ai trả cước')->required()->default('10')->options(config('shipping.nhattin.payers')),
                        TextInput::make('fallback_kg')->label('Cân nặng mỗi sản phẩm chưa có cân nặng (kg)')->numeric()->minValue(0.1)->default(1)->required(),
                        TextInput::make('note')->label('Ghi chú cho bưu tá')->maxLength(200),
                    ])
                    ->action(fn (Collection $records, array $data) => self::shipMany($records, $data))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('trackSelected')->label('Cập nhật hành trình các đơn đã chọn')->icon(Heroicon::OutlinedArrowPath)
                    ->action(function (Collection $records) {
                        $count = 0;
                        foreach ($records->filter(fn ($o) => $o instanceof Order) as $order) {
                            foreach (Shipment::query()->where('order_id', $order->getKey())->whereNotNull('bill_code')->whereIn('status', Shipments::ACTIVE)->get() as $shipment) {
                                try {
                                    app(Shipments::class)->refresh($shipment);
                                    $count++;
                                } catch (NtlException) {
                                    // Reported below as not refreshed.
                                }
                            }
                        }
                        Notification::make()->success()->title('Đã cập nhật '.$count.' vận đơn')->body('Đơn hàng tự chuyển "Đang giao" / "Hoàn tất" theo vận đơn.')->send();
                    }),
                BulkAction::make('printSelected')->label('In các đơn đã chọn')->icon(Heroicon::OutlinedPrinter)
                    ->action(fn (Collection $records, $livewire) => $livewire->js('window.open('.json_encode(route('order.print-many', ['ids' => $records->pluck('id')->implode(',')])).', "_blank")')),
                BulkAction::make('exportSelected')->label('Xuất Excel các đơn đã chọn')->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (Collection $records) => app(OrderExporter::class)->list(Order::query()->whereKey($records->pluck('id'))))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    /** Status and internal notes from the list, through the same lifecycle rules and audit log as the edit page. */
    public static function quickStatusAction(string $name): Action
    {
        return Action::make($name)->label('Đổi trạng thái')->icon(Heroicon::OutlinedArrowPathRoundedSquare)->tooltip('Đổi trạng thái nhanh')
            ->visible(fn (Order $record) => (OrderLifecycle::STATUS_TRANSITIONS[$record->status] ?? []) !== [])
            ->modalHeading(fn (Order $record) => 'Đơn '.$record->code)
            ->modalDescription(fn (Order $record) => $record->customer_name.' · '.$record->phone.' · '.self::money($record->total)
                .(($h = app(CustomerHistory::class)->label($record->phone, exceptOrder: (int) $record->id)) !== '' ? ' · '.$h : ''))
            ->modalWidth('md')->modalSubmitActionLabel('Lưu')
            ->fillForm(fn (Order $record) => ['status' => $record->status, 'notes' => $record->notes])
            ->schema([
                Select::make('status')->label('Trạng thái')->required()->selectablePlaceholder(false)
                    ->options(fn (Order $record) => OrderLifecycle::statusChoices((string) $record->status, self::STATUSES)),
                Textarea::make('notes')->label('Ghi chú nội bộ')->rows(3),
            ])
            ->action(function (Order $record, array $data): void {
                app(OrderLifecycle::class)->update($record, (string) $data['status'], $data['notes'] ?? null);
                Notification::make()->success()->title('Đơn '.$record->code.': '.(self::STATUSES[$record->status] ?? $record->status))->send();
            });
    }

    /** "Vận chuyển" cell: create the waybill when the order may have one, otherwise show the journey and refresh it. */
    public static function shippingAction(): Action
    {
        return Action::make('shipping')->label('Vận chuyển')
            ->visible(fn (Order $record) => $record->latestShipment !== null || Shipments::blocker($record) === null)
            ->modalHeading(fn (Order $record) => 'Vận chuyển đơn '.$record->code)
            ->modalDescription(fn (Order $record) => $record->customer_name.' · '.$record->phone.' · '.OrderExporter::address($record->loadMissing('ward', 'province'))
                .(self::shippingMode($record) === 'closed' && ($why = Shipments::blocker($record)) ? "\n".$why : ''))
            ->modalWidth('lg')
            ->modalSubmitActionLabel(fn (Order $record) => self::shippingMode($record) === 'track' ? 'Cập nhật hành trình' : 'Tạo vận đơn nháp')
            ->modalSubmitAction(fn (Order $record, Action $action) => self::shippingMode($record) === 'closed' ? false : $action)
            ->modalContent(fn (Order $record) => ($shown = Shipments::current($record) ?? $record->latestShipment) ? view('filament.order-shipment', ['shipment' => $shown]) : null)
            ->fillForm(fn (Order $record) => self::shipmentDefaults($record))
            ->schema(fn (Order $record) => self::shippingMode($record) !== 'create' ? [] : self::shipmentFields($record))
            ->action(function (Order $record, array $data): void {
                $active = Shipments::current($record);
                if ($active !== null && in_array($active->status, Shipments::ACTIVE, true)) {
                    self::reportShipmentErrors(function () use ($active) {
                        $shipment = app(Shipments::class)->refresh($active);
                        Notification::make()->success()->title(NtlStatus::LABELS[$shipment->status] ?? $shipment->status)->send();
                    });

                    return;
                }
                self::createShipment($record, $data);
            });
    }

    /** Starting values of the waybill form: the weight worked out from the products, which staff may overwrite. */
    public static function shipmentDefaults(Order $record): array
    {
        $weight = app(ShipmentAutomation::class)->weight($record);

        return ['weight_kg' => $weight['kg'], 'length_cm' => 0, 'width_cm' => 0, 'height_cm' => 0, 'service_id' => '91', 'payer_id' => '10',
            'cod_amount' => app(Shipments::class)->codFor($record)];
    }

    /** The one waybill form, used by every button that creates a waybill: automatic weight by default, every parcel field editable. */
    public static function shipmentFields(Order $record): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make('weight_kg')->label('Cân nặng (kg)')->numeric()->required()->minValue(0.1)->maxValue(1000)
                    ->helperText(fn () => app(ShipmentAutomation::class)->weight($record)['known'] ? 'Tính từ cân nặng sản phẩm.' : 'Có sản phẩm chưa nhập cân nặng: đang tính 1 kg mỗi cái, sửa nếu cần.'),
                TextInput::make('cod_amount')->label('Tiền thu hộ (đ)')->numeric()->minValue(0)
                    ->helperText('Đơn thu tiền khi nhận hàng và chưa thanh toán: thu đúng tổng đơn. Đơn đã chuyển khoản: 0.'),
                Select::make('service_id')->label('Dịch vụ')->required()->options(config('shipping.nhattin.services')),
                Select::make('payer_id')->label('Ai trả cước')->required()->options(config('shipping.nhattin.payers')),
            ]),
            Grid::make(3)->schema([
                TextInput::make('length_cm')->label('Dài (cm)')->numeric()->minValue(0),
                TextInput::make('width_cm')->label('Rộng (cm)')->numeric()->minValue(0),
                TextInput::make('height_cm')->label('Cao (cm)')->numeric()->minValue(0),
            ]),
            TextInput::make('note')->label('Ghi chú cho bưu tá')->maxLength(200),
        ];
    }

    /** Creates the waybill through the service (which checks the order again under its lock) and says plainly what happened. */
    public static function createShipment(Order $record, array $data): bool
    {
        return self::reportShipmentErrors(function () use ($record, $data) {
            $shipment = app(Shipments::class)->create($record, $data, AdminActor::current());
            Notification::make()->success()->title('Đã tạo vận đơn '.($shipment->bill_code ?? $shipment->ref_code))->send();
        });
    }

    /** track = a waybill is running; create = a waybill may be made now; closed = neither (the reason is shown). */
    private static function shippingMode(Order $order): string
    {
        $current = Shipments::current($order);

        return match (true) {
            $current !== null && in_array($current->status, Shipments::ACTIVE, true) => 'track',
            Shipments::blocker($order) === null => 'create',
            default => 'closed',
        };
    }

    /** Shows a refused or failed shipping step as a notice that says what to do, instead of an error page or a silent form error. */
    public static function reportShipmentErrors(callable $step): bool
    {
        try {
            $step();

            return true;
        } catch (ValidationException $error) {
            Notification::make()->danger()->title('Chưa làm được')->body(implode(' ', Arr::flatten($error->errors())))->persistent()->send();
        } catch (NtlException $error) {
            Notification::make()->danger()->title('Nhất Tín chưa trả lời được')->body($error->getMessage())->persistent()->send();
        }

        return false;
    }

    /** @param Collection<int, Order> $records */
    private static function shipMany(Collection $records, array $data): void
    {
        $made = [];
        $skipped = [];
        $failed = [];
        foreach ($records as $order) {
            if (($why = Shipments::blocker($order)) !== null) {
                $skipped[] = $order->code.' ('.Str::before($why, ':').')';

                continue;
            }
            $weight = app(ShipmentAutomation::class)->weight($order, (float) $data['fallback_kg']);
            try {
                $shipment = app(Shipments::class)->create($order, ['weight_kg' => $weight['kg'], 'service_id' => $data['service_id'], 'payer_id' => $data['payer_id'],
                    'cod_amount' => app(Shipments::class)->codFor($order), 'note' => $data['note'] ?? null], AdminActor::current());
                $made[] = $order->code.' → '.($shipment->bill_code ?? $shipment->ref_code).($weight['known'] ? '' : ' (cân nặng ước '.$weight['kg'].' kg)');
            } catch (Throwable $error) {
                $failed[] = $order->code.': '.Str::limit($error->getMessage(), 120);
            }
        }
        $body = implode("\n", array_filter([
            $made ? 'Đã tạo: '.implode('; ', $made) : null,
            $skipped ? 'Bỏ qua: '.implode(', ', $skipped) : null,
            $failed ? 'Lỗi: '.implode('; ', $failed) : null,
        ]));
        Notification::make()->title('Tạo '.count($made).'/'.$records->count().' vận đơn')->body($body)
            ->{$failed ? 'warning' : 'success'}()->persistent()->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
