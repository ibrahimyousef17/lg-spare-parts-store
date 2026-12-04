<?php

require_once __DIR__ . '/includes/functions.php';

require_customer();

$customer = current_customer();
$navActive = 'favorites';

// Remove product from favorites.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($productId > 0) {
        $stmt = db()->prepare("
            DELETE FROM favorites
            WHERE user_id = :user_id
              AND product_id = :product_id
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $customer['id'],
            'product_id' => $productId,
        ]);

        customer_set_notice('success', 'تم حذف المنتج من المفضلة.');
    }

    redirect(url('favorites.php'));
}

// Get customer's favorite products.
$stmt = db()->prepare("
    SELECT
        p.*,
        c.name AS category_name,
        f.created_at AS favorited_at
    FROM favorites f
    INNER JOIN products p ON p.id = f.product_id
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE f.user_id = :user_id
    ORDER BY f.created_at DESC
");

$stmt->execute([
    'user_id' => $customer['id'],
]);

$favoriteProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'المفضلة | Senior LG';

require_once __DIR__ . '/includes/header.php';

?>

<main class="favorites-page">

    <div class="favorites-container">

        <div class="favorites-heading">
            <div>
                <span class="favorites-eyebrow">YOUR FAVORITES</span>
                <h1>قائمة المفضلة</h1>
                <p>المنتجات التي احتفظت بها للرجوع إليها لاحقًا.</p>
            </div>

            <span class="favorites-count">
                <?= count($favoriteProducts) ?> منتج
            </span>
        </div>

        <?php if (!$favoriteProducts): ?>

            <div class="favorites-empty">
                <div class="favorites-empty-icon">
                    <i class="fa-regular fa-heart"></i>
                </div>

                <h2>قائمة المفضلة فارغة</h2>

                <p>
                    لم تقم بإضافة أي منتجات إلى المفضلة حتى الآن.
                    تصفح منتجاتنا وأضف المنتجات التي تعجبك.
                </p>

                <a href="<?= e(url('products.php')) ?>" class="favorites-shop-btn">
                    تصفح المنتجات
                </a>
            </div>

        <?php else: ?>

            <div class="favorites-grid">

                <?php foreach ($favoriteProducts as $p): ?>

                    <div class="favorite-item">

                        <?php require __DIR__ . '/includes/product-card.php'; ?>

                        <form method="POST" action="<?= e(url('favorites.php')) ?>"
                              class="favorite-remove-form">

                            <?= csrf_field() ?>

                            <input type="hidden" name="product_id"
                                   value="<?= (int) $p['id'] ?>">

                            <button type="submit" class="favorite-remove-btn">
                                <i class="fa-regular fa-trash-can"></i>
                                إزالة من المفضلة
                            </button>

                        </form>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
