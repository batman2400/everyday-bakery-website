<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $quantities = $_POST['qty'] ?? [];

    foreach ($quantities as $productId => $qty) {
        $productId = (int) $productId;
        $qty = (int) $qty;

        if ($productId > 0) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][$productId] = $qty;
            }
        }
    }

    $message = 'Cart updated successfully.';
}

if (isset($_GET['remove'])) {
    $removeId = (int) $_GET['remove'];
    if ($removeId > 0) {
        unset($_SESSION['cart'][$removeId]);
        $message = 'Item removed from cart.';
    }
}

$cartItems = [];
$subtotal = 0.0;

$productIds = array_keys($_SESSION['cart']);
if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("SELECT id, name, description, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    foreach ($products as $product) {
        $productId = (int) $product['id'];
        $quantity = (int) ($_SESSION['cart'][$productId] ?? 0);
        if ($quantity < 1) {
            continue;
        }

        $lineTotal = $quantity * (float) $product['price'];
        $subtotal += $lineTotal;

        $cartItems[] = [
            'id' => $productId,
            'name' => $product['name'],
            'description' => $product['description'],
            'price' => (float) $product['price'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }
}

$cartCount = 0;
foreach ($_SESSION['cart'] as $qty) {
    $cartCount += (int) $qty;
}

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = ($isLoggedIn && ($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Cart - Everyday Bakery and Cafe</title>
</head>
<body class="bg-stone-50 text-stone-700">
    <nav class="bg-white border-b border-stone-200">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <a href="index.php" class="flex items-center gap-3">
                <img src="logo.png" alt="Everyday Bakery and Cafe logo" class="h-10 w-10 rounded-full object-cover border border-stone-200">
                <span class="text-lg font-bold text-stone-900">Everyday Bakery and Cafe</span>
            </a>

            <div class="flex items-center gap-3 text-sm font-medium">
                <?php if ($isAdmin): ?>
                    <a href="admin.php" class="text-stone-700 hover:text-amber-700">Dashboard</a>
                    <a href="logout.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Logout</a>
                <?php elseif ($isLoggedIn): ?>
                    <a href="index.php" class="text-stone-700 hover:text-amber-700">Shop</a>
                    <a href="logout.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="text-stone-700 hover:text-amber-700">Login</a>
                    <a href="register.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between">
            <h1 class="text-3xl font-bold text-stone-900">Your Cart (<?php echo $cartCount; ?>)</h1>
            <a href="index.php" class="text-sm font-bold text-amber-700 hover:underline">Continue Shopping</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-6 rounded-xl border px-4 py-3 text-sm text-stone-700 <?php echo $messageType === 'success' ? 'border-green-200 bg-green-100' : 'border-red-200 bg-red-100'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <div class="rounded-2xl border border-stone-200 bg-white p-8 text-center">
                <h2 class="text-2xl font-bold text-stone-900">Cart is empty</h2>
                <p class="mt-2 text-stone-600">Add a few bakery favorites to get started.</p>
                <a href="index.php" class="mt-6 inline-block rounded-xl bg-amber-600 px-5 py-3 font-semibold text-white hover:bg-amber-700">Browse Products</a>
            </div>
        <?php else: ?>
            <form method="post" class="space-y-6">
                <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-stone-100 text-stone-900">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Product</th>
                                <th class="px-4 py-3 font-semibold">Price</th>
                                <th class="px-4 py-3 font-semibold">Qty</th>
                                <th class="px-4 py-3 font-semibold">Total</th>
                                <th class="px-4 py-3 font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-bold text-stone-900"><?php echo htmlspecialchars($item['name']); ?></p>
                                        <p class="mt-1 text-stone-600"><?php echo htmlspecialchars($item['description']); ?></p>
                                    </td>
                                    <td class="px-4 py-4 font-bold text-amber-700">LKR <?php echo number_format($item['price'], 2); ?></td>
                                    <td class="px-4 py-4">
                                        <input type="number" min="0" name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" class="w-20 rounded-lg border border-stone-200 px-3 py-2 text-stone-900 focus:border-amber-600 focus:outline-none">
                                    </td>
                                    <td class="px-4 py-4 font-bold text-amber-700">LKR <?php echo number_format($item['line_total'], 2); ?></td>
                                    <td class="px-4 py-4">
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" class="text-stone-700 hover:text-amber-700">Remove</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-lg font-bold text-stone-900">Subtotal: <span class="text-amber-700">LKR <?php echo number_format($subtotal, 2); ?></span></p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <button type="submit" name="update_cart" value="1" class="rounded-xl bg-amber-600 px-5 py-3 font-semibold text-white hover:bg-amber-700">Update Cart</button>
                            <a href="checkout.php" class="rounded-xl border border-amber-600 px-5 py-3 font-semibold text-amber-700 hover:bg-amber-50">Proceed to Checkout</a>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
