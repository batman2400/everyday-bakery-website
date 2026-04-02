<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin.php' : 'index.php'));
    exit;
}

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }

        $message = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Login - Everyday Bakery and Cafe</title>
</head>
<body class="min-h-screen bg-stone-50">
    <div class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="w-full max-w-md overflow-hidden rounded-3xl border border-amber-600 bg-white shadow-lg">
            <div class="border-b border-stone-200 bg-amber-100 px-6 py-6 sm:px-8">
                <h1 class="text-3xl font-bold text-stone-900">Login</h1>
                <p class="mt-2 text-sm text-stone-600">Sign in to continue to Everyday Bakery and Cafe.</p>
            </div>

            <div class="px-6 py-8 sm:px-8">
                <?php if ($message !== ''): ?>
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-100 px-4 py-3 text-sm text-stone-700">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-stone-700" for="username">Username</label>
                        <input id="username" name="username" type="text" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" class="w-full rounded-xl border border-stone-200 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-stone-700" for="password">Password</label>
                        <input id="password" name="password" type="password" class="w-full rounded-xl border border-stone-200 bg-white px-4 py-3 text-stone-900 outline-none transition focus:border-amber-600 focus:ring-2 focus:ring-amber-100">
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 font-semibold text-white transition hover:bg-amber-700">Login</button>
                </form>

                <p class="mt-6 text-center text-sm text-stone-600">
                    New here?
                    <a href="register.php" class="font-bold text-amber-700 hover:underline">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>