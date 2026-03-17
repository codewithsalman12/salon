<?php
/**
 * Email Configuration & Manager
 * Handles all email sending functionality using PHPMailer
 */

// Check if PHPMailer files exist, if not provide instructions
if (!file_exists(__DIR__ . '/phpmailer/src/PHPMailer.php')) {
    die("Error: PHPMailer is not installed. Please download PHPMailer and place it in config/phpmailer/ directory.");
}

// Include PHPMailer classes
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailManager {
    
    private $mailer;
    private $senderEmail = 'salmanbrawo60@gmail.com';
    private $senderName = 'Luxury Salon';
    private $adminEmail = 'salmanbrawo60@gmail.com';
    
    // SMTP Configuration
    private $smtpHost = 'smtp.gmail.com';     // Gmail SMTP server
    private $smtpPort = 587;                  // SMTP port for TLS
    private $smtpUsername = 'salmanbrawo60@gmail.com';    // Your Gmail email
    private $smtpPassword = 'ahtq gwcq tcbg dzkg';        // Your Gmail app password
    private $smtpSecure = 'tls';              // TLS encryption
    
    public function __construct() {
        $this->mailer = new PHPMailer(true);
        $this->configureSMTP();
    }
    
    /**
     * Configure SMTP settings
     * IMPORTANT: Update SMTP credentials in your server configuration or environment variables
     */
    private function configureSMTP() {
        try {
            $this->mailer->isSMTP();
            $this->mailer->Host = $this->smtpHost;
            $this->mailer->Port = $this->smtpPort;
            $this->mailer->SMTPAuth = true;
            $this->mailer->SMTPSecure = $this->smtpSecure;
            
            // Load credentials from environment or config
            $this->mailer->Username = getenv('SMTP_USERNAME') ?: $this->smtpUsername;
            $this->mailer->Password = getenv('SMTP_PASSWORD') ?: $this->smtpPassword;
            
            // SMTP debugging (set to 0 in production)
            $this->mailer->SMTPDebug = 0;
            $this->mailer->Debugoutput = 'html';
            
            // Set from address
            $this->mailer->setFrom($this->senderEmail, $this->senderName);
            
        } catch (Exception $e) {
            error_log("SMTP Configuration Error: " . $e->getMessage());
        }
    }
    
    /**
     * Send appointment confirmation email to customer
     *
     * @param array $appointmentData Appointment details
     * @param string $customerEmail Customer email address
     * @param string $customerName Customer name
     * @return array ['success' => bool, 'message' => string]
     */
    public function sendAppointmentConfirmation($appointmentData, $customerEmail, $customerName) {
        try {
            // Clear previous recipients
            $this->mailer->clearAddresses();
            
            // Add recipient
            $this->mailer->addAddress($customerEmail, $customerName);
            
            // Email subject
            $this->mailer->Subject = 'Appointment Confirmation - Luxury Salon';
            
            // Create HTML body
            $htmlBody = $this->getAppointmentConfirmationTemplate($appointmentData, $customerName);
            
            // Set email format
            $this->mailer->isHTML(true);
            $this->mailer->Body = $htmlBody;
            
            // Alternative plain text
            $this->mailer->AltBody = strip_tags($htmlBody);
            
            // Send email
            $this->mailer->send();
            
            return [
                'success' => true,
                'message' => 'Confirmation email sent successfully'
            ];
            
        } catch (Exception $e) {
            error_log("Appointment Confirmation Email Error: " . $this->mailer->ErrorInfo);
            return [
                'success' => false,
                'message' => 'Failed to send confirmation email: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Send admin notification email
     *
     * @param array $appointmentData Appointment details
     * @param string $customerName Customer name
     * @param string $customerEmail Customer email
     * @return array ['success' => bool, 'message' => string]
     */
    public function sendAdminNotification($appointmentData, $customerName, $customerEmail) {
        try {
            // Clear previous recipients
            $this->mailer->clearAddresses();
            
            // Add admin recipient
            $this->mailer->addAddress($this->adminEmail, 'Admin');
            
            // Email subject
            $this->mailer->Subject = 'New Appointment Booking - Luxury Salon';
            
            // Create HTML body
            $htmlBody = $this->getAdminNotificationTemplate($appointmentData, $customerName, $customerEmail);
            
            // Set email format
            $this->mailer->isHTML(true);
            $this->mailer->Body = $htmlBody;
            
            // Alternative plain text
            $this->mailer->AltBody = strip_tags($htmlBody);
            
            // Send email
            $this->mailer->send();
            
            return [
                'success' => true,
                'message' => 'Admin notification sent successfully'
            ];
            
        } catch (Exception $e) {
            error_log("Admin Notification Email Error: " . $this->mailer->ErrorInfo);
            return [
                'success' => false,
                'message' => 'Failed to send admin notification: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get appointment confirmation email template
     *
     * @param array $appointmentData
     * @param string $customerName
     * @return string HTML email content
     */
    private function getAppointmentConfirmationTemplate($appointmentData, $customerName) {
        $serviceDate = date('F j, Y', strtotime($appointmentData['date']));
        $serviceTime = date('g:i A', strtotime($appointmentData['time']));
        $serviceName = htmlspecialchars($appointmentData['service_name'] ?? 'N/A');
        $stylistName = htmlspecialchars($appointmentData['stylist_name'] ?? 'Assigned Stylist');
        $appointmentId = htmlspecialchars($appointmentData['id'] ?? '');
        $price = number_format($appointmentData['price'] ?? 0, 2);
        
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .header h1 { margin: 0; font-size: 28px; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
                .appointment-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #667eea; }
                .detail-row { display: flex; margin: 10px 0; }
                .detail-label { font-weight: bold; width: 120px; color: #667eea; }
                .detail-value { flex: 1; }
                .footer { background: #f0f0f0; padding: 15px; text-align: center; font-size: 12px; color: #666; border-radius: 0 0 8px 8px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 15px 0; }
                .warning { color: #d32f2f; font-size: 13px; margin: 10px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>✓ Appointment Confirmed</h1>
                </div>
                
                <div class="content">
                    <p>Hello <strong>$customerName</strong>,</p>
                    
                    <p>Thank you for booking an appointment with <strong>Luxury Salon</strong>! Your appointment has been confirmed.</p>
                    
                    <div class="appointment-details">
                        <div class="detail-row">
                            <span class="detail-label">Service:</span>
                            <span class="detail-value">$serviceName</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Date:</span>
                            <span class="detail-value">$serviceDate</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Time:</span>
                            <span class="detail-value">$serviceTime</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Stylist:</span>
                            <span class="detail-value">$stylistName</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Price:</span>
                            <span class="detail-value">\$$price</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Appointment ID:</span>
                            <span class="detail-value">#$appointmentId</span>
                        </div>
                    </div>
                    
                    <p><strong>Important Information:</strong></p>
                    <div class="warning">
                        • Please arrive 10 minutes before your appointment time<br>
                        • If you need to reschedule or cancel, please notify us at least 24 hours in advance<br>
                        • Please bring a valid ID to your appointment
                    </div>
                    
                    <p>If you have any questions or need to modify your appointment, please contact us at <strong>+1 (555) 123-4567</strong> or reply to this email.</p>
                    
                    <p>We look forward to seeing you!</p>
                    
                    <p><strong>Luxury Salon Team</strong></p>
                </div>
                
                <div class="footer">
                    <p>This is an automated email. Please do not reply directly. For assistance, contact our salon.</p>
                    <p>&copy; 2026 Luxury Salon. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
    
    /**
     * Get admin notification email template
     *
     * @param array $appointmentData
     * @param string $customerName
     * @param string $customerEmail
     * @return string HTML email content
     */
    private function getAdminNotificationTemplate($appointmentData, $customerName, $customerEmail) {
        $serviceDate = date('F j, Y', strtotime($appointmentData['date']));
        $serviceTime = date('g:i A', strtotime($appointmentData['time']));
        $serviceName = htmlspecialchars($appointmentData['service_name'] ?? 'N/A');
        $stylistName = htmlspecialchars($appointmentData['stylist_name'] ?? 'Unassigned');
        $appointmentId = htmlspecialchars($appointmentData['id'] ?? '');
        $price = number_format($appointmentData['price'] ?? 0, 2);
        $status = htmlspecialchars($appointmentData['status'] ?? 'pending');
        
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #333; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
                .appointment-details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #333; }
                .detail-row { display: flex; margin: 10px 0; }
                .detail-label { font-weight: bold; width: 140px; }
                .detail-value { flex: 1; }
                .footer { background: #f0f0f0; padding: 15px; text-align: center; font-size: 12px; color: #666; border-radius: 0 0 8px 8px; }
                .status-badge { display: inline-block; padding: 5px 10px; border-radius: 3px; font-weight: bold; }
                .status-pending { background: #fff3cd; color: #856404; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>📅 New Appointment Booking</h1>
                </div>
                
                <div class="content">
                    <p><strong>A new appointment has been booked!</strong></p>
                    
                    <div class="appointment-details">
                        <h3 style="margin-top: 0; color: #333;">Customer Information</h3>
                        <div class="detail-row">
                            <span class="detail-label">Customer Name:</span>
                            <span class="detail-value">$customerName</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value">$customerEmail</span>
                        </div>
                        
                        <h3 style="margin-top: 20px; color: #333;">Appointment Details</h3>
                        <div class="detail-row">
                            <span class="detail-label">Appointment ID:</span>
                            <span class="detail-value">#$appointmentId</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Service:</span>
                            <span class="detail-value">$serviceName</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Date:</span>
                            <span class="detail-value">$serviceDate</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Time:</span>
                            <span class="detail-value">$serviceTime</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Assigned Stylist:</span>
                            <span class="detail-value">$stylistName</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Price:</span>
                            <span class="detail-value">\$$price</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span class="detail-value"><span class="status-badge status-$status">$status</span></span>
                        </div>
                    </div>
                    
                    <p><strong>Action Required:</strong> Please review and confirm this appointment in the admin panel if necessary.</p>
                </div>
                
                <div class="footer">
                    <p>&copy; 2026 Luxury Salon. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
?>
