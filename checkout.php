<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartCount = 0;
foreach ($_SESSION['cart'] as $qty) {
    $cartCount += (int) $qty;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $_SESSION['cart'] = [];
    $_SESSION['checkout_notice'] = 'Order placeholder submitted successfully. Payment integration can be added later.';
    header('Location: checkout.php');
    exit;
}

$checkoutNotice = $_SESSION['checkout_notice'] ?? '';
unset($_SESSION['checkout_notice']);

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = ($isLoggedIn && ($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Checkout - Everyday Bakery and Cafe</title>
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
                    <a href="cart.php" class="text-stone-700 hover:text-amber-700">Cart (<?php echo $cartCount; ?>)</a>
                    <a href="logout.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="text-stone-700 hover:text-amber-700">Login</a>
                    <a href="register.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <?php if ($checkoutNotice !== ''): ?>
            <div class="mb-6 rounded-xl border border-green-200 bg-green-100 px-4 py-3 text-sm text-stone-700">
                <?php echo htmlspecialchars($checkoutNotice); ?>
            </div>
        <?php endif; ?>

        <section class="rounded-3xl border border-stone-200 bg-white p-8 shadow-sm">
            <h1 class="text-3xl font-bold text-stone-900">Checkout Placeholder</h1>
            <p class="mt-3 text-stone-700">
                This is a placeholder checkout page for your university assignment. It confirms flow from cart to checkout without payment gateway integration.
            </p>

            <div class="mt-6 rounded-xl bg-amber-100 p-4">
                <p class="text-sm text-stone-700">Current cart item count: <span class="font-bold text-amber-700"><?php echo $cartCount; ?></span></p>
            </div>

            <form method="post" class="mt-8">
                <button type="submit" name="place_order" value="1" class="rounded-xl bg-amber-600 px-5 py-3 font-semibold text-white hover:bg-amber-700">
                    Place Order (Placeholder)
                </button>
            </form>

            <a href="index.php" class="mt-6 inline-block text-sm font-bold text-amber-700 hover:underline">Return to storefront</a>
        </section>
    </main>
</body>
</html>
