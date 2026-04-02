<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = ($isLoggedIn && ($_SESSION['role'] ?? '') === 'admin');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($productId > 0) {
        $findProduct = $pdo->prepare('SELECT id, name FROM products WHERE id = :id LIMIT 1');
        $findProduct->execute([':id' => $productId]);
        $product = $findProduct->fetch();

        if ($product) {
            if (!isset($_SESSION['cart'][$productId])) {
                $_SESSION['cart'][$productId] = 0;
            }
            $_SESSION['cart'][$productId] += 1;
            $_SESSION['cart_notice'] = $product['name'] . ' added to cart.';
        }
    }

    header('Location: index.php');
    exit;
}

$cartCount = 0;
foreach ($_SESSION['cart'] as $qty) {
    $cartCount += (int) $qty;
}

$cartNotice = $_SESSION['cart_notice'] ?? '';
unset($_SESSION['cart_notice']);

$products = $pdo->query('SELECT id, name, description, price FROM products ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Everyday Bakery and Cafe</title>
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
                    <a href="cart.php" class="text-stone-700 hover:text-amber-700">Cart (<?php echo $cartCount; ?>)</a>
                    <a href="login.php" class="text-stone-700 hover:text-amber-700">Login</a>
                    <a href="register.php" class="rounded-full bg-amber-600 px-4 py-2 text-white hover:bg-amber-700">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <header class="bg-amber-100">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="max-w-3xl">
                <p class="mb-3 text-sm font-bold uppercase tracking-[0.2em] text-amber-700">Warm bread. Fresh coffee. Cozy moments.</p>
                <h1 class="text-4xl font-bold tracking-tight text-stone-900 sm:text-5xl">Welcome to Everyday Bakery and Cafe in Colombo</h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-stone-700 sm:text-lg">
                    Discover freshly baked cakes, pastries, breads, and cafe favorites prepared for a simple and charming online store experience.
                </p>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <?php if ($cartNotice !== ''): ?>
            <div class="mb-8 rounded-xl border border-green-200 bg-green-100 px-4 py-3 text-sm text-stone-700">
                <?php echo htmlspecialchars($cartNotice); ?>
            </div>
        <?php endif; ?>

        <div class="mb-8 flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-stone-900 sm:text-3xl">Our Products</h2>
                <p class="mt-2 text-stone-600">Fresh items from the bakery, updated from the database.</p>
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <?php foreach ($products as $product): ?>
                <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                    <div class="h-44 bg-stone-200"></div>
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-stone-900"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="mt-2 text-sm leading-6 text-stone-600"><?php echo htmlspecialchars($product['description']); ?></p>
                        <div class="mt-4 flex items-center justify-between gap-3">
                            <span class="text-lg font-bold text-amber-700">LKR <?php echo number_format((float) $product['price'], 2); ?></span>
                            <form method="post">
                                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                <button type="submit" name="add_to_cart" value="1" class="rounded-full bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>