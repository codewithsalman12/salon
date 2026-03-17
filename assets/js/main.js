// Luxury Salon Management System - Main JavaScript File
// Public Website Functionality

document.addEventListener("DOMContentLoaded", function () {
  // Mobile Menu Toggle
  const mobileMenuBtn = document.getElementById("mobileMenuBtn");
  const navLinks = document.getElementById("navLinks");

  if (mobileMenuBtn && navLinks) {
    mobileMenuBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      navLinks.classList.toggle("active");
      this.classList.toggle("active");
    });

    // Close mobile menu when clicking on links
    navLinks.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", function () {
        navLinks.classList.remove("active");
        mobileMenuBtn.classList.remove("active");
      });
    });

    // Close mobile menu when clicking outside
    document.addEventListener("click", function (event) {
      if (
        !mobileMenuBtn.contains(event.target) &&
        !navLinks.contains(event.target)
      ) {
        navLinks.classList.remove("active");
        mobileMenuBtn.classList.remove("active");
      }
    });
  }

  // Smooth Scrolling for Anchor Links
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const targetId = this.getAttribute("href");
      if (targetId === "#") return;

      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        const headerHeight =
          document.querySelector(".header")?.offsetHeight || 0;
        const targetPosition =
          targetElement.getBoundingClientRect().top +
          window.pageYOffset -
          headerHeight;

        window.scrollTo({
          top: targetPosition,
          behavior: "smooth",
        });

        // Close mobile menu after clicking
        if (navLinks) {
          navLinks.classList.remove("active");
          if (mobileMenuBtn) mobileMenuBtn.classList.remove("active");
        }
      }
    });
  });

  // Intersection Observer for scroll animations
  initScrollAnimations();

  // Service Filtering
  const categoryFilters = document.querySelectorAll(".category-filter");
  if (categoryFilters.length > 0) {
    categoryFilters.forEach((filter) => {
      filter.addEventListener("click", function () {
        const category = this.dataset.category;

        // Update active filter
        categoryFilters.forEach((f) => f.classList.remove("active"));
        this.classList.add("active");

        // Filter service cards
        const serviceCards = document.querySelectorAll(
          ".service-card, .stylist-card"
        );
        serviceCards.forEach((card) => {
          if (category === "all" || card.dataset.category === category) {
            card.style.display = "block";
            setTimeout(() => {
              card.style.opacity = "1";
              card.style.transform = "translateY(0)";
            }, 10);
          } else {
            card.style.opacity = "0";
            card.style.transform = "translateY(20px)";
            setTimeout(() => {
              card.style.display = "none";
            }, 300);
          }
        });
      });
    });
  }

  // Booking Form Validation
  const bookingForm = document.getElementById("bookingForm");
  if (bookingForm) {
    bookingForm.addEventListener("submit", function (e) {
      const requiredFields = this.querySelectorAll("[required]");
      let isValid = true;

      requiredFields.forEach((field) => {
        if (!field.value.trim()) {
          isValid = false;
          field.style.borderColor = "#dc3545";

          // Add error message
          let errorMsg = field.nextElementSibling;
          if (!errorMsg || !errorMsg.classList.contains("error-message")) {
            errorMsg = document.createElement("div");
            errorMsg.className = "error-message";
            errorMsg.style.color = "#dc3545";
            errorMsg.style.fontSize = "0.875rem";
            errorMsg.style.marginTop = "0.25rem";
            errorMsg.textContent = "This field is required";
            field.parentNode.appendChild(errorMsg);
          }
        } else {
          field.style.borderColor = "#dee2e6";
          const errorMsg = field.nextElementSibling;
          if (errorMsg && errorMsg.classList.contains("error-message")) {
            errorMsg.remove();
          }
        }
      });

      // Date validation
      const dateInput = document.getElementById("dateInput");
      if (dateInput) {
        const selectedDate = new Date(dateInput.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (selectedDate < today) {
          isValid = false;
          alert("Please select a future date.");
          dateInput.focus();
        }
      }

      if (!isValid) {
        e.preventDefault();
        // Scroll to first error
        const firstError = this.querySelector("[required]:invalid");
        if (firstError) {
          firstError.scrollIntoView({ behavior: "smooth", block: "center" });
          firstError.focus();
        }
      }
    });
  }

  // Contact Form Validation
  const contactForm = document.getElementById("contactForm");
  if (contactForm) {
    contactForm.addEventListener("submit", function (e) {
      const emailInput = this.querySelector('input[type="email"]');
      const messageInput = this.querySelector('textarea[name="message"]');

      if (emailInput && !isValidEmail(emailInput.value)) {
        e.preventDefault();
        alert("Please enter a valid email address.");
        emailInput.focus();
        return;
      }

      if (messageInput && messageInput.value.trim().length < 10) {
        e.preventDefault();
        alert("Please enter a message with at least 10 characters.");
        messageInput.focus();
      }
    });
  }

  // Image Gallery/Modal Functionality
  const modalTriggers = document.querySelectorAll("[data-modal]");
  modalTriggers.forEach((trigger) => {
    trigger.addEventListener("click", function () {
      const modalId = this.dataset.modal;
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.style.display = "flex";
        document.body.style.overflow = "hidden";
      }
    });
  });

  // Close modals
  const closeButtons = document.querySelectorAll(
    ".modal-close, .modal-overlay"
  );
  closeButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const modal =
        this.closest(".modal") ||
        document.querySelector('.modal[style*="display: flex"]');
      if (modal) {
        modal.style.display = "none";
        document.body.style.overflow = "auto";
      }
    });
  });

  // Close modal with Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      const openModal = document.querySelector(
        '.modal[style*="display: flex"]'
      );
      if (openModal) {
        openModal.style.display = "none";
        document.body.style.overflow = "auto";
      }
    }
  });

  // Back to Top Button
  const backToTop = document.getElementById("backToTop");
  if (backToTop) {
    window.addEventListener("scroll", function () {
      if (window.pageYOffset > 300) {
        backToTop.style.opacity = "1";
        backToTop.style.visibility = "visible";
      } else {
        backToTop.style.opacity = "0";
        backToTop.style.visibility = "hidden";
      }
    });

    backToTop.addEventListener("click", function () {
      window.scrollTo({
        top: 0,
        behavior: "smooth",
      });
    });
  }

  // Counter Animation (for stats on About page)
  const counters = document.querySelectorAll(".counter");
  if (counters.length > 0) {
    const observerOptions = {
      threshold: 0.5,
      rootMargin: "0px 0px -50px 0px",
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const counter = entry.target;
          const target = parseInt(counter.dataset.target);
          const duration = parseInt(counter.dataset.duration) || 2000;
          const increment = target / (duration / 16); // 60fps
          let current = 0;

          const updateCounter = () => {
            current += increment;
            if (current >= target) {
              counter.textContent = target + "+";
              return;
            }
            counter.textContent = Math.floor(current) + "+";
            requestAnimationFrame(updateCounter);
          };

          updateCounter();
          observer.unobserve(counter);
        }
      });
    }, observerOptions);

    counters.forEach((counter) => observer.observe(counter));
  }

  // Form Field Enhancement
  enhanceFormFields();

  // Initialize any image lazy loading
  initLazyLoading();
});

// Initialize Scroll Animations
function initScrollAnimations() {
  const observerOptions = {
    threshold: 0.1,
    rootMargin: "0px 0px -100px 0px",
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        // Add animation class
        entry.target.classList.add("slide-up");
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  // Observe all cards, sections and elements that need animation
  const elementsToAnimate = document.querySelectorAll(
    '.service-card, .stylist-card, .card, section > div > div[style*="grid"], .btn-book'
  );

  elementsToAnimate.forEach((el) => {
    if (!el.classList.contains("slide-up")) {
      observer.observe(el);
    }
  });
}

// Utility Functions
function isValidEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

function formatPhoneNumber(phone) {
  return phone.replace(/(\d{3})(\d{3})(\d{4})/, "($1) $2-$3");
}

function enhanceFormFields() {
  // Add focus styles to form fields
  const formControls = document.querySelectorAll(
    ".form-control, select, textarea"
  );
  formControls.forEach((control) => {
    control.addEventListener("focus", function () {
      this.parentElement.classList.add("focused");
    });

    control.addEventListener("blur", function () {
      if (!this.value) {
        this.parentElement.classList.remove("focused");
      }
    });

    // Auto-format phone numbers
    if (control.type === "tel") {
      control.addEventListener("input", function (e) {
        let value = e.target.value.replace(/\D/g, "");
        if (value.length > 10) value = value.substring(0, 10);

        if (value.length >= 6) {
          value = value.replace(/(\d{3})(\d{3})(\d{4})/, "($1) $2-$3");
        } else if (value.length >= 3) {
          value = value.replace(/(\d{3})(\d{0,3})/, "($1) $2");
        }

        e.target.value = value;
      });
    }
  });
}

function initLazyLoading() {
  if ("IntersectionObserver" in window) {
    const lazyImages = document.querySelectorAll("img[data-src]");

    const imageObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const img = entry.target;
          img.src = img.dataset.src;
          if (img.dataset.srcset) img.srcset = img.dataset.srcset;
          img.classList.remove("lazy");
          imageObserver.unobserve(img);
        }
      });
    });

    lazyImages.forEach((img) => imageObserver.observe(img));
  }
}

// AJAX Helper Functions
function ajaxRequest(url, options = {}) {
  const defaults = {
    method: "GET",
    data: null,
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
      "X-Requested-With": "XMLHttpRequest",
    },
  };

  const config = { ...defaults, ...options };

  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open(config.method, url);

    // Set headers
    Object.keys(config.headers).forEach((key) => {
      xhr.setRequestHeader(key, config.headers[key]);
    });

    xhr.onload = function () {
      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          const response = JSON.parse(xhr.responseText);
          resolve(response);
        } catch (e) {
          resolve(xhr.responseText);
        }
      } else {
        reject(new Error(`Request failed with status ${xhr.status}`));
      }
    };

    xhr.onerror = function () {
      reject(new Error("Network error"));
    };

    xhr.send(config.data);
  });
}

// Toast Notification System
function showToast(message, type = "success", duration = 3000) {
  const toast = document.createElement("div");
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${
              type === "success"
                ? "check-circle"
                : type === "error"
                ? "exclamation-circle"
                : "info-circle"
            }"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close">&times;</button>
    `;

  document.body.appendChild(toast);

  // Add styles if not already present
  if (!document.querySelector("#toast-styles")) {
    const styles = document.createElement("style");
    styles.id = "toast-styles";
    styles.textContent = `
            .toast {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                border-radius: 8px;
                padding: 1rem 1.5rem;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-width: 300px;
                max-width: 400px;
                z-index: 9999;
                transform: translateX(120%);
                transition: transform 0.3s ease;
                border-left: 4px solid #28a745;
            }
            .toast-success { border-left-color: #28a745; }
            .toast-error { border-left-color: #dc3545; }
            .toast-warning { border-left-color: #ffc107; }
            .toast-info { border-left-color: #17a2b8; }
            .toast.show { transform: translateX(0); }
            .toast-content {
                display: flex;
                align-items: center;
                gap: 0.75rem;
            }
            .toast-close {
                background: none;
                border: none;
                font-size: 1.5rem;
                cursor: pointer;
                color: #6c757d;
                margin-left: 1rem;
            }
        `;
    document.head.appendChild(styles);
  }

  // Show toast
  setTimeout(() => toast.classList.add("show"), 10);

  // Auto-remove
  const autoRemove = setTimeout(() => {
    toast.classList.remove("show");
    setTimeout(() => toast.remove(), 300);
  }, duration);

  // Close button
  toast.querySelector(".toast-close").addEventListener("click", () => {
    clearTimeout(autoRemove);
    toast.classList.remove("show");
    setTimeout(() => toast.remove(), 300);
  });
}

// Export for use in other files
if (typeof module !== "undefined" && module.exports) {
  module.exports = {
    isValidEmail,
    formatPhoneNumber,
    ajaxRequest,
    showToast,
  };
}
