<?php

namespace App\Services;

/**
 * Shared SQL for "a product as it appears on a card": product data plus the
 * lowest price among offers that still have keys in stock.
 * Prices therefore always come from real offers, never from the frontend.
 */
class ProductSummary
{
    public const COLUMNS = 'p.id, p.slug, p.name, p.cover_url, p.platform, p.region, p.genre,
        p.reference_price_cents, p.popularity, s.min_price_cents, COALESCE(s.offer_count, 0) AS offer_count';

    public const FROM = "FROM products p
        LEFT JOIN LATERAL (
            SELECT MIN(o.price_cents) AS min_price_cents, COUNT(*) AS offer_count
            FROM offers o
            WHERE o.product_id = p.id
              AND EXISTS (SELECT 1 FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available')
        ) s ON TRUE";

    /** Converts a database row into the JSON shape the frontend expects. */
    public static function format(array $row): array
    {
        $price = $row['min_price_cents'] !== null ? (int) $row['min_price_cents'] : null;
        $reference = (int) $row['reference_price_cents'];

        return [
            'id'                    => (int) $row['id'],
            'slug'                  => $row['slug'],
            'name'                  => $row['name'],
            'cover_url'             => $row['cover_url'],
            'platform'              => $row['platform'],
            'region'                => $row['region'],
            'genre'                 => $row['genre'],
            'reference_price_cents' => $reference,
            'price_cents'           => $price,                 // null = out of stock everywhere
            'discount_percent'      => $price !== null && $price < $reference
                ? (int) round((1 - $price / $reference) * 100)
                : 0,
            'offer_count'           => (int) $row['offer_count'],
        ];
    }
}
