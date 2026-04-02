<?php
declare(strict_types=1);

if (!isset($pageTitle)) {
    $pageTitle = 'Everyday Bakery and Cafe';
}

$cartCount = app_cart_count();
$isLoggedIn = app_is_logged_in();
$isAdmin = app_is_admin();
$username = (string) ($_SESSION['username'] ?? 'Guest');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <script src="assets/js/tailwind-config.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
</head>
<body class="min-h-screen">
    <div class="border-b border-amber-200 bg-[#2d1d16] px-4 py-2 text-center text-xs font-semibold tracking-wide text-amber-100 sm:text-sm">
        Free Colombo delivery above LKR 7,500. Pickup ready in 45 minutes.
    </div>
    <nav class="sticky top-0 z-20 border-b border-amber-200/70 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:gap-3 sm:px-6 sm:py-3 lg:px-8">
            <a href="index.php" class="flex items-center gap-2.5 sm:gap-3">
                <img src="Everday_Bakery%20logo.jpeg" alt="Everyday Bakery and Cafe logo" class="h-auto w-auto max-h-10 max-w-[8rem] rounded-none object-contain ring-2 ring-amber-100 sm:max-h-14 sm:max-w-[10rem]">
                <span class="font-display text-lg font-bold leading-tight tracking-tight text-bark sm:text-2xl">Everyday Bakery and Cafe</span>
            </a>

            <div class="flex w-full flex-wrap items-center justify-center gap-1.5 text-xs font-semibold text-bark sm:w-auto sm:justify-end sm:gap-3 sm:text-sm">
                <?php if ($isAdmin): ?>
                    <a href="admin.php" class="rounded-full px-2.5 py-1.5 hover:bg-amber-50 sm:px-3 sm:py-2">Dashboard</a>
                <?php else: ?>
                    <a href="index.php" class="rounded-full px-2.5 py-1.5 hover:bg-amber-50 sm:px-3 sm:py-2">Shop</a>
                    <a href="cart.php" class="rounded-full px-2.5 py-1.5 hover:bg-amber-50 sm:px-3 sm:py-2">Cart (<?php echo $cartCount; ?>)</a>
                <?php endif; ?>

                <?php if ($isLoggedIn): ?>
                    <?php if (!$isAdmin): ?>
                        <a href="account.php" class="rounded-full px-2.5 py-1.5 hover:bg-amber-50 sm:px-3 sm:py-2">My Orders</a>
                    <?php endif; ?>
                    <span class="hidden rounded-full bg-amber-50 px-3 py-2 text-xs text-bark/80 sm:inline-block">Hi, <?php echo htmlspecialchars($username); ?></span>
                    <form method="post" action="logout.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">
                        <button type="submit" class="rounded-full bg-clay px-3 py-1.5 text-white transition hover:bg-[#8f4322] sm:px-4 sm:py-2">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="rounded-full px-2.5 py-1.5 hover:bg-amber-50 sm:px-3 sm:py-2">Login</a>
                    <a href="register.php" class="rounded-full bg-clay px-3 py-1.5 text-white transition hover:bg-[#8f4322] sm:px-4 sm:py-2">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
