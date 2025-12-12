<?php
if (!isset($page_title)) {
    $page_title = 'Toko Parang';
}

// Determine base path for assets
$base_path = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="<?php echo $base_path; ?>index.php">🔪 Toko Parang</a>
            </div>
            <ul class="nav-menu">
                <li><a href="<?php echo $base_path; ?>index.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="<?php echo $base_path; ?>products.php"><i class="fas fa-sword"></i> Produk</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?php echo $base_path; ?>cart.php"><i class="fas fa-shopping-cart"></i> Keranjang <span class="cart-count" id="cartCount">0</span></a></li>
                    <li><a href="<?php echo $base_path; ?>orders.php"><i class="fas fa-box"></i> Pesanan</a></li>
                    <li><a href="<?php echo $base_path; ?>profile.php"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?></a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="<?php echo $base_path; ?>admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Admin</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $base_path; ?>logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="<?php echo $base_path; ?>login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-toggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

