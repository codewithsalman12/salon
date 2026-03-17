<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$message = '';
$error = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);
    
    // Validate
    if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // In production, you would:
        // 1. Save to database
        // 2. Send email notification
        // 3. Send auto-reply to customer
        
        $message = 'Thank you for your message! We will get back to you within 24 hours.';
        
        // For now, just show success message
        $_POST = []; // Clear form
    }
}
?>

<section style="padding: 8rem 2rem 4rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 3rem;">
            <h1 style="font-size: 2.5rem; margin-bottom: 1rem; color: var(--dark);">Contact Us</h1>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto;">Get in touch with our team. We're here to answer your questions and help you book your luxury beauty experience.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;">
            <!-- Contact Form -->
            <div style="background: white; border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                <h2 style="margin-bottom: 2rem; color: var(--dark); font-size: 1.8rem;">Send Us a Message</h2>
                
                <?php if ($message): ?>
                    <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #c3e6cb;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #f5c6cb;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="contactForm">
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Full Name *</label>
                        <input type="text" name="name" required 
                               style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem;"
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Email Address *</label>
                            <input type="email" name="email" required 
                                   style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem;"
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Phone Number</label>
                            <input type="tel" name="phone" 
                                   style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem;"
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Subject *</label>
                        <select name="subject" required 
                                style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; background: white;">
                            <option value="">Select a subject</option>
                            <option value="General Inquiry" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'General Inquiry') ? 'selected' : ''; ?>>General Inquiry</option>
                            <option value="Appointment Booking" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'Appointment Booking') ? 'selected' : ''; ?>>Appointment Booking</option>
                            <option value="Service Information" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'Service Information') ? 'selected' : ''; ?>>Service Information</option>
                            <option value="Group/Event Booking" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'Group/Event Booking') ? 'selected' : ''; ?>>Group/Event Booking</option>
                            <option value="Feedback" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'Feedback') ? 'selected' : ''; ?>>Feedback</option>
                            <option value="Other" <?php echo (isset($_POST['subject']) && $_POST['subject'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div style="margin-bottom: 2rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 500;">Message *</label>
                        <textarea name="message" required rows="5" 
                                  style="width: 100%; padding: 0.8rem; border: 1px solid #dee2e6; border-radius: 8px; font-size: 1rem; resize: vertical;"
                                  placeholder="How can we help you?"><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" 
                            style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 1rem 2.5rem; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; width: 100%;">
                        Send Message
                    </button>
                </form>
            </div>
            
            <!-- Contact Information -->
            <div>
                <div style="background: white; border-radius: 20px; padding: 2.5rem; margin-bottom: 1.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <h3 style="margin-bottom: 1.5rem; color: var(--dark);"><i class="fas fa-map-marker-alt" style="color: var(--primary);"></i> Visit Our Salon</h3>
                    <p style="color: var(--gray); margin-bottom: 1rem;">
                        <strong>Address:</strong><br>
                        123 Luxury Street<br>
                        Beverly Hills, CA 90210<br>
                        United States
                    </p>
                    <div id="map" style="height: 200px; background: var(--light); border-radius: 10px; margin-top: 1rem; display: flex; align-items: center; justify-content: center; color: var(--gray);">
                        <!-- In production, embed Google Maps here -->
                        <div style="text-align: center;">
                            <i class="fas fa-map" style="font-size: 2rem; margin-bottom: 0.5rem;"></i><br>
                            <span>Map Location</span>
                        </div>
                    </div>
                </div>
                
                <div style="background: white; border-radius: 20px; padding: 2.5rem; margin-bottom: 1.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <h3 style="margin-bottom: 1.5rem; color: var(--dark);"><i class="fas fa-clock" style="color: var(--primary);"></i> Opening Hours</h3>
                    <div style="color: var(--gray);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem; padding-bottom: 0.8rem; border-bottom: 1px solid #e9ecef;">
                            <span>Monday - Friday</span>
                            <span style="font-weight: 600;">9:00 AM - 8:00 PM</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem; padding-bottom: 0.8rem; border-bottom: 1px solid #e9ecef;">
                            <span>Saturday</span>
                            <span style="font-weight: 600;">9:00 AM - 6:00 PM</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Sunday</span>
                            <span style="font-weight: 600;">10:00 AM - 4:00 PM</span>
                        </div>
                    </div>
                </div>
                
                <div style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-phone"></i> Contact Details</h3>
                    <div>
                        <p style="margin-bottom: 1rem; display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-phone-alt"></i>
                            <span>(555) 123-4567</span>
                        </p>
                        <p style="margin-bottom: 1rem; display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-envelope"></i>
                            <span>info@luxurysalon.com</span>
                        </p>
                        <p style="display: flex; align-items: center; gap: 1rem;">
                            <i class="fas fa-globe"></i>
                            <span>www.luxurysalon.com</span>
                        </p>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none;">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none;">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div style="margin-top: 4rem;">
            <h2 style="text-align: center; font-size: 2rem; margin-bottom: 3rem; color: var(--dark);">Frequently Asked Questions</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.1rem;">Do I need to book an appointment?</h3>
                    <p style="color: var(--gray);">Yes, we recommend booking in advance to ensure availability. You can book online or call us.</p>
                </div>
                <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.1rem;">What is your cancellation policy?</h3>
                    <p style="color: var(--gray);">We require 24 hours notice for cancellations. Late cancellations may incur a fee.</p>
                </div>
                <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.1rem;">Do you offer gift certificates?</h3>
                    <p style="color: var(--gray);">Yes! Gift certificates are available for any amount and can be purchased online or in-salon.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    // Form validation
    document.getElementById('contactForm').addEventListener('submit', function(e) {
        const email = this.querySelector('input[name="email"]').value;
        const message = this.querySelector('textarea[name="message"]').value;
        
        if (!email.includes('@') || !email.includes('.')) {
            e.preventDefault();
            alert('Please enter a valid email address.');
            return;
        }
        
        if (message.trim().length < 10) {
            e.preventDefault();
            alert('Please enter a message with at least 10 characters.');
            return;
        }
    });
    
    // Interactive map placeholder
    document.getElementById('map').addEventListener('click', function() {
        alert('In production, this would open Google Maps with our location.');
    });
    
    // Add some interactive elements
    document.querySelectorAll('select[name="subject"] option').forEach(option => {
        option.addEventListener('mouseover', function() {
            this.style.backgroundColor = 'var(--light)';
        });
        option.addEventListener('mouseout', function() {
            this.style.backgroundColor = '';
        });
    });
</script>

<?php
require_once 'includes/footer.php';
?>