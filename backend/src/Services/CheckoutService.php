<?php

namespace App\Services;

use App\HttpException;
use PDO;
use PDOException;

/**
 * Simulated checkout. No real payment happens.
 *
 * Everything runs inside ONE database transaction:
 *   1. read current prices from the database (never trust the browser),
 *   2. lock unused keys so no other checkout can take them,
 *   3. create the order and its items,
 *   4. mark the keys as sold.
 * If any step fails, the transaction is rolled back and nothing is saved.
 */
class CheckoutService
{
    public const MAX_LINES = 20;
    public const MAX_QUANTITY = 5;

    public function __construct(private PDO $db, private OrderService $orders)
    {
    }

    /**
     * @param array $items          [['offer_id' => 12, 'quantity' => 1], ...]
     * @param string $idempotencyKey Random id created by the browser for this checkout attempt.
     * @param int|null $expectedTotal Total the buyer saw; if prices changed we stop and tell them.
     * @return array{order: array, replayed: bool}
     */
    public function checkout(int $userId, array $items, string $idempotencyKey, ?int $expectedTotal = null): array
    {
        $lines = $this->validateItems($items);
        if (!preg_match('/^[A-Za-z0-9-]{8,64}$/', $idempotencyKey)) {
            throw new HttpException(422, 'Invalid checkout request id.');
        }

        $this->db->beginTransaction();
        try {
            // A repeated request (double click, network retry) returns the order it already created.
            $existingId = $this->findOrderByIdempotencyKey($userId, $idempotencyKey);
            if ($existingId !== null) {
                $this->db->commit();
                return ['order' => $this->orders->findForUser($existingId, $userId), 'replayed' => true];
            }

            $offerStmt = $this->db->prepare(
                'SELECT o.id, o.price_cents, p.name, p.slug, p.platform, p.region, s.name AS seller_name
                 FROM offers o JOIN products p ON p.id = o.product_id JOIN sellers s ON s.id = o.seller_id
                 WHERE o.id = :id'
            );
            // FOR UPDATE locks the selected key rows until COMMIT. SKIP LOCKED means a
            // parallel checkout skips keys someone else is buying instead of waiting.
            $keyStmt = $this->db->prepare(
                "SELECT id, key_code FROM digital_keys
                 WHERE offer_id = :offer AND status = 'available'
                 ORDER BY id LIMIT :qty FOR UPDATE SKIP LOCKED"
            );

            $total = 0;
            $reserved = [];
            foreach ($lines as $offerId => $quantity) {
                $offerStmt->execute(['id' => $offerId]);
                $offer = $offerStmt->fetch();
                if (!$offer) {
                    throw new HttpException(422, 'One of the offers in your cart no longer exists.', ['offer_id' => $offerId]);
                }

                $keyStmt->bindValue('offer', $offerId, PDO::PARAM_INT);
                $keyStmt->bindValue('qty', $quantity, PDO::PARAM_INT);
                $keyStmt->execute();
                $keys = $keyStmt->fetchAll();
                if (count($keys) < $quantity) {
                    throw new HttpException(409, "Not enough stock for {$offer['name']} from {$offer['seller_name']}.", [
                        'code' => 'out_of_stock', 'offer_id' => $offerId, 'available' => count($keys),
                    ]);
                }

                $total += (int) $offer['price_cents'] * $quantity;
                $reserved[] = ['offer' => $offer, 'keys' => $keys];
            }

            if ($expectedTotal !== null && $expectedTotal !== $total) {
                throw new HttpException(409, 'Prices changed since you opened your cart. Please review the new total.', [
                    'code' => 'price_changed', 'total_cents' => $total,
                ]);
            }

            $orderStmt = $this->db->prepare(
                "INSERT INTO orders (user_id, total_cents, status, idempotency_key)
                 VALUES (:user, :total, 'paid', :key) RETURNING id"
            );
            $orderStmt->execute(['user' => $userId, 'total' => $total, 'key' => $idempotencyKey]);
            $orderId = (int) $orderStmt->fetchColumn();

            $sellKey = $this->db->prepare(
                "UPDATE digital_keys SET status = 'sold', sold_at = now() WHERE id = :id AND status = 'available'"
            );
            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, offer_id, digital_key_id, product_name, product_slug, platform, region, seller_name, price_cents)
                 VALUES (:order, :offer, :key, :name, :slug, :platform, :region, :seller, :price)'
            );
            foreach ($reserved as ['offer' => $offer, 'keys' => $keys]) {
                foreach ($keys as $key) {
                    $sellKey->execute(['id' => $key['id']]);
                    if ($sellKey->rowCount() !== 1) {
                        // Should never happen thanks to the lock, but never sell a key twice.
                        throw new HttpException(409, 'A key was sold to someone else. Please try again.');
                    }
                    $itemStmt->execute([
                        'order' => $orderId, 'offer' => $offer['id'], 'key' => $key['id'],
                        'name' => $offer['name'], 'slug' => $offer['slug'], 'platform' => $offer['platform'],
                        'region' => $offer['region'], 'seller' => $offer['seller_name'], 'price' => $offer['price_cents'],
                    ]);
                }
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            // 23505 = unique violation: the same idempotency key was committed by a parallel request.
            if ($e->getCode() === '23505') {
                $existingId = $this->findOrderByIdempotencyKey($userId, $idempotencyKey);
                if ($existingId !== null) {
                    return ['order' => $this->orders->findForUser($existingId, $userId), 'replayed' => true];
                }
            }
            throw $e;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['order' => $this->orders->findForUser($orderId, $userId), 'replayed' => false];
    }

    /** Checks the cart shape and merges duplicate lines: returns [offerId => quantity]. */
    private function validateItems(array $items): array
    {
        if (!$items) {
            throw new HttpException(422, 'Your cart is empty.');
        }
        if (count($items) > self::MAX_LINES) {
            throw new HttpException(422, 'Too many items in the cart.');
        }
        $lines = [];
        foreach ($items as $item) {
            $offerId = is_array($item) ? filter_var($item['offer_id'] ?? null, FILTER_VALIDATE_INT) : false;
            $quantity = is_array($item) ? filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT) : false;
            if (!$offerId || $offerId < 1 || !$quantity || $quantity < 1) {
                throw new HttpException(422, 'Invalid cart item.');
            }
            $lines[$offerId] = ($lines[$offerId] ?? 0) + $quantity;
            if ($lines[$offerId] > self::MAX_QUANTITY) {
                throw new HttpException(422, 'You can buy at most ' . self::MAX_QUANTITY . ' keys of one offer.');
            }
        }
        return $lines;
    }

    private function findOrderByIdempotencyKey(int $userId, string $key): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM orders WHERE user_id = :user AND idempotency_key = :key');
        $stmt->execute(['user' => $userId, 'key' => $key]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }
}
