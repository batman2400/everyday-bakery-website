<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!app_is_admin()) {
    header('Location: login.php');
    exit;
}

$hasCategory = app_column_exists($pdo, 'products', 'category');
$hasStock = app_column_exists($pdo, 'products', 'stock_quantity');
$hasActive = app_column_exists($pdo, 'products', 'is_active');

function handle_product_image_upload(string $productName): array
{
    if (!isset($_FILES['product_image']) || !is_array($_FILES['product_image'])) {
        return ['ok' => true, 'path' => '', 'error' => ''];
    }

    $uploadError = (int) ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => '', 'error' => ''];
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'Image upload failed. Please try again.'];
    }

    $tmpName = (string) ($_FILES['product_image']['tmp_name'] ?? '');
    $originalName = (string) ($_FILES['product_image']['name'] ?? '');
    $fileSize = (int) ($_FILES['product_image']['size'] ?? 0);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $allowed, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Only JPG, PNG, or WebP images are allowed.'];
    }
    if ($fileSize <= 0 || $fileSize > 3 * 1024 * 1024) {
        return ['ok' => false, 'path' => '', 'error' => 'Image must be smaller than 3 MB.'];
    }
    if ($tmpName === '' || !is_uploaded_file($tmpName) || @getimagesize($tmpName) === false) {
        return ['ok' => false, 'path' => '', 'error' => 'Uploaded file is not a valid image.'];
    }

    $uploadDir = __DIR__ . '/assets/products';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $safeName = preg_replace('/[^a-z0-9]+/i', '-', strtolower($productName));
    $safeName = trim((string) $safeName, '-');
    if ($safeName === '') {
        $safeName = 'product';
    }

    try {
        $suffix = bin2hex(random_bytes(4));
    } catch (Throwable $exception) {
        $suffix = (string) time();
    }

    $targetFilename = $safeName . '-' . $suffix . '.' . $extension;
    $targetPath = $uploadDir . '/' . $targetFilename;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        return ['ok' => false, 'path' => '', 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'assets/products/' . $targetFilename, 'error' => ''];
}

$message = '';
$messageType = 'success';
$editingProductId = (int) ($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    app_require_post_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $priceRaw = trim((string) ($_POST['price'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $imagePath = trim((string) ($_POST['image_path'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? 'Pastries'));
    $stockQuantity = (int) ($_POST['stock_quantity'] ?? 30);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $upload = handle_product_image_upload($name);
    if (!$upload['ok']) {
        $message = $upload['error'];
        $messageType = 'error';
    } elseif ($upload['path'] !== '') {
        $imagePath = $upload['path'];
    }

    if (
        $messageType !== 'error' && (
            $name === '' ||
            $priceRaw === '' ||
            $description === '' ||
            !is_numeric($priceRaw) ||
            strlen($name) > 100 ||
            strlen($description) > 1000 ||
            strlen($imagePath) > 255 ||
            strlen($category) > 50
        )
    ) {
        $message = 'Please complete all required fields with valid values.';
        $messageType = 'error';
    }

    if ($messageType !== 'error') {
        $price = (float) $priceRaw;
        if ($price <= 0) {
            $message = 'Price must be greater than zero.';
            $messageType = 'error';
        } else {
            $fields = ['name', 'description', 'image_path', 'price'];
            $values = [':name', ':description', ':image_path', ':price'];
            $params = [
                ':name' => $name,
                ':description' => $description,
                ':image_path' => $imagePath !== '' ? $imagePath : null,
                ':price' => $price,
            ];

            if ($hasCategory) {
                $fields[] = 'category';
                $values[] = ':category';
                $params[':category'] = $category !== '' ? $category : 'Pastries';
            }
            if ($hasStock) {
                $fields[] = 'stock_quantity';
                $values[] = ':stock_quantity';
                $params[':stock_quantity'] = max(0, min(9999, $stockQuantity));
            }
            if ($hasActive) {
                $fields[] = 'is_active';
                $values[] = ':is_active';
                $params[':is_active'] = $isActive;
            }

            $insert = $pdo->prepare('INSERT INTO products (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $values) . ')');
            $insert->execute($params);

            $message = 'Product added successfully.';
            $messageType = 'success';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    app_require_post_csrf();

    $productId = (int) ($_POST['product_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $priceRaw = trim((string) ($_POST['price'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $imagePath = trim((string) ($_POST['image_path'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? 'Pastries'));
    $stockQuantity = (int) ($_POST['stock_quantity'] ?? 30);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $upload = handle_product_image_upload($name);
    if (!$upload['ok']) {
        $message = $upload['error'];
        $messageType = 'error';
    } elseif ($upload['path'] !== '') {
        $imagePath = $upload['path'];
    }

    if ($productId <= 0 || $name === '' || !is_numeric($priceRaw) || $description === '') {
        $message = 'Invalid product update request.';
        $messageType = 'error';
    } elseif ($messageType !== 'error') {
        $price = (float) $priceRaw;
        if ($price <= 0) {
            $message = 'Price must be greater than zero.';
            $messageType = 'error';
        } else {
            $updates = ['name = :name', 'description = :description', 'image_path = :image_path', 'price = :price'];
            $params = [
                ':id' => $productId,
                ':name' => $name,
                ':description' => $description,
                ':image_path' => $imagePath !== '' ? $imagePath : null,
                ':price' => $price,
            ];

            if ($hasCategory) {
                $updates[] = 'category = :category';
                $params[':category'] = $category !== '' ? $category : 'Pastries';
            }
            if ($hasStock) {
                $updates[] = 'stock_quantity = :stock_quantity';
                $params[':stock_quantity'] = max(0, min(9999, $stockQuantity));
            }
            if ($hasActive) {
                $updates[] = 'is_active = :is_active';
                $params[':is_active'] = $isActive;
            }

            $stmt = $pdo->prepare('UPDATE products SET ' . implode(', ', $updates) . ' WHERE id = :id');
            $stmt->execute($params);

            $message = 'Product updated successfully.';
            $messageType = 'success';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    app_require_post_csrf();

    $productId = (int) ($_POST['product_id'] ?? 0);
    if ($productId > 0) {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $message = 'Product deleted successfully.';
        $messageType = 'success';
    } else {
        $message = 'Invalid product delete request.';
        $messageType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    app_require_post_csrf();

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? 'placed');
    $allowed = ['placed', 'preparing', 'dispatched', 'ready', 'completed'];

    if ($orderId > 0 && in_array($status, $allowed, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $orderId]);
        $message = 'Order status updated.';
        $messageType = 'success';
    } else {
        $message = 'Invalid order status update request.';
        $messageType = 'error';
    }
}

$productFields = ['id', 'name', 'description', 'image_path', 'price'];
if ($hasCategory) {
    $productFields[] = 'category';
}
if ($hasStock) {
    $productFields[] = 'stock_quantity';
}
if ($hasActive) {
    $productFields[] = 'is_active';
}
$products = $pdo->query('SELECT ' . implode(', ', $productFields) . ' FROM products ORDER BY id DESC')->fetchAll();

$editingProduct = null;
if ($editingProductId > 0) {
    foreach ($products as $product) {
        if ((int) $product['id'] === $editingProductId) {
            $editingProduct = $product;
            break;
        }
    }
}

$orderFields = ['id', 'total_amount', 'status', 'created_at'];
if (app_column_exists($pdo, 'orders', 'customer_name')) {
    $orderFields[] = 'customer_name';
}
if (app_column_exists($pdo, 'orders', 'delivery_method')) {
    $orderFields[] = 'delivery_method';
}
if (app_column_exists($pdo, 'orders', 'delivery_estimate')) {
    $orderFields[] = 'delivery_estimate';
}
if (app_column_exists($pdo, 'orders', 'payment_method')) {
    $orderFields[] = 'payment_method';
}
if (app_column_exists($pdo, 'orders', 'card_last4')) {
    $orderFields[] = 'card_last4';
}
$orders = [];
if (app_column_exists($pdo, 'orders', 'id')) {
    $orders = $pdo->query('SELECT ' . implode(', ', $orderFields) . ' FROM orders ORDER BY id DESC LIMIT 25')->fetchAll();
}

$pageTitle = 'Admin Dashboard - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
        <h1 class="font-display text-5xl font-bold text-bark">Admin Dashboard</h1>
        <p class="mt-2 text-bark/80">Manage products, stock visibility, and order fulfillment.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="mb-6 rounded-xl border px-4 py-3 text-sm text-bark <?php echo $messageType === 'success' ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
            <h2 class="font-display text-3xl font-bold text-bark"><?php echo $editingProduct ? 'Edit Product' : 'Add Product'; ?></h2>
            <p class="mt-2 text-sm text-bark/80">Use complete metadata to improve storefront discovery.</p>

            <form method="post" enctype="multipart/form-data" class="mt-6 grid gap-4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">
                <?php if ($editingProduct): ?>
                    <input type="hidden" name="update_product" value="1">
                    <input type="hidden" name="product_id" value="<?php echo (int) $editingProduct['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="add_product" value="1">
                <?php endif; ?>

                <div>
                    <label class="mb-1 block text-sm font-medium text-bark" for="name">Name *</label>
                    <input id="name" name="name" type="text" maxlength="100" value="<?php echo htmlspecialchars((string) ($editingProduct['name'] ?? $_POST['name'] ?? '')); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-bark" for="price">Price *</label>
                        <input id="price" name="price" type="number" step="0.01" min="1" value="<?php echo htmlspecialchars((string) ($editingProduct['price'] ?? $_POST['price'] ?? '')); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-bark" for="stock_quantity">Stock</label>
                        <input id="stock_quantity" name="stock_quantity" type="number" min="0" max="9999" value="<?php echo htmlspecialchars((string) ($editingProduct['stock_quantity'] ?? $_POST['stock_quantity'] ?? '30')); ?>" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-bark" for="category">Category</label>
                    <?php $selectedCategory = (string) ($editingProduct['category'] ?? $_POST['category'] ?? 'Pastries'); ?>
                    <select id="category" name="category" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none">
                        <?php foreach (['Pastries', 'Bread', 'Cakes', 'Drinks'] as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $selectedCategory === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-bark" for="image_path">Image URL/Path</label>
                    <input id="image_path" name="image_path" type="text" maxlength="255" value="<?php echo htmlspecialchars((string) ($editingProduct['image_path'] ?? $_POST['image_path'] ?? '')); ?>" placeholder="public/images/croissant.jpg" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none">
                    <p class="mt-1 text-xs text-bark/60">Optional if uploading file below.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-bark" for="product_image">Upload Image (JPG/PNG/WebP, max 3MB)</label>
                    <input id="product_image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-amber-200 bg-white px-4 py-3 text-sm text-bark focus:border-clay focus:outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-bark" for="description">Description *</label>
                    <textarea id="description" name="description" rows="4" maxlength="1000" class="w-full rounded-xl border border-amber-200 px-4 py-3 text-bark focus:border-clay focus:outline-none"><?php echo htmlspecialchars((string) ($editingProduct['description'] ?? $_POST['description'] ?? '')); ?></textarea>
                </div>

                <?php $activeChecked = ((int) ($editingProduct['is_active'] ?? 1)) === 1; ?>
                <label class="inline-flex items-center gap-2 text-sm text-bark">
                    <input type="checkbox" name="is_active" value="1" <?php echo $activeChecked ? 'checked' : ''; ?>>
                    Visible on storefront
                </label>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-clay px-5 py-3 font-semibold text-white transition hover:bg-[#8f4322]">
                        <?php echo $editingProduct ? 'Update Product' : 'Save Product'; ?>
                    </button>
                    <?php if ($editingProduct): ?>
                        <a href="admin.php" class="rounded-xl border border-amber-200 px-5 py-3 font-semibold text-bark hover:bg-amber-50">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
            <h2 class="font-display text-3xl font-bold text-bark">Recent Orders</h2>
            <p class="mt-2 text-sm text-bark/80">Update fulfillment status in real time.</p>

            <div class="mt-6 space-y-3">
                <?php if (empty($orders)): ?>
                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-bark/80">No orders found yet.</p>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <article class="rounded-2xl border border-amber-100 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm text-bark/70">Order #<?php echo (int) $order['id']; ?></p>
                                    <p class="font-semibold text-bark"><?php echo htmlspecialchars((string) ($order['customer_name'] ?? 'Guest Checkout')); ?></p>
                                </div>
                                <p class="font-semibold text-clay">LKR <?php echo app_money((float) $order['total_amount']); ?></p>
                            </div>

                            <p class="mt-1 text-xs text-bark/70">
                                Placed: <?php echo htmlspecialchars((string) $order['created_at']); ?>
                                | Method: <?php echo htmlspecialchars((string) ($order['delivery_method'] ?? 'delivery')); ?>
                                | Payment:
                                <?php
                                $paymentMethod = (string) ($order['payment_method'] ?? 'cod');
                                if ($paymentMethod === 'card') {
                                    $last4 = trim((string) ($order['card_last4'] ?? ''));
                                    echo 'Card' . ($last4 !== '' ? ' ****' . htmlspecialchars($last4) : '');
                                } else {
                                    echo 'Cash on Delivery';
                                }
                                ?>
                            </p>

                            <form method="post" class="mt-3 flex flex-wrap items-center gap-2">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">
                                <input type="hidden" name="update_order_status" value="1">
                                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                <select name="status" class="rounded-lg border border-amber-200 px-3 py-2 text-sm text-bark focus:border-clay focus:outline-none">
                                    <?php foreach (['placed', 'preparing', 'dispatched', 'ready', 'completed'] as $statusOption): ?>
                                        <option value="<?php echo $statusOption; ?>" <?php echo ($order['status'] ?? '') === $statusOption ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($statusOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="rounded-lg bg-clay px-3 py-2 text-sm font-semibold text-white hover:bg-[#8f4322]">Update</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="mt-6 rounded-3xl border border-amber-100 bg-white p-6 shadow-warm">
        <h2 class="font-display text-3xl font-bold text-bark">Product Catalog</h2>
        <div class="mt-4 overflow-auto rounded-2xl border border-amber-100">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-amber-50 text-bark">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Category</th>
                        <th class="px-4 py-3 font-semibold">Stock</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Price</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-100">
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td class="px-4 py-3 font-medium text-bark"><?php echo htmlspecialchars((string) $product['name']); ?></td>
                            <td class="px-4 py-3 text-bark/80"><?php echo htmlspecialchars(app_normalize_product_category($product)); ?></td>
                            <td class="px-4 py-3 text-bark/80"><?php echo (int) ($product['stock_quantity'] ?? 30); ?></td>
                            <td class="px-4 py-3 text-bark/80"><?php echo ((int) ($product['is_active'] ?? 1)) === 1 ? 'Active' : 'Hidden'; ?></td>
                            <td class="px-4 py-3 font-semibold text-clay">LKR <?php echo app_money((float) $product['price']); ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="admin.php?edit=<?php echo (int) $product['id']; ?>" class="rounded-lg border border-amber-200 px-3 py-1 text-xs font-semibold text-bark hover:bg-amber-50">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">
                                        <input type="hidden" name="delete_product" value="1">
                                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
