<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (app_is_logged_in()) {
    header('Location: ' . (app_is_admin() ? 'admin.php' : 'index.php'));
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_require_post_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $message = 'Please enter both username and password.';
    } elseif (strlen($username) > 50 || strlen($password) > 255) {
        $message = 'Input length is invalid.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = (string) $user['role'];
            $_SESSION['username'] = (string) $user['username'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }

        $message = 'Invalid username or password.';
    }
}

$pageTitle = 'Login - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto max-w-md px-4 py-12 sm:px-6 lg:px-8">
    <section class="overflow-hidden rounded-3xl border border-amber-100 bg-white shadow-warm">
        <div class="border-b border-amber-100 bg-amber-50 px-6 py-6 sm:px-8">
            <h1 class="font-display text-4xl font-bold text-bark">Login</h1>
            <p class="mt-2 text-sm text-bark/80">Sign in to continue to Everyday Bakery and Cafe.</p>
        </div>

        <div class="px-6 py-8 sm:px-8">
            <?php if ($message !== ''): ?>
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-bark">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">

                <div>
                    <label class="mb-2 block text-sm font-medium text-bark" for="username">Username</label>
                    <input id="username" name="username" type="text" maxlength="50" value="<?php echo htmlspecialchars((string) ($_POST['username'] ?? '')); ?>" class="w-full rounded-xl border border-amber-200 bg-white px-4 py-3 text-bark outline-none transition focus:border-clay">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-bark" for="password">Password</label>
                    <input id="password" name="password" type="password" maxlength="255" class="w-full rounded-xl border border-amber-200 bg-white px-4 py-3 text-bark outline-none transition focus:border-clay">
                </div>

                <button type="submit" class="w-full rounded-xl bg-clay px-4 py-3 font-semibold text-white transition hover:bg-[#8f4322]">Login</button>
            </form>

            <p class="mt-6 text-center text-sm text-bark/80">
                New here?
                <a href="register.php" class="font-bold text-clay hover:underline">Create an account</a>
            </p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
