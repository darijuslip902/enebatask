<?php

namespace App\Services;

use PDO;

/**
 * Homepage block 3: deals.
 * A deal is a product whose cheapest in-stock offer is far below its reference price.
 */
class DealsService
{
    public function __construct(private PDO $db)
    {
    }

    public function getDeals(int $limit = 10, int $minDiscountPercent = 40): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . ProductSummary::COLUMNS . ' ' . ProductSummary::FROM . '
             WHERE s.min_price_cents IS NOT NULL
               AND s.min_price_cents <= p.reference_price_cents * (100 - :discount) / 100.0
             ORDER BY s.min_price_cents::float / p.reference_price_cents ASC, p.popularity DESC
             LIMIT :limit'
        );
        $stmt->bindValue('discount', $minDiscountPercent, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([ProductSummary::class, 'format'], $stmt->fetchAll());
    }
}
