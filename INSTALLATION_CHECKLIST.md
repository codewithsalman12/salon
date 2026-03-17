# PHPMailer Installation Checklist

Use this checklist to ensure proper installation and configuration.

## Pre-Installation

- [ ] Read: `QUICK_START_EMAIL.md` (5 minutes)
- [ ] Download: PHPMailer from GitHub
- [ ] Extract: ZIP file to a temporary location
- [ ] Have ready: Email account (Gmail recommended) with 2FA enabled

## Installation (Steps 1-3)

### Step 1: Create Directory

- [ ] Create folder: `config/phpmailer/`
  - Location: `c:\xampp\htdocs\luxury_salon\config\phpmailer\`

### Step 2: Copy PHPMailer Files

- [ ] Copy `src/PHPMailer.php` → `config/phpmailer/PHPMailer.php`
- [ ] Copy `src/SMTP.php` → `config/phpmailer/SMTP.php`
- [ ] Copy `src/Exception.php` → `config/phpmailer/Exception.php`
- [ ] Verify all 3 files exist in the folder

### Step 3: Verify Installation

- [ ] Check folder: `config/phpmailer/` contains 3 files
- [ ] File sizes should be:
  - PHPMailer.php: ~70+ KB
  - SMTP.php: ~30+ KB
  - Exception.php: ~5+ KB

## Configuration (Step 4)

### Option A: Gmail Setup

**Gmail Security Setup:**

- [ ] Go to: https://myaccount.google.com/security
- [ ] Enable "2-Step Verification"
- [ ] Wait for 2FA to be enabled

**Gmail App Password:**

- [ ] Go to: https://myaccount.google.com/apppasswords
- [ ] Select "Mail" from app dropdown
- [ ] Select "Windows Computer" from device
- [ ] Generate app password (you'll get a 16-character password)
- [ ] Copy the app password

**Update config/email.php:**

```
Line 28: private $smtpHost = 'smtp.gmail.com';
Line 29: private $smtpPort = 587;
Line 33: private $smtpUsername = '[YOUR_GMAIL_ADDRESS]';
Line 34: private $smtpPassword = '[YOUR_16_CHAR_APP_PASSWORD]';
```

- [ ] Edit `config/email.php`
- [ ] Update SMTP server: `smtp.gmail.com`
- [ ] Update port: `587`
- [ ] Update username: Your Gmail address
- [ ] Update password: Your app password (not main password!)
- [ ] Update sender email: `noreply@luxurysalon.com` or your email
- [ ] Update admin email: `admin@salon.com` or your admin email
- [ ] Save the file

### Option B: MailTrap Setup (Development)

**MailTrap Account:**

- [ ] Go to: https://mailtrap.io
- [ ] Sign up (free)
- [ ] Create new inbox
- [ ] Go to "SMTP Settings"
- [ ] Copy Host, Port, Username, Password

**Update config/email.php:**

```
Line 28: private $smtpHost = '[MAILTRAP_HOST]';
Line 29: private $smtpPort = [MAILTRAP_PORT];
Line 33: private $smtpUsername = '[MAILTRAP_USERNAME]';
Line 34: private $smtpPassword = '[MAILTRAP_PASSWORD]';
```

- [ ] Edit `config/email.php`
- [ ] Paste MailTrap SMTP settings
- [ ] Save the file

## Testing (Step 5)

### Test 1: Verify Installation

- [ ] Open browser: http://localhost/luxury_salon/test-email.php
- [ ] Check if page shows "3 files exist" messages (all ✓)
- [ ] If any ✗, files weren't copied correctly

### Test 2: Send Test Email

- [ ] Enter your name in "Your Name" field
- [ ] Enter your email in "Email Address" field
- [ ] Click "Send Test Email"
- [ ] Check your inbox for test email
- [ ] Email should contain sample appointment details
- [ ] Check if HTML formatting is nice

### Test 3: Frontend Booking

- [ ] Go to: http://localhost/luxury_salon/booking.php
- [ ] Fill in booking form:
  - Name: "Test Customer"
  - Email: Your email
  - Phone: Any number
  - Service: Select any
  - Date: Future date
  - Time: Any time
- [ ] Click "Book Appointment"
- [ ] Should see success message
- [ ] Check inbox for confirmation email
- [ ] Email should have appointment details

### Test 4: Admin Booking (Optional)

- [ ] Login as admin/receptionist
- [ ] Go to: Reception → Appointments
- [ ] Click "Create New Appointment"
- [ ] Fill form and submit
- [ ] Verify email received to customer

## Post-Installation

### Verify Everything Works

- [ ] test-email.php shows all files present
- [ ] Test email sends successfully
- [ ] Booking email sends successfully
- [ ] Emails look professional in inbox
- [ ] All appointment details in emails are correct

### Clean Up

- [ ] Delete `test-email.php` from production (optional but recommended)
- [ ] Keep other documentation files for reference

### Documentation

- [ ] Bookmark: `QUICK_START_EMAIL.md` (quick reference)
- [ ] Bookmark: `EMAIL_SETUP_GUIDE.md` (detailed troubleshooting)
- [ ] Keep: Installation guide for future team members

## Troubleshooting

### If test-email.php shows ✗ errors:

- [ ] Verify all 3 files in `config/phpmailer/`
- [ ] Check file names exactly match (case sensitive)
- [ ] Restart browser and try again

### If test email doesn't send:

- [ ] Check SMTP username and password are correct
- [ ] For Gmail: Use app password, not main password
- [ ] For Gmail: Enable 2-Step Verification first
- [ ] Check SMTP host and port are correct
- [ ] Try MailTrap (simpler for testing)

### If emails go to spam:

- [ ] Check sender email address
- [ ] Gmail: Verify email domain
- [ ] MailTrap: Check spam folder (it's in there)
- [ ] This is normal for development

### Still having issues?

- [ ] Read: `EMAIL_SETUP_GUIDE.md` (Troubleshooting section)
- [ ] Check: PHP error logs in `C:\xampp\apache\logs\`
- [ ] Enable debugging: Set `$this->mailer->SMTPDebug = 2;` in email.php

## Production Deployment

Before going live:

- [ ] Test thoroughly on staging server
- [ ] Update admin email to correct production email
- [ ] Update sender email to production domain
- [ ] Disable debugging: `$this->mailer->SMTPDebug = 0;`
- [ ] Delete test-email.php file
- [ ] Use environment variables for credentials (advanced)
- [ ] Set up email monitoring/alerts
- [ ] Test email deliverability
- [ ] Review error logs for issues

## Final Verification

- [ ] All 3 PHPMailer files in `config/phpmailer/`
- [ ] SMTP settings configured in `config/email.php`
- [ ] Test email sends successfully
- [ ] Booking creates appointment AND sends email
- [ ] Error messages display appropriately
- [ ] Documentation files reviewed

## Support

If you need help:

1. Check: `EMAIL_SETUP_GUIDE.md` (Troubleshooting section)
2. Review: Error logs in `C:\xampp\apache\logs\error.log`
3. Enable debugging in `config/email.php`
4. Check: PHPMailer GitHub issues
5. Verify: All file locations and permissions

---

## Completion

Once all items checked:

✅ **Installation Complete!**
✅ **Ready to Use!**
✅ **Start Sending Emails!**

---

**Estimated Time:** 10-15 minutes (including testing)
**Difficulty:** Easy (no coding required)
**Support:** See documentation files
