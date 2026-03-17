# PHPMailer Integration - Visual Documentation

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    Luxury Salon Booking System              │
└─────────────────────────────────────────────────────────────┘

                        ┌──────────────────┐
                        │ Customer Books   │
                        │  (Web Form)      │
                        └────────┬─────────┘
                                 │
                    ┌────────────▼────────────┐
                    │ Validate Input Data    │
                    └────────────┬────────────┘
                                 │
                    ┌────────────▼────────────┐
                    │ Create/Update Customer │
                    │ Record in Database     │
                    └────────────┬────────────┘
                                 │
                    ┌────────────▼────────────┐
                    │ Create Appointment     │
                    │ in Database            │
                    └────────────┬────────────┘
                                 │
        ┌────────────────────────┼────────────────────────┐
        │                        │                        │
        │          [NEW FEATURE - PHPMailer]              │
        │                        │                        │
        ▼                        ▼                        ▼
    ┌─────────┐          ┌──────────────┐         ┌──────────┐
    │ Get Appt│          │EmailManager  │         │ Get Admin│
    │ Details │          │   Class      │         │  Email   │
    └────┬────┘          └──────┬───────┘         └────┬─────┘
         │                      │                      │
         │                      │                      │
         └──────────┬───────────┴──────────┬───────────┘
                    │                      │
        ┌───────────▼─┐         ┌──────────▼────────┐
        │   Customer  │         │  Admin            │
        │ Confirmation│         │ Notification      │
        │   Template  │         │ Template          │
        └───────────┬─┘         └──────────┬────────┘
                    │                      │
        ┌───────────▼──────────────────────▼──────────┐
        │      PHPMailer / SMTP Connection            │
        │     (Secure SMTP with TLS/SSL)              │
        └───────────┬──────────────────────┬──────────┘
                    │                      │
        ┌───────────▼─┐         ┌──────────▼────────┐
        │   Gmail /   │         │   Gmail /          │
        │   SMTP      │         │   SMTP             │
        │   Server    │         │   Server           │
        └───────────┬─┘         └──────────┬────────┘
                    │                      │
        ┌───────────▼─┐         ┌──────────▼────────┐
        │  Customer   │         │     Admin          │
        │   Email     │         │     Email          │
        │   Inbox     │         │     Inbox          │
        └─────────────┘         └────────────────────┘

                    ▼
            Display Success Message
```

## Email Flow Diagram

```
CUSTOMER BOOKS APPOINTMENT
        │
        ├─ Validate Form Data
        ├─ Create Customer Record (if new)
        ├─ Create Appointment Record
        │
        └─► EMAIL SENDING PROCESS:
            │
            ├─► Load EmailManager Class
            │
            ├─► Send Customer Email:
            │   ├─ Connect to SMTP Server
            │   ├─ Authenticate with credentials
            │   ├─ Create HTML template
            │   ├─ Send to customer email
            │   └─ Log result
            │
            ├─► Send Admin Email:
            │   ├─ Connect to SMTP Server
            │   ├─ Authenticate with credentials
            │   ├─ Create HTML template
            │   ├─ Send to admin email
            │   └─ Log result
            │
            └─► Show Result to User:
                ├─ If success: "Email sent to..."
                └─ If fail: "Appointment created but..."
```

## File Structure

```
luxury_salon/
│
├── config/
│   ├── auth.php                    [Existing - Unchanged]
│   ├── db.php                      [Existing - Unchanged]
│   ├── functions.php               [Existing - Unchanged]
│   ├── email.php                   [NEW - Email Manager]
│   └── phpmailer/                  [NEW - PHPMailer files]
│       ├── PHPMailer.php           [Download & copy]
│       ├── SMTP.php                [Download & copy]
│       └── Exception.php           [Download & copy]
│
├── booking.php                     [Modified - Add email]
├── reception/
│   └── appointments.php            [Modified - Add email]
│
├── test-email.php                  [NEW - Test utility]
│
├── QUICK_START_EMAIL.md            [NEW - 5 min guide]
├── EMAIL_SETUP_GUIDE.md            [NEW - Full guide]
├── PHPMAILER_INSTALL.md            [NEW - Install ref]
├── PHPMAILER_IMPLEMENTATION.md     [NEW - Technical]
├── README_EMAIL_INTEGRATION.md     [NEW - Summary]
└── INSTALLATION_CHECKLIST.md       [NEW - Checklist]
```

## Data Flow

```
┌─────────────────────────────────────────────────────────────┐
│                    DATABASE OPERATIONS                      │
└─────────────────────────────────────────────────────────────┘

CUSTOMERS Table
├─ ID
├─ Name
├─ Email ──┐
├─ Phone   │
└─ ...     │
           │
APPOINTMENTS Table
├─ ID
├─ customer_id ◄──┘
├─ service_id ─┐
├─ stylist_id ─┼────► SERVICES Table
├─ date        │      ├─ ID
├─ time        │      ├─ Name
├─ duration    │      ├─ Price
├─ price ──────┴──────├─ Duration
├─ status             └─ ...
└─ ...
           │
           │ [Email Data]
           │
           ▼
┌─────────────────────────────────────────────────────────────┐
│                    EMAIL PROCESSING                         │
└─────────────────────────────────────────────────────────────┘

Appointment Data Collected:
├─ ID, Date, Time, Duration
├─ Service Name, Price
├─ Stylist Name
└─ Customer Email, Name

Templates Generated:
├─ Customer Confirmation (HTML)
└─ Admin Notification (HTML)

SMTP Transmission:
├─ Connect to Gmail/SMTP
├─ Authenticate
├─ Send Email
└─ Return Result
```

## Configuration Hierarchy

```
Email Manager
│
├─ SMTP Configuration
│  ├─ Server Host: smtp.gmail.com
│  ├─ Port: 587
│  ├─ Protocol: TLS
│  ├─ Username: your-email@gmail.com
│  └─ Password: app-password
│
├─ Email Addresses
│  ├─ Sender: noreply@luxurysalon.com
│  └─ Admin: admin@salon.com
│
├─ Email Functions
│  ├─ sendAppointmentConfirmation()
│  └─ sendAdminNotification()
│
├─ Email Templates
│  ├─ Customer Template (HTML)
│  └─ Admin Template (HTML)
│
└─ Error Handling
   ├─ Try/Catch blocks
   ├─ Error logging
   └─ User messages
```

## Integration Points

```
BOOKING.PHP
│
├─ Line 2: require_once 'config/email.php'
│
├─ Lines 85-100: Create Appointment
│
├─ Lines 102-135: NEW - Email Sending
│  ├─ Collect appointment data
│  ├─ Instantiate EmailManager
│  ├─ Send customer email
│  ├─ Send admin email
│  └─ Display result
│
└─ Line 150: Display success/error


RECEPTION/APPOINTMENTS.PHP
│
├─ Line 4: require_once 'config/email.php'
│
├─ Lines 50-75: Create Appointment
│
├─ Lines 95-130: NEW - Email Sending
│  ├─ Get customer info
│  ├─ Get service name
│  ├─ Get stylist name
│  ├─ Instantiate EmailManager
│  ├─ Send customer email
│  ├─ Send admin email
│  └─ Display result
│
└─ Display success message
```

## Email Template Structure

```
CUSTOMER CONFIRMATION EMAIL
├─ Header
│  ├─ Gradient background
│  └─ "Appointment Confirmed" message
│
├─ Content
│  ├─ Greeting
│  ├─ Appointment Details Box
│  │  ├─ Service
│  │  ├─ Date
│  │  ├─ Time
│  │  ├─ Stylist
│  │  ├─ Price
│  │  └─ Appointment ID
│  ├─ Important Information
│  │  ├─ Arrive early
│  │  ├─ Cancellation policy
│  │  └─ Bring ID
│  └─ Closing with contact info
│
└─ Footer
   ├─ Automated email notice
   └─ Copyright
```

## Security Flow

```
User Input
    │
    ├─ Input Validation ✓
    │
Booking Processing
    │
    ├─ Database Transaction ✓
    │
Email Processing
    │
    ├─ Data Sanitization ✓
    │
    ├─ SMTP Authentication ✓
    │
    ├─ TLS/SSL Encryption ✓
    │
    └─ Error Logging (no expose) ✓
```

## Sequence Diagram

```
CUSTOMER        BOOKING.PHP      DATABASE      EMAILMANAGER      SMTP SERVER
   │                 │               │               │                │
   ├─ Fill Form ────►│               │               │                │
   │                 │               │               │                │
   │                 ├─ Validate ───►│               │                │
   │                 │◄── OK ────────┤               │                │
   │                 │               │               │                │
   │                 ├─ Save Appt ──►│               │                │
   │                 │◄── ID ────────┤               │                │
   │                 │               │               │                │
   │                 ├──── Instantiate Email ──────►│                │
   │                 │               │               │                │
   │                 │               │               ├─ Connect ─────►│
   │                 │               │               │◄─ OK ─────────┤
   │                 │               │               │                │
   │                 │               │               ├─ Authenticate►│
   │                 │               │               │◄─ OK ─────────┤
   │                 │               │               │                │
   │                 │               │               ├─ Send Email ──►│
   │                 │               │               │◄─ OK ─────────┤
   │                 │               │               │                │
   │                 │◄──── Success ─────────────────┤                │
   │                 │                               │                │
   │◄─ Show Success ─┤                               │                │
   │                 │                               │                │
Check Email ────────►│ (Email arrives)               │                │
```

## Error Handling Flow

```
Email Attempt
    │
    ├─ Try to send
    │
    ├─► Success ──► Return Success
    │
    └─► Failure
        │
        ├─ Log Error Details ✓
        ├─ Catch Exception ✓
        ├─ Generate User Message ✓
        │
        └─► Return Error Message
            │
            └─ Display to User
                ("Email not sent, but appointment created")

Note: Appointment still created even if email fails!
```

---

**Visual documentation created to help understand the email integration architecture and flow.**
