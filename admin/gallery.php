<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';

Auth::requireRole(['admin']);

$pdo = Database::getInstance();
$message = '';
$error = '';

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['upload_gallery_image'])) {
        $page = $_POST['page'] ?? 'general';
        $title = sanitize($_POST['title'] ?? '');
        
        if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
            $max_size = 10 * 1024 * 1024; // 10MB
            
            if (!in_array($_FILES['gallery_image']['type'], $allowed_types)) {
                $error = 'Invalid image type. Allowed: JPEG, PNG, GIF, WebP';
            } elseif ($_FILES['gallery_image']['size'] > $max_size) {
                $error = 'Image size must be under 10MB';
            } else {
                $upload_dir = '../assets/images/gallery/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $extension = pathinfo($_FILES['gallery_image']['name'], PATHINFO_EXTENSION);
                $filename = 'gallery_' . time() . '_' . uniqid() . '.' . $extension;
                $upload_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['gallery_image']['tmp_name'], $upload_path)) {
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO gallery (page, title, image_path, created_at) 
                            VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                        ");
                        $stmt->execute([$page, $title, $filename]);
                        $message = 'Image uploaded successfully!';
                    } catch (PDOException $e) {
                        unlink($upload_path);
                        $error = 'Error saving image: ' . $e->getMessage();
                    }
                } else {
                    $error = 'Failed to upload image. Check folder permissions.';
                }
            }
        } else {
            $error = 'Please select an image file.';
        }
    } elseif (isset($_POST['delete_image'])) {
        $image_id = (int)$_POST['image_id'];
        
        try {
            $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = ?");
            $stmt->execute([$image_id]);
            $image = $stmt->fetch();
            
            if ($image) {
                $file_path = '../assets/images/gallery/' . $image['image_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                
                $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
                $stmt->execute([$image_id]);
                $message = 'Image deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting image: ' . $e->getMessage();
        }
    }
}

// Fetch gallery images
try {
    $stmt = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC");
    $gallery_images = $stmt->fetchAll();
} catch (PDOException $e) {
    $gallery_images = [];
    $error = 'Error fetching gallery images.';
}

// Group images by page
$images_by_page = [];
foreach ($gallery_images as $image) {
    if (!isset($images_by_page[$image['page']])) {
        $images_by_page[$image['page']] = [];
    }
    $images_by_page[$image['page']][] = $image;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Manager | Luxury Salon Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8A6FDF;
            --secondary: #FF8A8C;
            --accent: #FFD166;
            --dark: #2D3047;
            --light: #F8F9FA;
            --gray: #6C757D;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light);
            color: var(--dark);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        h1 {
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .upload-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        input[type="text"],
        select,
        input[type="file"] {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        input[type="file"] {
            padding: 0.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        button {
            background: var(--primary);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        button:hover {
            background: #7B5DC9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 111, 223, 0.3);
        }
        
        .gallery-section {
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .gallery-item {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .gallery-item:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            transform: translateY(-3px);
        }
        
        .gallery-item-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        
        .gallery-item-content {
            padding: 1rem;
        }
        
        .gallery-item-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .gallery-item-page {
            font-size: 0.85rem;
            color: var(--primary);
            margin-bottom: 1rem;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .gallery-item-date {
            font-size: 0.8rem;
            color: var(--gray);
            margin-bottom: 1rem;
        }
        
        .gallery-item-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            flex: 1;
            transition: all 0.3s ease;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 10px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-image"></i> Header Background Images</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Upload Section -->
        <div class="upload-section">
            <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-upload"></i> Upload Header Background Image</h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="page">Select Page/Section *</label>
                        <select id="page" name="page" required>
                            <option value="">-- Select Page --</option>
                            <option value="index">Home Page Hero</option>
                            <option value="about">About Page Hero</option>
                            <option value="services">Services Page Hero</option>
                            <option value="contact">Contact Page Hero</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="title">Image Description (Optional)</label>
                        <input type="text" id="title" name="title" placeholder="e.g., Summer Collection, New Look">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="gallery_image">Choose Background Image *</label>
                    <input type="file" id="gallery_image" name="gallery_image" accept="image/*" required>
                    <small style="color: var(--gray);">Max size: 10MB | Recommended: High resolution (1920x1080 or larger) | Formats: JPEG, PNG, GIF, WebP</small>
                </div>
                
                <button type="submit" name="upload_gallery_image">
                    <i class="fas fa-cloud-upload-alt"></i> Upload Background Image
                </button>
            </form>
        </div>
        
        <!-- Gallery Display -->
        <?php if (empty($gallery_images)): ?>
            <div class="empty-state">
                <i class="fas fa-image"></i>
                <h3>No Background Images Yet</h3>
                <p>Start by uploading header background images for your pages above.</p>
            </div>
        <?php else: ?>
            <?php 
            $page_labels = [
                'index' => 'Home Page Hero',
                'about' => 'About Page Hero',
                'services' => 'Services Page Hero',
                'contact' => 'Contact Page Hero'
            ];
            
            foreach ($images_by_page as $page => $images):
            ?>
                <div class="gallery-section">
                    <h2 class="section-title">
                        <i class="fas fa-image"></i>
                        <?php echo $page_labels[$page] ?? ucfirst($page); ?>
                        <span style="font-size: 0.9rem; color: var(--gray);">(<?php echo count($images); ?>)</span>
                    </h2>
                    
                    <div class="gallery-grid">
                        <?php foreach ($images as $image): ?>
                            <div class="gallery-item">
                                <img src="../assets/images/gallery/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($image['title']); ?>"
                                     class="gallery-item-image">
                                
                                <div class="gallery-item-content">
                                    <?php if (!empty($image['title'])): ?>
                                        <div class="gallery-item-title"><?php echo htmlspecialchars($image['title']); ?></div>
                                    <?php endif; ?>
                                    
                                    <div class="gallery-item-page"><?php echo $page_labels[$page] ?? ucfirst($page); ?></div>
                                    
                                    <div class="gallery-item-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M d, Y', strtotime($image['created_at'])); ?>
                                    </div>
                                    
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                                        <button type="submit" name="delete_image" class="btn-delete" 
                                                onclick="return confirm('Delete this background image?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
