    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>🔪 Toko Parang</h3>
                    <p>Menyediakan berbagai jenis parang berkualitas tinggi untuk kebutuhan Anda.</p>
                </div>
                <div class="footer-section">
                    <h4>Link Cepat</h4>
                    <ul>
                        <li><a href="<?php echo $base_path; ?>index.php">Beranda</a></li>
                        <li><a href="<?php echo $base_path; ?>products.php">Produk</a></li>
                        <?php if (isLoggedIn()): ?>
                            <li><a href="<?php echo $base_path; ?>orders.php">Pesanan Saya</a></li>
                            <li><a href="<?php echo $base_path; ?>profile.php">Profil</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Kontak</h4>
                    <p><i class="fas fa-phone"></i> +62 812-3456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@tokoparang.com</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Toko Parang. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="<?php echo $base_path; ?>assets/js/main.js"></script>
    <?php if (isset($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo htmlspecialchars($js); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>

