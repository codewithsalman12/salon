    </main>
    
    <footer style="background: var(--dark); color: white; padding: 2.5rem 1rem; animation: slideUp 0.8s ease-out;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div style="animation: slideUp 0.8s ease-out; animation-fill-mode: both;">
                    <h3 style="font-size: clamp(1.1rem, 3vw, 1.5rem); margin-bottom: 1rem;">LUXURY<span style="color: var(--accent);">SALON</span></h3>
                    <p style="opacity: 0.8; font-size: 0.95rem;">Experience premium beauty and wellness services in an elegant, sophisticated environment.</p>
                </div>
                
                <div style="animation: slideUp 0.9s ease-out; animation-fill-mode: both;">
                    <h4 style="margin-bottom: 1rem; font-weight: 600;">Quick Links</h4>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 0.5rem;"><a href="index.php" style="color: white; text-decoration: none; opacity: 0.8; transition: all 0.3s ease; font-size: 0.95rem;">Home</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="services.php" style="color: white; text-decoration: none; opacity: 0.8; transition: all 0.3s ease; font-size: 0.95rem;">Services</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="stylists.php" style="color: white; text-decoration: none; opacity: 0.8; transition: all 0.3s ease; font-size: 0.95rem;">Our Stylists</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="booking.php" style="color: white; text-decoration: none; opacity: 0.8; transition: all 0.3s ease; font-size: 0.95rem;">Book Appointment</a></li>
                    </ul>
                </div>
                
                <div style="animation: slideUp 1s ease-out; animation-fill-mode: both;">
                    <h4 style="margin-bottom: 1rem; font-weight: 600;">Contact Info</h4>
                    <p style="margin-bottom: 0.5rem; opacity: 0.8; font-size: 0.95rem;"><i class="fas fa-map-marker-alt" style="margin-right: 0.5rem;"></i> 123 Luxury Street, Beverly Hills</p>
                    <p style="margin-bottom: 0.5rem; opacity: 0.8; font-size: 0.95rem;"><i class="fas fa-phone" style="margin-right: 0.5rem;"></i> (555) 123-4567</p>
                    <p style="opacity: 0.8; font-size: 0.95rem;"><i class="fas fa-envelope" style="margin-right: 0.5rem;"></i> info@luxurysalon.com</p>
                </div>
                
                <div style="animation: slideUp 1.1s ease-out; animation-fill-mode: both;">
                    <h4 style="margin-bottom: 1rem; font-weight: 600;">Opening Hours</h4>
                    <p style="margin-bottom: 0.5rem; opacity: 0.8; font-size: 0.95rem;">Mon - Fri: 9:00 AM - 8:00 PM</p>
                    <p style="margin-bottom: 0.5rem; opacity: 0.8; font-size: 0.95rem;">Saturday: 9:00 AM - 6:00 PM</p>
                    <p style="opacity: 0.8; font-size: 0.95rem;">Sunday: 10:00 AM - 4:00 PM</p>
                </div>
            </div>
            
            <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1.5rem; text-align: center; opacity: 0.7; font-size: 0.9rem;">
                <p style="margin: 0;">&copy; <?php echo date('Y'); ?> Luxury Salon. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="assets/js/main.js"></script>
    <!-- For admin pages -->
    <script src="assets/js/admin.js"></script>
    <!-- For booking page -->
    <script src="assets/js/booking.js"></script>
    <!-- For image upload functionality -->
    <script src="assets/js/image-upload.js"></script>
    
    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function() {
                document.getElementById('navLinks').classList.toggle('active');
            });
        }
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>