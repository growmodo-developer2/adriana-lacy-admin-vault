<?php
/**
 * Controlled country and language lists for P0 intake and creator records.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * ISO 3166-1 alpha-2 country choices for ACF select fields.
 *
 * @return array<string, string>
 */
function tav_get_country_choices(): array
{
    return [
        'US' => __('United States', 'the-admin-vault'),
        'GB' => __('United Kingdom', 'the-admin-vault'),
        'CA' => __('Canada', 'the-admin-vault'),
        'AU' => __('Australia', 'the-admin-vault'),
        'DE' => __('Germany', 'the-admin-vault'),
        'FR' => __('France', 'the-admin-vault'),
        'ES' => __('Spain', 'the-admin-vault'),
        'IT' => __('Italy', 'the-admin-vault'),
        'NL' => __('Netherlands', 'the-admin-vault'),
        'BE' => __('Belgium', 'the-admin-vault'),
        'SE' => __('Sweden', 'the-admin-vault'),
        'NO' => __('Norway', 'the-admin-vault'),
        'DK' => __('Denmark', 'the-admin-vault'),
        'FI' => __('Finland', 'the-admin-vault'),
        'IE' => __('Ireland', 'the-admin-vault'),
        'CH' => __('Switzerland', 'the-admin-vault'),
        'AT' => __('Austria', 'the-admin-vault'),
        'PT' => __('Portugal', 'the-admin-vault'),
        'PL' => __('Poland', 'the-admin-vault'),
        'MX' => __('Mexico', 'the-admin-vault'),
        'BR' => __('Brazil', 'the-admin-vault'),
        'IN' => __('India', 'the-admin-vault'),
        'JP' => __('Japan', 'the-admin-vault'),
        'KR' => __('South Korea', 'the-admin-vault'),
        'SG' => __('Singapore', 'the-admin-vault'),
        'AE' => __('United Arab Emirates', 'the-admin-vault'),
        'ZA' => __('South Africa', 'the-admin-vault'),
        'NZ' => __('New Zealand', 'the-admin-vault'),
    ];
}

/**
 * Language choices for ACF multi-select fields.
 *
 * @return array<string, string>
 */
function tav_get_language_choices(): array
{
    return [
        'en' => __('English', 'the-admin-vault'),
        'es' => __('Spanish', 'the-admin-vault'),
        'fr' => __('French', 'the-admin-vault'),
        'de' => __('German', 'the-admin-vault'),
        'it' => __('Italian', 'the-admin-vault'),
        'pt' => __('Portuguese', 'the-admin-vault'),
        'nl' => __('Dutch', 'the-admin-vault'),
        'sv' => __('Swedish', 'the-admin-vault'),
        'no' => __('Norwegian', 'the-admin-vault'),
        'da' => __('Danish', 'the-admin-vault'),
        'fi' => __('Finnish', 'the-admin-vault'),
        'pl' => __('Polish', 'the-admin-vault'),
        'ja' => __('Japanese', 'the-admin-vault'),
        'ko' => __('Korean', 'the-admin-vault'),
        'zh' => __('Chinese', 'the-admin-vault'),
        'ar' => __('Arabic', 'the-admin-vault'),
        'hi' => __('Hindi', 'the-admin-vault'),
    ];
}

/**
 * Format country code + city for display.
 */
function tav_format_location_display(?string $country, ?string $city, ?string $legacy_location = null): string
{
    $parts = array_filter([
        $city ? trim($city) : '',
        $country ? (tav_get_country_choices()[$country] ?? $country) : '',
    ]);

    if (!empty($parts)) {
        return implode(', ', $parts);
    }

    return $legacy_location ? trim($legacy_location) : '';
}

/**
 * Parse legacy free-text location into country + city (best effort).
 *
 * @return array{country: string, city: string, ambiguous: bool}
 */
function tav_parse_legacy_location(string $location): array
{
    $location = trim($location);
    if ($location === '') {
        return ['country' => '', 'city' => '', 'ambiguous' => false];
    }

    $choices = tav_get_country_choices();
    $lower   = strtolower($location);

    foreach ($choices as $code => $label) {
        if (str_contains($lower, strtolower($label))) {
            $city = trim(str_ireplace($label, '', $location), " ,\t-");
            return ['country' => $code, 'city' => $city, 'ambiguous' => $city === ''];
        }
    }

    // Match standalone ISO codes only (avoid "US" matching inside "USA" or "united").
    if (preg_match('/\b([A-Z]{2})\b/i', $location, $matches)) {
        $code = strtoupper($matches[1]);
        if (isset($choices[$code])) {
            $city = trim(preg_replace('/\b' . preg_quote($code, '/') . '\b/i', '', $location), " ,\t-");
            return ['country' => $code, 'city' => $city, 'ambiguous' => $city === ''];
        }
    }

    $parts = preg_split('/[,\\-–]/', $location);
    $parts = array_values(array_filter(array_map('trim', $parts ?: [])));

    if (count($parts) >= 2) {
        return ['country' => '', 'city' => $parts[0], 'ambiguous' => true];
    }

    return ['country' => '', 'city' => $location, 'ambiguous' => true];
}
