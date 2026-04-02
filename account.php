<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!app_is_logged_in() || app_is_admin()) {
    header('Location: login.php');
    exit;
}

$orders = [];
try {
    $stmt = $pdo->prepare('SELECT id, total_amount, status, delivery_method, delivery_estimate, payment_method, card_last4, created_at FROM orders WHERE user_id = :user_id ORDER BY id DESC');
    $stmt->execute([':user_id' => (int) $_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch (Throwable $exception) {
    $stmt = $pdo->prepare('SELECT id, total_amount, status, created_at FROM orders WHERE user_id = :user_id ORDER BY id DESC');
    $stmt->execute([':user_id' => (int) $_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
    foreach ($orders as &$order) {
        $order['delivery_method'] = 'delivery';
        $order['delivery_estimate'] = '';
        $order['payment_method'] = 'cod';
        $order['card_last4'] = null;
    }
    unset($order);
}

$orderItemsByOrderId = [];
if (!empty($orders)) {
    $orderIds = array_map(static fn(array $order): int => (int) $order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("SELECT order_id, product_name, quantity, line_total FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
    $itemStmt->execute($orderIds);
    $items = $itemStmt->fetchAll();

    foreach ($items as $item) {
        $orderId = (int) $item['order_id'];
        if (!isset($orderItemsByOrderId[$orderId])) {
            $orderItemsByOrderId[$orderId] = [];
        }
        $orderItemsByOrderId[$orderId][] = $item;
    }
}

$pageTitle = 'My Orders - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
        <h1 class="font-display text-5xl font-bold text-bark">My Orders</h1>
        <p class="mt-2 text-bark/80">Track your previous bakery orders and delivery estimates.</p>
    </div>

    <?php if (empty($orders)): ?>
        <section class="rounded-3xl border border-amber-100 bg-white p-8 text-center shadow-warm">
            <h2 class="font-display text-4xl font-bold text-bark">No orders yet</h2>
            <p class="mt-2 text-bark/80">Place your first order and it will appear here.</p>
            <a href="index.php" class="mt-5 inline-block rounded-xl bg-clay px-5 py-3 font-semibold text-white hover:bg-[#8f4322]">Start Shopping</a>
        </section>
    <?php else: ?>
        <div class="space-y-5">
            <?php foreach ($orders as $order): ?>
                <?php $orderId = (int) $order['id']; ?>
                <article class="rounded-3xl border border-amber-100 bg-white p-5 shadow-warm">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-amber-100 pb-4">
                        <div>
                            <p class="text-sm text-bark/70">Order #<?php echo $orderId; ?></p>
                            <p class="font-semibold text-bark"><?php echo htmlspecialchars((string) $order['created_at']); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-bark/70">Status</p>
                            <p class="chip"><?php echo htmlspecialchars(ucfirst((string) $order['status'])); ?></p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <?php foreach (($orderItemsByOrderId[$orderId] ?? []) as $item): ?>
                            <div class="flex items-center justify-between text-sm text-bark/85">
                                <span><?php echo htmlspecialchars((string) $item['product_name']); ?> x <?php echo (int) $item['quantity']; ?></span>
                                <span>LKR <?php echo app_money((float) $item['line_total']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-amber-100 pt-4 text-sm">
                        <p class="text-bark/80">Method: <?php echo htmlspecialchars(ucfirst((string) ($order['delivery_method'] ?? 'delivery'))); ?></p>
                        <p class="text-bark/80">
                            Payment:
                            <?php
                            $paymentMethod = (string) ($order['payment_method'] ?? 'cod');
                            if ($paymentMethod === 'card') {
                                $last4 = trim((string) ($order['card_last4'] ?? ''));
                                echo 'Card' . ($last4 !== '' ? ' ending in ' . htmlspecialchars($last4) : '');
                            } else {
                                echo 'Cash on Delivery';
                            }
                            ?>
                        </p>
                        <p class="text-bark/80">Estimate: <?php echo htmlspecialchars((string) ($order['delivery_estimate'] ?: 'Pending update')); ?></p>
                        <p class="text-base font-semibold text-clay">Total: LKR <?php echo app_money((float) $order['total_amount']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
