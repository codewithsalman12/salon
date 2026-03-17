# PHPMailer Installation Instructions

## How to Install PHPMailer

PHPMailer is required for the email functionality to work. Follow these steps:

### Option 1: Using Composer (Recommended)

If you have Composer installed:

```bash
composer require phpmailer/phpmailer
```

### Option 2: Manual Installation (Recommended for XAMPP)

1. Download PHPMailer from: https://github.com/PHPMailer/PHPMailer/releases
2. Download the latest release (e.g., `PHPMailer-6.8.0.zip`)
3. Extract the ZIP file
4. Copy the following files to `config/phpmailer/`:
   - `src/PHPMailer.php`
   - `src/SMTP.php`
   - `src/Exception.php`

### Directory Structure After Installation:

```
luxury_salon/
├── config/
│   ├── auth.php
│   ├── db.php
│   ├── email.php
│   └── phpmailer/              ← Create this folder
│       ├── PHPMailer.php
│       ├── SMTP.php
│       └── Exception.php
└── ... (other files)
```

## Configuration

### Update SMTP Settings in `config/email.php`

Edit the SMTP configuration in the `EmailManager` class:

```php
private $smtpHost = 'smtp.gmail.com';     // Your SMTP server
private $smtpPort = 587;                  // Usually 587 for TLS
private $smtpUsername = '';               // Your email
private $smtpPassword = '';               // Your password or app password
private $senderEmail = 'noreply@luxurysalon.com';
private $adminEmail = 'admin@salon.com';
```

### For Gmail:

1. Enable 2-Factor Authentication
2. Create an "App Password": https://myaccount.google.com/apppasswords
3. Use the app password in `smtpPassword`

### Using Environment Variables (More Secure):

Set environment variables instead of hardcoding credentials:

```
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-app-password
```

## Testing

Test the email configuration:

1. Create a booking
2. Check if confirmation email was sent to customer
3. Check if admin notification was sent
4. Check error logs in `admin/` or server logs if emails fail

## Troubleshooting

If emails are not sending:

1. Check error logs for SMTP connection errors
2. Verify SMTP credentials are correct
3. Check firewall/hosting provider allows SMTP on port 587
4. Ensure PHPMailer files are in correct directory

## Security Notes

- Never commit SMTP passwords to version control
- Always use environment variables for credentials
- Consider using Gmail App Passwords instead of main password
- Test on a development server first before production
