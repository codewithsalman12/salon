<?php
require_once 'config/db.php';
require_once 'config/email.php';
require_once 'includes/header.php';

$pdo = Database::getInstance();
$message = '';
$error = '';

// Fetch services for dropdown
try {
    $stmt = $pdo->query("SELECT id, name, price, duration FROM services WHERE is_active = 1 ORDER BY name");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $services = [];
}

// Fetch stylists
try {
    $stmt = $pdo->query("SELECT id, name, specialization FROM users WHERE role = 'stylist' AND is_active = 1");
    $stylists = $stmt->fetchAll();
} catch (PDOException $e) {
    $stylists = [];
}

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $service_id = (int)$_POST['service'];
    $stylist_id = !empty($_POST['stylist']) ? (int)$_POST['stylist'] : null;
    $date = $_POST['date'];
    $time = $_POST['time'];
    $notes = trim($_POST['notes']);
    
    // Validate required fields
    if (empty($name) || empty($email) || empty($phone) || empty($date) || empty($time)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Begin transaction
            $pdo->beginTransaction();
            
            // Check if customer exists
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->execute([$email]);
            $customer = $stmt->fetch();
            
            if ($customer) {
                $customer_id = $customer['id'];
                // Update customer info
                $stmt = $pdo->prepare("UPDATE customers SET name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $customer_id]);
            } else {
                // Create new customer
                $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $phone]);
                $customer_id = $pdo->lastInsertId();
            }
            
            // Get service price and duration
            $stmt = $pdo->prepare("SELECT price, duration FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
            $service = $stmt->fetch();
            
            if ($service) {
                // Check for existing appointment at same time
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM appointments 
                    WHERE date = ? AND time = ? AND stylist_id = ? AND status NOT IN ('cancelled', 'completed')
                ");
                $stmt->execute([$date, $time, $stylist_id]);
                $existing = $stmt->fetchColumn();
                
                if ($existing > 0) {
                    $error = 'The selected time slot is already booked. Please choose another time.';
                    $pdo->rollBack();
                } else {
                    // Create appointment
                    $stmt = $pdo->prepare("
                        INSERT INTO appointments 
                        (customer_id, service_id, stylist_id, date, time, duration, price, notes, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $stmt->execute([
                        $customer_id, 
                        $service_id, 
                        $stylist_id, 
                        $date, 
                        $time, 
                        $service['duration'], 
                        $service['price'], 
                        $notes
                    ]);
                    
                    $appointment_id = $pdo->lastInsertId();
                    $pdo->commit();
                    
                    // Prepare appointment data for email
                    $appointmentData = [
                        'id' => $appointment_id,
                        'date' => $date,
                        'time' => $time,
                        'price' => $service['price'],
                        'service_name' => $service_id ? $pdo->prepare("SELECT name FROM services WHERE id = ?") : 'N/A',
                        'stylist_name' => $stylist_id ? $pdo->prepare("SELECT name FROM users WHERE id = ?") : 'TBD'
                    ];
                    
                    // Get service name
                    $stmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
                    $stmt->execute([$service_id]);
                    $service_info = $stmt->fetch();
                    $appointmentData['service_name'] = $service_info['name'] ?? 'N/A';
                    
                    // Get stylist name if assigned
                    if ($stylist_id) {
                        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                        $stmt->execute([$stylist_id]);
                        $stylist_info = $stmt->fetch();
                        $appointmentData['stylist_name'] = $stylist_info['name'] ?? 'Assigned Stylist';
                    } else {
                        $appointmentData['stylist_name'] = 'Assigned Stylist (TBD)';
                    }
                    
                    // Send confirmation emails
                    try {
                        $emailManager = new EmailManager();
                        
                        // Send customer confirmation email
                        $customerEmailResult = $emailManager->sendAppointmentConfirmation($appointmentData, $email, $name);
                        
                        // Send admin notification email
                        $adminEmailResult = $emailManager->sendAdminNotification($appointmentData, $name, $email);
                        
                        // Check if emails sent successfully (optional - don't fail booking if email fails)
                        if ($customerEmailResult['success'] && $adminEmailResult['success']) {
                            $message = 'Your appointment has been booked successfully! A confirmation email has been sent to ' . htmlspecialchars($email) . '.';
                        } else {
                            // Appointment created but email failed
                            $message = 'Your appointment has been booked successfully! However, there was an issue sending the confirmation email. Our team will contact you shortly.';
                            error_log("Email sending failed - Customer: $email, Appointment ID: $appointment_id");
                        }
                    } catch (Exception $e) {
                        // Email functionality not available, but appointment was created
                        $message = 'Your appointment has been booked successfully! We will confirm your appointment shortly.';
                        error_log("Email exception: " . $e->getMessage());
                    }
                }
            } else {
                $error = 'Selected service not found.';
                $pdo->rollBack();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Error booking appointment: ' . $e->getMessage();
        }
    }
}
?>

<section style="padding: 6rem 1rem 3rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 3rem;">
            <h1 style="font-size: clamp(1.75rem, 5vw, 2.5rem); margin-bottom: 1rem; color: var(--dark); animation: slideUp 0.8s ease-out;">Book Your Appointment</h1>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto; animation: slideUp 1s ease-out; animation-fill-mode: both;">Experience luxury beauty services at our premium salon. Book your appointment online in just a few clicks.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start; padding: 0 0.5rem;">
            <!-- Booking Form -->
            <div style="background: white; border-radius: 20px; padding: 1.5rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); animation: slideUp 0.8s ease-out;">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark); font-size: clamp(1.3rem, 4vw, 1.8rem);">Appointment Details</h2>
                
                <?php if ($message): ?>
                    <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #c3e6cb; font-size: 0.95rem;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #f5c6cb; font-size: 0.95rem;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="bookingForm">
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; font-size: 0.95rem;">Full Name *</label>
                        <input type="text" name="name" required 
                               style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease;"
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; font-size: 0.95rem;">Email Address *</label>
                            <input type="email" name="email" required 
                                   style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease;"
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; font-size: 0.95rem;">Phone Number *</label>
                            <input type="tel" name="phone" required 
                                   style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease;"
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; font-size: 0.95rem;">Select Service *</label>
                        <select name="service" required 
                                style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; background: white; transition: all 0.3s ease;"
                                id="serviceSelect">
                            <option value="">Choose a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        data-duration="<?php echo $service['duration']; ?>"
                                        data-price="<?php echo $service['price']; ?>">
                                    <?php echo htmlspecialchars($service['name']); ?> - $<?php echo number_format($service['price'], 2); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500; font-size: 0.95rem;">Preferred Stylist</label>
                        <select name="stylist" 
                                style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; background: white;">
                            <option value="">Any Available Stylist</option>
                            <?php foreach ($stylists as $stylist): ?>
                                <option value="<?php echo $stylist['id']; ?>">
                                    <?php echo htmlspecialchars($stylist['name']); ?> - <?php echo htmlspecialchars($stylist['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Date *</label>
                            <input type="date" name="date" required 
                                   style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem;"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   id="dateInput">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Time *</label>
                            <select name="time" required 
                                    style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; background: white;"
                                    id="timeSelect">
                                <option value="">Select Time</option>
                                <!-- Times will be populated by JavaScript -->
                            </select>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 2rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Additional Notes</label>
                        <textarea name="notes" rows="3" 
                                  style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; resize: vertical;"
                                  placeholder="Any special requests or requirements..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                    </div>
                    
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #e9ecef;">
                        <div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Estimated Total:</div>
                            <div style="font-size: 1.8rem; font-weight: 700; color: var(--primary);" id="totalPrice">$0.00</div>
                            <div style="font-size: 0.9rem; color: var(--gray);" id="durationText">Duration: 0 min</div>
                        </div>
                        <button type="submit" 
                                style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 1rem 2.5rem; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                            Book Appointment
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Booking Info -->
            <div>
                <div style="background: white; border-radius: 20px; padding: 2.5rem; margin-bottom: 1.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <h3 style="margin-bottom: 1.5rem; color: var(--dark);"><i class="fas fa-info-circle" style="color: var(--primary);"></i> Booking Information</h3>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 1rem; display: flex; gap: 1rem;">
                            <i class="fas fa-clock" style="color: var(--primary); margin-top: 0.2rem;"></i>
                            <div>
                                <strong>Operating Hours</strong>
                                <p style="color: var(--gray); margin-top: 0.2rem;">Mon-Fri: 9AM-8PM<br>Sat: 9AM-6PM<br>Sun: 10AM-4PM</p>
                            </div>
                        </li>
                        <li style="margin-bottom: 1rem; display: flex; gap: 1rem;">
                            <i class="fas fa-calendar-check" style="color: var(--primary); margin-top: 0.2rem;"></i>
                            <div>
                                <strong>24-Hour Cancellation</strong>
                                <p style="color: var(--gray); margin-top: 0.2rem;">Please cancel at least 24 hours before your appointment to avoid fees.</p>
                            </div>
                        </li>
                        <li style="display: flex; gap: 1rem;">
                            <i class="fas fa-phone" style="color: var(--primary); margin-top: 0.2rem;"></i>
                            <div>
                                <strong>Need Help?</strong>
                                <p style="color: var(--gray); margin-top: 0.2rem;">Call us at (555) 123-4567 or email info@luxurysalon.com</p>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <div style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <h3 style="margin-bottom: 1rem; font-size: 1.5rem;">Why Choose Us?</h3>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 0.8rem; display: flex; gap: 0.8rem;">
                            <i class="fas fa-check" style="color: var(--accent);"></i>
                            <span>Certified & Experienced Stylists</span>
                        </li>
                        <li style="margin-bottom: 0.8rem; display: flex; gap: 0.8rem;">
                            <i class="fas fa-check" style="color: var(--accent);"></i>
                            <span>Premium Beauty Products</span>
                        </li>
                        <li style="margin-bottom: 0.8rem; display: flex; gap: 0.8rem;">
                            <i class="fas fa-check" style="color: var(--accent);"></i>
                            <span>Luxury Salon Environment</span>
                        </li>
                        <li style="display: flex; gap: 0.8rem;">
                            <i class="fas fa-check" style="color: var(--accent);"></i>
                            <span>Personalized Service</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    // Generate time slots (9:00 AM to 8:00 PM, 30-minute intervals)
    function generateTimeSlots() {
        const timeSelect = document.getElementById('timeSelect');
        timeSelect.innerHTML = '<option value="">Select Time</option>';
        
        const startHour = 9; // 9:00 AM
        const endHour = 20; // 8:00 PM
        
        for (let hour = startHour; hour < endHour; hour++) {
            for (let minute = 0; minute < 60; minute += 30) {
                let displayHour = hour > 12 ? hour - 12 : hour;
                if (displayHour === 0) displayHour = 12;
                
                const period = hour >= 12 ? 'PM' : 'AM';
                const timeString = `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}:00`;
                const displayString = `${displayHour}:${minute.toString().padStart(2, '0')} ${period}`;
                
                const option = document.createElement('option');
                option.value = timeString;
                option.textContent = displayString;
                timeSelect.appendChild(option);
            }
        }
    }
    
    // Calculate and update price
    function updatePrice() {
        const serviceSelect = document.getElementById('serviceSelect');
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        const price = selectedOption.dataset.price || 0;
        const duration = selectedOption.dataset.duration || 0;
        
        document.getElementById('totalPrice').textContent = '$' + parseFloat(price).toFixed(2);
        document.getElementById('durationText').textContent = 'Duration: ' + duration + ' min';
    }
    
    // Initialize date input to tomorrow
    document.getElementById('dateInput').valueAsDate = new Date(new Date().getTime() + 24 * 60 * 60 * 1000);
    
    // Generate time slots on page load
    generateTimeSlots();
    
    // Update price when service changes
    document.getElementById('serviceSelect').addEventListener('change', updatePrice);
    
    // Initialize price on page load
    updatePrice();
    
    // Form validation
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const dateInput = document.getElementById('dateInput');
        const selectedDate = new Date(dateInput.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate < today) {
            e.preventDefault();
            alert('Please select a future date.');
            dateInput.focus();
        }
    });
    

</script>

<?php
require_once 'includes/footer.php';
?>