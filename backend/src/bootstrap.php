<?php
// Loads every class of the app. The project has no third-party PHP packages,
// so a simple list of files is easier to follow than an autoloader.

$files = [
    'Database.php', 'Http.php', 'Router.php', 'App.php',
    'Services/ProductSummary.php', 'Services/ProductService.php',
    'Services/BannerService.php', 'Services/BestsellerService.php',
    'Services/DealsService.php', 'Services/FeaturedProductsService.php',
    'Services/AuthService.php', 'Services/OrderService.php', 'Services/CheckoutService.php',
    'Controllers/HomeController.php', 'Controllers/ProductController.php',
    'Controllers/AuthController.php', 'Controllers/OrderController.php',
];
foreach ($files as $file) {
    require_once __DIR__ . '/' . $file;
}
