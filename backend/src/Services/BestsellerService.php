<?php

namespace App\Services;

use PDO;

/**
 * Homepage block 2: best sellers.
 * Ranked by real sales (keys sold through orders) first, then by the seeded popularity score.
 */
class BestsellerService
{
    public function __construct(private PDO $db)
    {
    }

    public function getBestsellers(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . ProductSummary::COLUMNS . ', COALESCE(sales.sold, 0) AS sold '
            . ProductSummary::FROM . '
             LEFT JOIN (
                 SELECT o.product_id, COUNT(*) AS sold
                 FROM order_items oi JOIN offers o ON o.id = oi.offer_id
                 GROUP BY o.product_id
             ) sales ON sales.product_id = p.id
             WHERE s.min_price_cents IS NOT NULL
             ORDER BY COALESCE(sales.sold, 0) DESC, p.popularity DESC, p.id
             LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(
            fn ($row) => ProductSummary::format($row) + ['sold' => (int) $row['sold']],
            $stmt->fetchAll()
        );
    }
}
