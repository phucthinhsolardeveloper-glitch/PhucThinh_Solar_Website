<?php

namespace App\Filament\Support;

/**
 * Sidebar groups, in the order they appear (AdminPanelProvider). A screen's place is its group plus a sort number
 * that is unique inside the group, so the menu never depends on how ties are broken. Hidden screens keep a number too.
 */
final class NavGroups
{
    public const SALES = 'Bán hàng';

    public const CATALOG = 'Sản phẩm';

    public const CONTENT = 'Nội dung';

    public const WEBSITE = 'Quản lý website';

    public const LIBRARY = 'Thư viện';

    public const OPERATIONS = 'Cài đặt & vận hành';

    /** @return list<string> */
    public static function all(): array
    {
        return [self::SALES, self::CATALOG, self::CONTENT, self::WEBSITE, self::LIBRARY, self::OPERATIONS];
    }
}
