# PHPMailer Quick Start Guide

## 5-Minute Setup

### Step 1: Download PHPMailer (1 minute)

1. Go to: https://github.com/PHPMailer/PHPMailer/releases
2. Download `PHPMailer-6.8.0.zip` (or latest version)
3. Extract the ZIP file

### Step 2: Copy Files (1 minute)

1. Create folder: `config/phpmailer/`
2. Copy these 3 files from extracted PHPMailer to `config/phpmailer/`:
   - `src/PHPMailer.php`
   - `src/SMTP.php`
   - `src/Exception.php`

### Step 3: Configure SMTP (2 minutes)

**Option A: Gmail (Recommended)**

1. Enable 2FA on Gmail: https://myaccount.google.com/security
2. Create App Password: https://myaccount.google.com/apppasswords
3. Copy this app password
4. Edit `config/email.php` lines 28-33:

```php
private $smtpHost = 'smtp.gmail.com';
private $smtpPort = 587;
private $smtpUsername = 'your-email@gmail.com';        // Your Gmail
private $smtpPassword = 'your-16-char-app-password';   // Paste app password here
private $senderEmail = 'noreply@luxurysalon.com';
private $adminEmail = 'admin@salon.com';               // Admin email
```

**Option B: MailTrap (For Development)**

1. Sign up free: https://mailtrap.io
2. Create new inbox
3. Copy SMTP credentials from MailTrap
4. Paste into `config/email.php` (same lines as above)

### Step 4: Test (1 minute)

1. Visit: http://localhost/luxury_salon/test-email.php
2. Enter your name and email
3. Click "Send Test Email"
4. ✅ Check your inbox

## Done! ✅

Your email system is ready. Now:

- Try booking an appointment
- Check your email for confirmation
- Admin will also receive notification

## That's It!

| Step | Time  | Task                                 |
| ---- | ----- | ------------------------------------ |
| 1    | 1 min | Download PHPMailer                   |
| 2    | 1 min | Copy 3 files to `config/phpmailer/`  |
| 3    | 2 min | Configure SMTP in `config/email.php` |
| 4    | 1 min | Test at `test-email.php`             |

**Total Time: ~5 minutes**

---

## Troubleshooting

### "PHPMailer is not installed"

→ Make sure you copied the 3 files to `config/phpmailer/`

### "SMTP Connection failed"

→ Check username, password, host, port in `config/email.php`

### "Authentication failed"

→ For Gmail: Use App Password, not your main password!

### Still having issues?

→ Read the full guide: `EMAIL_SETUP_GUIDE.md`

---

## What Happens When You Book?

1. Customer fills booking form
2. Appointment created in database
3. **Customer receives confirmation email** with:
   - Appointment details
   - Date & time
   - Service & stylist
   - Price
4. **Admin receives notification email** with:
   - Customer information
   - Appointment details
   - Status

## Security Notes

✅ Never use your Gmail password - use app password
✅ Enable 2FA on Gmail account
✅ Delete `test-email.php` before production
✅ Use environment variables for credentials in production

## Need Help?

- Full setup guide: `EMAIL_SETUP_GUIDE.md`
- Installation details: `PHPMAILER_INSTALL.md`
- Implementation summary: `PHPMAILER_IMPLEMENTATION.md`
- Test utility: `test-email.php`

---

**Start here, then move to EMAIL_SETUP_GUIDE.md if you need more details.**
