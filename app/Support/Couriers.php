<?php

namespace App\Support;

/**
 * Common Bangladeshi couriers and their public tracking pages. No API calls:
 * the admin types the consignment number and the customer gets a direct link.
 * Tracking URL patterns can change; update them here if a courier changes its site.
 */
class Couriers
{
    public const LIST = [
        'Steadfast' => 'https://steadfast.com.bd/t/{no}',
        'Pathao' => 'https://merchant.pathao.com/tracking?consignment_id={no}',
        'RedX' => 'https://redx.com.bd/track-parcel/?trackingId={no}',
        'Paperfly' => 'https://paperfly.com.bd/tracking?id={no}',
        'eCourier' => 'https://ecourier.com.bd/track/?q={no}',
        'Sundarban Courier' => null,
        'SA Paribahan' => null,
        'Janani Express' => null,
        'Own delivery' => null,
    ];

    public static function trackingUrl(?string $courier, ?string $no): ?string
    {
        if (! $courier || ! $no) {
            return null;
        }
        $pattern = self::LIST[$courier] ?? null;
        return $pattern ? str_replace('{no}', rawurlencode(trim($no)), $pattern) : null;
    }
}
