<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();
if (!$order) {
    header('Location: index.php');
    exit;
}

$isOwner = app_is_logged_in() && !app_is_admin() && (int) ($order['user_id'] ?? 0) === (int) ($_SESSION['user_id'] ?? 0);
$isGuestReceipt = (int) ($_SESSION['receipt_order_id'] ?? 0) === $orderId;
if (!app_is_admin() && !$isOwner && !$isGuestReceipt) {
    http_response_code(403);
    exit('You are not allowed to view this receipt.');
}

$itemStmt = $pdo->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = :id ORDER BY id ASC');
$itemStmt->execute([':id' => $orderId]);
$items = $itemStmt->fetchAll();

$pageTitle = 'Receipt #' . $orderId . ' - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <section class="rounded-3xl border border-amber-100 bg-white p-6 shadow-warm sm:p-8">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-amber-100 pb-5">
            <div>
                <p class="chip">ORDER CONFIRMATION</p>
                <h1 class="font-display mt-3 text-5xl font-bold text-bark">Receipt #<?php echo $orderId; ?></h1>
                <p class="mt-2 text-sm text-bark/75">Placed on <?php echo htmlspecialchars((string) $order['created_at']); ?></p>
            </div>
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-bark">
                <p>Status: <span class="font-semibold"><?php echo htmlspecialchars(ucfirst((string) ($order['status'] ?? 'placed'))); ?></span></p>
                <p>Method: <span class="font-semibold"><?php echo htmlspecialchars(ucfirst((string) ($order['delivery_method'] ?? 'delivery'))); ?></span></p>
                <p>
                    Payment:
                    <span class="font-semibold">
                        <?php
                        $paymentMethod = (string) ($order['payment_method'] ?? 'cod');
                        if ($paymentMethod === 'card') {
                            $last4 = trim((string) ($order['card_last4'] ?? ''));
                            echo 'Card' . ($last4 !== '' ? ' ending in ' . htmlspecialchars($last4) : '');
                        } else {
                            echo 'Cash on Delivery';
                        }
                        ?>
                    </span>
                </p>
                <p>Estimate: <span class="font-semibold"><?php echo htmlspecialchars((string) ($order['delivery_estimate'] ?? 'Pending')); ?></span></p>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wide text-bark/70">Customer</h2>
                <p class="mt-2 font-semibold text-bark"><?php echo htmlspecialchars((string) ($order['customer_name'] ?? 'Guest')); ?></p>
                <p class="text-sm text-bark/80"><?php echo htmlspecialchars((string) ($order['customer_email'] ?? '')); ?></p>
                <p class="text-sm text-bark/80"><?php echo htmlspecialchars((string) ($order['customer_phone'] ?? '')); ?></p>
            </div>
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wide text-bark/70">Delivery Address</h2>
                <p class="mt-2 text-sm text-bark/85"><?php echo htmlspecialchars((string) ($order['address_line'] ?? '')); ?></p>
                <p class="text-sm text-bark/85"><?php echo htmlspecialchars((string) ($order['city'] ?? '')); ?></p>
            </div>
        </div>

        <div class="mt-8 overflow-auto rounded-2xl border border-amber-100">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-amber-50 text-bark">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Item</th>
                        <th class="px-4 py-3 font-semibold">Unit Price</th>
                        <th class="px-4 py-3 font-semibold">Qty</th>
                        <th class="px-4 py-3 font-semibold">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-100">
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="px-4 py-3 text-bark"><?php echo htmlspecialchars((string) $item['product_name']); ?></td>
                            <td class="px-4 py-3 text-bark/85">LKR <?php echo app_money((float) $item['unit_price']); ?></td>
                            <td class="px-4 py-3 text-bark/85"><?php echo (int) $item['quantity']; ?></td>
                            <td class="px-4 py-3 font-semibold text-clay">LKR <?php echo app_money((float) $item['line_total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <a href="index.php" class="rounded-xl border border-amber-200 px-4 py-2 text-sm font-semibold text-bark hover:bg-amber-50">Continue Shopping</a>
            <p class="text-lg font-semibold text-bark">Grand Total: <span class="text-clay">LKR <?php echo app_money((float) $order['total_amount']); ?></span></p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
