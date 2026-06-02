<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$cart = new Cart();

$pageTitle = 'Kontakt – GamingObchod';
$cartItemCount = $cart->getTotalQuantity();
require __DIR__ . '/partials/header.php';
?>

<main>
  <section class="page">
    <div class="container">
      <header class="page-header">
        <h1>Kontakt</h1>
        <p>Máte dotaz? Neváhejte nás kontaktovat.</p>
      </header>

      <div class="contact-grid">
        <section class="contact-box">
          <h2>Kontaktní údaje</h2>
          <p>
            <strong>GamingObchod s.r.o.</strong><br>
            Herní 12<br>
            100 00 Praha
          </p>
          <p>
            <strong>Email:</strong> info@gamingobchod.cz<br>
            <strong>Telefon:</strong> +420 777 123 456
          </p>

          <h3>Otevírací doba</h3>
          <table class="opening-hours">
            <tr><td>Pondělí – Pátek</td><td>9:00 – 18:00</td></tr>
            <tr><td>Sobota</td><td>9:00 – 12:00</td></tr>
            <tr><td>Neděle</td><td>Zavřeno</td></tr>
          </table>
        </section>

        <section class="contact-box">
          <h2>Napište nám</h2>
          <form class="form">
            <div class="form-field">
              <label for="name">Jméno</label>
              <input type="text" id="name" placeholder="Vaše jméno">
            </div>
            <div class="form-field">
              <label for="email">E-mail</label>
              <input type="email" id="email" placeholder="vas@email.cz">
            </div>
            <div class="form-field">
              <label for="message">Zpráva</label>
              <textarea id="message" rows="5" placeholder="Vaše zpráva..."></textarea>
            </div>
            <button type="submit" class="btn btn-cart" disabled>Odeslat</button>
          </form>
        </section>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
