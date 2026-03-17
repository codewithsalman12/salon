# Quick Reference: Responsive & Animation Examples

## 🎨 Animation Classes - Quick Reference

### Basic Animations

```html
<!-- Fade in -->
<div class="fade-in">Content fades in smoothly</div>

<!-- Slide up -->
<div class="slide-up">Content slides up into view</div>

<!-- Slide from left -->
<div class="slide-in-left">Content slides from left</div>

<!-- Slide from right -->
<div class="slide-in-right">Content slides from right</div>

<!-- Scale in -->
<div class="scale-in">Content grows into view</div>
```

### Infinite/Loop Animations

```html
<!-- Floating effect -->
<div class="float">Continuously floats up and down</div>

<!-- Pulsing effect -->
<div class="pulse">Continuously pulses</div>

<!-- Glowing effect -->
<div class="glow">Glows with soft animation</div>

<!-- Bouncing effect -->
<div class="bounce">Bounces up and down</div>
```

### With Animation Delays

```html
<!-- Staggered animation delays -->
<div class="slide-up animate-delay-1">First item</div>
<div class="slide-up animate-delay-2">Second item</div>
<div class="slide-up animate-delay-3">Third item</div>
<div class="slide-up animate-delay-4">Fourth item</div>
<div class="slide-up animate-delay-5">Fifth item</div>
```

## 📱 Responsive Classes - Quick Reference

### Responsive Typography

```html
<!-- Fluid heading that scales with viewport -->
<h1 style="font-size: clamp(1.5rem, 5vw, 2.5rem);">Responsive Heading</h1>

<!-- Subheading -->
<h2 style="font-size: clamp(1.3rem, 4vw, 1.8rem);">Responsive Subheading</h2>

<!-- Paragraph -->
<p style="font-size: clamp(0.95rem, 2vw, 1.1rem);">Responsive paragraph text</p>
```

### Hide/Show by Device

```html
<!-- Hide on mobile, show on tablet/desktop -->
<div class="hide-mobile">Desktop content only</div>

<!-- Show on mobile, hide on tablet/desktop -->
<div class="show-mobile">Mobile content only</div>
```

### Responsive Grid

```html
<!-- Auto-fit grid that adjusts columns -->
<div class="grid-auto-fit">
  <div>Card 1</div>
  <div>Card 2</div>
  <div>Card 3</div>
  <div>Card 4</div>
</div>
```

## 🎯 Common Patterns

### Animated Service Card

```html
<div
  class="service-card"
  style="background: white; 
             border-radius: 20px; 
             overflow: hidden; 
             box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); 
             animation: slideUp 0.6s ease-out;"
>
  <img
    src="service.jpg"
    alt="Service"
    style="width: 100%; 
                 height: 200px; 
                 object-fit: cover; 
                 transition: transform 0.5s ease;"
  />
  <div style="padding: 1.5rem;">
    <h3>Service Name</h3>
    <p>Service description</p>
  </div>
</div>
```

### Animated Stylist Card

```html
<div
  class="stylist-card"
  style="background: white; 
             border-radius: 20px; 
             overflow: hidden; 
             box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); 
             animation: slideUp 0.6s ease-out;"
>
  <img
    src="stylist.jpg"
    alt="Stylist"
    style="width: 100%; 
                 height: 250px; 
                 object-fit: cover; 
                 transition: all 0.6s ease;"
  />
  <div style="padding: 1.5rem; text-align: center;">
    <h3 class="stylist-name">Stylist Name</h3>
    <p class="stylist-spec">Specialization</p>
    <p class="stylist-bio">Bio text</p>
  </div>
</div>
```

### Responsive Hero Section

```html
<section
  class="hero"
  style="min-height: 70vh; 
                 background: linear-gradient(...); 
                 padding: 8rem 1rem 2rem;"
>
  <div class="hero-content" style="animation: slideUp 0.8s ease-out;">
    <h1 style="animation: slideInLeft 0.8s ease-out;">Your Title</h1>
    <p style="animation: fadeIn 1.2s ease-out;">Your description</p>
  </div>
</section>
```

### Responsive Booking Form

```html
<form
  style="display: grid; 
             gap: 1.5rem;"
>
  <div>
    <label>Full Name *</label>
    <input
      type="text"
      required
      style="width: 100%; 
                       padding: 0.8rem; 
                       border: 1px solid #dee2e6; 
                       border-radius: 8px; 
                       transition: all 0.3s ease;"
    />
  </div>

  <div
    style="display: grid; 
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
                gap: 1rem;"
  >
    <input type="email" placeholder="Email" required />
    <input type="tel" placeholder="Phone" required />
  </div>

  <select
    required
    style="width: 100%; 
                   padding: 0.8rem; 
                   border: 1px solid #dee2e6; 
                   border-radius: 8px;"
  >
    <option>Select Service</option>
  </select>
</form>
```

### Mobile Navigation

```html
<header class="header" style="position: fixed; width: 100%; z-index: 1000;">
  <div
    class="header-container"
    style="display: flex; 
                 justify-content: space-between; 
                 align-items: center;"
  >
    <a href="/" class="logo">Logo</a>

    <!-- Hamburger Menu -->
    <button
      class="mobile-menu-btn"
      id="mobileMenuBtn"
      style="display: none; 
                       background: none; 
                       border: none; 
                       cursor: pointer;"
    >
      <i class="fas fa-bars"></i>
    </button>

    <!-- Navigation -->
    <nav>
      <ul class="nav-links" id="navLinks">
        <li><a href="#">Home</a></li>
        <li><a href="#">Services</a></li>
        <li><a href="#">Book</a></li>
      </ul>
    </nav>
  </div>
</header>
```

## 🔄 Hover Effects

### Card Lift on Hover

```css
.service-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 25px 50px rgba(138, 111, 223, 0.2);
}
```

### Button Hover Effects

```css
.btn-book:hover {
  transform: translateY(-3px);
  box-shadow: 0 15px 30px rgba(138, 111, 223, 0.4);
}
```

### Image Zoom on Hover

```css
.stylist-card img:hover {
  transform: scale(1.15) brightness(1.1);
}
```

### Link Underline Animation

```css
.nav-links a::after {
  content: "";
  position: absolute;
  bottom: 0;
  left: 0;
  width: 0;
  height: 2px;
  background: var(--primary);
  transition: var(--transition);
}

.nav-links a:hover::after {
  width: 100%;
}
```

## 📊 Breakpoint Reference

### Mobile (≤ 480px)

```css
@media (max-width: 480px) {
  /* Single column layouts */
  /* Hamburger menu visible */
  /* Reduced padding */
  /* Smaller fonts */
  /* Flexible sizing */
}
```

### Tablet (481px - 768px)

```css
@media (min-width: 481px) and (max-width: 768px) {
  /* 2-3 column layouts */
  /* Medium padding */
  /* Medium fonts */
  /* Improved spacing */
}
```

### Desktop (769px - 1024px)

```css
@media (min-width: 769px) and (max-width: 1024px) {
  /* Multi-column layouts */
  /* Standard padding */
  /* Standard fonts */
}
```

### Large Desktop (≥ 1025px)

```css
@media (min-width: 1025px) {
  /* Full layouts */
  /* Maximum spacing */
  /* Optimized fonts */
}
```

## 🎬 Animation Timing

| Animation     | Duration | Timing      | Use Case            |
| ------------- | -------- | ----------- | ------------------- |
| fade-in       | 0.6s     | ease-in-out | Subtle transitions  |
| slide-up      | 0.7s     | ease-out    | Entrance effects    |
| slide-in-left | 0.7s     | ease-out    | Directional reveals |
| scale-in      | 0.6s     | ease-out    | Growth effects      |
| float         | 3s       | ease-in-out | Continuous motion   |
| pulse         | 2s       | ease-in-out | Attention grabber   |
| glow          | 2s       | ease-in-out | Emphasis effect     |

## ✨ Color Variables

```css
--primary: #8a6fdf; /* Main purple */
--secondary: #ff8a8c; /* Pink/red */
--accent: #ffd166; /* Yellow/gold */
--dark: #2d3047; /* Dark gray */
--light: #f8f9fa; /* Light gray */
--gray: #6c757d; /* Medium gray */
```

## 📝 Typography Scale

```css
h1 {
  font-size: clamp(1.75rem, 5vw, 2.5rem);
}
h2 {
  font-size: clamp(1.5rem, 4vw, 2rem);
}
h3 {
  font-size: clamp(1.2rem, 3vw, 1.5rem);
}
p {
  font-size: clamp(0.95rem, 2vw, 1.1rem);
}
```

## 🚀 Performance Tips

1. **Use GPU-accelerated properties**: `transform`, `opacity`
2. **Avoid animating**: `width`, `height`, `left`, `top`
3. **Debounce scroll events**: Use Intersection Observer
4. **Optimize images**: Compress and use proper formats
5. **Use CSS animations**: Lighter than JavaScript
6. **Test on mobile**: Use throttling in DevTools

---

## Need More?

- See `RESPONSIVE_DESIGN_GUIDE.md` for detailed documentation
- See `IMPLEMENTATION_SUMMARY.md` for what was changed
- Check actual page source for more examples

**Happy coding! 🎨✨**
