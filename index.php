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
     die("Blad polaczenia z baza danych: " . $e->getMessage());
}

$message = '';

if (isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $product_id = (int)$_POST['product_id'];
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    $message = "Gra została dodana do koszyka!";
}

if (isset($_POST['action']) && $_POST['action'] === 'subscribe_newsletter') {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    
    if ($email) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = "Ten e-mail jest juz zapisany do newslettera!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?)");
                $stmt->execute([$email]);
                $message = "Dziekujemy za zapisanie sie do newslettera!";
            }
        } catch (\PDOException $e) {
            $message = "Wystapil blad podczas zapisu: " . $e->getMessage();
        }
    } else {
        $message = "Bledny format adresu e-mail!";
    }
}

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}

$sql = "SELECT p.*, c.name AS category_name, pl.name AS platform_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN platforms pl ON p.platform_id = pl.id
        WHERE p.is_active = 1";
$products = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PixelVault - Sklep z grami</title>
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
        * {
            box-sizing: border-box;
        }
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

        .logo-text span {
            color: var(--accent);
        }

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

        nav a:hover {
            color: var(--text-light);
        }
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
            color: #fff !important;
        }
        .cart-badge {
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
            padding: 1px 8px;
            font-size: 12px;
        }
        .page-wrap {
            max-width: 1280px;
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
        .hero-section {
            background: linear-gradient(120deg, #0f1120 0%, #15102a 100%);
            border: 1px solid var(--line-color);
            border-radius: 16px;
            padding: 56px 52px;
            margin-bottom: 56px;
            position: relative;
            overflow: hidden;
        }
        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -80px;
            right: -60px;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            background: var(--accent);
            opacity: 0.07;
            filter: blur(60px);
            pointer-events: none;
        }
        .hero-tag {
            display: inline-block;
            background: var(--accent-soft);
            color: var(--accent-hover);
            border: 1px solid rgba(124, 92, 252, 0.3);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 5px 14px;
            border-radius: 50px;
            margin-bottom: 20px;
        }
        .hero-section h1 {
            font-size: 46px;
            font-weight: 900;
            margin: 0 0 14px 0;
            line-height: 1.1;
            letter-spacing: -1px;
            color: #fff;
        }
        .hero-section h1 em {
            font-style: normal;
            color: var(--accent-hover);
        }
        .hero-section p {
            color: var(--text-dim);
            font-size: 16px;
            line-height: 1.65;
            max-width: 520px;
            margin: 0 0 32px 0;
        }
        .btn-primary {
            display: inline-block;
            background: var(--accent);
            color: #fff;
            padding: 13px 30px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 15px;
            text-decoration: none;
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-primary:hover {
            background: var(--accent-hover);
            box-shadow: 0 6px 22px rgba(124, 92, 252, 0.45);
            transform: translateY(-2px);
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 32px;
        }
        .section-header h2 {
            font-size: 24px;
            font-weight: 800;
            margin: 0;
            color: #fff;
        }
        .section-line {
            flex: 1;
            height: 1px;
            background: var(--line-color);
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 24px;
        }
        .product-card {
            background: var(--bg-card);
            border: 1px solid var(--line-color);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: border-color 0.25s, box-shadow 0.25s, transform 0.25s;
        }
        .product-card:hover {
            border-color: rgba(124, 92, 252, 0.4);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
            transform: translateY(-5px);
        }
        .card-thumb {
            position: relative;
            height: 190px;
            overflow: hidden;
            background: #0a0c1a;
        }
         .card-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .product-card:hover .card-thumb img {
            transform: scale(1.07);
        }
        .card-cat-label {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(0,0,0,0.7);
            color: var(--text-dim);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 6px;
            backdrop-filter: blur(4px);
        }
        .card-body {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .card-platform {
            display: inline-block;
            color: var(--accent-hover);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .card-title {
            font-size: 17px;
            font-weight: 700;
            color: #fff;
            margin: 0 0 10px 0;
        }
        .card-desc {
            font-size: 13px;
            color: var(--text-dim);
            line-height: 1.55;
            margin: 0 0 20px 0;
            flex: 1;
        }
        .card-divider {
            height: 1px;
            background: var(--line-color);
            margin-bottom: 16px;
        }
        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-price {
            font-size: 22px;
            font-weight: 900;
            color: #fff;
        }
        .card-price small {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-dim);
            margin-left: 3px;
        }
        .btn-add {
            background: var(--bg-input);
            color: var(--text-light);
            border: 1px solid var(--line-color);
            padding: 9px 16px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s, border-color 0.2s, color 0.2s;
        }
        .btn-add:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        footer {
            background: #060810;
            border-top: 1px solid var(--line-color);
            padding: 52px 28px 32px;
            margin-top: 70px;
        }
        .footer-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 40px;
            flex-wrap: wrap;
        }
        .footer-brand p {
            color: var(--text-dim);
            font-size: 13px;
            margin: 8px 0 0 0;
            max-width: 280px;
            line-height: 1.6;
        }
        .newsletter-box h4 {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            margin: 0 0 6px 0;
        }
        .newsletter-box p {
            font-size: 13px;
            color: var(--text-dim);
            margin: 0 0 16px 0;
        }
        .nl-form {
            display: flex;
            gap: 0;
        }
        .nl-form input[type="email"] {
            flex: 1;
            padding: 12px 16px;
            background: var(--bg-input);
            border: 1px solid var(--line-color);
            border-right: none;
            border-radius: 8px 0 0 8px;
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
            min-width: 220px;
        }
        .nl-form input[type="email"]:focus {
            border-color: var(--accent);
        }
        .nl-form button {
            padding: 12px 20px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 0 8px 8px 0;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .nl-form button:hover {
            background: var(--accent-hover);
        }
        .footer-bottom {
            max-width: 1280px;
            margin: 36px auto 0;
            padding-top: 20px;
            border-top: 1px solid var(--line-color);
            text-align: center;
            color: var(--text-dim);
            font-size: 12px;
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
        <a href="index.php">Strona glowna</a>
        <a href="#oferta">Gry</a>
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
    <div class="hero-section">
        <div class="hero-tag">✦ Nowe tytuly co tydzien</div>
        <h1>Twoj portal do<br><em>swiata gier</em></h1>
        <p>Odkryj setki tytulow na PC, PlayStation i Xbox. Klucze cyfrowe dostarczamy na e-mail w ciagu kilku minut.</p>
        <a href="#oferta" class="btn-primary">Przegladaj katalog →</a>
    </div>
    <div class="section-header" id="oferta">
        <h2>Dostepne gry</h2>
        <div class="section-line"></div>
        <span style="color: var(--text-dim); font-size: 13px; white-space: nowrap;"><?= count($products) ?> tytułów</span>
    </div>
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div class="card-thumb">
                    <img
                        src="<?= htmlspecialchars($product['image']) ?>"
                        alt="<?= htmlspecialchars($product['title']) ?>"
                        onerror="this.src='https://via.placeholder.com/270x190/0f1120/6b7494?text=Brak+obrazka'"
                    >
                    <div class="card-cat-label"><?= htmlspecialchars($product['category_name']) ?></div>
                </div>
                <div class="card-body">
                    <div class="card-platform"><?= htmlspecialchars($product['platform_name']) ?></div>
                    <div class="card-title"><?= htmlspecialchars($product['title']) ?></div>
                    <p class="card-desc"><?= htmlspecialchars($product['description']) ?></p>
                    <div class="card-divider"></div>
                    <div class="card-footer">
                        <div class="card-price">
                            <?= number_format($product['price'], 2, '.', '') ?>
                            <small>PLN</small>
                        </div>
                        <form method="POST" action="index.php#oferta">
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <button type="submit" class="btn-add">+ Dodaj</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<footer>
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="index.php" class="logo" style="margin-bottom: 8px; display: inline-flex;">
                <div class="logo-icon">🕹</div>
                <div class="logo-text" style="margin-left:10px;">Pixel<span>Vault</span></div>
            </a>
            <p>Sklep z grami cyfrowymi. Szybka dostawa, uczciwe ceny, szeroki katalog tytułów.</p>
        </div>
        <div class="newsletter-box">
            <h4>Newsletter</h4>
            <p>Promocje i nowe tytuly prosto na skrzynke.</p>
            <form method="POST" action="index.php" class="nl-form">
                <input type="hidden" name="action" value="subscribe_newsletter">
                <input type="email" name="email" placeholder="adres@email.pl" required>
                <button type="submit">Zapisz mnie</button>
            </form>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; 2026 Tempest Corporation. Wszelkie prawa zastrzezone.
    </div>
</footer>
</body>
</html>
