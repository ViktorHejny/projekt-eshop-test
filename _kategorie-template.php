<?php
declare(strict_types=1);

/**
 * Sdílená šablona pro výpis produktů jedné kategorie.
 * Wrapper soubor (produkty-mysi.php apod.) nastaví $categorySlug a includne tento soubor.
 */

require_once __DIR__ . '/src/bootstrap.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$categoryRepo = new CategoryRepository();
$productRepo = new ProductRepository();
$cart = new Cart();

/** @var string $categorySlug */
$category = $categoryRepo->getBySlug($categorySlug);
if ($category === null) {
    http_response_code(404);
    $pageTitle = 'Kategorie nenalezena';
    $cartItemCount = $cart->getTotalQuantity();
    require __DIR__ . '/partials/header.php';
    echo '<main class="container"><h1>Kategorie nenalezena</h1></main>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403); exit('Neplatný bezpečnostní token.');
    }
    $product = $productRepo->getById((int)$_POST['product_id']);
    if ($product !== null && !$product->hasVariants) {
        $cart->add(
            productId: $product->id,
            productName: $product->name,
            unitPrice: $product->price,
            image: $product->image,
        );
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$products = $productRepo->getByCategorySlug($category->slug);

$pageTitle = $category->name . ' – GamingObchod';
$cartItemCount = $cart->getTotalQuantity();
require __DIR__ . '/partials/header.php';
?>

<main>
  <section class="page-header">
    <div class="container">
      <h1><?= htmlspecialchars($category->name) ?></h1>
      <?php if ($category->description): ?>
        <p><?= htmlspecialchars($category->description) ?></p>
      <?php endif; ?>
    </div>
  </section>

  <section class="products">
    <div class="container">
      <?php if ($products === []): ?>
        <p>V této kategorii zatím nejsou žádné produkty.</p>
      <?php else: ?>
        <div class="product-list">
          <?php foreach ($products as $product):
              require __DIR__ . '/partials/product-card.php';
          endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
