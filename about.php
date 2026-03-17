<?php
require_once 'includes/header.php';
?>

<section style="padding: 8rem 2rem 4rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <!-- Hero Section -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; margin-bottom: 4rem;">
            <div>
                <h1 style="font-size: 2.8rem; margin-bottom: 1.5rem; color: var(--dark); line-height: 1.2;">
                    Where <span style="color: var(--primary);">Beauty</span> Meets <span style="color: var(--secondary);">Luxury</span>
                </h1>
                <p style="color: var(--gray); font-size: 1.1rem; line-height: 1.6; margin-bottom: 2rem;">
                    Welcome to Luxury Salon, where we believe that beauty is an art and every client is a masterpiece. 
                    For over a decade, we've been dedicated to providing exceptional beauty services in an environment 
                    of unparalleled luxury and sophistication.
                </p>
                <div style="display: flex; gap: 1rem;">
                    <a href="booking.php" class="btn-book">Book Appointment</a>
                    <a href="contact.php" class="btn-book" style="background: transparent; color: var(--primary); border: 2px solid var(--primary);">Contact Us</a>
                </div>
            </div>
            <div>
                <div style="background: linear-gradient(135deg, var(--primary), #7B5DC9); height: 400px; border-radius: 20px; position: relative; overflow: hidden;">
                    <img src="assets/images/images.jpeg" 
                         alt="Luxury Salon Interior"
                         style="width: 100%; height: 100%; object-fit: cover;">
                    <div style="position: absolute; bottom: 0; left: 0; right: 0; padding: 2rem; background: linear-gradient(transparent, rgba(0,0,0,0.8)); color: white;">
                        <h3 style="margin-bottom: 0.5rem;">Our Luxury Space</h3>
                        <p style="opacity: 0.9;">Designed for comfort and elegance</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Our Story -->
        <div style="background: white; border-radius: 20px; padding: 4rem; margin-bottom: 4rem; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
            <h2 style="text-align: center; font-size: 2rem; margin-bottom: 3rem; color: var(--dark);">Our Story</h2>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center;">
                <div>
                    <p style="color: var(--gray); line-height: 1.6; margin-bottom: 1.5rem;">
                        Founded in 2010 by master stylist Elena Rodriguez, Luxury Salon began as a small boutique 
                        with a big vision: to create a sanctuary where clients could experience beauty services 
                        that exceeded expectations in every detail.
                    </p>
                    <p style="color: var(--gray); line-height: 1.6; margin-bottom: 1.5rem;">
                        What started as a single-chair studio has blossomed into a premier beauty destination, 
                        recognized for our commitment to excellence, innovation in beauty techniques, and 
                        uncompromising attention to client satisfaction.
                    </p>
                    <p style="color: var(--gray); line-height: 1.6;">
                        Today, we continue to evolve while staying true to our core values: quality, creativity, 
                        and creating meaningful connections with every client who walks through our doors.
                    </p>
                </div>
                <div>
                    <div style="background: var(--light); padding: 2rem; border-radius: 15px; border-left: 4px solid var(--primary);">
                        <h3 style="margin-bottom: 1rem; color: var(--dark);">Our Mission</h3>
                        <p style="color: var(--gray); line-height: 1.6;">
                            To enhance natural beauty through expert craftsmanship, premium products, and 
                            personalized service in an atmosphere of luxury and relaxation.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Why Choose Us -->
        <h2 style="text-align: center; font-size: 2rem; margin-bottom: 3rem; color: var(--dark);">Why Choose Luxury Salon</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 4rem;">
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), #7B5DC9); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">
                    <i class="fas fa-star"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Premium Quality</h3>
                <p style="color: var(--gray);">We use only the highest quality products from trusted luxury brands.</p>
            </div>
            
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--secondary), #FF6B7B); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Expert Stylists</h3>
                <p style="color: var(--gray);">Our team includes award-winning stylists with years of experience.</p>
            </div>
            
            <div style="text-align: center; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--accent), #FFC145); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">
                    <i class="fas fa-spa"></i>
                </div>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Luxury Experience</h3>
                <p style="color: var(--gray);">From the moment you arrive, experience unparalleled comfort and service.</p>
            </div>
        </div>
        
        <!-- Stats -->
        <div style="background: linear-gradient(135deg, var(--dark), #3A3D5C); color: white; border-radius: 20px; padding: 4rem; margin-bottom: 4rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; text-align: center;">
                <div>
                    <div style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem;">10+</div>
                    <div style="opacity: 0.9;">Years Experience</div>
                </div>
                <div>
                    <div style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem;">5000+</div>
                    <div style="opacity: 0.9;">Happy Clients</div>
                </div>
                <div>
                    <div style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem;">15+</div>
                    <div style="opacity: 0.9;">Expert Stylists</div>
                </div>
                <div>
                    <div style="font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem;">50+</div>
                    <div style="opacity: 0.9;">Awards Won</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section style="padding: 4rem 2rem; background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; text-align: center;">
    <div style="max-width: 800px; margin: 0 auto;">
        <h2 style="font-size: 2rem; margin-bottom: 1rem;">Experience Luxury Beauty Care</h2>
        <p style="margin-bottom: 2rem; font-size: 1.1rem; opacity: 0.9;">Book your appointment today and discover why we're the preferred choice for luxury beauty services.</p>
        <a href="booking.php" 
           style="background: white; color: var(--primary); padding: 1rem 2.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1.1rem; display: inline-block; transition: transform 0.3s ease;">
            Book Your Experience
        </a>
    </div>
</section>

<script>
    // Animation for stats counter
    document.addEventListener('DOMContentLoaded', function() {
        const stats = document.querySelectorAll('[style*="font-size: 2.5rem"]');
        stats.forEach(stat => {
            const target = parseInt(stat.textContent);
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                stat.textContent = Math.floor(current) + '+';
            }, 30);
        });
    });
</script>

<?php
require_once 'includes/footer.php';
?>