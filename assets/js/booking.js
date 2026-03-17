// Luxury Salon Booking System JavaScript

document.addEventListener("DOMContentLoaded", function () {
  // Initialize booking system
  initBookingSystem();

  // Service selection and price calculation
  initServiceCalculator();

  // Date and time selection
  initDateTimePicker();

  // Stylist availability checking
  initAvailabilityChecker();

  // Form submission handling
  initBookingSubmission();

  // Customer information management
  initCustomerInfo();
});

// Initialize Booking System
function initBookingSystem() {
  console.log("Booking system initialized");

  // Check for URL parameters (for direct booking links)
  const urlParams = new URLSearchParams(window.location.search);
  const serviceId = urlParams.get("service");
  const stylistId = urlParams.get("stylist");
  const customerId = urlParams.get("customer_id");

  if (serviceId) {
    document.getElementById("serviceSelect").value = serviceId;
    updateServiceInfo(serviceId);
  }

  if (stylistId) {
    document.getElementById("stylistSelect").value = stylistId;
  }

  if (customerId) {
    loadCustomerInfo(customerId);
  }

  // Initialize tooltips
  initBookingTooltips();
}

// Service Calculator
function initServiceCalculator() {
  const serviceSelect = document.getElementById("serviceSelect");
  const durationElement = document.getElementById("durationText");
  const priceElement = document.getElementById("totalPrice");

  if (serviceSelect) {
    serviceSelect.addEventListener("change", function () {
      const selectedOption = this.options[this.selectedIndex];
      const price = selectedOption.dataset.price || 0;
      const duration = selectedOption.dataset.duration || 0;

      if (priceElement) {
        priceElement.textContent = `$${parseFloat(price).toFixed(2)}`;
      }

      if (durationElement) {
        durationElement.textContent = `Duration: ${duration} min`;
      }

      // Update available time slots based on service duration
      updateAvailableTimeSlots(duration);

      // Check stylist availability for this service
      checkStylistAvailability();
    });

    // Trigger change event on load if a service is selected
    if (serviceSelect.value) {
      serviceSelect.dispatchEvent(new Event("change"));
    }
  }

  // Add-ons or extras calculator
  const addons = document.querySelectorAll(".addon-checkbox");
  addons.forEach((addon) => {
    addon.addEventListener("change", updateTotalPrice);
  });
}

function updateTotalPrice() {
  const basePrice = parseFloat(
    document.getElementById("serviceSelect").selectedOptions[0]?.dataset
      .price || 0
  );
  let total = basePrice;

  document.querySelectorAll(".addon-checkbox:checked").forEach((checkbox) => {
    total += parseFloat(checkbox.dataset.price || 0);
  });

  const priceElement = document.getElementById("totalPrice");
  if (priceElement) {
    priceElement.textContent = `$${total.toFixed(2)}`;
  }
}

// Date and Time Picker
function initDateTimePicker() {
  const dateInput = document.getElementById("dateInput");
  const timeSelect = document.getElementById("timeSelect");

  if (dateInput) {
    // Set minimum date to tomorrow
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    dateInput.min = tomorrow.toISOString().split("T")[0];

    // Set default date to tomorrow
    if (!dateInput.value) {
      dateInput.value = tomorrow.toISOString().split("T")[0];
    }

    dateInput.addEventListener("change", function () {
      // Generate time slots for selected date
      generateTimeSlots();

      // Check availability for selected date
      checkDateAvailability(this.value);
    });

    // Generate time slots on page load
    generateTimeSlots();
  }

  if (timeSelect) {
    timeSelect.addEventListener("change", function () {
      // Check availability for selected time
      checkTimeAvailability(this.value);
    });
  }
}

function generateTimeSlots() {
  const timeSelect = document.getElementById("timeSelect");
  if (!timeSelect) return;

  // Clear existing options (keep the first "Select Time" option)
  while (timeSelect.options.length > 1) {
    timeSelect.remove(1);
  }

  const serviceDuration = parseInt(
    document.getElementById("serviceSelect").selectedOptions[0]?.dataset
      .duration || 60
  );
  const dateInput = document.getElementById("dateInput");
  const selectedDate = dateInput ? new Date(dateInput.value) : new Date();

  // Salon operating hours
  const openingHour = 9; // 9:00 AM
  const closingHour = 20; // 8:00 PM
  const slotInterval = 30; // 30 minutes

  // Generate time slots
  for (let hour = openingHour; hour < closingHour; hour++) {
    for (let minute = 0; minute < 60; minute += slotInterval) {
      // Calculate end time
      const endTime = new Date(selectedDate);
      endTime.setHours(hour, minute + serviceDuration);

      // Check if appointment would end after closing
      if (
        endTime.getHours() >= closingHour ||
        (endTime.getHours() === closingHour - 1 && endTime.getMinutes() > 0)
      ) {
        continue; // Skip this slot
      }

      const timeValue = `${hour.toString().padStart(2, "0")}:${minute
        .toString()
        .padStart(2, "0")}:00`;
      const displayHour = hour > 12 ? hour - 12 : hour;
      if (displayHour === 0) displayHour = 12;
      const period = hour >= 12 ? "PM" : "AM";
      const displayTime = `${displayHour}:${minute
        .toString()
        .padStart(2, "0")} ${period}`;

      const option = document.createElement("option");
      option.value = timeValue;
      option.textContent = displayTime;

      // Add data attributes for easy access
      option.dataset.hour = hour;
      option.dataset.minute = minute;

      timeSelect.appendChild(option);
    }
  }

  // Mark unavailable time slots
  markUnavailableSlots();
}

async function markUnavailableSlots() {
  const dateInput = document.getElementById("dateInput");
  const timeSelect = document.getElementById("timeSelect");
  const stylistSelect = document.getElementById("stylistSelect");

  if (!dateInput || !timeSelect) return;

  const selectedDate = dateInput.value;
  const stylistId = stylistSelect ? stylistSelect.value : null;
  const serviceDuration = parseInt(
    document.getElementById("serviceSelect").selectedOptions[0]?.dataset
      .duration || 60
  );

  try {
    // Simulate API call to get booked slots
    const response = await fetch(
      `/api/availability?date=${selectedDate}&stylist_id=${stylistId}&duration=${serviceDuration}`
    );
    const bookedSlots = await response.json();

    // Mark unavailable slots
    Array.from(timeSelect.options).forEach((option) => {
      if (option.value) {
        const [hour, minute] = option.value.split(":").map(Number);
        const isBooked = bookedSlots.some((slot) => {
          const [slotHour, slotMinute] = slot.time.split(":").map(Number);
          return slotHour === hour && slotMinute === minute;
        });

        if (isBooked) {
          option.disabled = true;
          option.textContent += " (Booked)";
          option.style.color = "#dc3545";
        } else {
          option.disabled = false;
          option.style.color = "";
        }
      }
    });
  } catch (error) {
    console.error("Failed to fetch availability:", error);
  }
}

// Availability Checking
function initAvailabilityChecker() {
  const stylistSelect = document.getElementById("stylistSelect");
  if (stylistSelect) {
    stylistSelect.addEventListener("change", checkStylistAvailability);
  }
}

async function checkStylistAvailability() {
  const dateInput = document.getElementById("dateInput");
  const timeSelect = document.getElementById("timeSelect");
  const stylistSelect = document.getElementById("stylistSelect");

  if (
    !stylistSelect ||
    !stylistSelect.value ||
    !dateInput ||
    !dateInput.value
  ) {
    return;
  }

  const availabilityIndicator = document.getElementById(
    "availabilityIndicator"
  );
  if (!availabilityIndicator) return;

  // Show loading
  availabilityIndicator.innerHTML =
    '<i class="fas fa-spinner fa-spin"></i> Checking availability...';
  availabilityIndicator.style.color = "#6c757d";

  try {
    // Simulate API call
    await new Promise((resolve) => setTimeout(resolve, 500));

    // For demo purposes, assume stylist is available
    availabilityIndicator.innerHTML =
      '<i class="fas fa-check-circle"></i> Stylist is available';
    availabilityIndicator.style.color = "#28a745";

    // Update time slots
    generateTimeSlots();
  } catch (error) {
    availabilityIndicator.innerHTML =
      '<i class="fas fa-exclamation-circle"></i> Unable to check availability';
    availabilityIndicator.style.color = "#dc3545";
  }
}

async function checkDateAvailability(date) {
  const availabilityIndicator = document.getElementById("dateAvailability");
  if (!availabilityIndicator) return;

  availabilityIndicator.innerHTML =
    '<i class="fas fa-spinner fa-spin"></i> Checking date availability...';

  try {
    // Simulate API call
    await new Promise((resolve) => setTimeout(resolve, 300));

    // Check if date is fully booked
    const isFullyBooked = false; // This would come from API

    if (isFullyBooked) {
      availabilityIndicator.innerHTML =
        '<i class="fas fa-times-circle"></i> This date is fully booked';
      availabilityIndicator.style.color = "#dc3545";
    } else {
      availabilityIndicator.innerHTML =
        '<i class="fas fa-check-circle"></i> Date is available';
      availabilityIndicator.style.color = "#28a745";
    }
  } catch (error) {
    availabilityIndicator.innerHTML =
      '<i class="fas fa-exclamation-circle"></i> Unable to check availability';
    availabilityIndicator.style.color = "#dc3545";
  }
}

function checkTimeAvailability(time) {
  const timeAvailability = document.getElementById("timeAvailability");
  if (!timeAvailability) return;

  const option = document.querySelector(`#timeSelect option[value="${time}"]`);

  if (option && option.disabled) {
    timeAvailability.innerHTML =
      '<i class="fas fa-times-circle"></i> This time slot is booked';
    timeAvailability.style.color = "#dc3545";
  } else if (time) {
    timeAvailability.innerHTML =
      '<i class="fas fa-check-circle"></i> Time slot is available';
    timeAvailability.style.color = "#28a745";
  } else {
    timeAvailability.innerHTML = "";
  }
}

// Booking Submission
function initBookingSubmission() {
  const bookingForm = document.getElementById("bookingForm");
  if (!bookingForm) return;

  bookingForm.addEventListener("submit", async function (e) {
    e.preventDefault();

    // Validate form
    if (!validateBookingForm()) {
      return;
    }

    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML =
      '<i class="fas fa-spinner fa-spin"></i> Processing...';
    submitBtn.disabled = true;

    try {
      // Collect form data
      const formData = new FormData(this);
      const bookingData = Object.fromEntries(formData);

      // Add additional data
      bookingData.total_price = document
        .getElementById("totalPrice")
        .textContent.replace("$", "");
      bookingData.service_duration =
        document.getElementById(
          "serviceSelect"
        ).selectedOptions[0]?.dataset.duration;

      // Simulate API call
      const response = await submitBooking(bookingData);

      if (response.success) {
        // Show success message
        showBookingConfirmation(response);

        // Reset form
        this.reset();

        // Reset UI elements
        document.getElementById("totalPrice").textContent = "$0.00";
        document.getElementById("durationText").textContent = "Duration: 0 min";

        // Generate new time slots
        generateTimeSlots();
      } else {
        throw new Error(response.message || "Booking failed");
      }
    } catch (error) {
      // Show error message
      alert(`Booking failed: ${error.message}`);

      // Restore button
      submitBtn.innerHTML = originalText;
      submitBtn.disabled = false;
    }
  });
}

function validateBookingForm() {
  let isValid = true;
  const requiredFields = [
    "name",
    "email",
    "phone",
    "service_id",
    "date",
    "time",
  ];

  requiredFields.forEach((fieldName) => {
    const field = document.querySelector(`[name="${fieldName}"]`);
    if (field && !field.value.trim()) {
      isValid = false;
      highlightFieldError(field, "This field is required");
    } else if (field) {
      clearFieldError(field);

      // Email validation
      if (fieldName === "email" && !isValidEmail(field.value)) {
        isValid = false;
        highlightFieldError(field, "Please enter a valid email address");
      }

      // Phone validation
      if (fieldName === "phone") {
        const digits = field.value.replace(/\D/g, "");
        if (digits.length < 10) {
          isValid = false;
          highlightFieldError(field, "Please enter a valid phone number");
        }
      }
    }
  });

  return isValid;
}

function highlightFieldError(field, message) {
  field.style.borderColor = "#dc3545";

  // Add or update error message
  let errorElement = field.parentNode.querySelector(".field-error");
  if (!errorElement) {
    errorElement = document.createElement("div");
    errorElement.className = "field-error";
    errorElement.style.color = "#dc3545";
    errorElement.style.fontSize = "0.875rem";
    errorElement.style.marginTop = "0.25rem";
    field.parentNode.appendChild(errorElement);
  }

  errorElement.textContent = message;
}

function clearFieldError(field) {
  field.style.borderColor = "";
  const errorElement = field.parentNode.querySelector(".field-error");
  if (errorElement) {
    errorElement.remove();
  }
}

function isValidEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

async function submitBooking(bookingData) {
  // Simulate API call
  return new Promise((resolve) => {
    setTimeout(() => {
      resolve({
        success: true,
        booking_id: "BK" + Date.now(),
        message: "Booking confirmed successfully!",
        appointment_date: bookingData.date,
        appointment_time: bookingData.time,
        customer_name: bookingData.name,
        total_price: bookingData.total_price,
      });
    }, 1500);
  });
}

function showBookingConfirmation(response) {
  // Create confirmation modal
  const modal = document.createElement("div");
  modal.className = "booking-confirmation-modal";
  modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        padding: 20px;
    `;

  modal.innerHTML = `
        <div style="
            background: white;
            border-radius: 15px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        ">
            <div style="
                width: 80px;
                height: 80px;
                background: #28a745;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 1.5rem;
                color: white;
                font-size: 2.5rem;
            ">
                <i class="fas fa-check"></i>
            </div>
            
            <h2 style="margin-bottom: 1rem; color: #2D3047;">Booking Confirmed!</h2>
            <p style="color: #6c757d; margin-bottom: 1.5rem;">
                Thank you for booking with Luxury Salon. Your appointment has been scheduled.
            </p>
            
            <div style="
                background: #f8f9fa;
                border-radius: 10px;
                padding: 1.5rem;
                margin-bottom: 1.5rem;
                text-align: left;
            ">
                <h3 style="margin-bottom: 1rem; color: #2D3047; font-size: 1.1rem;">Appointment Details</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div><strong>Booking ID:</strong></div>
                    <div>${response.booking_id}</div>
                    
                    <div><strong>Date:</strong></div>
                    <div>${new Date(
                      response.appointment_date
                    ).toLocaleDateString("en-US", {
                      weekday: "long",
                      year: "numeric",
                      month: "long",
                      day: "numeric",
                    })}</div>
                    
                    <div><strong>Time:</strong></div>
                    <div>${formatTime(response.appointment_time)}</div>
                    
                    <div><strong>Customer:</strong></div>
                    <div>${response.customer_name}</div>
                    
                    <div><strong>Total:</strong></div>
                    <div>$${parseFloat(response.total_price).toFixed(2)}</div>
                </div>
            </div>
            
            <div style="margin-bottom: 1.5rem; color: #6c757d; font-size: 0.9rem;">
                <p>A confirmation email has been sent to your email address.</p>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <button id="printConfirmation" style="
                    background: #8A6FDF;
                    color: white;
                    border: none;
                    padding: 0.8rem 1.5rem;
                    border-radius: 8px;
                    cursor: pointer;
                    font-weight: 600;
                ">
                    <i class="fas fa-print"></i> Print
                </button>
                <button id="closeConfirmation" style="
                    background: #6c757d;
                    color: white;
                    border: none;
                    padding: 0.8rem 1.5rem;
                    border-radius: 8px;
                    cursor: pointer;
                    font-weight: 600;
                ">
                    Close
                </button>
            </div>
        </div>
    `;

  document.body.appendChild(modal);
  document.body.style.overflow = "hidden";

  // Add event listeners
  modal
    .querySelector("#printConfirmation")
    .addEventListener("click", function () {
      window.print();
    });

  modal
    .querySelector("#closeConfirmation")
    .addEventListener("click", function () {
      document.body.removeChild(modal);
      document.body.style.overflow = "auto";
    });

  // Close on escape key
  document.addEventListener("keydown", function closeOnEscape(e) {
    if (e.key === "Escape") {
      document.body.removeChild(modal);
      document.body.style.overflow = "auto";
      document.removeEventListener("keydown", closeOnEscape);
    }
  });
}

// Customer Information Management
function initCustomerInfo() {
  // Auto-fill customer info if returning customer
  const emailInput = document.querySelector('input[name="email"]');
  if (emailInput) {
    emailInput.addEventListener("blur", async function () {
      if (this.value && isValidEmail(this.value)) {
        await checkExistingCustomer(this.value);
      }
    });
  }

  // Save customer preferences to localStorage
  const formFields = document.querySelectorAll(
    "#bookingForm input, #bookingForm select"
  );
  formFields.forEach((field) => {
    field.addEventListener("change", function () {
      saveToLocalStorage(this.name, this.value);
    });

    // Load saved data
    const savedValue = loadFromLocalStorage(this.name);
    if (savedValue && !this.value) {
      this.value = savedValue;
    }
  });
}

async function checkExistingCustomer(email) {
  const nameInput = document.querySelector('input[name="name"]');
  const phoneInput = document.querySelector('input[name="phone"]');

  if (!nameInput || !phoneInput) return;

  try {
    // Simulate API call to check for existing customer
    const response = await fetch(
      `/api/customer?email=${encodeURIComponent(email)}`
    );
    const customer = await response.json();

    if (customer) {
      // Ask user if they want to auto-fill
      if (
        confirm(
          `Welcome back ${customer.name}! Would you like to auto-fill your information?`
        )
      ) {
        nameInput.value = customer.name;
        phoneInput.value = customer.phone;

        // Show success message
        showToast(
          "Welcome back! Your information has been auto-filled.",
          "success"
        );
      }
    }
  } catch (error) {
    // Silently fail - this is just a convenience feature
  }
}

function saveToLocalStorage(key, value) {
  try {
    const bookingData = JSON.parse(localStorage.getItem("bookingData") || "{}");
    bookingData[key] = value;
    localStorage.setItem("bookingData", JSON.stringify(bookingData));
  } catch (error) {
    console.error("Failed to save to localStorage:", error);
  }
}

function loadFromLocalStorage(key) {
  try {
    const bookingData = JSON.parse(localStorage.getItem("bookingData") || "{}");
    return bookingData[key];
  } catch (error) {
    console.error("Failed to load from localStorage:", error);
    return null;
  }
}

// Tooltips
function initBookingTooltips() {
  const tooltipElements = document.querySelectorAll("[data-tooltip]");

  tooltipElements.forEach((element) => {
    const tooltipText = element.dataset.tooltip;

    element.addEventListener("mouseenter", function (e) {
      const tooltip = document.createElement("div");
      tooltip.className = "booking-tooltip";
      tooltip.textContent = tooltipText;
      tooltip.style.cssText = `
                position: absolute;
                background: rgba(0,0,0,0.8);
                color: white;
                padding: 0.5rem 0.75rem;
                border-radius: 4px;
                font-size: 0.875rem;
                z-index: 1000;
                white-space: nowrap;
                pointer-events: none;
            `;

      document.body.appendChild(tooltip);

      // Position tooltip
      const rect = element.getBoundingClientRect();
      tooltip.style.left = `${
        rect.left + rect.width / 2 - tooltip.offsetWidth / 2
      }px`;
      tooltip.style.top = `${rect.top - tooltip.offsetHeight - 10}px`;

      element._tooltip = tooltip;
    });

    element.addEventListener("mouseleave", function () {
      if (this._tooltip) {
        this._tooltip.remove();
        delete this._tooltip;
      }
    });
  });
}

// Utility Functions
function formatTime(timeString) {
  const [hours, minutes] = timeString.split(":");
  const hour = parseInt(hours);
  const period = hour >= 12 ? "PM" : "AM";
  const displayHour = hour > 12 ? hour - 12 : hour;
  if (displayHour === 0) displayHour = 12;
  return `${displayHour}:${minutes} ${period}`;
}

function showToast(message, type = "success") {
  // Check if toast system exists from main.js
  if (typeof window.showToast === "function") {
    window.showToast(message, type);
    return;
  }

  // Fallback implementation
  const toast = document.createElement("div");
  toast.textContent = message;
  toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: ${type === "success" ? "#28a745" : "#dc3545"};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        z-index: 9999;
        animation: slideIn 0.3s ease;
    `;

  document.body.appendChild(toast);

  // Add animation keyframes
  if (!document.querySelector("#toast-animations")) {
    const style = document.createElement("style");
    style.id = "toast-animations";
    style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
    document.head.appendChild(style);
  }

  // Auto-remove after 3 seconds
  setTimeout(() => {
    toast.style.animation = "slideOut 0.3s ease";
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Export for module usage
if (typeof module !== "undefined" && module.exports) {
  module.exports = {
    initBookingSystem,
    initServiceCalculator,
    initDateTimePicker,
    initAvailabilityChecker,
    initBookingSubmission,
    initCustomerInfo,
    validateBookingForm,
    formatTime,
  };
}
