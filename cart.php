<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db   = 'gamestore';
$user = 'root'; 
$pass = '';     
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Błąd połączenia z bazą danych: " . $e->getMessage());
}

$message = '';

if (isset($_POST['action']) && $_POST['action'] === 'update_cart') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    $message = "Koszyk został zaktualizowany!";
}

if (isset($_POST['action']) && $_POST['action'] === 'place_order') {
    if (!empty($_SESSION['cart'])) {
        try {
            $pdo->beginTransaction();

            $full_name = htmlspecialchars($_POST['full_name']);
            $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
            $phone = htmlspecialchars($_POST['phone']);
            $address = htmlspecialchars($_POST['address']);
            $payment_method = htmlspecialchars($_POST['payment_method']);
            $delivery_method = htmlspecialchars($_POST['delivery_method']);
            $total_amount = (float)$_POST['total_amount'];

            $stmt = $pdo->prepare("INSERT INTO orders (full_name, email, phone, address, payment_method, delivery_method, total_amount_before_discount, discount_amount, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, ?)");
            $stmt->execute([$full_name, $email, $phone, $address, $payment_method, $delivery_method, $total_amount, $total_amount]);
            
            $order_id = $pdo->lastInsertId();

            $ids = array_keys($_SESSION['cart']);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($in)");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_UNIQUE);

            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)");

            foreach ($_SESSION['cart'] as $pid => $qty) {
                if (isset($products[$pid])) {
                    $unit_price = (float)$products[$pid]['price'];
                    $line_total = $unit_price * $qty;
                    $stmt_item->execute([$order_id, $pid, $qty, $unit_price, $line_total]);
                }
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            $message = "Zamówienie zostało złożone pomyślnie i zapisane w bazie danych!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Błąd podczas składania zamówienia: " . $e->getMessage();
        }
    } else {
        $message = "Twój koszyk jest pusty!";
    }
}

$cart_products = [];
$total_price = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, pl.name AS platform_name 
                           FROM products p
                           JOIN categories c ON p.category_id = c.id
                           JOIN platforms pl ON p.platform_id = pl.id
                           WHERE p.id IN ($in) AND p.is_active = 1");
    $stmt->execute($ids);
    $db_products = $stmt->fetchAll();

    foreach ($db_products as $product) {
        $qty = $_SESSION['cart'][$product['id']];
        $line_total = $product['price'] * $qty;
        $total_price += $line_total;
        
        $product['quantity'] = $qty;
        $product['line_total'] = $line_total;
        $cart_products[] = $product;
    }
}

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PixelVault – Koszyk</title>
    <style>
        :root {
            --bg-dark: #080a12;
            --bg-card: #0f1120;
            --bg-surface: #171a2e;
            --bg-input: #1c2038;
            --accent: #7c5cfc;
            --accent-soft: rgba(124, 92, 252, 0.18);
            --accent-hover: #9b7ffe;
            --text-light: #eaedf5;
            --text-dim: #6b7494;
            --line-color: #1e2240;
            --danger: #fc5c7c;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            padding: 0;
            background: var(--bg-dark);
            color: var(--text-light);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            background: rgba(15, 17, 32, 0.92);
            backdrop-filter: blur(16px);
            padding: 0 48px;
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 999;
            border-bottom: 1px solid var(--line-color);
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-light);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .logo-icon {
            width: 34px;
            height: 34px;
            background: var(--accent);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .logo-text span { color: var(--accent); }
        nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }
         nav a {
            text-decoration: none;
            color: var(--text-dim);
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }
        nav a:hover { color: var(--text-light); }
        .cart-btn {
            display: flex;
            align-items: center;
            gap: 7px;
            background: var(--accent);
            color: #fff !important;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 700 !important;
            font-size: 14px !important;
            transition: background 0.2s, box-shadow 0.2s !important;
        }
        .cart-btn:hover {
            background: var(--accent-hover) !important;
            box-shadow: 0 4px 18px rgba(124, 92, 252, 0.4);
        }
        .cart-badge {
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
            padding: 1px 8px;
            font-size: 12px;
        }
        .page-wrap {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 28px;
            flex: 1;
            width: 100%;
        }
        .msg-box {
            background: var(--accent-soft);
            color: var(--accent-hover);
            border: 1px solid rgba(124, 92, 252, 0.3);
            border-radius: 10px;
            padding: 14px 20px;
            margin-bottom: 28px;
            font-weight: 600;
            font-size: 14px;
            text-align: center;
        }
        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 32px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-title::before {
            content: '';
            display: block;
            width: 4px;
            height: 30px;
            background: var(--accent);
            border-radius: 4px;
        }
        .empty-cart {
            text-align: center;
            padding: 80px 0;
            color: var(--text-dim);
        }
        .empty-cart .icon {
            font-size: 52px;
            margin-bottom: 16px;
        }
        .empty-cart h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-light);
            margin: 0 0 10px 0;
        }
        .empty-cart a {
            color: var(--accent-hover);
            text-decoration: none;
        }
        .cart-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 28px;
        }
        .cart-item {
            background: var(--bg-card);
            border: 1px solid var(--line-color);
            border-radius: 12px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: border-color 0.2s;
        }
        .cart-item:hover {
            border-color: rgba(124, 92, 252, 0.25);
        }
        .item-thumb {
            width: 70px;
            height: 70px;
            border-radius: 8px;
            overflow: hidden;
            background: var(--bg-surface);
            flex-shrink: 0;
        }
        .item-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }

        .item-plat {
            font-size: 12px;
            color: var(--accent-hover);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .item-unit-price {
            font-size: 13px;
            color: var(--text-dim);
            margin-top: 2px;
        }
        .qty-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .qty-input {
            width: 56px;
            padding: 8px;
            text-align: center;
            background: var(--bg-input);
            border: 1px solid var(--line-color);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .qty-input:focus {
            border-color: var(--accent);
        }

        .btn-update {
            background: var(--bg-surface);
            color: var(--text-dim);
            border: 1px solid var(--line-color);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-update:hover {
            color: #fff;
            border-color: var(--accent);
        }

        .item-total {
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            min-width: 110px;
            text-align: right;
            flex-shrink: 0;
        }
        .summary-bar {
            background: var(--bg-card);
            border: 1px solid var(--line-color);
            border-radius: 12px;
            padding: 22px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 40px;
        }
        .summary-label {
            font-size: 15px;
            color: var(--text-dim);
            font-weight: 600;
        }
        .summary-total {
            font-size: 28px;
            font-weight: 900;
            color: var(--accent-hover);
        }
        .summary-total small {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dim);
        }
        .order-form-wrap {
            background: var(--bg-card);
            border: 1px solid var(--line-color);
            border-radius: 14px;
            padding: 36px;
            max-width: 640px;
            margin: 0 auto;
        }
        .order-form-wrap h3 {
            font-size: 20px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 28px 0;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--line-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-col {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-col.full {
            grid-column: 1 / -1;
        }

        .form-col label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dim);
        }

        .form-col input,
        .form-col textarea,
        .form-col select {
            padding: 11px 14px;
            background: var(--bg-input);
            border: 1px solid var(--line-color);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-col input:focus,
        .form-col textarea:focus,
        .form-col select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .form-col textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-col select option {
            background: var(--bg-input);
        }

        .btn-submit-order {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s, transform 0.15s;
        }

        .btn-submit-order:hover {
            background: var(--accent-hover);
            box-shadow: 0 6px 22px rgba(124, 92, 252, 0.4);
            transform: translateY(-1px);
        }

        footer {
            background: #060810;
            border-top: 1px solid var(--line-color);
            padding: 22px 28px;
            margin-top: 60px;
            text-align: center;
            color: var(--text-dim);
            font-size: 13px;
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo">
        <div class="logo-icon">🕹</div>
        <div class="logo-text">Pixel<span>Vault</span></div>
    </a>
    <nav>
        <a href="index.php">Strona główna</a>
        <a href="index.php#oferta">Gry</a>
        <a href="contact.php">Kontakt</a>
        <a href="cart.php" class="cart-btn">
            🛒 Koszyk
            <span class="cart-badge"><?= $cart_count ?></span>
        </a>
    </nav>
</header>

<div class="page-wrap">

    <?php if (!empty($message)): ?>
        <div class="msg-box"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="page-title">Twój koszyk</div>

    <?php if (empty($cart_products)): ?>
        <div class="empty-cart">
            <div class="icon">🛒</div>
            <h3>Koszyk jest pusty</h3>
            <p>Nie masz jeszcze żadnych gier. <a href="index.php#oferta">Wróć do katalogu</a> i coś wybierz!</p>
        </div>
    <?php else: ?>
        <div class="cart-list">
            <?php foreach ($cart_products as $item): ?>
                <div class="cart-item">
                    <div class="item-thumb">
                        <img
                            src="<?= htmlspecialchars($item['image']) ?>"
                            alt="<?= htmlspecialchars($item['title']) ?>"
                            onerror="this.src='https://via.placeholder.com/70x70/0f1120/6b7494?text=?'"
                        >
                    </div>
                    <div class="item-info">
                        <div class="item-name"><?= htmlspecialchars($item['title']) ?></div>
                        <div class="item-plat"><?= htmlspecialchars($item['platform_name']) ?></div>
                        <div class="item-unit-price"><?= number_format($item['price'], 2, '.', '') ?> PLN / szt.</div>
                    </div>
                    <form method="POST" action="cart.php" class="qty-form">
                        <input type="hidden" name="action" value="update_cart">
                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="0" class="qty-input">
                        <button type="submit" class="btn-update">Zmień</button>
                    </form>
                    <div class="item-total"><?= number_format($item['line_total'], 2, '.', '') ?> PLN</div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="summary-bar">
            <div class="summary-label">Łączna kwota zamówienia:</div>
            <div class="summary-total">
                <?= number_format($total_price, 2, '.', '') ?>
                <small> PLN</small>
            </div>
        </div>
        <div class="order-form-wrap">
            <h3>📦 Dane do zamówienia</h3>
            <form method="POST" action="cart.php">
                <input type="hidden" name="action" value="place_order">
                <input type="hidden" name="total_amount" value="<?= $total_price ?>">

                <div class="form-row">
                    <div class="form-col">
                        <label>Imię i nazwisko</label>
                        <input type="text" name="full_name" placeholder="Jan Kowalski" required>
                    </div>
                    <div class="form-col">
                        <label>Adres e-mail</label>
                        <input type="email" name="email" placeholder="jan@email.pl" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label>Numer telefonu</label>
                        <input type="text" name="phone" placeholder="+48 000 000 000" required>
                    </div>
                    <div class="form-col">
                        <label>Metoda płatności</label>
                        <select name="payment_method">
                            <option value="Blik">Blik</option>
                            <option value="Karta płatnicza">Karta płatnicza</option>
                            <option value="Przelew bankowy">Przelew bankowy</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col full">
                        <label>Adres dostawy</label>
                        <textarea name="address" placeholder="ul. Przykładowa 1, 00-000 Warszawa" required></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col full">
                        <label>Sposób dostawy</label>
                        <select name="delivery_method">
                            <option value="E-mail (Klucz cyfrowy)">E-mail (Klucz cyfrowy)</option>
                            <option value="Paczkomat InPost">Paczkomat InPost (aha, dyskiem)</option>
                            <option value="Kurier">Kurier (też dyskiem)</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-submit-order">Złóż zamówienie →</button>
            </form>
        </div>

    <?php endif; ?>

</div>

<footer>
    &copy; 2026 Tempest Corporation. Wszelkie prawa zastrzeżone.
</footer>

</body>
</html>
