<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$pdo = Database::getInstance();

// Get all active stylists
try {
    $stmt = $pdo->query("
        SELECT u.*, COUNT(a.id) as total_appointments 
        FROM users u 
        LEFT JOIN appointments a ON u.id = a.stylist_id AND a.status = 'completed'
        WHERE u.role = 'stylist' AND u.is_active = 1 
        GROUP BY u.id 
        ORDER BY u.name
    ");
    $stylists = $stmt->fetchAll();
} catch (PDOException $e) {
    $stylists = [];
}
?>

<section style="padding: 6rem 1rem 3rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 3rem;">
            <h1 style="font-size: clamp(1.75rem, 5vw, 2.5rem); margin-bottom: 1rem; color: var(--dark); animation: slideUp 0.8s ease-out;">Meet Our Expert Stylists</h1>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto; animation: slideUp 1s ease-out; animation-fill-mode: both;">Our team of certified professionals brings years of experience and passion to every service, ensuring you receive the highest quality care.</p>
        </div>
        
        <?php if (empty($stylists)): ?>
            <div style="text-align: center; padding: 3rem 1.5rem; background: white; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.08); animation: slideUp 0.8s ease-out;">
                <i class="fas fa-user-tie" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Our Stylists</h3>
                <p style="color: var(--gray); margin: 0;">Meet our talented team of beauty experts who are dedicated to making you look and feel your best.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.5rem; margin-bottom: 3rem; padding: 0 0.5rem;">
                <?php $delay = 0; foreach ($stylists as $stylist): $delay += 0.1; ?>
                    <div class="stylist-card" 
                         style="background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); animation: slideUp 0.6s ease-out; animation-delay: <?php echo $delay; ?>s; animation-fill-mode: both;">
                        
                        <!-- Stylist Image -->
                        <div style="height: 250px; position: relative; overflow: hidden; background: #f0f0f0;">
                            <?php if ($stylist['profile_image']): ?>
                                <img src="assets/images/stylists/<?php echo htmlspecialchars($stylist['profile_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($stylist['name']); ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; transition: all 0.6s ease;">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; background: linear-gradient(135deg, var(--primary), #7B5DC9); display: flex; align-items: center; justify-content: center;">
                                    <div style="width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 3rem; font-weight: 700;">
                                        <?php echo strtoupper(substr($stylist['name'], 0, 1)); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Stylist Info -->
                        <div style="padding: 1.5rem;">
                            <h3 style="margin-bottom: 0.5rem; color: var(--dark); font-size: 1.1rem; font-weight: 600;"><?php echo htmlspecialchars($stylist['name']); ?></h3>
                            
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                                <span style="background: var(--primary); color: white; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                    <?php echo htmlspecialchars($stylist['specialization'] ?? 'Expert Stylist'); ?>
                                </span>
                            </div>
                            
                            <?php if ($stylist['bio']): ?>
                                <p style="color: var(--gray); margin-bottom: 1.5rem; line-height: 1.6; font-size: 0.9rem;">
                                    <?php echo htmlspecialchars(substr($stylist['bio'], 0, 120)); ?>
                                    <?php if (strlen($stylist['bio']) > 120): ?>...<?php endif; ?>
                                </p>
                            <?php else: ?>
                                <p style="color: var(--gray); margin-bottom: 1.5rem; line-height: 1.6; font-size: 0.9rem;">Expert beauty professional dedicated to excellence.</p>
                            <?php endif; ?>
                            
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; font-size: 0.85rem;">
                                <?php if ($stylist['phone']): ?>
                                    <span style="color: var(--gray);">
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($stylist['phone']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div style="display: flex; gap: 0.8rem; margin-top: 1.5rem; flex-direction: column;">
                                <a href="booking.php?stylist=<?php echo $stylist['id']; ?>" 
                                   class="btn-book"
                                   style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 0.9rem 1.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; text-align: center; border: none; font-size: 0.95rem; box-shadow: 0 5px 15px rgba(138, 111, 223, 0.2);">
                                    <i class="fas fa-calendar-check"></i> Book Appointment
                                </a>
                                <button class="btn-details"
                                        onclick="showStylistDetails(<?php echo $stylist['id']; ?>)"
                                        style="background: transparent; color: var(--primary); padding: 0.9rem 1.5rem; border: 2px solid var(--primary); border-radius: 50px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; font-size: 0.95rem;">
                                    <i class="fas fa-user-circle"></i> View Profile
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Team Features -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-top: 4rem;">
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), #7B5DC9); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 1.5rem;">
                    <i class="fas fa-certificate"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Certified Experts</h3>
                <p style="color: var(--gray);">All our stylists are certified professionals with extensive training.</p>
            </div>
            
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--secondary), #FF6B7B); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 1.5rem;">
                    <i class="fas fa-award"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Award Winning</h3>
                <p style="color: var(--gray);">Recognized for excellence in beauty and customer service.</p>
            </div>
            
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--accent), #FFC145); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 1.5rem;">
                    <i class="fas fa-heart"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Passionate Team</h3>
                <p style="color: var(--gray);">We love what we do and it shows in every service we provide.</p>
            </div>
        </div>
    </div>
</section>

<!-- Stylist Details Modal -->
<div id="stylistDetailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; align-items: center; justify-content: center; padding: 2rem;">
    <div style="background: white; border-radius: 20px; max-width: 800px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative;">
        <button onclick="closeStylistDetails()" 
                style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; color: var(--gray); cursor: pointer; z-index: 10;">
            &times;
        </button>
        
        <div id="stylistDetailsContent" style="padding: 2rem;">
            <!-- Content loaded via JavaScript -->
        </div>
    </div>
</div>

<!-- Call to Action -->
<section style="padding: 4rem 2rem; background: linear-gradient(135deg, var(--dark), #3A3D5C); color: white; text-align: center;">
    <div style="max-width: 800px; margin: 0 auto;">
        <h2 style="font-size: 2rem; margin-bottom: 1rem;">Book With Our Experts</h2>
        <p style="margin-bottom: 2rem; font-size: 1.1rem; opacity: 0.9;">Choose your preferred stylist and book an appointment for a personalized beauty experience.</p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="booking.php" 
               style="background: var(--primary); color: white; padding: 1rem 2.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1.1rem; display: inline-block; transition: transform 0.3s ease;">
                Book Appointment
            </a>
            <a href="services.php" 
               style="background: transparent; color: white; padding: 1rem 2.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1.1rem; display: inline-block; border: 2px solid white; transition: all 0.3s ease;">
                View Services
            </a>
        </div>
    </div>
</section>

<script>
    // Stylist card hover effects
    document.querySelectorAll('.stylist-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
            const img = this.querySelector('img');
            if (img) {
                img.style.transform = 'scale(1.1)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            const img = this.querySelector('img');
            if (img) {
                img.style.transform = 'scale(1)';
            }
        });
    });
    
    // Stylist details modal
    function showStylistDetails(stylistId) {
        const modal = document.getElementById('stylistDetailsModal');
        const content = document.getElementById('stylistDetailsContent');
        
        // Show loading
        content.innerHTML = `
            <div style="text-align: center; padding: 2rem;">
                <div style="width: 50px; height: 50px; border: 3px solid var(--primary); border-top-color: transparent; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 1rem;"></div>
                <p>Loading stylist profile...</p>
            </div>
        `;
        
        modal.style.display = 'flex';
        
        // Fetch stylist data via AJAX
        fetch('admin/get-stylist-profile.php?id=' + stylistId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const stylist = data.user;
                    let profileImage = '';
                    
                    if (stylist.profile_image) {
                        profileImage = `<img src="assets/images/stylists/${stylist.profile_image}" alt="${stylist.name}" style="width: 100%; height: 200px; object-fit: cover; border-radius: 15px; margin-bottom: 1rem;">`;
                    } else {
                        profileImage = `<div style="width: 100%; height: 200px; background: linear-gradient(135deg, var(--primary), #7B5DC9); display: flex; align-items: center; justify-content: center; border-radius: 15px; margin-bottom: 1rem; color: white; font-size: 3rem; font-weight: 700;">${stylist.name.charAt(0).toUpperCase()}</div>`;
                    }
                    
                    content.innerHTML = `
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start;">
                            <div>
                                ${profileImage}
                                <h3 style="text-align: center; margin-bottom: 0.5rem; font-size: 1.3rem;">${stylist.name}</h3>
                                <p style="text-align: center; color: var(--primary); font-weight: 600; margin-bottom: 1rem;">${stylist.specialization || 'Expert Stylist'}</p>
                                ${stylist.phone ? `<p style="text-align: center; color: var(--gray); font-size: 0.9rem;"><i class="fas fa-phone"></i> ${stylist.phone}</p>` : ''}
                                ${stylist.email ? `<p style="text-align: center; color: var(--gray); font-size: 0.9rem;"><i class="fas fa-envelope"></i> ${stylist.email}</p>` : ''}
                            </div>
                            
                            <div>
                                <h2 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.5rem;">About</h2>
                                <p style="color: var(--gray); margin-bottom: 1.5rem; line-height: 1.6;">
                                    ${stylist.bio || 'Expert beauty professional dedicated to providing exceptional service and ensuring client satisfaction.'}
                                </p>
                                
                                <h3 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.1rem;">Specialization</h3>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.5rem;">
                                    <span style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 600;">
                                        ${stylist.specialization || 'Styling'}
                                    </span>
                                </div>
                                
                                <h3 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.1rem;">Professional Info</h3>
                                <div style="background: var(--light); padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem;">
                                    <p style="color: var(--gray); margin: 0.5rem 0; font-size: 0.95rem;">
                                        <strong>Status:</strong> ${stylist.is_active ? '<span style="color: #28a745;">✓ Active</span>' : '<span style="color: #dc3545;">Inactive</span>'}
                                    </p>
                                    <p style="color: var(--gray); margin: 0.5rem 0; font-size: 0.95rem;">
                                        <strong>Role:</strong> Professional Stylist
                                    </p>
                                </div>
                                
                                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                    <a href="booking.php?stylist=${stylistId}" 
                                       style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 0.9rem 1.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; flex: 1; text-align: center; min-width: 160px;">
                                        <i class="fas fa-calendar-check"></i> Book Now
                                    </a>
                                    <button onclick="closeStylistDetails()" 
                                            style="background: white; color: var(--primary); padding: 0.9rem 1.5rem; border: 2px solid var(--primary); border-radius: 50px; cursor: pointer; font-weight: 600; min-width: 120px;">
                                        Close
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    content.innerHTML = `
                        <div style="text-align: center; padding: 2rem;">
                            <p style="color: var(--gray);">Unable to load stylist profile. Please try again.</p>
                            <button onclick="closeStylistDetails()" style="background: var(--primary); color: white; padding: 0.8rem 1.5rem; border-radius: 50px; border: none; cursor: pointer; margin-top: 1rem;">
                                Close
                            </button>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                content.innerHTML = `
                    <div style="text-align: center; padding: 2rem;">
                        <p style="color: var(--gray);">Error loading stylist profile. Please try again.</p>
                        <button onclick="closeStylistDetails()" style="background: var(--primary); color: white; padding: 0.8rem 1.5rem; border-radius: 50px; border: none; cursor: pointer; margin-top: 1rem;">
                            Close
                        </button>
                    </div>
                `;
            });
    }
    
    function closeStylistDetails() {
        document.getElementById('stylistDetailsModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    document.getElementById('stylistDetailsModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeStylistDetails();
        }
    });
    
    // Animate cards on load
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.stylist-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    });
</script>

<?php
require_once 'includes/footer.php';
?>