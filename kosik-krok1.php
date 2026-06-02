<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$cart = new Cart();
$errors = [];
$values = $_SESSION['checkout']['customer'] ?? [
    'first_name' => '',
    'last_name'  => '',
    'email'      => '',
    'phone'      => '',
    'street'     => '',
    'city'       => '',
    'zip'        => '',
    'note'       => '',
];

// Smazat položku z košíku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403); exit('Neplatný bezpečnostní token.');
    }
    $cart->remove((int)$_POST['product_id'], (string)($_POST['variant'] ?? ''));
    header('Location: kosik-krok1.php'); exit;
}

// Změna množství
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403); exit('Neplatný bezpečnostní token.');
    }
    $cart->updateQuantity(
        productId: (int)$_POST['product_id'],
        quantity: max(0, (int)($_POST['quantity'] ?? 1)),
        variant: (string)($_POST['variant'] ?? ''),
    );
    header('Location: kosik-krok1.php'); exit;
}

// Odeslání údajů zákazníka -> krok 2
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_customer'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403); exit('Neplatný bezpečnostní token.');
    }

    $values = [
        'first_name' => trim((string)$_POST['first_name']),
        'last_name'  => trim((string)$_POST['last_name']),
        'email'      => trim((string)$_POST['email']),
        'phone'      => trim((string)$_POST['phone']),
        'street'     => trim((string)$_POST['street']),
        'city'       => trim((string)$_POST['city']),
        'zip'        => trim((string)$_POST['zip']),
        'note'       => trim((string)($_POST['note'] ?? '')),
    ];

    $validator = new Validator($values);
    $validator
        ->required('first_name', 'Zadejte jméno.')
        ->required('last_name',  'Zadejte příjmení.')
        ->required('email')->email('email')
        ->required('phone', 'Zadejte telefon.')
        ->required('street', 'Zadejte ulici a č. p.')
        ->required('city',   'Zadejte město.')
        ->required('zip',    'Zadejte PSČ.');

    if ($cart->isEmpty()) {
        $errors['cart'] = 'Košík je prázdný.';
    }

    if ($validator->isValid() && $errors === []) {
        $_SESSION['checkout']['customer'] = $values;
        header('Location: kosik-krok2.php'); exit;
    }
    $errors = array_merge($errors, $validator->getErrors());
}

$items = $cart->getItems();
$pageTitle = 'Košík (1/3) – GamingObchod';
$cartItemCount = $cart->getTotalQuantity();
require __DIR__ . '/partials/header.php';
?>

<main>
  <section class="checkout">
    <div class="container">

      <header class="page-header">
        <h1>Košík</h1>
        <p>Dokončete objednávku ve 3 krocích.</p>
      </header>

      <ol class="checkout-steps" aria-label="Postup objednávky">
        <li class="active">1. Údaje</li>
        <li>2. Doprava a platba</li>
        <li>3. Shrnutí</li>
      </ol>

      <section class="checkout-card">
        <h2>Košík a doručení</h2>

        <div class="checkout-grid">

          <section class="cart-preview" aria-label="Shrnutí košíku">
            <h3>Váš košík</h3>

            <?php if ($items === []): ?>
              <p>Váš košík je prázdný. <a href="produkty.php">Přejít na produkty</a>.</p>
            <?php else: ?>
              <?php foreach ($items as $item): ?>
                <div class="cart-item">
                  <div>
                    <strong><?= htmlspecialchars($item->productName) ?></strong>
                    <?php if ($item->variant !== ''): ?>
                      <span><?= htmlspecialchars($item->variant) ?></span>
                    <?php endif; ?>
                    <form method="post" style="display:flex;gap:.5rem;align-items:center;margin-top:.25rem">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="update_qty" value="1">
                      <input type="hidden" name="product_id" value="<?= $item->productId ?>">
                      <input type="hidden" name="variant" value="<?= htmlspecialchars($item->variant) ?>">
                      <input type="number" name="quantity" min="1" max="99" value="<?= $item->quantity ?>" style="width:4rem">
                      <button type="submit" class="btn btn-detail">Změnit</button>
                    </form>
                  </div>
                  <div style="text-align:right">
                    <span><?= number_format($item->getTotalPrice(), 0, ',', ' ') ?> Kč</span>
                    <form method="post" style="margin-top:.25rem">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="remove_item" value="1">
                      <input type="hidden" name="product_id" value="<?= $item->productId ?>">
                      <input type="hidden" name="variant" value="<?= htmlspecialchars($item->variant) ?>">
                      <button type="submit" class="btn btn-detail">Odebrat</button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>

              <div class="cart-line"></div>
              <div class="cart-summary">
                <div>
                  <span>Celkem</span>
                  <strong><?= number_format($cart->getTotalPrice(), 0, ',', ' ') ?> Kč</strong>
                </div>
              </div>
            <?php endif; ?>
          </section>

          <form class="form" method="post" aria-label="Doručovací údaje">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="save_customer" value="1">

            <h3>Doručovací údaje</h3>

            <?php if (!empty($errors['cart'])): ?>
              <p style="color:#c00"><?= htmlspecialchars($errors['cart']) ?></p>
            <?php endif; ?>

            <div class="form-grid">
              <div class="form-field">
                <label for="first_name">Jméno</label>
                <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($values['first_name']) ?>" required>
                <?php if (!empty($errors['first_name'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['first_name']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="last_name">Příjmení</label>
                <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($values['last_name']) ?>" required>
                <?php if (!empty($errors['last_name'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['last_name']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($values['email']) ?>" required>
                <?php if (!empty($errors['email'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['email']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="phone">Telefon</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($values['phone']) ?>" required>
                <?php if (!empty($errors['phone'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['phone']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="street">Ulice a č. p.</label>
                <input type="text" id="street" name="street" value="<?= htmlspecialchars($values['street']) ?>" required>
                <?php if (!empty($errors['street'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['street']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="city">Město</label>
                <input type="text" id="city" name="city" value="<?= htmlspecialchars($values['city']) ?>" required>
                <?php if (!empty($errors['city'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['city']) ?></small><?php endif; ?>
              </div>
              <div class="form-field">
                <label for="zip">PSČ</label>
                <input type="text" id="zip" name="zip" value="<?= htmlspecialchars($values['zip']) ?>" required>
                <?php if (!empty($errors['zip'])): ?><small style="color:#c00"><?= htmlspecialchars($errors['zip']) ?></small><?php endif; ?>
              </div>
              <div class="form-field form-field-full">
                <label for="note">Poznámka (nepovinné)</label>
                <textarea id="note" name="note" rows="4"><?= htmlspecialchars($values['note']) ?></textarea>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-cart" <?= $cart->isEmpty() ? 'disabled' : '' ?>>
                Pokračovat k dopravě
              </button>
            </div>
          </form>

        </div>
      </section>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
