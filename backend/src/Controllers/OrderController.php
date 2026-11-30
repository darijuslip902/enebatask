<?php

namespace App\Controllers;

use App\HttpException;
use App\Request;
use App\Response;
use App\Services\AuthService;
use App\Services\CheckoutService;
use App\Services\OrderService;

/** Checkout and order history. Every endpoint here requires a signed-in user. */
class OrderController
{
    public function __construct(
        private AuthService $auth,
        private CheckoutService $checkout,
        private OrderService $orders,
    ) {
    }

    /** POST /api/checkout {items: [{offer_id, quantity}], idempotency_key, expected_total_cents} */
    public function checkout(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        $items = $request->input('items', []);
        $expected = $request->input('expected_total_cents');

        $result = $this->checkout->checkout(
            $user['id'],
            is_array($items) ? $items : [],
            (string) $request->input('idempotency_key', ''),
            is_int($expected) ? $expected : null,
        );
        return Response::json($result, $result['replayed'] ? 200 : 201);
    }

    /** GET /api/orders */
    public function index(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        return Response::json(['items' => $this->orders->listForUser($user['id'])]);
    }

    /** GET /api/orders/{id} */
    public function show(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        $id = filter_var($request->params['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            throw new HttpException(404, 'Order not found');
        }
        return Response::json($this->orders->findForUser($id, $user['id']));
    }
}
