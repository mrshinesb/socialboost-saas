<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Region
{
    public const LANGUAGES = [
        'en' => 'English', 'es' => 'Español', 'fr' => 'Français', 'de' => 'Deutsch', 'it' => 'Italiano',
    ];

    public const SYMBOLS = [
        'EUR' => '€', 'GBP' => '£', 'USD' => '$', 'CHF' => 'CHF', 'PLN' => 'zł',
        'CZK' => 'Kč', 'DKK' => 'DKK', 'NOK' => 'NOK', 'SEK' => 'SEK', 'RON' => 'lei',
    ];

    public readonly object $defaults;

    public string $currency = 'EUR';

    public function __construct()
    {
        $this->defaults = DB::table('regional_settings')->find(1);
    }

    public function apply(?User $user, ?string $publicLanguage = null): void
    {
        app()->setLocale($publicLanguage ?? $user?->language ?? $this->defaults->language);
        $this->currency = $user?->shop_currency ?? $this->defaults->currency;
    }

    public static function money(int $minor, string $currency = 'EUR'): string
    {
        $symbol = self::SYMBOLS[$currency];
        $language = app()->getLocale();
        if ($language === 'en') {
            return $symbol.(! in_array($currency, ['EUR', 'GBP', 'USD']) ? ' ' : '').number_format($minor / 100, 2);
        }

        return number_format($minor / 100, 2, ',', $language === 'fr' ? ' ' : '.').' '.$symbol;
    }
}
