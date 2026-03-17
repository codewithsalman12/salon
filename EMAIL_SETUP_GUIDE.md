# PHPMailer Email Integration Guide

## Overview

This guide explains how to set up and test PHPMailer email functionality for appointment confirmations in your Luxury Salon system.

## Files Modified/Created

### New Files:

- `config/email.php` - Email configuration and templates
- `PHPMAILER_INSTALL.md` - Installation instructions

### Modified Files:

- `booking.php` - Added email sending on appointment creation
- `reception/appointments.php` - Added email sending on admin appointment creation

## Installation Steps

### Step 1: Download PHPMailer

1. Go to: https://github.com/PHPMailer/PHPMailer/releases
2. Download the latest release (e.g., `PHPMailer-6.8.0.zip`)
3. Extract the ZIP file

### Step 2: Create Directory and Copy Files

1. Create a folder: `config/phpmailer/`
2. Copy these files from the extracted PHPMailer folder to `config/phpmailer/`:
   - `src/PHPMailer.php`
   - `src/SMTP.php`
   - `src/Exception.php`

Your structure should look like:

```
luxury_salon/
├── config/
│   ├── auth.php
│   ├── db.php
│   ├── email.php
│   ├── functions.php
│   └── phpmailer/
│       ├── PHPMailer.php
│       ├── SMTP.php
│       └── Exception.php
└── ... (other files)
```

### Step 3: Configure SMTP Settings

Edit `config/email.php` and update the SMTP configuration:

```php
private $smtpHost = 'smtp.gmail.com';      // Your SMTP server
private $smtpPort = 587;                   // SMTP port
private $smtpUsername = 'your-email@gmail.com';  // Your email
private $smtpPassword = 'your-app-password';     // Your password/app password
private $senderEmail = 'noreply@luxurysalon.com'; // Sender email
private $adminEmail = 'admin@salon.com';         // Admin email for notifications
```

## Gmail SMTP Setup (Recommended)

### Option 1: Gmail App Password (More Secure - Recommended)

1. Enable 2-Factor Authentication on your Gmail account:

   - Go to: https://myaccount.google.com/security
   - Enable "2-Step Verification"

2. Create an App Password:

   - Go to: https://myaccount.google.com/apppasswords
   - Select "Mail" and "Windows Computer"
   - Generate the app password
   - Use this password in `config/email.php`

3. SMTP Settings for Gmail:
   ```php
   private $smtpHost = 'smtp.gmail.com';
   private $smtpPort = 587;
   private $smtpSecure = 'tls';
   private $smtpUsername = 'your-email@gmail.com';
   private $smtpPassword = 'your-app-password';
   ```

### Option 2: Environment Variables (Most Secure)

Create a `.env` file in your project root:

```
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-app-password
```

The code will automatically pick these up from environment variables.

## Testing Email Functionality

### Test 1: Frontend Booking Form

1. Go to: http://localhost/luxury_salon/booking.php
2. Fill in the form with test data:
   - Name: "Test Customer"
   - Email: "test@example.com" (or your test email)
   - Phone: "555-1234"
   - Service: Select any service
   - Date: Any future date
   - Time: Any available time
3. Click "Book Appointment"
4. Check if:
   - Appointment was created (success message shows)
   - Confirmation email received
   - Admin notification email received

### Test 2: Reception Appointments

1. Login as Admin/Receptionist: http://localhost/luxury_salon/login.php
2. Go to: Reception → Appointments → Create New Appointment
3. Fill in the form and create appointment
4. Check emails

### Test 3: Using MailTrap (For Development)

For development without Gmail setup, use MailTrap:

1. Create free account: https://mailtrap.io
2. Create an inbox
3. Copy SMTP credentials
4. Update `config/email.php`:
   ```php
   private $smtpHost = 'smtp.mailtrap.io';
   private $smtpPort = 587;
   private $smtpUsername = 'your-mailtrap-username';
   private $smtpPassword = 'your-mailtrap-password';
   ```
5. All test emails will be captured in MailTrap dashboard

## Troubleshooting

### Issue: "PHPMailer is not installed"

**Solution:** Ensure the phpmailer folder is in `config/phpmailer/` with the 3 required files.

### Issue: SMTP Connection Error

Check:

1. SMTP server address is correct
2. Port number is correct (usually 587 for TLS)
3. Username and password are correct
4. Email account has 2FA disabled or app password enabled
5. Firewall allows outgoing connections on port 587

### Issue: "Username and password not accepted"

For Gmail:

- Use App Password (not your main password)
- Enable 2-Step Verification first
- Generate new app password

### Issue: Emails Not Sending but No Error

Check PHP error logs:

```
C:\xampp\apache\logs\error.log
C:\xampp\php\logs\php_errors.log
```

Enable debugging in `config/email.php`:

```php
$this->mailer->SMTPDebug = 2; // Set to 2 for verbose output
```

### Issue: "Connection could not be established"

This usually means firewall/host is blocking SMTP port. Try:

- Using port 465 instead of 587 (with 'ssl' instead of 'tls')
- Contacting your hosting provider
- Using a different SMTP service (SendGrid, Mailgun, etc.)

## Email Templates

### Customer Confirmation Email

Shows:

- Appointment details (date, time, service)
- Assigned stylist
- Price
- Important information (arrive early, cancellation policy)
- Contact information

### Admin Notification Email

Shows:

- Customer information
- Complete appointment details
- Appointment status
- Link to manage appointment in admin panel

## How It Works

### Booking Flow

1. **User submits booking form** (`booking.php`)

   - Form data validated
   - Customer record created/updated
   - Appointment inserted into database

2. **Email sending triggered**

   - `EmailManager` class instantiated
   - Appointment data collected
   - Confirmation email sent to customer
   - Admin notification email sent

3. **Success/Error message displayed**
   - If both emails sent: "Confirmation email sent to..."
   - If emails fail: "Appointment created but email not sent"
   - Appointment is always created even if emails fail

### Email Classes

**EmailManager** (`config/email.php`)

- Handles SMTP configuration
- Sends appointment confirmation
- Sends admin notifications
- Generates HTML email templates
- Handles errors gracefully

## Security Considerations

1. **Never hardcode passwords** - Use environment variables
2. **Use App Passwords** - Don't use main Gmail password
3. **Enable 2FA** - Protect your email account
4. **HTTPS in production** - Always use HTTPS
5. **Rate limiting** - Consider rate limiting email sending
6. **Validate input** - All form inputs are validated before emailing

## Production Deployment

### Before Going Live

1. ✅ Test emails thoroughly on staging server
2. ✅ Update SMTP credentials for production email account
3. ✅ Verify admin email address is correct
4. ✅ Disable SMTP debugging (set SMTPDebug to 0)
5. ✅ Monitor error logs for email failures
6. ✅ Set up email monitoring/alerts

### Recommended Changes for Production

```php
// In config/email.php
private $smtpDebug = 0;  // Disable debugging logs
private $senderEmail = 'noreply@yourdomain.com';
private $adminEmail = 'admin@yourdomain.com';
```

## Alternative SMTP Services

If Gmail doesn't work, try:

- **SendGrid**: https://sendgrid.com
- **Mailgun**: https://mailgun.com
- **AWS SES**: https://aws.amazon.com/ses/
- **Brevo (Sendinblue)**: https://www.brevo.com/

Each has SMTP credentials and guides for integration.

## Support Files

- `config/email.php` - Email configuration class
- `PHPMAILER_INSTALL.md` - Installation guide
- Error logs in: `C:\xampp\apache\logs\error.log`

## Next Steps

1. Download and install PHPMailer
2. Configure SMTP settings
3. Test with MailTrap or Gmail
4. Monitor email delivery
5. Customize email templates as needed
