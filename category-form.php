<?php
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();
$category = null;
$is_edit = false;

// Get category if editing
if (isset($_GET['id']) && $_GET['id'] > 0) {
    $category_id = (int)$_GET['id'];
    $query = "SELECT * FROM categories WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $category = $result->fetch_assoc();
        $is_edit = true;
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if ($is_edit && $category) {
        $query = "UPDATE categories SET name = ?, description = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssi", $name, $description, $category['id']);
    } else {
        $query = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $name, $description);
    }
    
    if ($stmt->execute()) {
        header('Location: categories.php?success=' . ($is_edit ? 'Kategori berhasil diperbarui' : 'Kategori berhasil ditambahkan'));
        exit();
    } else {
        $error = 'Gagal menyimpan kategori';
    }
    $stmt->close();
}

$page_title = ($is_edit ? 'Edit' : 'Tambah') . ' Kategori - Admin';
require_once '../includes/header.php';
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus'; ?>"></i> <?php echo $is_edit ? 'Edit' : 'Tambah'; ?> Kategori</h1>
            <a href="categories.php" class="btn btn-outline">Kembali</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" class="product-form">
                <div class="form-group">
                    <label for="name">Nama Kategori *</label>
                    <input type="text" id="name" name="name" 
                           value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <a href="categories.php" class="btn btn-outline btn-large">Batal</a>
                </div>
            </form>
        </div>
    </div>
</main>

<?php
$conn->close();
require_once '../includes/footer.php';
?>

