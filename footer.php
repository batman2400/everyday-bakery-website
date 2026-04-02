    <footer class="mt-16 border-t border-amber-200/70 bg-white/80">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 text-sm text-bark/80 sm:px-6 md:grid-cols-3 lg:px-8">
            <div>
                <p class="font-display text-2xl text-bark">Baked daily in Colombo.</p>
                <p class="mt-2">Everyday Bakery and Cafe crafts premium pastries, breads, cakes, and cafe specials for delivery and pickup.</p>
            </div>
            <div>
                <p class="font-semibold text-bark">Quick Links</p>
                <ul class="mt-2 space-y-1">
                    <li><a class="hover:text-clay" href="index.php">Shop</a></li>
                    <li><a class="hover:text-clay" href="cart.php">Cart</a></li>
                    <li><a class="hover:text-clay" href="checkout.php">Checkout</a></li>
                    <li><a class="hover:text-clay" href="account.php">My Orders</a></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-bark">Contact</p>
                <p class="mt-2">+94 11 555 0199</p>
                <p>hello@everydaybakery.lk</p>
                <p>12 Flower Road, Colombo 07</p>
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs">Secure checkout. Freshness guarantee. Same-day dispatch for morning orders.</p>
            </div>
        </div>
    </footer>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $scriptPath): ?>
            <?php if (is_string($scriptPath) && $scriptPath !== ''): ?>
                <script src="<?php echo htmlspecialchars($scriptPath); ?>"></script>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
