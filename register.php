<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (app_is_logged_in()) {
    header('Location: ' . (app_is_admin() ? 'admin.php' : 'index.php'));
    exit;
}

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    app_require_post_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $message = 'Please enter a username and password.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $message = 'Username must be between 3 and 50 characters.';
    } elseif (strlen($password) < 8 || strlen($password) > 255) {
        $message = 'Password must be between 8 and 255 characters.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $check->execute([':username' => $username]);

        if ($check->fetch()) {
            $message = 'Username is not available.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (:username, :password, :role)');
            $insert->execute([
                ':username' => $username,
                ':password' => $hashedPassword,
                ':role' => 'customer',
            ]);

            $message = 'Registration successful. You can now log in.';
            $messageType = 'success';
        }
    }
}

$pageTitle = 'Register - Everyday Bakery and Cafe';
require __DIR__ . '/header.php';
?>
<main class="mx-auto max-w-md px-4 py-12 sm:px-6 lg:px-8">
    <section class="overflow-hidden rounded-3xl border border-amber-100 bg-white shadow-warm">
        <div class="border-b border-amber-100 bg-amber-50 px-6 py-6 sm:px-8">
            <h1 class="font-display text-4xl font-bold text-bark">Create Account</h1>
            <p class="mt-2 text-sm text-bark/80">Join Everyday Bakery and Cafe.</p>
        </div>

        <div class="px-6 py-8 sm:px-8">
            <?php if ($message !== ''): ?>
                <div class="mb-6 rounded-xl border px-4 py-3 text-sm text-bark <?php echo $messageType === 'success' ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(app_csrf_token()); ?>">

                <div>
                    <label class="mb-2 block text-sm font-medium text-bark" for="username">Username</label>
                    <input id="username" name="username" type="text" minlength="3" maxlength="50" value="<?php echo htmlspecialchars((string) ($_POST['username'] ?? '')); ?>" class="w-full rounded-xl border border-amber-200 bg-white px-4 py-3 text-bark outline-none transition focus:border-clay">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-bark" for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="8" maxlength="255" class="w-full rounded-xl border border-amber-200 bg-white px-4 py-3 text-bark outline-none transition focus:border-clay">
                </div>

                <button type="submit" class="w-full rounded-xl bg-clay px-4 py-3 font-semibold text-white transition hover:bg-[#8f4322]">Register</button>
            </form>

            <p class="mt-6 text-center text-sm text-bark/80">
                Already have an account?
                <a href="login.php" class="font-bold text-clay hover:underline">Login</a>
            </p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
