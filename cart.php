<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function cart_stock_map(PDO $pdo, array $productIds): array
{
    if (empty($productIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $hasStock = app_column_exists($pdo, 'products', 'stock_quantity');
    $hasActive = app_column_exists($pdo, 'products', 'is_active');

    $fields = ['id'];
    if ($hasStock) {
        $fields[] = 'stock_quantity';
    }
    if ($hasActive) {
        $fields[] = 'is_active';
    }

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $fields) . " FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $result[$id] = [
            'stock' => $hasStock ? max(0, (int) ($row['stock_quantity'] ?? 0)) : 99,
            'active' => $hasActive ? ((int) ($row['is_active'] ?? 1) === 1) : true,
        ];
    }

    return $result;
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_require_post_csrf();

    $removeId = (int) ($_POST['remove_id'] ?? 0);
    $adjustId = 0;
    $adjustDelta = 0;
    $adjust = (string) ($_POST['adjust'] ?? '');
    if ($adjust !== '' && str_contains($adjust, ':')) {
        [$idRaw, $deltaRaw] = explode(':', $adjust, 2);
        $adjustId = (int) $idRaw;
        $adjustDelta = (int) $deltaRaw;
    }

    if ($removeId > 0) {
        unset($_SESSION['cart'][$removeId]);
        $message = 'Item removed from cart.';
    }

    if ($adjustId > 0 && $adjustDelta !== 0) {
        $current = (int) ($_SESSION['cart'][$adjustId] ?? 0);
        $next = $current + $adjustDelta;
        if ($next <= 0) {
            unset($_SESSION['cart'][$adjustId]);
            $message = 'Item removed from cart.';
        } else {
            $_SESSION['cart'][$adjustId] = min(99, $next);
            $message = 'Quantity updated.';
        }
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'update' && $removeId === 0 && $adjustId === 0) {
        $quantities = $_POST['qty'] ?? [];
        if (is_array($quantities)) {
            foreach ($quantities as $productId => $qty) {
                $id = (int) $productId;
                $count = (int) $qty;
                if ($id <= 0) {
                    continue;
                }

                if ($count <= 0) {
                    unset($_SESSION['cart'][$id]);
                    continue;
                }

                $_SESSION['cart'][$id] = min(99, $count);
            }
        }

        $message = 'Cart updated successfully.';
    }

    // Normalize cart against latest product availability and stock constraints.
    $availability = cart_stock_map($pdo, array_map('intval', array_keys($_SESSION['cart'])));
    foreach ($_SESSION['cart'] as $id => $qty) {
        $productId = (int) $id;
        $currentQty = (int) $qty;
        if (!isset($availability[$productId])) {
            unset($_SESSION['cart'][$productId]);
            $message = 'Some unavailable items were removed from your cart.';
            continue;
        }

        $meta = $availability[$productId];
        if (!$meta['active'] || $meta['stock'] <= 0) {
            unset($_SESSION['cart'][$productId]);
            $message = 'Some unavailable items were removed from your cart.';
            continue;
        }

        if ($currentQty > $meta['stock']) {
            $_SESSION['cart'][$productId] = $meta['stock'];
            $message = 'Some item quantities were adjusted to available stock.';
        }
    }
}

$cartItems = [];
$subtotal = 0.0;

$productIds = array_keys($_SESSION['cart']);
if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    $hasCategory = app_column_exists($pdo, 'products', 'category');
    $hasStock = app_column_exists($pdo, 'products', 'stock_quantity');

    $fields = ['id', 'name', 'description', 'price', 'image_path'];
    if ($hasCategory) {
        $fields[] = 'category';
    }
    if ($hasStock) {
        $fields[] = 'stock_quantity';
    }

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $fields) . " FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    foreach ($products as $product) {
        $productId = (int) $product['id'];
        $quantity = (int) ($_SESSION['cart'][$productId] ?? 0);
        if ($quantity < 1) {
            continue;
        }

        $lineTotal = round($quantity * (float) $product['price'], 2);
        $subtotal = round($subtotal + $lineTotal, 2);

        $cartItems[] = [
            'id' => $productId,
            'name' => (string) $product['name'],
            'description' => (string) $product['description'],
            'price' => (float) $product['price'],
            'quantity' => $quantity,
            'image_path' => (string) ($product['image_path'] ?? ''),
            'line_total' => $lineTotal,
            'category' => app_normalize_product_category($product),
            'stock_quantity' => (int) ($product['stock_quantity'] ?? 30),
        ];
    }
}

$deliveryFee = $subtotal >= 7500 ? 0.0 : 450.0;
$serviceFee = $subtotal > 0 ? 120.0 : 0.0;
$grandTotal = round($subtotal + $deliveryFee + $serviceFee, 2);

$pageTitle = 'Cart - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1.6fr_1fr] lg:px-8">
    <section>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-display text-5xl font-bold text-bark">Your Cart (<?php echo app_cart_count(); ?>)</h1>
            <a href="index.php" class="rounded-xl border border-amber-200 px-4 py-2 text-sm font-semibold text-bark/80 hover:bg-amber-50">Continue Shopping</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-6 rounded-xl border px-4 py-3 text-sm text-bark <?php echo $messageType === 'success' ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <section class="rounded-3xl border border-amber-100 bg-white p-10 text-center shadow-warm">
                <h2 class="font-display text-4xl font-bold text-bark">Cart is empty</h2>
                <p class="mt-2 text-bark/80">Your bakery basket is waiting for something delicious.</p>
                <a href="index.php" class="mt-6 inline-block rounded-xl bg-clay px-5 py-3 font-semibold text-white transition hover:bg-[#8f4322]">Browse Products</a>
            </section>
        <?php else: ?>
            <form method="post" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">

                <?php foreach ($cartItems as $item): ?>
                    <article class="rounded-3xl border border-amber-100 bg-white p-4 shadow-warm sm:p-5">
                        <div class="flex flex-wrap items-start gap-4">
                            <?php if ($item['image_path'] !== ''): ?>
                                <img src="<?php echo htmlspecialchars(str_replace(' ', '%20', $item['image_path'])); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" loading="lazy" decoding="async" class="h-24 w-24 rounded-2xl object-cover">
                            <?php else: ?>
                                <div class="h-24 w-24 rounded-2xl bg-gradient-to-br from-[#f8e6c7] via-[#efd3ab] to-[#e8c095]"></div>
                            <?php endif; ?>

                            <div class="min-w-[220px] flex-1">
                                <div class="mb-1 flex flex-wrap items-center gap-2">
                                    <h3 class="font-display text-3xl font-bold text-bark"><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <span class="chip"><?php echo htmlspecialchars($item['category']); ?></span>
                                </div>
                                <p class="text-sm text-bark/80"><?php echo htmlspecialchars($item['description']); ?></p>
                                <p class="mt-2 text-xs font-semibold text-bark/60">Available stock: <?php echo $item['stock_quantity']; ?></p>
                            </div>

                            <div class="w-full sm:w-auto">
                                <p class="text-sm text-bark/70">Unit Price</p>
                                <p class="text-lg font-semibold text-clay">LKR <?php echo app_money($item['price']); ?></p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-amber-100 pt-4">
                            <div class="flex items-center gap-2">
                                <button type="submit" name="adjust" value="<?php echo $item['id']; ?>:-1" class="rounded-lg border border-amber-200 px-3 py-1 text-sm font-bold text-bark hover:bg-amber-50">-</button>
                                <input type="number" min="1" max="99" name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" class="w-16 rounded-lg border border-amber-200 px-2 py-1 text-center text-sm text-bark focus:border-clay focus:outline-none">
                                <button type="submit" name="adjust" value="<?php echo $item['id']; ?>:1" class="rounded-lg border border-amber-200 px-3 py-1 text-sm font-bold text-bark hover:bg-amber-50">+</button>
                            </div>

                            <p class="text-sm font-semibold text-bark">Line Total: <span class="text-clay">LKR <?php echo app_money($item['line_total']); ?></span></p>

                            <button type="submit" name="remove_id" value="<?php echo $item['id']; ?>" class="text-sm font-semibold text-bark/80 hover:text-clay">Remove</button>
                        </div>
                    </article>
                <?php endforeach; ?>

                <button type="submit" name="action" value="update" class="rounded-xl bg-clay px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#8f4322]">Update Entire Cart</button>
            </form>
        <?php endif; ?>
    </section>

    <aside class="h-fit rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
        <h2 class="font-display text-3xl font-bold text-bark">Order Summary</h2>
        <div class="mt-5 space-y-3 text-sm">
            <div class="flex items-center justify-between text-bark/80">
                <span>Subtotal</span>
                <span>LKR <?php echo app_money($subtotal); ?></span>
            </div>
            <div class="flex items-center justify-between text-bark/80">
                <span>Delivery fee</span>
                <span><?php echo $deliveryFee > 0 ? 'LKR ' . app_money($deliveryFee) : 'Free'; ?></span>
            </div>
            <div class="flex items-center justify-between text-bark/80">
                <span>Service fee</span>
                <span>LKR <?php echo app_money($serviceFee); ?></span>
            </div>
            <div class="mt-2 border-t border-amber-100 pt-3 text-base font-semibold text-bark">
                <div class="flex items-center justify-between">
                    <span>Total</span>
                    <span class="text-clay">LKR <?php echo app_money($grandTotal); ?></span>
                </div>
            </div>
        </div>

        <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-bark/80">Estimated delivery by <?php echo app_estimated_date(2); ?> for home delivery orders placed today.</p>

        <a href="checkout.php" class="mt-5 block rounded-xl bg-clay px-5 py-3 text-center text-sm font-semibold text-white transition hover:bg-[#8f4322] <?php echo empty($cartItems) ? 'pointer-events-none opacity-60' : ''; ?>">Proceed to Checkout</a>
    </aside>
</main>

<?php require __DIR__ . '/footer.php'; ?>
