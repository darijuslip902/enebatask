<?php

namespace App\Services;

use App\HttpException;
use PDO;

/**
 * Order history. Every query filters by user_id, so a user can never read
 * someone else's order (or key) by changing the id in the URL.
 */
class OrderService
{
    public function __construct(private PDO $db)
    {
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT id FROM orders WHERE user_id = :user ORDER BY created_at DESC, id DESC');
        $stmt->execute(['user' => $userId]);
        return array_map(fn ($id) => $this->findForUser((int) $id, $userId), $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function findForUser(int $orderId, int $userId): array
    {
        $stmt = $this->db->prepare('SELECT id, total_cents, status, created_at FROM orders WHERE id = :id AND user_id = :user');
        $stmt->execute(['id' => $orderId, 'user' => $userId]);
        $order = $stmt->fetch();
        if (!$order) {
            // 404 (not 403) so we do not even reveal that the order exists.
            throw new HttpException(404, 'Order not found');
        }

        $items = $this->db->prepare(
            'SELECT oi.id, oi.offer_id, oi.product_name, oi.product_slug, oi.platform, oi.region, oi.seller_name,
                    oi.price_cents, k.key_code, p.cover_url
             FROM order_items oi
             JOIN digital_keys k ON k.id = oi.digital_key_id
             LEFT JOIN offers o ON o.id = oi.offer_id
             LEFT JOIN products p ON p.id = o.product_id
             WHERE oi.order_id = :order ORDER BY oi.id'
        );
        $items->execute(['order' => $orderId]);

        return [
            'id'          => (int) $order['id'],
            'total_cents' => (int) $order['total_cents'],
            'status'      => $order['status'],
            'created_at'  => (new \DateTimeImmutable($order['created_at']))->format(DATE_ATOM),
            'items'       => array_map(fn ($i) => [
                'id'           => (int) $i['id'],
                'offer_id'     => (int) $i['offer_id'],
                'product_name' => $i['product_name'],
                'product_slug' => $i['product_slug'],
                'cover_url'    => $i['cover_url'],
                'platform'     => $i['platform'],
                'region'       => $i['region'],
                'seller_name'  => $i['seller_name'],
                'price_cents'  => (int) $i['price_cents'],
                'key_code'     => $i['key_code'],
            ], $items->fetchAll()),
        ];
    }
}
