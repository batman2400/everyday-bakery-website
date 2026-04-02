<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $price === '' || $description === '' || !is_numeric($price)) {
        $message = 'Please complete all product fields with a valid price.';
        $messageType = 'error';
    } else {
        $insert = $pdo->prepare('INSERT INTO products (name, description, price) VALUES (:name, :description, :price)');
        $insert->execute([
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
        ]);

        $message = 'Product added successfully.';
        $messageType = 'success';
    }
}

$products = $pdo->query('SELECT id, name, description, price FROM products ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Admin Dashboard - Everyday Bakery and Cafe</title>
</head>
<body class="bg-stone-50 text-stone-700">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm border border-stone-200">
            <div>
                <h1 class="text-3xl font-bold text-stone-900">Admin Dashboard</h1>
                <p class="mt-1 text-sm text-stone-600">Manage products for Everyday Bakery and Cafe.</p>
            </div>
            <a href="logout.php" class="rounded-full bg-amber-600 px-4 py-2 font-semibold text-white hover:bg-amber-700">Logout</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-6 rounded-xl border px-4 py-3 text-sm text-stone-700 <?php echo $messageType === 'success' ? 'border-green-200 bg-green-100' : 'border-red-200 bg-red-100'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <h2 class="text-2xl font-bold text-stone-900">Add New Product</h2>
                <p class="mt-2 text-sm text-stone-600">Create a bakery item to display on the storefront.</p>

                <form method="post" class="mt-6 space-y-5">
                    <input type="hidden" name="add_product" value="1">

                    <div>
                        <label class="mb-2 block text-sm font-medium text-stone-700" for="name">Name</label>
                        <input id="name" name="name" type="text" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" class="w-full rounded-xl border border-stone-200 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-stone-700" for="price">Price</label>
                        <input id="price" name="price" type="text" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" class="w-full rounded-xl border border-stone-200 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-stone-700" for="description">Description</label>
                        <textarea id="description" name="description" rows="5" class="w-full rounded-xl border border-stone-200 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="rounded-xl bg-amber-600 px-5 py-3 font-semibold text-white transition hover:bg-amber-700">Add Product</button>
                </form>
            </section>

            <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <h2 class="text-2xl font-bold text-stone-900">Current Products</h2>
                <p class="mt-2 text-sm text-stone-600">All items currently stored in the database.</p>

                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="bg-stone-100 text-stone-900">
                                <th class="border-b border-stone-200 px-4 py-3 font-semibold">Name</th>
                                <th class="border-b border-stone-200 px-4 py-3 font-semibold">Description</th>
                                <th class="border-b border-stone-200 px-4 py-3 font-semibold">Price</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td class="px-4 py-3 font-medium text-stone-900"><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td class="px-4 py-3 text-stone-600"><?php echo htmlspecialchars($product['description']); ?></td>
                                    <td class="px-4 py-3 font-bold text-amber-700">LKR <?php echo number_format((float) $product['price'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</body>
</html>