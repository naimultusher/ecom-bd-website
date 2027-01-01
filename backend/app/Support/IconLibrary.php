<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class IconLibrary
{
    public static function svgDirectory(): string
    {
        return base_path('vendor/mallardduck/blade-lucide-icons/resources/svg/icons');
    }

    /**
     * Returns all free Lucide icon names mapped as ['Smartphone' => 'Smartphone', ...].
     * Cached so search stays instant across all 1,500+ icons.
     */
    public static function allIconNames(): array
    {
        return Cache::remember('lucide_icon_names_v2', now()->addDay(), function () {
            $dir = self::svgDirectory();
            if (! is_dir($dir)) {
                return [];
            }

            $files = glob($dir . '/*.svg') ?: [];
            $names = [];
            foreach ($files as $file) {
                $kebab = basename($file, '.svg');
                $pascal = Str::studly($kebab);
                $names[$pascal] = $kebab;
            }
            ksort($names);

            return $names;
        });
    }

    /**
     * Convert PascalCase or kebab-case icon name into inline HTML label with real SVG preview.
     */
    public static function renderOptionHtml(string $pascalName): string
    {
        $kebab = Str::kebab($pascalName);
        $path = self::svgDirectory() . '/' . $kebab . '.svg';
        $svg = '';

        if (is_file($path)) {
            $raw = file_get_contents($path) ?: '';
            $svg = preg_replace('/<svg\b([^>]*)>/', '<svg width="18" height="18" style="display:inline-block;flex-shrink:0;color:#F97316;"$1>', $raw, 1) ?? '';
        }

        $label = e(Str::headline($kebab));

        return "<span style=\"display:inline-flex;align-items:center;gap:8px;\">{$svg}<span>{$label}</span><span style=\"font-size:11px;color:#9CA3AF;\">({$pascalName})</span></span>";
    }

    /**
     * Search icons by keyword (matches PascalCase or kebab-case).
     */
    public static function search(string $query, int $limit = 40): array
    {
        $all = self::allIconNames();
        $q = strtolower(trim($query));
        $results = [];

        foreach ($all as $pascal => $kebab) {
            if ($q === '' || str_contains($kebab, $q) || str_contains(strtolower($pascal), $q)) {
                $results[$pascal] = self::renderOptionHtml($pascal);
                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return $results;
    }

    /**
     * Popular e-commerce icons shown first before typing a search query.
     */
    public static function popularOptions(): array
    {
        $popular = [
            'Smartphone', 'Laptop', 'Tablet', 'Watch', 'Headphones', 'Speaker',
            'Monitor', 'Keyboard', 'Mouse', 'Gamepad2', 'BatteryCharging', 'Plug',
            'Wifi', 'Camera', 'AirVent', 'Cpu', 'Cable', 'Tv', 'Printer', 'Router',
            'HardDrive', 'MemoryStick', 'Mic', 'Fan', 'Lamp', 'Refrigerator',
            'WashingMachine', 'Shirt', 'Footprints', 'ShoppingBag', 'Gift', 'Home',
            'Car', 'Bike', 'Heart', 'Sparkles', 'Tag', 'Package', 'Zap', 'ShieldCheck',
        ];

        $all = self::allIconNames();
        $results = [];
        foreach ($popular as $name) {
            if (isset($all[$name])) {
                $results[$name] = self::renderOptionHtml($name);
            }
        }

        return $results;
    }
}
