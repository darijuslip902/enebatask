<?php
// Backend API + database integration tests.
//
//   TEST_DATABASE_URL=postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault_test php tests/run.php
//
// The test database is wiped and re-seeded first. Requests go straight into App::handle()
// (no web server needed), so each test exercises routing, controllers, services and SQL.

require __DIR__ . '/../src/bootstrap.php';

use App\App;
use App\Database;
use App\Request;
use App\Response;

$url = getenv('TEST_DATABASE_URL') ?: 'postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault_test';
if (!str_contains($url, 'test')) {
    exit("Refusing to run: TEST_DATABASE_URL must point to a database with 'test' in its name.\n");
}
putenv("DATABASE_URL={$url}");
passthru('php ' . escapeshellarg(__DIR__ . '/../bin/setup-db.php') . ' --fresh > /dev/null', $code);
if ($code !== 0) {
    exit("Database setup failed\n");
}
$db = Database::connect($url);
$app = new App($db);

// ---- tiny test helpers ------------------------------------------------------

$passed = 0;
$failed = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  \033[32m✔\033[0m {$name}\n";
    } catch (\Throwable $e) {
        $failed[] = $name;
        echo "  \033[31m✘ {$name}\033[0m\n    " . $e->getMessage() . "\n";
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new \Exception($message);
    }
}

/** Sends a request to the app. $cookie = session token of a signed-in user. */
function call(string $method, string $uri, array $body = [], ?string $cookie = null): Response
{
    global $app;
    $path = parse_url($uri, PHP_URL_PATH);
    parse_str(parse_url($uri, PHP_URL_QUERY) ?? '', $query);
    $request = new Request(
        $method,
        $path,
        $query,
        $body,
        $cookie ? ['gv_session' => $cookie] : [],
        $method === 'POST' ? ['content-type' => 'application/json'] : [],
    );
    return $app->handle($request);
}

function sessionCookie(Response $response): ?string
{
    foreach ($response->cookies as [$name, $value]) {
        if ($name === 'gv_session' && $value !== '') {
            return $value;
        }
    }
    return null;
}

function names(Response $response): array
{
    return array_column($response->data['items'], 'name');
}

function registerUser(string $email): string
{
    $res = call('POST', '/api/auth/register', ['name' => 'Test User', 'email' => $email, 'password' => 'secret123']);
    check($res->status === 201, "register {$email} returned {$res->status}");
    return sessionCookie($res);
}

/** Finds an offer id with at least $minStock available keys. */
function offerWithStock(int $minStock = 1, int $maxStock = 1000): array
{
    global $db;
    $stmt = $db->prepare(
        "SELECT o.id, o.price_cents, COUNT(k.id) AS stock FROM offers o
         JOIN digital_keys k ON k.offer_id = o.id AND k.status = 'available'
         GROUP BY o.id HAVING COUNT(k.id) BETWEEN ? AND ? ORDER BY o.id LIMIT 1"
    );
    $stmt->execute([$minStock, $maxStock]);
    return $stmt->fetch();
}

// ---- tests ------------------------------------------------------------------

echo "\nAuthentication\n";

test('1. user can register (and is signed in with an HttpOnly session cookie)', function () {
    $res = call('POST', '/api/auth/register', ['name' => 'Ada', 'email' => 'Ada@Example.com', 'password' => 'password123']);
    check($res->status === 201, "expected 201, got {$res->status}");
    check($res->data['user']['email'] === 'ada@example.com', 'email should be normalised to lower case');
    $cookie = sessionCookie($res);
    check($cookie !== null, 'session cookie missing');
    $me = call('GET', '/api/auth/me', [], $cookie);
    check($me->data['user']['name'] === 'Ada', '/me should return the new user');
});

test('registration validates input and rejects duplicate emails', function () {
    $bad = call('POST', '/api/auth/register', ['name' => 'A', 'email' => 'not-an-email', 'password' => '123']);
    check($bad->status === 422, "expected 422, got {$bad->status}");
    check(isset($bad->data['fields']['email'], $bad->data['fields']['password'], $bad->data['fields']['name']), 'field errors missing');
    $dup = call('POST', '/api/auth/register', ['name' => 'Ada 2', 'email' => 'ADA@example.com', 'password' => 'password123']);
    check($dup->status === 409, "duplicate email should be 409, got {$dup->status}");
});

test('2. user can log in', function () {
    $res = call('POST', '/api/auth/login', ['email' => 'ada@example.com', 'password' => 'password123']);
    check($res->status === 200, "expected 200, got {$res->status}");
    check(sessionCookie($res) !== null, 'login should set a session cookie');
});

test('3. invalid login is rejected', function () {
    $wrong = call('POST', '/api/auth/login', ['email' => 'ada@example.com', 'password' => 'wrong-password']);
    check($wrong->status === 401, "wrong password should be 401, got {$wrong->status}");
    $unknown = call('POST', '/api/auth/login', ['email' => 'nobody@example.com', 'password' => 'password123']);
    check($unknown->status === 401, "unknown email should be 401, got {$unknown->status}");
    check($wrong->data['error'] === $unknown->data['error'], 'both cases must show the same message');
});

test('logout destroys the session', function () {
    $cookie = sessionCookie(call('POST', '/api/auth/login', ['email' => 'ada@example.com', 'password' => 'password123']));
    call('POST', '/api/auth/logout', [], $cookie);
    $me = call('GET', '/api/auth/me', [], $cookie);
    check($me->data['user'] === null, 'session should no longer be valid');
});

test('POST requests that are not JSON are rejected (CSRF protection)', function () {
    global $app;
    $res = $app->handle(new Request('POST', '/api/auth/login', [], [], [], ['content-type' => 'application/x-www-form-urlencoded']));
    check($res->status === 415, "expected 415, got {$res->status}");
});

echo "\nStore\n";

test('4. store filtering works (platform + region + price combined)', function () {
    $res = call('GET', '/api/products?platform=Steam&region=Europe&per_page=48');
    check($res->data['total'] > 0, 'expected Steam/Europe products');
    foreach ($res->data['items'] as $p) {
        check($p['platform'] === 'Steam' && $p['region'] === 'Europe', "{$p['name']} does not match filters");
    }
    $cheap = call('GET', '/api/products?min_price=10&max_price=20&per_page=48');
    check($cheap->data['total'] > 0, 'expected products between 10 and 20 EUR');
    foreach ($cheap->data['items'] as $p) {
        check($p['price_cents'] >= 1000 && $p['price_cents'] <= 2000, "{$p['name']} costs {$p['price_cents']}");
    }
    $multi = call('GET', '/api/products?platform=GOG,Nintendo%20eShop&per_page=48');
    check(count(array_unique(array_column($multi->data['items'], 'platform'))) === 2, 'multi-value platform filter should return both platforms');
});

test('search + filters + sort work together (Witcher, Steam, Europe, price)', function () {
    $res = call('GET', '/api/products?q=witcher&platform=Steam&region=Europe&sort=price_asc');
    check($res->data['total'] === 1, "expected exactly 1 result, got {$res->data['total']}");
    check($res->data['items'][0]['slug'] === 'the-witcher-3-wild-hunt-goty-steam-europe', 'wrong product');
});

test('5. store sorting works (price asc, price desc, popularity)', function () {
    $asc = array_column(call('GET', '/api/products?sort=price_asc&in_stock=1&per_page=48')->data['items'], 'price_cents');
    $sorted = $asc;
    sort($sorted);
    check($asc === $sorted, 'price_asc is not ascending');
    $desc = array_column(call('GET', '/api/products?sort=price_desc&in_stock=1&per_page=48')->data['items'], 'price_cents');
    check($desc === array_reverse($sorted), 'price_desc is not descending');
    check(call('GET', '/api/products?sort=popularity')->data['items'][0]['name'] === 'Minecraft: Java & Bedrock Edition', 'most popular should be first');
});

test('pagination returns distinct pages and a correct total', function () {
    $p1 = call('GET', '/api/products?per_page=10&page=1&sort=name')->data;
    $p2 = call('GET', '/api/products?per_page=10&page=2&sort=name')->data;
    check($p1['total'] === 32 && $p1['total_pages'] === 4, 'expected 32 products on 4 pages');
    check(!array_intersect(array_column($p1['items'], 'id'), array_column($p2['items'], 'id')), 'pages overlap');
});

test('product price is the lowest in-stock offer, not a fixed value', function () {
    global $db;
    $res = call('GET', '/api/products?q=cyberpunk');
    $expected = $db->query("SELECT MIN(o.price_cents) FROM offers o JOIN products p ON p.id = o.product_id
        WHERE p.slug = 'cyberpunk-2077-steam-global' AND EXISTS (SELECT 1 FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available')")->fetchColumn();
    check($res->data['items'][0]['price_cents'] === (int) $expected, 'card price must equal cheapest offer');
});

echo "\nSearch\n";

test('6. partial-name, case-insensitive search works', function () {
    check(in_array('Red Dead Redemption 2', names(call('GET', '/api/products?q=red%20dead')), true), '"red dead" should find RDR2');
    check(in_array('The Witcher 3: Wild Hunt GOTY Edition', names(call('GET', '/api/products?q=WITCHER')), true), '"WITCHER" should find Witcher 3');
    check(in_array('Hollow Knight', names(call('GET', '/api/products?q=hollow')), true), '"hollow" should find Hollow Knight');
});

test('7. typo-tolerant search works', function () {
    foreach (['witcer' => 'The Witcher 3: Wild Hunt GOTY Edition', 'cyberpnk' => 'Cyberpunk 2077',
              'eldn ring' => 'Elden Ring', 'hogwarts legcy' => 'Hogwarts Legacy', 'stardew vally' => 'Stardew Valley'] as $typo => $expected) {
        $found = names(call('GET', '/api/products?q=' . urlencode($typo)));
        check(($found[0] ?? null) === $expected, "\"{$typo}\" should rank {$expected} first, got " . json_encode(array_slice($found, 0, 3)));
    }
});

test('exact matches rank before fuzzy matches; nonsense finds nothing', function () {
    $found = names(call('GET', '/api/products?q=hades'));
    check($found[0] === 'Hades', 'exact name should be first');
    check(call('GET', '/api/products?q=qwxzv')->data['total'] === 0, 'nonsense should return no results');
});

echo "\nProduct page\n";

test('8 + 9. product details load with multiple seller offers', function () {
    $res = call('GET', '/api/products/cyberpunk-2077-steam-global');
    check($res->status === 200, "expected 200, got {$res->status}");
    $p = $res->data;
    check($p['name'] === 'Cyberpunk 2077' && $p['platform'] === 'Steam' && $p['region'] === 'Global' && $p['description'] !== '', 'missing product info');
    check(count($p['offers']) >= 3, 'expected at least 3 offers');
    check(count(array_unique(array_column($p['offers'], 'seller_name'))) === count($p['offers']), 'offers must come from different sellers');
    check(!str_contains(json_encode($p), 'DEMO-'), 'public endpoint must not expose keys');
    check(call('GET', '/api/products/does-not-exist')->status === 404, 'unknown product should be 404');
});

echo "\nCheckout & orders\n";

test('10. unauthenticated checkout is rejected', function () {
    $offer = offerWithStock();
    $res = call('POST', '/api/checkout', ['items' => [['offer_id' => $offer['id'], 'quantity' => 1]], 'idempotency_key' => 'anon-request-1']);
    check($res->status === 401, "expected 401, got {$res->status}");
    check(call('GET', '/api/orders')->status === 401, 'order history must require login');
});

test('11 + 12. checkout creates an order and allocates a key exactly once', function () {
    global $db;
    $cookie = registerUser('buyer@example.com');
    $offer = offerWithStock(3);
    $body = ['items' => [['offer_id' => $offer['id'], 'quantity' => 2]], 'idempotency_key' => 'buyer-checkout-0001',
             'expected_total_cents' => $offer['price_cents'] * 2];

    $res = call('POST', '/api/checkout', $body, $cookie);
    check($res->status === 201, "expected 201, got {$res->status}: " . json_encode($res->data));
    $order = $res->data['order'];
    check($order['total_cents'] === $offer['price_cents'] * 2, 'total must be recalculated from database prices');
    check(count($order['items']) === 2, 'one item per key');
    $keys = array_column($order['items'], 'key_code');
    check(count(array_unique($keys)) === 2, 'each item must get a different key');

    // Same request again (double click) -> same order, no new keys.
    $again = call('POST', '/api/checkout', $body, $cookie);
    check($again->status === 200 && $again->data['replayed'] === true && $again->data['order']['id'] === $order['id'], 'duplicate request must return the same order');
    $sold = $db->query("SELECT COUNT(*) FROM digital_keys WHERE status = 'sold'")->fetchColumn();
    check((int) $sold === 2, "exactly 2 keys should be sold, found {$sold}");
    $dupKeys = $db->query('SELECT COUNT(*) - COUNT(DISTINCT digital_key_id) FROM order_items')->fetchColumn();
    check((int) $dupKeys === 0, 'a key appears in more than one order item');
});

test('checkout ignores frontend prices and detects changed totals', function () {
    $cookie = registerUser('pricecheck@example.com');
    $offer = offerWithStock(2);
    $res = call('POST', '/api/checkout', ['items' => [['offer_id' => $offer['id'], 'quantity' => 1]],
        'idempotency_key' => 'price-check-0001', 'expected_total_cents' => 1], $cookie);
    check($res->status === 409 && $res->data['code'] === 'price_changed', 'tampered total should be rejected');
    check($res->data['total_cents'] === $offer['price_cents'], 'server should report the real total');
});

test('13. checkout cannot purchase unavailable stock (and rolls back everything)', function () {
    global $db;
    $cookie = registerUser('stock@example.com');
    $soldOut = $db->query("SELECT o.id FROM offers o WHERE NOT EXISTS (SELECT 1 FROM digital_keys k WHERE k.offer_id = o.id AND k.status = 'available') LIMIT 1")->fetchColumn();
    check($soldOut !== false, 'seed should contain a sold-out offer');
    $res = call('POST', '/api/checkout', ['items' => [['offer_id' => (int) $soldOut, 'quantity' => 1]], 'idempotency_key' => 'stock-check-0001'], $cookie);
    check($res->status === 409 && $res->data['code'] === 'out_of_stock', "sold-out offer should be 409 out_of_stock, got {$res->status}");

    // Cart with one valid line and one line asking for more keys than exist -> nothing is sold.
    $good = offerWithStock(2);
    $last = offerWithStock(1, 1);
    $soldBefore = (int) $db->query("SELECT COUNT(*) FROM digital_keys WHERE status = 'sold'")->fetchColumn();
    $res = call('POST', '/api/checkout', ['items' => [['offer_id' => $good['id'], 'quantity' => 1], ['offer_id' => $last['id'], 'quantity' => 2]],
        'idempotency_key' => 'stock-check-0002'], $cookie);
    check($res->status === 409, "expected 409, got {$res->status}");
    $soldAfter = (int) $db->query("SELECT COUNT(*) FROM digital_keys WHERE status = 'sold'")->fetchColumn();
    check($soldAfter === $soldBefore, 'failed checkout must not sell any key (rollback)');
    check(call('GET', '/api/orders', [], $cookie)->data['items'] === [], 'failed checkout must not create an order');

    // Buying the very last key works once, then the offer is sold out.
    $ok = call('POST', '/api/checkout', ['items' => [['offer_id' => $last['id'], 'quantity' => 1]], 'idempotency_key' => 'stock-check-0003'], $cookie);
    check($ok->status === 201, 'last key should be purchasable');
    $again = call('POST', '/api/checkout', ['items' => [['offer_id' => $last['id'], 'quantity' => 1]], 'idempotency_key' => 'stock-check-0004'], $cookie);
    check($again->status === 409, 'offer should now be sold out');
});

test('14. order history is restricted to the owner', function () {
    $owner = sessionCookie(call('POST', '/api/auth/login', ['email' => 'buyer@example.com', 'password' => 'secret123']));
    $orders = call('GET', '/api/orders', [], $owner)->data['items'];
    check(count($orders) === 1, 'buyer should see exactly 1 order');
    check(str_starts_with($orders[0]['items'][0]['key_code'], 'DEMO-'), 'owner should see the key');
    $orderId = $orders[0]['id'];
    check(call('GET', "/api/orders/{$orderId}", [], $owner)->status === 200, 'owner can open the order');

    $intruder = registerUser('intruder@example.com');
    check(call('GET', "/api/orders/{$orderId}", [], $intruder)->status === 404, 'other users must get 404');
    check(call('GET', '/api/orders', [], $intruder)->data['items'] === [], 'other users must not list it');
    check(call('GET', "/api/orders/{$orderId}")->status === 401, 'visitors must get 401');
});

echo "\nRedeployment\n";

test('re-running setup-db (what every deploy does) keeps users, orders and sold keys', function () {
    global $db;
    $snapshot = fn () => [
        'users'       => $db->query('SELECT id, email, password_hash FROM users ORDER BY id')->fetchAll(),
        'orders'      => $db->query('SELECT id, user_id, total_cents FROM orders ORDER BY id')->fetchAll(),
        'order_items' => $db->query('SELECT id, order_id, digital_key_id, price_cents FROM order_items ORDER BY id')->fetchAll(),
        'sold_keys'   => $db->query("SELECT id, key_code FROM digital_keys WHERE status = 'sold' ORDER BY id")->fetchAll(),
        'key_count'   => $db->query('SELECT COUNT(*) FROM digital_keys')->fetchColumn(),
        'products'    => $db->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    ];
    $before = $snapshot();
    check(count($before['orders']) > 0 && count($before['sold_keys']) > 0, 'earlier tests should have created orders');

    // Exactly the command docker/start.sh runs on every container start (no --fresh).
    exec('php ' . escapeshellarg(__DIR__ . '/../bin/setup-db.php') . ' 2>&1', $output, $code);
    check($code === 0, 'setup-db failed: ' . implode("\n", $output));
    check(!str_contains(implode("\n", $output), 'Applying migration'), 'already-applied migrations must not run again');

    $after = $snapshot();
    foreach ($before as $key => $value) {
        check($after[$key] == $value, "{$key} changed after re-running setup-db");
    }
});

echo "\nHomepage\n";

test('15. homepage services return independent dynamic content', function () {
    global $db;
    $blocks = [];
    foreach (['banners', 'bestsellers', 'deals', 'featured'] as $block) {
        $res = call('GET', "/api/home/{$block}");
        check($res->status === 200 && count($res->data['items']) > 0, "{$block} block is empty");
        $blocks[$block] = $res->data['items'];
    }
    foreach ($blocks['deals'] as $deal) {
        check($deal['discount_percent'] >= 40, "{$deal['name']} is not a real deal");
    }
    // Change the data in the database -> the API output changes, proving nothing is hardcoded.
    $db->exec("UPDATE homepage_banners SET title = 'Changed in DB' WHERE sort_order = 0");
    check(call('GET', '/api/home/banners')->data['items'][0]['title'] === 'Changed in DB', 'banner must come from the database');
    $db->exec("DELETE FROM homepage_featured WHERE sort_order = 0");
    check(count(call('GET', '/api/home/featured')->data['items']) === count($blocks['featured']) - 1, 'featured must come from the database');
    // Best sellers react to real sales: the product bought in test 11 is now first.
    $bought = $db->query('SELECT o.product_id FROM order_items oi JOIN offers o ON o.id = oi.offer_id GROUP BY o.product_id ORDER BY COUNT(*) DESC LIMIT 1')->fetchColumn();
    check(call('GET', '/api/home/bestsellers')->data['items'][0]['id'] === (int) $bought, 'best sellers should rank by sales');
});

test('unknown endpoints return JSON 404', function () {
    check(call('GET', '/api/nope')->status === 404, 'expected 404');
});

// ---- summary ----------------------------------------------------------------

$total = $passed + count($failed);
echo "\n{$passed}/{$total} tests passed\n";
exit($failed ? 1 : 0);
