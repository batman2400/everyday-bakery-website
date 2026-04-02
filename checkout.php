<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function ensure_order_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            customer_name VARCHAR(120) NULL,
            customer_email VARCHAR(160) NULL,
            customer_phone VARCHAR(30) NULL,
            address_line VARCHAR(255) NULL,
            city VARCHAR(80) NULL,
            delivery_method VARCHAR(20) NOT NULL DEFAULT "delivery",
            delivery_estimate VARCHAR(50) NULL,
            notes TEXT NULL,
            payment_method VARCHAR(20) NOT NULL DEFAULT "cod",
            card_last4 CHAR(4) NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT "placed",
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            product_name VARCHAR(100) NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            line_total DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_order_id (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $alterStatements = [
        'ALTER TABLE orders MODIFY COLUMN user_id INT NULL',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_name VARCHAR(120) NULL AFTER user_id',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_email VARCHAR(160) NULL AFTER customer_name',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_phone VARCHAR(30) NULL AFTER customer_email',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS address_line VARCHAR(255) NULL AFTER customer_phone',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS city VARCHAR(80) NULL AFTER address_line',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_method VARCHAR(20) NOT NULL DEFAULT "delivery" AFTER city',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_estimate VARCHAR(50) NULL AFTER delivery_method',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER delivery_estimate',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) NOT NULL DEFAULT "cod" AFTER notes',
        'ALTER TABLE orders ADD COLUMN IF NOT EXISTS card_last4 CHAR(4) NULL AFTER payment_method',
        'ALTER TABLE orders ADD INDEX idx_orders_user_created (user_id, created_at)',
        'ALTER TABLE orders ADD INDEX idx_orders_status_created (status, created_at)',
        'ALTER TABLE orders ADD INDEX idx_orders_created (created_at)',
        'ALTER TABLE order_items ADD INDEX idx_order_items_product (product_id)',
    ];

    foreach ($alterStatements as $statement) {
        try {
            $pdo->exec($statement);
        } catch (Throwable $exception) {
            // Keep backward compatibility across MySQL variants.
        }
    }

    $initialized = true;
}

ensure_order_schema($pdo);

$productIds = array_keys($_SESSION['cart']);
$cartItems = [];
$subtotal = 0.0;
$cartWarnings = [];

if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $hasStock = app_column_exists($pdo, 'products', 'stock_quantity');
    $hasActive = app_column_exists($pdo, 'products', 'is_active');

    $fields = ['id', 'name', 'description', 'price', 'image_path'];
    if ($hasStock) {
        $fields[] = 'stock_quantity';
    }
    if ($hasActive) {
        $fields[] = 'is_active';
    }

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $fields) . " FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    $productMap = [];
    foreach ($products as $product) {
        $productMap[(int) $product['id']] = $product;
    }

    foreach ($productIds as $productIdRaw) {
        $productId = (int) $productIdRaw;
        if (!isset($productMap[$productId])) {
            unset($_SESSION['cart'][$productId]);
            $cartWarnings[] = 'Some removed items were deleted from your cart.';
            continue;
        }

        $product = $productMap[$productId];
        if ($hasActive && (int) ($product['is_active'] ?? 1) !== 1) {
            unset($_SESSION['cart'][$productId]);
            $cartWarnings[] = (string) $product['name'] . ' is no longer available and was removed.';
            continue;
        }

        $requestedQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        if ($requestedQty < 1) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        $stock = $hasStock ? max(0, (int) ($product['stock_quantity'] ?? 0)) : 99;
        if ($stock <= 0) {
            unset($_SESSION['cart'][$productId]);
            $cartWarnings[] = (string) $product['name'] . ' is out of stock and was removed.';
            continue;
        }

        $quantity = min($requestedQty, $stock);
        if ($quantity !== $requestedQty) {
            $_SESSION['cart'][$productId] = $quantity;
            $cartWarnings[] = (string) $product['name'] . ' quantity was adjusted to available stock (' . $stock . ').';
        }

        $lineTotal = round($quantity * (float) $product['price'], 2);
        $subtotal = round($subtotal + $lineTotal, 2);

        $cartItems[] = [
            'id' => $productId,
            'name' => (string) $product['name'],
            'price' => (float) $product['price'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }
}

$form = [
    'customer_name' => app_is_logged_in() ? (string) ($_SESSION['username'] ?? '') : '',
    'customer_email' => '',
    'customer_phone' => '',
    'address_line' => '',
    'city' => 'Colombo',
    'delivery_method' => 'delivery',
    'payment_method' => 'cod',
    'notes' => '',
];
$cardForm = [
    'card_name' => '',
    'card_number' => '',
    'card_expiry' => '',
    'card_cvv' => '',
];
$errors = [];
$orderCreatedMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    app_require_post_csrf();

    $form['customer_name'] = trim((string) ($_POST['customer_name'] ?? ''));
    $form['customer_email'] = trim((string) ($_POST['customer_email'] ?? ''));
    $form['customer_phone'] = trim((string) ($_POST['customer_phone'] ?? ''));
    $form['address_line'] = trim((string) ($_POST['address_line'] ?? ''));
    $form['city'] = trim((string) ($_POST['city'] ?? ''));
    $form['delivery_method'] = (string) ($_POST['delivery_method'] ?? 'delivery');
    $form['payment_method'] = (string) ($_POST['payment_method'] ?? 'cod');
    $form['notes'] = trim((string) ($_POST['notes'] ?? ''));
    $cardForm['card_name'] = trim((string) ($_POST['card_name'] ?? ''));
    $cardForm['card_number'] = preg_replace('/\s+/', '', (string) ($_POST['card_number'] ?? ''));
    $cardForm['card_expiry'] = trim((string) ($_POST['card_expiry'] ?? ''));
    $cardForm['card_cvv'] = trim((string) ($_POST['card_cvv'] ?? ''));

    if (empty($cartItems)) {
        $errors[] = 'Your cart is empty. Add items before checkout.';
    }
    if ($form['customer_name'] === '' || strlen($form['customer_name']) > 120) {
        $errors[] = 'Enter a valid full name (1-120 characters).';
    }
    if (!filter_var($form['customer_email'], FILTER_VALIDATE_EMAIL) || strlen($form['customer_email']) > 160) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($form['address_line'] === '' || strlen($form['address_line']) > 255) {
        $errors[] = 'Enter a delivery address (max 255 characters).';
    }
    if ($form['city'] === '' || strlen($form['city']) > 80) {
        $errors[] = 'Enter a valid city (max 80 characters).';
    }
    if (!in_array($form['delivery_method'], ['delivery', 'pickup'], true)) {
        $errors[] = 'Choose a valid fulfillment method.';
    }
    if (!in_array($form['payment_method'], ['cod', 'card'], true)) {
        $errors[] = 'Choose a valid payment method.';
    }
    if ($form['customer_phone'] !== '' && !preg_match('/^[0-9+\-() ]{7,30}$/', $form['customer_phone'])) {
        $errors[] = 'Phone number should contain only digits and basic symbols (+, -, parentheses).';
    }
    if (strlen($form['notes']) > 1000) {
        $errors[] = 'Notes must be 1000 characters or fewer.';
    }

    $cardLast4 = null;
    if ($form['payment_method'] === 'card') {
        if ($cardForm['card_name'] === '' || strlen($cardForm['card_name']) > 100) {
            $errors[] = 'Enter cardholder name (1-100 characters).';
        }
        if (!preg_match('/^[0-9]{13,19}$/', $cardForm['card_number'])) {
            $errors[] = 'Enter a valid card number (13-19 digits).';
        } else {
            $cardLast4 = substr($cardForm['card_number'], -4);
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $cardForm['card_expiry'])) {
            $errors[] = 'Card expiry must be in MM/YY format.';
        } else {
            [$expiryMonth, $expiryYear] = explode('/', $cardForm['card_expiry']);
            $expiryMonthInt = (int) $expiryMonth;
            $expiryYearInt = 2000 + (int) $expiryYear;
            $currentYear = (int) date('Y');
            $currentMonth = (int) date('n');
            if ($expiryYearInt < $currentYear || ($expiryYearInt === $currentYear && $expiryMonthInt < $currentMonth)) {
                $errors[] = 'Card has expired. Please use a valid card.';
            }
        }
        if (!preg_match('/^[0-9]{3,4}$/', $cardForm['card_cvv'])) {
            $errors[] = 'CVV must be 3 or 4 digits.';
        }
    }

    $deliveryFee = $form['delivery_method'] === 'pickup' ? 0.0 : ($subtotal >= 7500 ? 0.0 : 450.0);
    $serviceFee = $subtotal > 0 ? 120.0 : 0.0;
    $grandTotal = round($subtotal + $deliveryFee + $serviceFee, 2);

    $estimate = $form['delivery_method'] === 'pickup' ? app_estimated_date(1) : app_estimated_date(2);

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders
                (user_id, customer_name, customer_email, customer_phone, address_line, city, delivery_method, delivery_estimate, notes, payment_method, card_last4, total_amount, status)
                VALUES
                (:user_id, :customer_name, :customer_email, :customer_phone, :address_line, :city, :delivery_method, :delivery_estimate, :notes, :payment_method, :card_last4, :total_amount, :status)'
            );
            $orderStmt->execute([
                ':user_id' => app_is_logged_in() ? (int) $_SESSION['user_id'] : null,
                ':customer_name' => $form['customer_name'],
                ':customer_email' => $form['customer_email'],
                ':customer_phone' => $form['customer_phone'] !== '' ? $form['customer_phone'] : null,
                ':address_line' => $form['address_line'],
                ':city' => $form['city'],
                ':delivery_method' => $form['delivery_method'],
                ':delivery_estimate' => $estimate,
                ':notes' => $form['notes'] !== '' ? $form['notes'] : null,
                ':payment_method' => $form['payment_method'],
                ':card_last4' => $cardLast4,
                ':total_amount' => $grandTotal,
                ':status' => 'placed',
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :line_total)'
            );

            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['id'],
                    ':product_name' => $item['name'],
                    ':unit_price' => $item['price'],
                    ':quantity' => $item['quantity'],
                    ':line_total' => $item['line_total'],
                ]);
            }

            $pdo->commit();

            $_SESSION['cart'] = [];
            $_SESSION['receipt_order_id'] = $orderId;
            header('Location: receipt.php?id=' . $orderId);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to place order right now. Please try again.';
        }
    }
}

$deliveryMethod = $form['delivery_method'];
$deliveryFee = $deliveryMethod === 'pickup' ? 0.0 : ($subtotal >= 7500 ? 0.0 : 450.0);
$serviceFee = $subtotal > 0 ? 120.0 : 0.0;
$grandTotal = round($subtotal + $deliveryFee + $serviceFee, 2);
$estimateText = $deliveryMethod === 'pickup' ? app_estimated_date(1) : app_estimated_date(2);

$pageTitle = 'Checkout - Everyday Bakery and Cafe';
$pageScripts = ['assets/js/checkout.js'];
require __DIR__ . '/header.php';
?>
<main class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1.3fr_1fr] lg:px-8">
    <section class="rounded-3xl border border-amber-100 bg-white p-6 shadow-warm sm:p-8">
        <h1 class="font-display text-5xl font-bold text-bark">Checkout</h1>
        <p class="mt-2 text-sm text-bark/80">Complete your order in one step. Required fields are clearly marked.</p>

        <?php if (!empty($errors)): ?>
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-bark">
                <ul class="list-disc pl-5">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($cartWarnings)): ?>
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-bark">
                <ul class="list-disc pl-5">
                    <?php foreach (array_values(array_unique($cartWarnings)) as $warning): ?>
                        <li><?php echo htmlspecialchars($warning); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <p class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-bark">Your cart is currently empty.</p>
            <a href="index.php" class="mt-6 inline-block rounded-xl bg-clay px-5 py-3 font-semibold text-white hover:bg-[#8f4322]">Return to Storefront</a>
        <?php else: ?>
            <?php if (!app_is_logged_in()): ?>
                <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-bark">
                    Checking out as guest. You can also <a href="login.php" class="font-semibold text-clay underline">log in</a> to track order history.
                </div>
            <?php endif; ?>

            <form method="post" class="mt-6 grid gap-4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">

                <div>
                    <label for="customer_name" class="mb-1 block text-sm font-medium text-bark">Full Name <span class="text-red-600">*</span></label>
                    <input id="customer_name" name="customer_name" required maxlength="120" value="<?php echo htmlspecialchars($form['customer_name']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                </div>

                <div>
                    <label for="customer_email" class="mb-1 block text-sm font-medium text-bark">Email <span class="text-red-600">*</span></label>
                    <input id="customer_email" name="customer_email" type="email" required maxlength="160" value="<?php echo htmlspecialchars($form['customer_email']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                </div>

                <div>
                    <label for="customer_phone" class="mb-1 block text-sm font-medium text-bark">Phone (optional)</label>
                    <input id="customer_phone" name="customer_phone" maxlength="30" value="<?php echo htmlspecialchars($form['customer_phone']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                    <p class="mt-1 text-xs text-bark/60">Used only for delivery coordination, never for spam.</p>
                </div>

                <div>
                    <label for="address_line" class="mb-1 block text-sm font-medium text-bark">Address <span class="text-red-600">*</span></label>
                    <input id="address_line" name="address_line" required maxlength="255" value="<?php echo htmlspecialchars($form['address_line']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                </div>

                <div>
                    <label for="city" class="mb-1 block text-sm font-medium text-bark">City <span class="text-red-600">*</span></label>
                    <input id="city" name="city" required maxlength="80" value="<?php echo htmlspecialchars($form['city']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-bark">Fulfillment <span class="text-red-600">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="rounded-xl border border-amber-200 p-3 text-sm text-bark <?php echo $deliveryMethod === 'delivery' ? 'bg-amber-50' : ''; ?>">
                            <input type="radio" name="delivery_method" value="delivery" <?php echo $deliveryMethod === 'delivery' ? 'checked' : ''; ?>>
                            Home delivery (LKR <?php echo $subtotal >= 7500 ? '0' : '450'; ?>)
                        </label>
                        <label class="rounded-xl border border-amber-200 p-3 text-sm text-bark <?php echo $deliveryMethod === 'pickup' ? 'bg-amber-50' : ''; ?>">
                            <input type="radio" name="delivery_method" value="pickup" <?php echo $deliveryMethod === 'pickup' ? 'checked' : ''; ?>>
                            Store pickup (Free)
                        </label>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-bark">Payment Method <span class="text-red-600">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="rounded-xl border border-amber-200 p-3 text-sm text-bark <?php echo $form['payment_method'] === 'cod' ? 'bg-amber-50' : ''; ?>">
                            <input type="radio" name="payment_method" value="cod" <?php echo $form['payment_method'] === 'cod' ? 'checked' : ''; ?>>
                            Cash on delivery
                        </label>
                        <label class="rounded-xl border border-amber-200 p-3 text-sm text-bark <?php echo $form['payment_method'] === 'card' ? 'bg-amber-50' : ''; ?>">
                            <input type="radio" name="payment_method" value="card" <?php echo $form['payment_method'] === 'card' ? 'checked' : ''; ?>>
                            Card payment
                        </label>
                    </div>
                </fieldset>

                <div id="card-payment-fields" class="grid gap-4 rounded-2xl border border-amber-100 bg-amber-50/60 p-4 <?php echo $form['payment_method'] === 'card' ? '' : 'hidden'; ?>">
                    <div>
                        <label for="card_name" class="mb-1 block text-sm font-medium text-bark">Cardholder Name <span class="text-red-600">*</span></label>
                        <input id="card_name" name="card_name" maxlength="100" value="<?php echo htmlspecialchars($cardForm['card_name']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                    </div>
                    <div>
                        <label for="card_number" class="mb-1 flex items-center gap-2 text-sm font-medium text-bark">
                            Card Number <span class="text-red-600">*</span>
                            <span id="card_brand_badge" class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-bark/70">Card</span>
                        </label>
                        <input id="card_number" name="card_number" inputmode="numeric" maxlength="19" placeholder="1234123412341234" value="<?php echo htmlspecialchars($cardForm['card_number']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="card_expiry" class="mb-1 block text-sm font-medium text-bark">Expiry (MM/YY) <span class="text-red-600">*</span></label>
                            <input id="card_expiry" name="card_expiry" maxlength="5" placeholder="08/28" value="<?php echo htmlspecialchars($cardForm['card_expiry']); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                        </div>
                        <div>
                            <label for="card_cvv" class="mb-1 block text-sm font-medium text-bark">CVV <span class="text-red-600">*</span></label>
                            <input id="card_cvv" name="card_cvv" inputmode="numeric" maxlength="4" placeholder="123" value="" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                        </div>
                    </div>
                    <p class="text-xs text-bark/70">For safety, full card details are not stored. Only payment type and last 4 digits are kept for reference.</p>
                </div>

                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium text-bark">Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none"><?php echo htmlspecialchars($form['notes']); ?></textarea>
                </div>

                <button type="submit" name="place_order" value="1" class="rounded-xl bg-clay px-5 py-3 text-sm font-semibold text-white hover:bg-[#8f4322]">Place Order Securely</button>
            </form>
        <?php endif; ?>
    </section>

    <aside class="h-fit rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
        <h2 class="font-display text-3xl font-bold text-bark">Summary</h2>
        <div class="mt-5 space-y-2 text-sm text-bark/80">
            <?php foreach ($cartItems as $item): ?>
                <div class="flex items-center justify-between gap-2">
                    <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                    <span>LKR <?php echo app_money($item['line_total']); ?></span>
                </div>
            <?php endforeach; ?>

            <div class="mt-3 border-t border-amber-100 pt-3">
                <div class="flex items-center justify-between"><span>Subtotal</span><span>LKR <?php echo app_money($subtotal); ?></span></div>
                <div class="flex items-center justify-between"><span>Delivery</span><span><?php echo $deliveryFee > 0 ? 'LKR ' . app_money($deliveryFee) : 'Free'; ?></span></div>
                <div class="flex items-center justify-between"><span>Service</span><span>LKR <?php echo app_money($serviceFee); ?></span></div>
            </div>
            <div class="mt-2 flex items-center justify-between border-t border-amber-100 pt-3 text-base font-semibold text-bark">
                <span>Total</span>
                <span class="text-clay">LKR <?php echo app_money($grandTotal); ?></span>
            </div>
        </div>

        <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-bark/80">Estimated <?php echo $deliveryMethod === 'pickup' ? 'pickup' : 'delivery'; ?> date: <?php echo htmlspecialchars($estimateText); ?></p>
    </aside>
</main>

<?php require __DIR__ . '/footer.php'; ?>
