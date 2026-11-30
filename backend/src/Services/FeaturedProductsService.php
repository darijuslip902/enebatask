<?php

namespace App\Services;

use PDO;

/** Homepage block 4: hand-picked games, managed in the homepage_featured table. */
class FeaturedProductsService
{
    public function __construct(private PDO $db)
    {
    }

    public function getFeatured(): array
    {
        $rows = $this->db->query(
            'SELECT ' . ProductSummary::COLUMNS . ', f.tagline ' . ProductSummary::FROM . '
             JOIN homepage_featured f ON f.product_id = p.id
             ORDER BY f.sort_order, p.id'
        )->fetchAll();

        return array_map(
            fn ($row) => ProductSummary::format($row) + ['tagline' => $row['tagline']],
            $rows
        );
    }
}
