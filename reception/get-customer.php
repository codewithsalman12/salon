<?php
require_once '../config/auth.php';
require_once '../config/db.php';

// Write clean, commented PHP (OOP), reusable components, and follow MVC-like structure.
Auth::requireRole(['receptionist', 'admin']);

$pdo = Database::getInstance();

if (!isset($_GET['id'])) {
    die('Customer ID required');
}

$customer_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        die('Customer not found');
    }
} catch (PDOException $e) {
    die('Error fetching customer data');
}
?>

<form method="POST" action="customers.php" id="editCustomerForm">
    <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
    
    <div class="form-group">
        <label for="edit_name">Full Name *</label>
        <input type="text" id="edit_name" name="name" class="form-control" required 
               value="<?php echo htmlspecialchars($customer['name']); ?>">
    </div>
    
    <div class="form-group">
        <label for="edit_email">Email Address *</label>
        <input type="email" id="edit_email" name="email" class="form-control" required 
               value="<?php echo htmlspecialchars($customer['email']); ?>">
    </div>
    
    <div class="form-group">
        <label for="edit_phone">Phone Number *</label>
        <input type="tel" id="edit_phone" name="phone" class="form-control" required 
               value="<?php echo htmlspecialchars($customer['phone']); ?>">
    </div>
    
    <div class="form-group">
        <label for="edit_address">Address</label>
        <textarea id="edit_address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($customer['address']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label for="edit_date_of_birth">Date of Birth</label>
        <input type="date" id="edit_date_of_birth" name="date_of_birth" class="form-control" 
               value="<?php echo $customer['date_of_birth']; ?>">
    </div>
    
    <div class="form-group">
        <label for="edit_preferences">Preferences & Notes</label>
        <textarea id="edit_preferences" name="preferences" class="form-control" rows="3"><?php echo htmlspecialchars($customer['preferences']); ?></textarea>
    </div>
    
    <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
        <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" name="update_customer" class="btn btn-primary">Update Customer</button>
    </div>
</form>