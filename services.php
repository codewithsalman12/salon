<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$pdo = Database::getInstance();

// Get all services
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY category, price");
    $services = $stmt->fetchAll();
    
    // Group by category
    $services_by_category = [];
    foreach ($services as $service) {
        $category = $service['category'];
        if (!isset($services_by_category[$category])) {
            $services_by_category[$category] = [];
        }
        $services_by_category[$category][] = $service;
    }
} catch (PDOException $e) {
    $services_by_category = [];
}

// Get categories for filter
$categories = ['hair', 'spa', 'nails', 'makeup', 'other'];
$category_names = [
    'hair' => 'Hair Services',
    'spa' => 'Spa & Wellness',
    'nails' => 'Nail Services',
    'makeup' => 'Makeup',
    'other' => 'Other Services'
];
?>

<section style="padding: 6rem 1rem 3rem; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 3rem;">
            <h1 style="font-size: clamp(1.75rem, 5vw, 2.5rem); margin-bottom: 1rem; color: var(--dark); animation: slideUp 0.8s ease-out;">Our Premium Services</h1>
            <p style="color: var(--gray); max-width: 600px; margin: 0 auto; animation: slideUp 1s ease-out; animation-fill-mode: both;">Experience luxury beauty treatments with our curated selection of premium services, performed by certified experts.</p>
        </div>
        
        <!-- Services Grid -->
        <div id="servicesGrid">
            <?php foreach ($services_by_category as $category => $category_services): ?>
                <div class="service-category-section" id="category-<?php echo $category; ?>" style="margin-bottom: 3rem;">
                    <h2 style="margin-bottom: 2rem; color: var(--dark); font-size: clamp(1.3rem, 4vw, 1.8rem); display: flex; align-items: center; gap: 1rem; padding: 0 0.5rem;">
                        <?php 
                        $icon = '';
                        switch ($category) {
                            case 'hair': $icon = 'fas fa-cut'; break;
                            case 'spa': $icon = 'fas fa-spa'; break;
                            case 'nails': $icon = 'fas fa-paint-brush'; break;
                            case 'makeup': $icon = 'fas fa-palette'; break;
                            default: $icon = 'fas fa-star';
                        }
                        ?>
                        <i class="<?php echo $icon; ?>" style="color: var(--primary);"></i>
                        <?php echo $category_names[$category]; ?>
                    </h2>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; padding: 0 0.5rem;">
                        <?php $delay = 0; foreach ($category_services as $service): $delay += 0.1; ?>
                            <div class="service-card" 
                                 style="background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); animation: slideUp 0.6s ease-out; animation-delay: <?php echo $delay; ?>s; animation-fill-mode: both;">
                                
                                <?php if ($service['image']): ?>
                                    <div style="height: 200px; overflow: hidden; background: #f0f0f0;">
                                        <img src="assets/images/services/<?php echo htmlspecialchars($service['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($service['name']); ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease;">
                                    </div>
                                <?php else: ?>
                                    <div style="height: 200px; background: linear-gradient(135deg, var(--primary), #7B5DC9); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-spa" style="font-size: 3rem; color: white; opacity: 0.8;"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div style="padding: 1.5rem;">
                                    <h3 style="margin-bottom: 0.5rem; color: var(--dark); font-size: 1.2rem; font-weight: 600;"><?php echo htmlspecialchars($service['name']); ?></h3>
                                    
                                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                                        <span style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">
                                            $<?php echo number_format($service['price'], 2); ?>
                                        </span>
                                        <span style="color: var(--gray); font-size: 0.9rem;">
                                            <i class="fas fa-clock"></i> <?php echo $service['duration']; ?> min
                                        </span>
                                    </div>
                                    
                                    <p style="color: var(--gray); margin-bottom: 1.5rem; line-height: 1.6; font-size: 0.95rem;">
                                        <?php echo htmlspecialchars($service['description']); ?>
                                    </p>
                                    
                                    <div style="display: flex; flex-direction: column; gap: 0.8rem;">
                                        <a href="booking.php?service=<?php echo $service['id']; ?>" 
                                           class="btn-book"
                                           style="background: var(--primary); color: white; padding: 0.8rem 1.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; text-align: center; font-size: 0.95rem;">
                                            Book Now
                                        </a>
                                        <button class="btn-details"
                                                onclick="showServiceDetails(<?php echo $service['id']; ?>)"
                                                style="background: white; color: var(--primary); padding: 0.8rem 1.5rem; border: 2px solid var(--primary); border-radius: 50px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; font-size: 0.95rem;">
                                            Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($services_by_category)): ?>
            <div style="text-align: center; padding: 3rem 1.5rem; background: white; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.08);">
                <i class="fas fa-spa" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem; color: var(--dark);">No Services Available</h3>
                <p style="color: var(--gray); margin: 0;">Please check back later or contact us for more information.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Service Details Modal -->
<div id="serviceDetailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 2000; align-items: center; justify-content: center; padding: 1rem; animation: fadeIn 0.3s ease-out;">
    <div style="background: white; border-radius: 20px; max-width: 600px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative; animation: slideUp 0.3s ease-out;">
        <button onclick="closeServiceDetails()" 
                style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; color: var(--gray); cursor: pointer; z-index: 10; transition: all 0.3s ease; padding: 0.5rem;">
            &times;
        </button>
        
        <div id="serviceDetailsContent" style="padding: 2rem;">
            <!-- Content loaded via JavaScript -->
        </div>
    </div>
</div>

<!-- Call to Action -->
<section style="padding: 3rem 1rem; background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; text-align: center; animation: slideUp 0.8s ease-out;">
    <div style="max-width: 800px; margin: 0 auto;">
        <h2 style="font-size: clamp(1.5rem, 5vw, 2rem); margin-bottom: 1rem;">Ready for Your Transformation?</h2>
        <p style="margin-bottom: 2rem; font-size: clamp(1rem, 3vw, 1.1rem); opacity: 0.9;">Book your appointment today and experience luxury beauty care at its finest.</p>
        <a href="booking.php" 
           style="background: white; color: var(--primary); padding: 0.9rem 2rem; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1rem; display: inline-block; transition: all 0.3s ease;">
            Book Your Appointment Now
        </a>
    </div>
</section>

<script>
    function showServiceDetails(serviceId) {
        const modal = document.getElementById('serviceDetailsModal');
        if (!modal) return;
        
        const content = document.getElementById('serviceDetailsContent');
        
        // Show loading
        content.innerHTML = `
            <div style="text-align: center; padding: 2rem;">
                <div style="width: 50px; height: 50px; border: 3px solid var(--primary); border-top-color: transparent; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 1rem;"></div>
                <p>Loading service details...</p>
            </div>
        `;
        modal.style.display = 'flex';
        
        // Fetch service data via AJAX
        fetch('admin/get-service.php?id=' + serviceId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const service = data.service;
                    let serviceImage = '';
                    
                    if (service.image) {
                        serviceImage = `<img src="assets/images/services/${service.image}" alt="${service.name}" style="width: 100%; height: 250px; object-fit: cover; border-radius: 15px; margin-bottom: 1.5rem;">`;
                    } else {
                        serviceImage = `<div style="width: 100%; height: 250px; background: linear-gradient(135deg, var(--primary), #7B5DC9); display: flex; align-items: center; justify-content: center; border-radius: 15px; margin-bottom: 1.5rem;"><i class="fas fa-spa" style="font-size: 4rem; color: white; opacity: 0.8;"></i></div>`;
                    }
                    
                    content.innerHTML = `
                        <div style="padding: 0;">
                            ${serviceImage}
                            
                            <h2 style="margin-bottom: 1rem; color: var(--dark); font-size: 1.8rem;">${service.name}</h2>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--light);">
                                <div>
                                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 0.3rem;">Price</p>
                                    <h3 style="color: var(--primary); font-size: 1.8rem; font-weight: 700; margin: 0;">$${parseFloat(service.price).toFixed(2)}</h3>
                                </div>
                                <div>
                                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 0.3rem;">Duration</p>
                                    <h3 style="color: var(--dark); font-size: 1.5rem; font-weight: 600; margin: 0;">${service.duration} <span style="font-size: 0.9rem; font-weight: 400;">min</span></h3>
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 1.5rem;">
                                <h3 style="margin-bottom: 0.8rem; color: var(--dark); font-size: 1.1rem;">Description</h3>
                                <p style="color: var(--gray); line-height: 1.8; margin: 0;">${service.description}</p>
                            </div>
                            
                            <div style="background: var(--light); padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem;">
                                <p style="color: var(--gray); margin: 0; font-size: 0.95rem;">
                                    <strong>Category:</strong> ${service.category.charAt(0).toUpperCase() + service.category.slice(1)}
                                </p>
                            </div>
                            
                            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <a href="booking.php?service=${serviceId}" 
                                   style="background: linear-gradient(135deg, var(--primary), #7B5DC9); color: white; padding: 1rem 1.5rem; border-radius: 50px; text-decoration: none; font-weight: 600; flex: 1; text-align: center; min-width: 160px; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(123, 93, 201, 0.4);">
                                    <i class="fas fa-calendar-check"></i> Book Now
                                </a>
                                <button onclick="closeServiceDetails()" 
                                        style="background: white; color: var(--primary); padding: 1rem 1.5rem; border: 2px solid var(--primary); border-radius: 50px; cursor: pointer; font-weight: 600; min-width: 120px; transition: all 0.3s ease;">
                                    Close
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    content.innerHTML = `
                        <div style="text-align: center; padding: 2rem;">
                            <p style="color: var(--gray);">Unable to load service details. Please try again.</p>
                            <button onclick="closeServiceDetails()" style="background: var(--primary); color: white; padding: 0.8rem 1.5rem; border-radius: 50px; border: none; cursor: pointer; margin-top: 1rem;">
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
                        <p style="color: var(--gray);">Error loading service details. Please try again.</p>
                        <button onclick="closeServiceDetails()" style="background: var(--primary); color: white; padding: 0.8rem 1.5rem; border-radius: 50px; border: none; cursor: pointer; margin-top: 1rem;">
                            Close
                        </button>
                    </div>
                `;
            });
    }
    
    function closeServiceDetails() {
        const modal = document.getElementById('serviceDetailsModal');
        if (modal) modal.style.display = 'none';
    }
    
    // Modal background click
    const modal = document.getElementById('serviceDetailsModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeServiceDetails();
        });
    }
</script>

<?php
require_once 'includes/footer.php';
?>