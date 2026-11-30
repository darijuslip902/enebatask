<?php

namespace App;

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Services\AuthService;
use App\Services\BannerService;
use App\Services\BestsellerService;
use App\Services\CheckoutService;
use App\Services\DealsService;
use App\Services\FeaturedProductsService;
use App\Services\OrderService;
use App\Services\ProductService;
use PDO;

/** Creates the services, registers every API route and turns errors into JSON. */
class App
{
    private Router $router;

    public function __construct(PDO $db)
    {
        $auth = new AuthService($db);
        $orders = new OrderService($db);
        $home = new HomeController(
            new BannerService($db),
            new BestsellerService($db),
            new DealsService($db),
            new FeaturedProductsService($db),
        );
        $products = new ProductController(new ProductService($db));
        $authController = new AuthController($auth);
        $orderController = new OrderController($auth, new CheckoutService($db, $orders), $orders);

        $r = $this->router = new Router();
        $r->get('/api/health', fn () => Response::json(['ok' => true]));

        // Homepage: one endpoint per block.
        $r->get('/api/home/banners', [$home, 'banners']);
        $r->get('/api/home/bestsellers', [$home, 'bestsellers']);
        $r->get('/api/home/deals', [$home, 'deals']);
        $r->get('/api/home/featured', [$home, 'featured']);

        // Catalog (public).
        $r->get('/api/products', [$products, 'index']);
        $r->get('/api/products/filters', [$products, 'filters']);
        $r->get('/api/products/{slug}', [$products, 'show']);
        $r->get('/api/offers', [$products, 'offers']);

        // Authentication.
        $r->post('/api/auth/register', [$authController, 'register']);
        $r->post('/api/auth/login', [$authController, 'login']);
        $r->post('/api/auth/logout', [$authController, 'logout']);
        $r->get('/api/auth/me', [$authController, 'me']);

        // Signed-in users only (checked inside OrderController).
        $r->post('/api/checkout', [$orderController, 'checkout']);
        $r->get('/api/orders', [$orderController, 'index']);
        $r->get('/api/orders/{id}', [$orderController, 'show']);
    }

    public function handle(Request $request): Response
    {
        try {
            // CSRF protection: state-changing requests must be JSON. A malicious site can
            // only send JSON cross-origin after a CORS preflight, which we reject.
            if ($request->method === 'POST' && !str_starts_with((string) $request->header('content-type'), 'application/json')) {
                throw new HttpException(415, 'Requests must be sent as JSON.');
            }
            return $this->router->dispatch($request);
        } catch (HttpException $e) {
            return Response::json(['error' => $e->getMessage()] + $e->extra, $e->status);
        } catch (\Throwable $e) {
            // Log the details on the server, but never show SQL or stack traces to users.
            error_log('[GameVault] ' . $e);
            return Response::json(['error' => 'Something went wrong on our side. Please try again.'], 500);
        }
    }
}
