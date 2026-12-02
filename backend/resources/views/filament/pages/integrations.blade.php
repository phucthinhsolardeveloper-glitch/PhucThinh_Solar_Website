<x-filament-panels::page>
    <div style="display:grid;gap:.75rem">
    <p class="text-sm font-semibold">Môi trường đang xem: {{ app()->environment() }}</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">Trạng thái tích hợp trên server này; không hiển thị hoặc chỉnh sửa khóa bí mật. Khi Nhất Tín chưa hoạt động cho checkout, phí giao hàng dùng bảng Phường/Xã. Các trạng thái “Cần kiểm thử” chưa xác nhận luồng giao dịch thực tế.</p>
    <p class="text-sm text-gray-600 dark:text-gray-300">Chỉnh ở:
        @foreach ($this->places() as $place)
            @if ($place['url'])<a href="{{ $place['url'] }}" class="underline">{{ $place['label'] }}</a>@else{{ $place['label'] }}@endif @if (! $loop->last) · @endif
        @endforeach
    </p>
    </div>
    <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr))">
        @foreach ($this->statuses() as $item)
            <x-filament::section :heading="$item['label']">
                <p class="font-semibold">{{ $item['state'] }}</p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $item['detail'] }}</p>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
