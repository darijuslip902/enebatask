<?php

namespace App\Services;

use PDO;

/** Homepage block 1: promotional banners, managed in the homepage_banners table. */
class BannerService
{
    public function __construct(private PDO $db)
    {
    }

    public function getActiveBanners(): array
    {
        $rows = $this->db->query(
            'SELECT b.id, b.title, b.subtitle, b.cta_label, COALESCE(b.image_url, p.hero_url) AS image_url, p.cover_url AS fallback_image_url,
                    p.slug AS product_slug, p.name AS product_name, s.min_price_cents, p.reference_price_cents
             FROM homepage_banners b
             LEFT JOIN products p ON p.id = b.product_id
             LEFT JOIN LATERAL (
                 SELECT MIN(o.price_cents) AS min_price_cents FROM offers o
                 WHERE o.product_id = p.id
                   AND EXISTS (SELECT 1 FROM digital_keys k WHERE k.offer_id = o.id AND k.status = \'available\')
             ) s ON TRUE
             WHERE b.is_active
             ORDER BY b.sort_order, b.id'
        )->fetchAll();

        return array_map(fn ($b) => [
            'id'              => (int) $b['id'],
            'title'           => $b['title'],
            'subtitle'        => $b['subtitle'],
            'cta_label'       => $b['cta_label'],
            'image_url'       => $b['image_url'],
            'fallback_image_url' => $b['fallback_image_url'],
            'product_slug'    => $b['product_slug'],
            'product_name'    => $b['product_name'],
            'price_cents'     => $b['min_price_cents'] !== null ? (int) $b['min_price_cents'] : null,
            'reference_price_cents' => $b['reference_price_cents'] !== null ? (int) $b['reference_price_cents'] : null,
        ], $rows);
    }
}
