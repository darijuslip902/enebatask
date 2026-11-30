<?php

namespace App\Services;

use App\HttpException;
use PDO;

/** Store catalog, search, product details and offers. */
class ProductService
{
    public const SORTS = ['relevance', 'popularity', 'price_asc', 'price_desc', 'newest', 'name'];

    /**
     * How similar (0..1) a search term must be to a product name to count as a
     * fuzzy match. word_similarity() compares the term with the best-matching
     * part of the name using trigrams, so "witcer" still finds "The Witcher 3".
     */
    public const SIMILARITY_THRESHOLD = 0.35;

    public function __construct(private PDO $db)
    {
    }

    /**
     * Lists products with optional search, filters, sorting and pagination.
     * All filters are combined with AND, so they work together.
     */
    public function list(array $filters): array
    {
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $relevance = '0';

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            // Exact or partial match (case-insensitive) OR close enough by trigram similarity.
            $where[] = '(p.name ILIKE :like1 OR word_similarity(:q1, p.name) >= :threshold)';
            $params['like1'] = $like;
            $params['q1'] = $q;
            $params['threshold'] = self::SIMILARITY_THRESHOLD;
            // Exact/partial matches rank above fuzzy ones; similarity breaks ties.
            $relevance = '(CASE WHEN LOWER(p.name) = LOWER(:q2) THEN 3
                                WHEN p.name ILIKE :prefix THEN 2
                                WHEN p.name ILIKE :like2 THEN 1 ELSE 0 END) + word_similarity(:q3, p.name)';
            $params['q2'] = $q;
            $params['q3'] = $q;
            $params['prefix'] = addcslashes($q, '%_\\') . '%';
            $params['like2'] = $like;
        }

        foreach (['platform', 'region', 'genre'] as $field) {
            $values = self::csv($filters[$field] ?? '');
            if ($values) {
                $placeholders = [];
                foreach ($values as $i => $value) {
                    $placeholders[] = ":{$field}{$i}";
                    $params["{$field}{$i}"] = $value;
                }
                $where[] = "p.{$field} IN (" . implode(', ', $placeholders) . ')';
            }
        }

        // Price filters are given in euros (e.g. 9.99) and compared in cents.
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $where[] = 's.min_price_cents >= :min_price';
            $params['min_price'] = (int) round((float) $filters['min_price'] * 100);
        }
        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $where[] = 's.min_price_cents <= :max_price';
            $params['max_price'] = (int) round((float) $filters['max_price'] * 100);
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 's.min_price_cents IS NOT NULL';
        }

        $sort = in_array($filters['sort'] ?? '', self::SORTS, true)
            ? $filters['sort']
            : ($q !== '' ? 'relevance' : 'popularity');
        $orderBy = match ($sort) {
            'price_asc'  => 's.min_price_cents ASC NULLS LAST, p.popularity DESC',
            'price_desc' => 's.min_price_cents DESC NULLS LAST, p.popularity DESC',
            'newest'     => 'p.release_year DESC, p.popularity DESC',
            'name'       => 'p.name ASC, p.platform ASC',
            'relevance'  => "{$relevance} DESC, p.popularity DESC",
            default      => 'p.popularity DESC',
        };
        if ($sort === 'relevance' && $q === '') {
            $orderBy = 'p.popularity DESC';
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(48, max(1, (int) ($filters['per_page'] ?? 12)));
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Count without the ranking-only parameters.
        $countParams = array_diff_key($params, array_flip(['q2', 'q3', 'prefix', 'like2']));
        $count = $this->db->prepare('SELECT COUNT(*) ' . ProductSummary::FROM . " {$whereSql}");
        $count->execute($countParams);
        $total = (int) $count->fetchColumn();

        $sql = 'SELECT ' . ProductSummary::COLUMNS . ' ' . ProductSummary::FROM
            . " {$whereSql} ORDER BY {$orderBy}, p.id ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $usedParams = $sort === 'relevance' && $q !== '' ? $params : $countParams;
        foreach ($usedParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'      => array_map([ProductSummary::class, 'format'], $stmt->fetchAll()),
            'total'      => $total,
            'page'       => $page,
            'per_page'   => $perPage,
            'total_pages'=> (int) ceil($total / $perPage),
            'sort'       => $sort,
        ];
    }

    /** Values for the filter sidebar, taken from the database (nothing hardcoded in React). */
    public function filterOptions(): array
    {
        $column = fn (string $sql) => $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        $range = $this->db->query('SELECT MIN(price_cents) AS min, MAX(price_cents) AS max FROM offers')->fetch();

        return [
            'platforms' => $column('SELECT platform FROM products GROUP BY platform ORDER BY COUNT(*) DESC, platform'),
            'regions'   => $column('SELECT region FROM products GROUP BY region ORDER BY COUNT(*) DESC, region'),
            'genres'    => $column('SELECT DISTINCT genre FROM products ORDER BY genre'),
            'price_min_cents' => (int) $range['min'],
            'price_max_cents' => (int) $range['max'],
        ];
    }

    /** One product with all of its seller offers (cheapest first). */
    public function findBySlug(string $slug): array
    {
        $stmt = $this->db->prepare('SELECT ' . ProductSummary::COLUMNS . ',
                p.description, p.hero_url, p.developer, p.release_year '
            . ProductSummary::FROM . ' WHERE p.slug = :slug');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new HttpException(404, 'Product not found');
        }

        $product = ProductSummary::format($row) + [
            'description'  => $row['description'],
            'hero_url'     => $row['hero_url'],
            'developer'    => $row['developer'],
            'release_year' => (int) $row['release_year'],
        ];

        $offers = $this->db->prepare(
            "SELECT o.id, o.price_cents, s.id AS seller_id, s.name AS seller_name, s.rating AS seller_rating,
                    s.country AS seller_country,
                    (SELECT COUNT(*) FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available') AS stock
             FROM offers o JOIN sellers s ON s.id = o.seller_id
             WHERE o.product_id = :id
             ORDER BY (SELECT COUNT(*) FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available') = 0,
                      o.price_cents ASC"
        );
        $offers->execute(['id' => $product['id']]);
        $product['offers'] = array_map(fn ($o) => [
            'id'             => (int) $o['id'],
            'price_cents'    => (int) $o['price_cents'],
            'stock'          => (int) $o['stock'],
            'seller_id'      => (int) $o['seller_id'],
            'seller_name'    => $o['seller_name'],
            'seller_rating'  => (float) $o['seller_rating'],
            'seller_country' => $o['seller_country'],
        ], $offers->fetchAll());

        // Same game on other platforms/regions, e.g. Witcher 3 on Steam and GOG.
        $editions = $this->db->prepare('SELECT slug, platform, region FROM products WHERE name = :name AND id <> :id ORDER BY platform');
        $editions->execute(['name' => $product['name'], 'id' => $product['id']]);
        $product['other_editions'] = $editions->fetchAll();

        return $product;
    }

    /** Current price and stock of specific offers - used by the cart. */
    public function offersByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if (!$ids || count($ids) > 50) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT o.id, o.price_cents, p.slug, p.name, p.cover_url, p.platform, p.region, s.name AS seller_name,
                    (SELECT COUNT(*) FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available') AS stock
             FROM offers o JOIN products p ON p.id = o.product_id JOIN sellers s ON s.id = o.seller_id
             WHERE o.id IN ({$placeholders})"
        );
        $stmt->execute($ids);

        return array_map(fn ($o) => [
            'id'          => (int) $o['id'],
            'price_cents' => (int) $o['price_cents'],
            'stock'       => (int) $o['stock'],
            'product'     => [
                'slug' => $o['slug'], 'name' => $o['name'], 'cover_url' => $o['cover_url'],
                'platform' => $o['platform'], 'region' => $o['region'],
            ],
            'seller_name' => $o['seller_name'],
        ], $stmt->fetchAll());
    }

    private static function csv(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, 'is_string'));
        }
        return array_values(array_filter(array_map('trim', explode(',', (string) $value))));
    }
}
