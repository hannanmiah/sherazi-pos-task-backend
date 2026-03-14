<?php

namespace App\Cache;

use Illuminate\Support\Facades\Cache;

class ApiCache
{
    private const PRODUCTS_INDEX_VERSION_KEY = 'api:products:index:version';

    private const DASHBOARD_KEY = 'api:products:dashboard';

    public static function productsIndexPageKey(int $page): string
    {
        return sprintf(
            'api:products:index:v%s:page:%d',
            self::productsIndexVersion(),
            $page
        );
    }

    public static function dashboardKey(): string
    {
        return self::DASHBOARD_KEY;
    }

    public static function invalidateProductIndex(): void
    {
        $nextVersion = self::productsIndexVersion() + 1;
        Cache::forever(self::PRODUCTS_INDEX_VERSION_KEY, $nextVersion);
    }

    public static function invalidateDashboard(): void
    {
        Cache::forget(self::DASHBOARD_KEY);
    }

    private static function productsIndexVersion(): int
    {
        $version = Cache::get(self::PRODUCTS_INDEX_VERSION_KEY);

        if (! is_numeric($version)) {
            Cache::forever(self::PRODUCTS_INDEX_VERSION_KEY, 1);

            return 1;
        }

        return (int) $version;
    }
}
