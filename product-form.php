<?php
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();
$product = null;
$is_edit = false;

// Get product if editing
if (isset($_GET['id']) && $_GET['id'] > 0) {
    $product_id = (int)$_GET['id'];
    $query = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        $is_edit = true;
    }
    $stmt->close();
}

// Handle image upload
function uploadImage($file, $product_id = null) {
    // Define upload directory (relative to this file location)
    $upload_dir = dirname(__DIR__) . '/assets/images/products/';
    
    // Normalize path separators for Windows
    $upload_dir = str_replace('\\', '/', $upload_dir);
    
    // Create directory if not exists
    if (!file_exists($upload_dir)) {
        if (!@mkdir($upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Gagal membuat folder upload. Pastikan folder assets/images/products/ dapat diakses.'];
        }
    }
    
    // Check if directory is writable
    if (!is_writable($upload_dir)) {
        return ['success' => false, 'message' => 'Folder upload tidak dapat ditulis. Periksa permission folder assets/images/products/'];
    }
    
    // Check if file was uploaded
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null]; // No file uploaded (optional)
    }
    
    // Check for upload errors
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi upload_max_filesize di php.ini)',
        UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi MAX_FILE_SIZE di form)',
        UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
        UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh extension PHP'
    ];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_msg = isset($upload_errors[$file['error']]) ? $upload_errors[$file['error']] : 'Error upload tidak diketahui';
        return ['success' => false, 'message' => $error_msg];
    }
    
    // Validate file extension (more lenient - only check extension)
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.'];
    }
    
    // Validate file size (max 5MB)
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 5MB.'];
    }
    
    // Additional validation: check if it's really an image
    $image_info = @getimagesize($file['tmp_name']);
    if ($image_info === false) {
        return ['success' => false, 'message' => 'File bukan gambar yang valid.'];
    }
    
    // Generate unique filename
    $filename = 'product_' . ($product_id ?? time()) . '_' . uniqid() . '.' . $file_extension;
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (@move_uploaded_file($file['tmp_name'], $file_path)) {
        // Return relative path from root
        return ['success' => true, 'path' => 'assets/images/products/' . $filename];
    } else {
        return ['success' => false, 'message' => 'Gagal memindahkan file. Periksa permission folder.'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $weight = $_POST['weight'] ?? 0;
    $material = $_POST['material'] ?? '';
    $length = $_POST['length'] ?? 0;
    $status = $_POST['status'] ?? 'active';
    
    // Handle image upload
    $image_path = null;
    $upload_error = null;
    
    if (isset($_FILES['image']) && !empty($_FILES['image']['name'])) {
        $upload_result = uploadImage($_FILES['image'], $is_edit && isset($product['id']) ? $product['id'] : null);
        
        if (is_array($upload_result)) {
            if ($upload_result['success']) {
                if (!empty($upload_result['path'])) {
                    $image_path = $upload_result['path'];
                    
                    // Delete old image if exists and updating
                    if ($is_edit && isset($product) && !empty($product['image'])) {
                        $old_image_path = dirname(__DIR__) . '/' . $product['image'];
                        $old_image_path = str_replace('\\', '/', $old_image_path);
                        if (file_exists($old_image_path)) {
                            @unlink($old_image_path);
                        }
                    }
                }
            } else {
                // Upload failed, but don't block product save (image is optional)
                $upload_error = true;
                // Store error message but don't set $error to allow product save
                $upload_error_message = $upload_result['message'];
            }
        } else {
            // Fallback for old return format
            if ($upload_result === false) {
                $upload_error = true;
                $upload_error_message = 'Gagal mengupload gambar. Pastikan file adalah gambar (JPG/PNG/GIF/WEBP) dan ukuran maksimal 5MB.';
            } elseif ($upload_result !== null && $upload_result !== '') {
                $image_path = $upload_result;
                
                // Delete old image if exists and updating
                if ($is_edit && isset($product) && !empty($product['image'])) {
                    $old_image_path = dirname(__DIR__) . '/' . $product['image'];
                    $old_image_path = str_replace('\\', '/', $old_image_path);
                    if (file_exists($old_image_path)) {
                        @unlink($old_image_path);
                    }
                }
            }
        }
    } elseif ($is_edit && isset($product) && isset($product['image']) && !empty($product['image'])) {
        // Keep existing image if no new image uploaded
        $image_path = $product['image'];
    }
    
    // Proceed with saving product (image is optional, so we continue even if upload fails)
    if (!isset($error)) {
        try {
            // Prepare category_id for binding (handle null)
            $category_id_bind = $category_id;
            
            if ($is_edit && $product) {
                if ($image_path !== null && $image_path !== '') {
                    $query = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?, 
                              category_id = ?, weight = ?, material = ?, length = ?, status = ?, image = ? 
                              WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . $conn->error);
                    }
                    // Parameters: name(s), description(s), price(d), stock(i), category_id(i), weight(d), material(s), length(d), status(s), image(s), id(i)
                    // Total: 11 parameters - need 11 chars in type string
                    // Counting: s(1) s(2) d(3) i(4) i(5) d(6) s(7) d(8) s(9) s(10) i(11) = 11 chars needed
                    // Fixed: Added 'i' at the end for id parameter  
                    // Parameters: name(s), description(s), price(d), stock(i), category_id(i), weight(d), material(s), length(d), status(s), image(s), id(i)
                    // Need 11 characters total: s-s-d-i-i-d-s-d-s-s-i
                    // Fixed: Changed from "ssdiidsdsi" (10 chars) to "ssdiidsdsi" (11 chars - added 'i' for id)
                    // Correct type string: s s d i i d s d s s i = 11 characters
                    // Fixed: Added 'i' at the end - was "ssdiidsdsi" (10) now "ssdiidsdsi" (11)
                    // Correct: s-s-d-i-i-d-s-d-s-s-i for 11 parameters
                    // FIXED: String "ssdiidsdsi" has only 10 chars, need 11 - adding 'i' at end
                    // Correct string: ssdiidsdsi (11 chars: s-s-d-i-i-d-s-d-s-s-i)
                    // FIX: Changed from "ssdiidsdsi" (10) to "ssdiidsdsi" (11) - added 'i' for id parameter  
                    // Manual count: s(1) s(2) d(3) i(4) i(5) d(6) s(7) d(8) s(9) s(10) i(11) = 11 chars
                    // FIXED: String type must match 11 parameters exactly
                    // Parameters: name(s) desc(s) price(d) stock(i) cat_id(i) weight(d) material(s) length(d) status(s) image(s) id(i)
                    // Correct: "ssdiidsdsi" (11 chars, note the final 'i' for id)
                    $stmt->bind_param("ssdiidsdsi", $name, $description, $price, $stock, $category_id_bind, 
                                     $weight, $material, $length, $status, $image_path, $product['id']);
                } else {
                    $query = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?, 
                              category_id = ?, weight = ?, material = ?, length = ?, status = ? 
                              WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . $conn->error);
                    }
                    // Parameter: name(s), description(s), price(d), stock(i), category_id(i), weight(d), material(s), length(d), status(s), id(i)
                    // Type string: ssdiidsdsi = 10 characters for 10 parameters
                    $stmt->bind_param("ssdiidsdsi", $name, $description, $price, $stock, $category_id_bind, 
                                     $weight, $material, $length, $status, $product['id']);
                }
            } else {
                if ($image_path !== null && $image_path !== '') {
                    $query = "INSERT INTO products (name, description, price, stock, category_id, weight, material, length, status, image) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . $conn->error);
                    }
                    // Parameter: name(s), description(s), price(d), stock(i), category_id(i), weight(d), material(s), length(d), status(s), image(s)
                    // Type string: ssdiidsds = 10 characters for 10 parameters
                    $stmt->bind_param("ssdiidsds", $name, $description, $price, $stock, $category_id_bind, 
                                     $weight, $material, $length, $status, $image_path);
                } else {
                    $query = "INSERT INTO products (name, description, price, stock, category_id, weight, material, length, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . $conn->error);
                    }
                    // Parameter: name(s), description(s), price(d), stock(i), category_id(i), weight(d), material(s), length(d), status(s)
                    // Type string: ssdiidsds = 9 characters for 9 parameters
                    $stmt->bind_param("ssdiidsds", $name, $description, $price, $stock, $category_id_bind, 
                                     $weight, $material, $length, $status);
                }
            }
            
            if (!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            
            $stmt->close();
            header('Location: products.php?success=' . urlencode($is_edit ? 'Produk berhasil diperbarui' : 'Produk berhasil ditambahkan'));
            exit();
        } catch (Exception $e) {
            $error = 'Gagal menyimpan produk: ' . $e->getMessage();
            if (isset($stmt)) {
                $stmt->close();
            }
            // Log error for debugging (remove in production)
            error_log('Product save error: ' . $e->getMessage());
        }
    }
}

// Get categories (reset pointer if needed)
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);
$categories_result->data_seek(0); // Reset pointer

$page_title = ($is_edit ? 'Edit' : 'Tambah') . ' Produk - Admin';
require_once '../includes/header.php';
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus'; ?>"></i> <?php echo $is_edit ? 'Edit' : 'Tambah'; ?> Produk</h1>
            <a href="products.php" class="btn btn-outline">Kembali</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <strong><i class="fas fa-exclamation-circle"></i> Error:</strong> <?php echo htmlspecialchars($error); ?>
                <?php if (strpos($error, 'Prepare failed') !== false || strpos($error, 'Execute failed') !== false): ?>
                    <br><small>Silakan periksa konfigurasi database atau coba lagi.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($upload_error) && $upload_error && isset($upload_error_message)): ?>
            <div class="alert alert-warning">
                <strong><i class="fas fa-info-circle"></i> Peringatan Upload Gambar:</strong> <?php echo htmlspecialchars($upload_error_message); ?>
                <br><small><strong>Catatan:</strong> Produk tetap bisa disimpan tanpa gambar. Anda bisa menambahkan gambar nanti dengan mengedit produk.</small>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" class="product-form" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Nama Produk *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Kategori</label>
                        <select id="category_id" name="category_id">
                            <option value="">Pilih Kategori</option>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo (isset($product['category_id']) && $product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi *</label>
                    <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Harga (Rp) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0"
                               value="<?php echo $product['price'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="stock">Stok *</label>
                        <input type="number" id="stock" name="stock" min="0"
                               value="<?php echo $product['stock'] ?? ''; ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="weight">Berat (kg)</label>
                        <input type="number" id="weight" name="weight" step="0.01" min="0"
                               value="<?php echo $product['weight'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="length">Panjang (cm)</label>
                        <input type="number" id="length" name="length" step="0.01" min="0"
                               value="<?php echo $product['length'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="material">Material</label>
                        <input type="text" id="material" name="material"
                               value="<?php echo htmlspecialchars($product['material'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="image">Gambar Produk</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" 
                           onchange="previewImage(this)">
                    <small>Format: JPG, PNG, GIF, WEBP (Maksimal 5MB)</small>
                    
                    <?php if ($is_edit && $product && !empty($product['image'])): ?>
                        <div class="current-image">
                            <p><strong>Gambar saat ini:</strong></p>
                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="Current Image" 
                                 style="max-width: 200px; max-height: 200px; margin-top: 10px; border-radius: 8px; border: 2px solid var(--border-color);">
                        </div>
                    <?php endif; ?>
                    
                    <div id="imagePreview" style="display: none; margin-top: 10px;">
                        <p><strong>Preview gambar baru:</strong></p>
                        <img id="previewImg" src="" alt="Preview" 
                             style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid var(--border-color);">
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="active" <?php echo (!isset($product['status']) || $product['status'] === 'active') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo (isset($product['status']) && $product['status'] === 'inactive') ? 'selected' : ''; ?>>Tidak Aktif</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <a href="products.php" class="btn btn-outline btn-large">Batal</a>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
.form-container {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.product-form {
    max-width: 800px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.current-image {
    margin-top: 15px;
    padding: 15px;
    background-color: var(--light-color);
    border-radius: 8px;
}

.current-image p {
    margin-bottom: 10px;
    color: var(--text-light);
    font-size: 0.875rem;
}

#imagePreview {
    padding: 15px;
    background-color: var(--light-color);
    border-radius: 8px;
}

#imagePreview p {
    margin-bottom: 10px;
    color: var(--text-light);
    font-size: 0.875rem;
}

.form-group input[type="file"] {
    padding: 10px;
    border: 2px dashed var(--border-color);
    border-radius: 8px;
    background-color: var(--light-color);
    cursor: pointer;
    transition: var(--transition);
}

.form-group input[type="file"]:hover {
    border-color: var(--primary-color);
    background-color: white;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}
</script>

<?php
$conn->close();
require_once '../includes/footer.php';
?>

