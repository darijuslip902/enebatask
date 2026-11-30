<?php
// Database setup command:
//   php bin/setup-db.php           run new migrations + seed demo data (safe to run many times)
//   php bin/setup-db.php --fresh   drop everything first and start from an empty database
//
// Uses DATABASE_URL, e.g. postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault

require __DIR__ . '/../src/bootstrap.php';

use App\Database;

$db = Database::connection();
$fresh = in_array('--fresh', $argv, true);

if ($fresh) {
    echo "Dropping all tables...\n";
    $db->exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
}

// 1. Migrations: every .sql file runs once, in name order. Applied files are remembered.
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (filename VARCHAR(255) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT now())');
$applied = $db->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(__DIR__ . '/../database/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }
    echo "Applying migration {$name}\n";
    $db->beginTransaction();
    $db->exec(file_get_contents($file));
    $db->prepare('INSERT INTO schema_migrations (filename) VALUES (?)')->execute([$name]);
    $db->commit();
}

// 2. Seed: "ON CONFLICT DO NOTHING / DO UPDATE" makes it repeatable without duplicates.
['products' => $products, 'sellers' => $sellers, 'priceMultipliers' => $multipliers,
 'banners' => $banners, 'featured' => $featured, 'steam' => $steam] = require __DIR__ . '/../database/seeds/catalog.php';

$db->beginTransaction();

$sellerIds = [];
$sellerStmt = $db->prepare(
    'INSERT INTO sellers (name, rating, country) VALUES (?, ?, ?)
     ON CONFLICT (name) DO UPDATE SET rating = EXCLUDED.rating RETURNING id'
);
foreach ($sellers as [$name, $rating, $country]) {
    $sellerStmt->execute([$name, $rating, $country]);
    $sellerIds[] = (int) $sellerStmt->fetchColumn();
}

$productStmt = $db->prepare(
    'INSERT INTO products (slug, name, platform, region, genre, developer, release_year, reference_price_cents, popularity, cover_url, hero_url, description, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, now() - (? || \' days\')::interval)
     ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, description = EXCLUDED.description,
        cover_url = EXCLUDED.cover_url, hero_url = EXCLUDED.hero_url, popularity = EXCLUDED.popularity
     RETURNING id'
);
$offerStmt = $db->prepare(
    'INSERT INTO offers (product_id, seller_id, price_cents) VALUES (?, ?, ?)
     ON CONFLICT (product_id, seller_id) DO UPDATE SET price_cents = EXCLUDED.price_cents RETURNING id'
);
$keyStmt = $db->prepare('INSERT INTO digital_keys (offer_id, key_code) VALUES (?, ?) ON CONFLICT (key_code) DO NOTHING');

$productIds = [];
$offerCount = 0;
foreach ($products as $index => [$slug, $name, $platform, $region, $genre, $developer, $year, $price, $popularity, $appId, $description]) {
    $referenceCents = (int) round($price * 100);
    $productStmt->execute([
        $slug, $name, $platform, $region, $genre, $developer, $year, $referenceCents, $popularity,
        $appId ? $steam($appId, 'header.jpg') : null,
        $appId ? $steam($appId, 'library_hero.jpg') : null,
        $description, (string) ($index * 9),
    ]);
    $productId = (int) $productStmt->fetchColumn();
    $productIds[$slug] = $productId;

    // 3 to 5 sellers per product, each with a different fictional price.
    $sellerCount = 3 + ($index % 3);
    for ($j = 0; $j < $sellerCount; $j++) {
        $sellerIndex = ($index + $j) % count($sellerIds);
        $jitter = (($index * 7) % 11) / 100;   // 0.00 - 0.10, different per product
        $multiplier = $multipliers[($index * 2 + $j) % count($multipliers)] + $j * 0.04 + $jitter;
        $cents = max(199, (int) floor($referenceCents * $multiplier / 10) * 10 + 9); // e.g. 2149 -> ends with 9
        $offerStmt->execute([$productId, $sellerIds[$sellerIndex], $cents]);
        $offerId = (int) $offerStmt->fetchColumn();
        $offerCount++;

        // Stock: normally 8 keys. A few offers are deliberately low or sold out for the demo.
        $keys = 8;
        if ($j === $sellerCount - 1 && $index % 4 === 0) {
            $keys = 0; // sold out offer
        } elseif ($j === 1 && $index % 5 === 0) {
            $keys = 1; // last key
        }
        for ($n = 1; $n <= $keys; $n++) {
            $hash = strtoupper(substr(hash('sha256', "gamevault-demo-{$slug}-{$sellerIndex}-{$n}"), 0, 15));
            $code = 'DEMO-' . implode('-', str_split($hash, 5));
            $keyStmt->execute([$offerId, $code]);
        }
    }
}

$bannerStmt = $db->prepare(
    'INSERT INTO homepage_banners (title, subtitle, cta_label, product_id, sort_order) VALUES (?, ?, ?, ?, ?)
     ON CONFLICT (title) DO UPDATE SET subtitle = EXCLUDED.subtitle, cta_label = EXCLUDED.cta_label,
        product_id = EXCLUDED.product_id, sort_order = EXCLUDED.sort_order'
);
foreach ($banners as $i => [$title, $subtitle, $cta, $slug]) {
    $bannerStmt->execute([$title, $subtitle, $cta, $productIds[$slug], $i]);
}

$featuredStmt = $db->prepare(
    'INSERT INTO homepage_featured (product_id, tagline, sort_order) VALUES (?, ?, ?)
     ON CONFLICT (product_id) DO UPDATE SET tagline = EXCLUDED.tagline, sort_order = EXCLUDED.sort_order'
);
foreach ($featured as $i => [$slug, $tagline]) {
    $featuredStmt->execute([$productIds[$slug], $tagline, $i]);
}

$db->commit();

$keys = $db->query("SELECT COUNT(*) FILTER (WHERE status = 'available') AS available, COUNT(*) AS total FROM digital_keys")->fetch();
printf("Seed complete: %d products, %d sellers, %d offers, %d keys (%d available).\n",
    count($productIds), count($sellerIds), $offerCount, $keys['total'], $keys['available']);
