<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    app_require_post_csrf();

    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);
    $quantity = max(1, min(20, $quantity));

    if ($productId > 0) {
        $hasStockForCart = app_column_exists($pdo, 'products', 'stock_quantity');
        $hasActiveForCart = app_column_exists($pdo, 'products', 'is_active');

        $cartFields = ['id', 'name'];
        if ($hasStockForCart) {
            $cartFields[] = 'stock_quantity';
        }
        if ($hasActiveForCart) {
            $cartFields[] = 'is_active';
        }

        $findProduct = $pdo->prepare('SELECT ' . implode(', ', $cartFields) . ' FROM products WHERE id = :id LIMIT 1');
        $findProduct->execute([':id' => $productId]);
        $product = $findProduct->fetch();

        if ($product) {
            if ($hasActiveForCart && (int) ($product['is_active'] ?? 1) !== 1) {
                app_flash('cart_notice', 'This product is currently unavailable.');
                header('Location: index.php');
                exit;
            }

            $existing = (int) ($_SESSION['cart'][$productId] ?? 0);
            $requested = min(99, $existing + $quantity);

            if ($hasStockForCart) {
                $stock = max(0, (int) ($product['stock_quantity'] ?? 0));
                if ($stock <= 0) {
                    app_flash('cart_notice', $product['name'] . ' is out of stock.');
                    header('Location: index.php');
                    exit;
                }
                $finalQty = min($requested, $stock);
                $_SESSION['cart'][$productId] = $finalQty;
                if ($finalQty < $requested) {
                    app_flash('cart_notice', $product['name'] . ' stock limit reached (' . $stock . ' available).');
                } else {
                    app_flash('cart_notice', $product['name'] . ' added to cart.');
                }
            } else {
                $_SESSION['cart'][$productId] = $requested;
                app_flash('cart_notice', $product['name'] . ' added to cart.');
            }
        }
    }

    header('Location: index.php');
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'newest');
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$allowedSort = [
    'newest' => 'p.id DESC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name_asc' => 'p.name ASC',
];
if (!isset($allowedSort[$sort])) {
    $sort = 'newest';
}

$hasCategory = app_column_exists($pdo, 'products', 'category');
$hasStock = app_column_exists($pdo, 'products', 'stock_quantity');
$hasActive = app_column_exists($pdo, 'products', 'is_active');

$fields = ['p.id', 'p.name', 'p.description', 'p.price', 'p.image_path'];
if ($hasCategory) {
    $fields[] = 'p.category';
}
if ($hasStock) {
    $fields[] = 'p.stock_quantity';
}

$where = [];
$params = [];

if ($hasActive) {
    $where[] = 'p.is_active = 1';
}
if ($hasStock) {
    $where[] = 'p.stock_quantity > 0';
}
if ($search !== '') {
    $where[] = '(p.name LIKE :term OR p.description LIKE :term)';
    $params[':term'] = '%' . $search . '%';
}
if ($categoryFilter !== '' && $hasCategory) {
    // Category filtering is handled after normalization so legacy rows without
    // category values still match based on name heuristics.
}

$sql = 'SELECT ' . implode(', ', $fields) . ' FROM products p';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $allowedSort[$sort];

$stmt = $pdo->prepare($sql);
$queryParams = $params;
foreach ($queryParams as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$allProducts = $stmt->fetchAll();

foreach ($allProducts as &$product) {
    $product['category'] = app_normalize_product_category($product);
    if (!isset($product['stock_quantity'])) {
        $product['stock_quantity'] = 20;
    }
}
unset($product);

if ($categoryFilter !== '') {
    $allProducts = array_values(array_filter(
        $allProducts,
        static fn(array $product): bool => strcasecmp((string) $product['category'], $categoryFilter) === 0
    ));
}

$categoryCounts = [];
foreach ($allProducts as $product) {
    $category = (string) $product['category'];
    if (!isset($categoryCounts[$category])) {
        $categoryCounts[$category] = 0;
    }
    $categoryCounts[$category]++;
}
ksort($categoryCounts);

$totalProducts = count($allProducts);
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$products = array_slice($allProducts, $offset, $perPage);

$categoryImageCards = [
    ['name' => 'Bread', 'image' => 'public/images/assorted-wheat-flour-bread-types-freshly-made-delights_1106454-31470.jpg'],
    ['name' => 'Pastries', 'image' => 'public/images/pngtree-dozens-of-kinds-of-different-pastries-on-a-wooden-surface-image_2952261.jpg'],
    ['name' => 'Cakes', 'image' => 'public/images/cake category.jpg'],
    ['name' => 'Drinks', 'image' => 'public/images/pngtree-many-different-types-of-drinks-including-lime-image_2700356.jpg'],
];

$cartNotice = app_flash('cart_notice');
$pageTitle = 'Everyday Bakery and Cafe - Artisan Online Store';
require __DIR__ . '/header.php';
?>
<header class="relative overflow-hidden border-b border-amber-200/70 bg-gradient-to-br from-[#f8e3bf] via-[#f1cf9a] to-[#eab67c]">
    <div class="promo-stripe absolute inset-x-0 top-0 h-16"></div>
    <div class="absolute -left-24 top-16 h-60 w-60 rounded-full bg-[#8f4322]/20 blur-3xl"></div>
    <div class="absolute -right-24 bottom-10 h-64 w-64 rounded-full bg-[#fff4d7]/50 blur-3xl"></div>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:gap-10 sm:px-6 sm:py-14 lg:grid-cols-2 lg:px-8 lg:py-20">
        <div>
            <p class="chip">CRAFT BAKERY SINCE 2010</p>
            <h1 class="section-headline font-display mt-4 text-4xl font-bold leading-tight text-bark sm:mt-5 sm:text-6xl">A premium bakery shopping experience, freshly baked every day.</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-bark/85 sm:mt-5 sm:text-lg sm:leading-7">
                Explore artisan pastries, celebration cakes, breads, and cafe picks with easy ordering, secure checkout, and delivery updates.
            </p>
            <div class="mt-5 flex flex-wrap gap-2.5 text-xs font-semibold text-bark/90 sm:mt-6 sm:gap-3 sm:text-sm">
                <span class="chip">Same-day Dispatch</span>
                <span class="chip">Handcrafted Daily</span>
                <span class="chip">Secure Checkout</span>
            </div>
        </div>

        <div class="glass-card mx-auto h-fit w-full max-w-xl self-start rounded-3xl border border-amber-100 p-4 shadow-warm sm:p-5">
            <div class="grid gap-4 sm:grid-cols-[minmax(0,220px)_minmax(0,1fr)] sm:items-center">
                <div class="brand-tile flex justify-center p-3 sm:justify-start">
                    <img src="Everday_Bakery%20logo.jpeg" alt="Everyday Bakery logo" class="block h-auto max-h-44 w-full max-w-[220px] rounded-2xl object-contain sm:max-h-52">
                </div>
                <div class="grid gap-2 sm:gap-3">
                    <div class="hero-metric">
                        <span class="hero-metric-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M12 3l2.6 5.3 5.8.9-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.6 9.2l5.8-.9L12 3z"></path></svg>
                        </span>
                        <span><strong>10k+</strong> Happy Customers</span>
                    </div>
                    <div class="hero-metric">
                        <span class="hero-metric-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><circle cx="12" cy="12" r="8"></circle><path d="M12 7v5l3 2"></path></svg>
                        </span>
                        <span><strong>30-min</strong> Pickup</span>
                    </div>
                    <div class="hero-metric">
                        <span class="hero-metric-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M20 8l-8 8-4-4"></path></svg>
                        </span>
                        <span><strong>4.9</strong> Average Rating</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <?php if ($cartNotice !== ''): ?>
        <div class="mb-8 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-bark">
            <?php echo htmlspecialchars($cartNotice); ?>
        </div>
    <?php endif; ?>

    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="font-display section-headline text-3xl font-bold text-bark">Shop by Category</h2>
            <?php if ($categoryFilter !== ''): ?>
                <a href="index.php" class="text-sm font-semibold text-clay hover:underline">Clear category</a>
            <?php endif; ?>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($categoryImageCards as $card): ?>
                <?php
                $cardParams = [];
                if ($search !== '') {
                    $cardParams['q'] = $search;
                }
                if ($sort !== '') {
                    $cardParams['sort'] = $sort;
                }
                $cardParams['category'] = $card['name'];
                $cardHref = 'index.php?' . http_build_query($cardParams) . '#products';
                $isActiveCategory = strcasecmp($categoryFilter, $card['name']) === 0;
                $cardImagePath = str_replace(' ', '%20', $card['image']);
                ?>
                <a href="<?php echo htmlspecialchars($cardHref); ?>" class="group overflow-hidden rounded-2xl border <?php echo $isActiveCategory ? 'border-clay ring-2 ring-clay/20' : 'border-amber-100'; ?> bg-white shadow-warm transition hover:-translate-y-0.5 hover:shadow-xl">
                    <img src="<?php echo htmlspecialchars($cardImagePath); ?>" alt="<?php echo htmlspecialchars($card['name']); ?>" loading="lazy" decoding="async" class="h-36 w-full object-cover">
                    <div class="flex items-center justify-between px-4 py-3">
                        <span class="font-semibold text-bark"><?php echo htmlspecialchars($card['name']); ?></span>
                        <span class="text-xs font-semibold text-bark/70 group-hover:text-clay">Browse</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mb-8 rounded-3xl border border-amber-100 bg-white p-5 shadow-warm sm:p-6">
        <form method="get" class="grid gap-3 md:grid-cols-5">
            <div class="md:col-span-2">
                <label for="q" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-bark/70">Search</label>
                <input id="q" name="q" type="text" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search cakes, breads, pastries..." class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
            </div>

            <div>
                <label for="category" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-bark/70">Category</label>
                <select id="category" name="category" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                    <option value="">All categories</option>
                    <option value="Bread" <?php echo $categoryFilter === 'Bread' ? 'selected' : ''; ?>>Bread</option>
                    <option value="Pastries" <?php echo $categoryFilter === 'Pastries' ? 'selected' : ''; ?>>Pastries</option>
                    <option value="Cakes" <?php echo $categoryFilter === 'Cakes' ? 'selected' : ''; ?>>Cakes</option>
                    <option value="Drinks" <?php echo $categoryFilter === 'Drinks' ? 'selected' : ''; ?>>Drinks</option>
                </select>
            </div>

            <div>
                <label for="sort" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-bark/70">Sort by</label>
                <select id="sort" name="sort" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full rounded-xl bg-clay px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#8f4322]">Apply</button>
                <a href="index.php" class="rounded-xl border border-amber-200 px-4 py-3 text-sm font-semibold text-bark/80 hover:bg-amber-50">Reset</a>
            </div>
        </form>
    </section>

    <?php if (!empty($categoryCounts)): ?>
        <section class="mb-10 flex flex-wrap gap-2">
            <?php foreach ($categoryCounts as $categoryName => $count): ?>
                <a href="index.php?category=<?php echo urlencode($categoryName); ?>#products" class="chip transition hover:scale-[1.02]">
                    <?php echo htmlspecialchars($categoryName); ?> (<?php echo $count; ?>)
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <div id="products" class="mb-8 flex scroll-mt-28 flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display section-headline text-4xl font-bold text-bark">Curated for You</h2>
            <p class="mt-1 text-bark/80">Professional product listing with real-time availability and quick cart actions.</p>
        </div>
    </div>

    <?php if (empty($products)): ?>
        <section class="rounded-3xl border border-amber-100 bg-white p-8 text-center shadow-warm">
            <h3 class="font-display text-3xl font-bold text-bark">No products found</h3>
            <p class="mt-2 text-bark/80">Try a different keyword or remove active filters.</p>
            <a href="index.php" class="mt-5 inline-block rounded-xl bg-clay px-5 py-3 font-semibold text-white hover:bg-[#8f4322]">View All Products</a>
        </section>
    <?php else: ?>
        <section class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <?php foreach ($products as $product): ?>
                <article class="flex h-full flex-col overflow-hidden rounded-3xl border border-amber-100 bg-white shadow-warm transition duration-200 hover:-translate-y-1 hover:shadow-xl">
                    <?php $imagePath = trim((string) ($product['image_path'] ?? '')); ?>
                    <div class="h-52 w-full overflow-hidden bg-[#f6e4c8]">
                        <?php if ($imagePath !== ''): ?>
                            <img src="<?php echo htmlspecialchars(str_replace(' ', '%20', $imagePath)); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" decoding="async" class="h-full w-full object-cover object-center">
                        <?php else: ?>
                            <div class="h-full w-full bg-gradient-to-br from-[#f8e6c7] via-[#efd3ab] to-[#e8c095]"></div>
                        <?php endif; ?>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <span class="chip"><?php echo htmlspecialchars((string) $product['category']); ?></span>
                            <span class="text-xs font-medium text-bark/60">Stock: <?php echo (int) $product['stock_quantity']; ?></span>
                        </div>

                        <h3 class="font-display text-3xl font-bold leading-tight text-bark"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="mt-2 flex-1 text-sm leading-6 text-bark/80"><?php echo htmlspecialchars($product['description']); ?></p>

                        <div class="mt-4 flex items-center justify-between gap-2">
                            <span class="text-xl font-bold text-clay">LKR <?php echo app_money((float) $product['price']); ?></span>
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-bark/70">Fresh Today</span>
                        </div>

                        <form method="post" class="mt-4 flex items-center gap-2">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">
                            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                            <input type="number" name="quantity" min="1" max="20" value="1" class="w-20 rounded-xl border border-amber-200 px-3 py-2 text-sm text-bark focus:border-clay focus:outline-none">
                            <button type="submit" name="add_to_cart" value="1" class="flex-1 rounded-xl bg-clay px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#8f4322]">Add to Cart</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <?php if ($totalPages > 1): ?>
            <section class="mt-10 flex flex-wrap items-center justify-center gap-2">
                <?php $baseParams = $_GET; unset($baseParams['page']); ?>
                <?php if ($page > 1): ?>
                    <?php $prevParams = $baseParams; $prevParams['page'] = $page - 1; ?>
                    <a href="index.php?<?php echo htmlspecialchars(http_build_query($prevParams)); ?>" class="rounded-lg border border-amber-200 px-3 py-2 text-sm font-semibold text-bark hover:bg-amber-50">Previous</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php $pageParams = $baseParams; $pageParams['page'] = $i; ?>
                    <a href="index.php?<?php echo htmlspecialchars(http_build_query($pageParams)); ?>" class="rounded-lg px-3 py-2 text-sm font-semibold <?php echo $i === $page ? 'bg-clay text-white' : 'border border-amber-200 text-bark hover:bg-amber-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <?php $nextParams = $baseParams; $nextParams['page'] = $page + 1; ?>
                    <a href="index.php?<?php echo htmlspecialchars(http_build_query($nextParams)); ?>" class="rounded-lg border border-amber-200 px-3 py-2 text-sm font-semibold text-bark hover:bg-amber-50">Next</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
