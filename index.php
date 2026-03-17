<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$pdo = Database::getInstance();

// Get featured stylists for homepage (max 3)
try {
    $stmt = $pdo->query("
        SELECT id, name, specialization, bio, profile_image, phone 
        FROM users 
        WHERE role = 'stylist' AND is_active = 1 AND is_featured = 1
        ORDER BY name 
        LIMIT 3
    ");
    $stylists = $stmt->fetchAll();
    
    // If no featured stylists, show first 3 active stylists
    if (empty($stylists)) {
        $stmt = $pdo->query("
            SELECT id, name, specialization, bio, profile_image, phone 
            FROM users 
            WHERE role = 'stylist' AND is_active = 1 
            ORDER BY name 
            LIMIT 3
        ");
        $stylists = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $stylists = [];
}
?>

<section class="hero">
    <div class="hero-content">
        <h1>Where <strong>Elegance</strong> Meets <strong>Expertise</strong></h1>
        <p>Experience premium beauty and wellness services in an environment designed for luxury and relaxation. Our expert stylists are dedicated to bringing out your natural beauty.</p>
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 2rem;">
            <a href="login.php" class="btn-book slide-in-left" style="background: var(--accent); color: var(--dark); animation-delay: 0.2s;">Login</a>
            <a href="services.php" class="btn-book slide-in-right" style="background: transparent; border: 2px solid white; animation-delay: 0.4s;">Our Services</a>
        </div>
    </div>
</section>

<section style="padding: 3rem 1rem; background: white;">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: clamp(1.5rem, 5vw, 2.5rem); margin-bottom: 1rem; color: var(--dark); animation: slideUp 0.8s ease-out;">Our Premium Services</h2>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto; animation: slideUp 1s ease-out; animation-fill-mode: both;">Experience excellence with our curated selection of luxury beauty treatments</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; padding: 0 0.5rem;">
            <!-- Service Card 1 -->
            <div style="background: var(--light); border-radius: var(--radius); padding: 1.5rem; text-align: center; transition: var(--transition); box-shadow: var(--shadow); animation: slideUp 0.8s ease-out;" class="service-card">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), #7B5DC9); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem; transition: all 0.3s ease;">
                    <i class="fas fa-cut"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Hair Styling</h3>
                <p style="color: var(--gray); margin-bottom: 1.5rem; font-size: 0.95rem;">Professional haircuts, coloring, and styling by our expert hair artists.</p>
                <span style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">From $85</span>
            </div>
            
            <!-- Service Card 2 -->
            <div style="background: var(--light); border-radius: var(--radius); padding: 1.5rem; text-align: center; transition: var(--transition); box-shadow: var(--shadow); animation: slideUp 0.9s ease-out;" class="service-card">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--secondary), #FF6B7B); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem; transition: all 0.3s ease;">
                    <i class="fas fa-spa"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Spa & Wellness</h3>
                <p style="color: var(--gray); margin-bottom: 1.5rem; font-size: 0.95rem;">Relaxing facials, massages, and body treatments for complete rejuvenation.</p>
                <span style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">From $120</span>
            </div>
            
            <!-- Service Card 3 -->
            <div style="background: var(--light); border-radius: var(--radius); padding: 1.5rem; text-align: center; transition: var(--transition); box-shadow: var(--shadow); animation: slideUp 1s ease-out;" class="service-card">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--accent), #FFC145); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem; transition: all 0.3s ease;">
                    <i class="fas fa-paint-brush"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Nail Art</h3>
                <p style="color: var(--gray); margin-bottom: 1.5rem; font-size: 0.95rem;">Creative nail designs, manicures, and pedicures with premium products.</p>
                <span style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">From $65</span>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <a href="services.php" class="btn-book">View All Services</a>
        </div>
    </div>
</section>

<section style="padding: 3rem 1rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 3rem;">
            <h2 style="font-size: clamp(1.5rem, 5vw, 2.5rem); margin-bottom: 1rem; color: var(--dark); animation: slideUp 0.8s ease-out;">Meet Our Expert Stylists</h2>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto; animation: slideUp 1s ease-out; animation-fill-mode: both;">Our team of certified professionals bring years of experience and passion to every service</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem; padding: 0 0.5rem;">
            <?php if (!empty($stylists)): ?>
                <?php $delay = 0; foreach ($stylists as $stylist): $delay += 0.1; ?>
                    <div class="stylist-card" style="background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.08); width: 100%; display: flex; flex-direction: column; animation: slideUp 0.8s ease-out; animation-delay: <?php echo $delay; ?>s; animation-fill-mode: both;">
                        <!-- Image Section -->
                        <div style="width: 100%; height: 250px; overflow: hidden; background: #f0f0f0;">
                            <?php if (!empty($stylist['profile_image']) && file_exists('assets/images/stylists/' . $stylist['profile_image'])): ?>
                                <img src="assets/images/stylists/<?php echo htmlspecialchars($stylist['profile_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($stylist['name']); ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; transition: all 0.6s ease;">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; background: linear-gradient(135deg, var(--primary), #7B5DC9); display: flex; align-items: center; justify-content: center;">
                                    <div style="width: 70px; height: 70px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 1.8rem; font-weight: 700;">
                                        <?php echo strtoupper(substr($stylist['name'], 0, 1)); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Content Section -->
                        <div style="padding: 1.5rem; text-align: center; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <h3 class="stylist-name" style="margin-bottom: 0.3rem; color: var(--dark); font-size: 1.1rem; font-weight: 600;">
                                    <?php echo htmlspecialchars($stylist['name']); ?>
                                </h3>
                                
                                <?php if (!empty($stylist['specialization'])): ?>
                                    <p class="stylist-spec" style="color: var(--primary); margin-bottom: 1rem; font-weight: 600; font-size: 0.9rem;">
                                        <?php echo htmlspecialchars($stylist['specialization']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (!empty($stylist['bio'])): ?>
                                    <p class="stylist-bio" style="color: var(--gray); font-size: 0.85rem; line-height: 1.5; margin: 0;">
                                        <?php 
                                        $bio = htmlspecialchars($stylist['bio']);
                                        if (strlen($bio) > 100) {
                                            echo substr($bio, 0, 100) . '...';
                                        } else {
                                            echo $bio;
                                        }
                                        ?>
                                    </p>
                                <?php else: ?>
                                    <p class="stylist-bio" style="color: var(--gray); font-size: 0.85rem; margin: 0;">Expert beauty professional</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem 1.5rem; background: white; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                    <i class="fas fa-user-tie" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                    <h3 style="margin-bottom: 1rem; color: var(--dark);">Stylists Coming Soon</h3>
                    <p style="color: var(--gray); margin: 0;">Our expert team is being assembled. Check back soon to meet our talented stylists!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <a href="stylists.php" class="btn-book">View All Stylists</a>
        </div>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>