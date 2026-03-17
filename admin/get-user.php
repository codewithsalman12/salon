<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../config/functions.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['admin']);

$pdo = Database::getInstance();

if (!isset($_GET['id'])) {
    die('User ID required');
}

$user_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        die('User not found');
    }
} catch (PDOException $e) {
    die('Error fetching user data');
}
?>

<form method="POST" action="users.php" enctype="multipart/form-data" id="editUserForm">
    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
    
    <div class="form-group">
        <label for="edit_name">Full Name *</label>
        <input type="text" id="edit_name" name="name" class="form-control" required 
               value="<?php echo htmlspecialchars($user['name']); ?>">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="edit_email">Email Address *</label>
            <input type="email" id="edit_email" name="email" class="form-control" required 
                   value="<?php echo htmlspecialchars($user['email']); ?>">
        </div>
        
        <div class="form-group">
            <label for="edit_role">Role *</label>
            <select id="edit_role" name="role" class="form-control" required>
                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                <option value="stylist" <?php echo $user['role'] === 'stylist' ? 'selected' : ''; ?>>Stylist</option>
                <option value="receptionist" <?php echo $user['role'] === 'receptionist' ? 'selected' : ''; ?>>Receptionist</option>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="edit_phone">Phone Number</label>
            <input type="tel" id="edit_phone" name="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($user['phone']); ?>">
        </div>
        
        <div class="form-group">
            <label for="edit_specialization">Specialization (for stylists)</label>
            <input type="text" id="edit_specialization" name="specialization" class="form-control" 
                   value="<?php echo htmlspecialchars($user['specialization']); ?>" 
                   placeholder="e.g., Hair Coloring, Makeup, etc.">
        </div>
    </div>
    
    <div class="form-group">
        <label for="edit_bio">Bio / Description</label>
        <textarea id="edit_bio" name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($user['bio']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label for="edit_profile_image">Profile Image</label>
        <input type="file" id="edit_profile_image" name="profile_image" class="form-control" 
               accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
        <?php if ($user['profile_image']): ?>
            <div style="margin-top: 0.5rem;">
                <strong>Current Image:</strong><br>
                <img src="../assets/images/stylists/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                     alt="Current profile image" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; margin-top: 0.5rem;">
            </div>
        <?php endif; ?>
        <div class="image-preview" id="editImagePreview"></div>
    </div>
    
    <div class="form-group">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <input type="checkbox" id="edit_update_password" name="update_password" 
                   onchange="togglePasswordField(this.checked)">
            <label for="edit_update_password">Change Password</label>
        </div>
        
        <div id="passwordFields" style="display: none; margin-top: 1rem;">
            <label for="edit_new_password">New Password</label>
            <input type="password" id="edit_new_password" name="new_password" class="form-control" minlength="6">
        </div>
    </div>
    
    <div class="form-group">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <input type="checkbox" id="edit_is_active" name="is_active" <?php echo $user['is_active'] ? 'checked' : ''; ?>>
            <label for="edit_is_active">Active User</label>
        </div>
    </div>
    
    <div class="form-group" id="editFeaturedGroup" style="display: <?php echo $user['role'] === 'stylist' ? 'block' : 'none'; ?>;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <input type="checkbox" id="edit_is_featured" name="is_featured" <?php echo (isset($user['is_featured']) && $user['is_featured']) ? 'checked' : ''; ?>>
            <label for="edit_is_featured">Featured on Homepage (Stylists only)</label>
        </div>
        <small style="color: var(--gray); display: block; margin-top: 0.5rem;">Only 3 featured stylists will appear on the homepage</small>
    </div>
    
    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
        <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
    </div>
</form>

<script>
    function togglePasswordField(show) {
        document.getElementById('passwordFields').style.display = show ? 'block' : 'none';
    }
    
    // Show/hide featured checkbox based on role change
    const editRoleSelect = document.getElementById('edit_role');
    const editFeaturedGroup = document.getElementById('editFeaturedGroup');
    
    if (editRoleSelect) {
        editRoleSelect.addEventListener('change', function() {
            if (this.value === 'stylist') {
                editFeaturedGroup.style.display = 'block';
            } else {
                editFeaturedGroup.style.display = 'none';
                document.getElementById('edit_is_featured').checked = false;
            }
        });
    }
    
    // Image preview for edit form
    document.getElementById('edit_profile_image').addEventListener('change', function(e) {
        const preview = document.getElementById('editImagePreview');
        preview.innerHTML = '';
        
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                preview.appendChild(img);
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>