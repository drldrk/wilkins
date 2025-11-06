<?php
/**
 * Email Functions
 * Handles sending emails for orders and appointments
 */

require_once __DIR__ . '/db.php';

class EmailService {
    /**
     * Send email using PHPMailer (if available) or native mail()
     */
    public static function send($to, $subject, $body, $html = true) {
        // Try to use PHPMailer if available
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return self::sendWithPHPMailer($to, $subject, $body, $html);
        } else {
            return self::sendNative($to, $subject, $body, $html);
        }
    }
    
    /**
     * Send email using PHPMailer
     */
    private static function sendWithPHPMailer($to, $subject, $body, $html = true) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            
            // Recipients
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML($html);
            $mail->Subject = $subject;
            $mail->Body = $body;
            if (!$html) {
                $mail->AltBody = strip_tags($body);
            }
            
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email using native mail() function
     */
    private static function sendNative($to, $subject, $body, $html = true) {
        $headers = [];
        $headers[] = 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>';
        $headers[] = 'Reply-To: ' . SMTP_FROM_EMAIL;
        $headers[] = 'X-Mailer: PHP/' . phpversion();
        
        if ($html) {
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-type: text/html; charset=UTF-8';
        }
        
        $message = $html ? $body : strip_tags($body);
        
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
    
    /**
     * Send order confirmation email
     */
    public static function sendOrderConfirmation($orderId) {
        $order = Database::fetchOne(
            "SELECT o.*, u.name, u.email 
             FROM orders o 
             JOIN users u ON o.user_id = u.id 
             WHERE o.id = ?",
            [$orderId]
        );
        
        if (!$order) return false;
        
        $orderItems = Database::fetchAll(
            "SELECT * FROM order_items WHERE order_id = ?",
            [$orderId]
        );
        
        $subject = "Order Confirmation - " . $order['order_number'];
        
        ob_start();
        include __DIR__ . '/../templates/emails/order-confirmation.php';
        $body = ob_get_clean();
        
        return self::send($order['email'], $subject, $body, true);
    }
    
    /**
     * Send appointment confirmation email
     */
    public static function sendAppointmentConfirmation($appointmentId) {
        $appointment = Database::fetchOne(
            "SELECT a.*, u.name, u.email, m.name as mechanic_name
             FROM appointments a
             JOIN users u ON a.user_id = u.id
             LEFT JOIN mechanics m ON a.mechanic_id = m.id
             WHERE a.id = ?",
            [$appointmentId]
        );
        
        if (!$appointment) return false;
        
        $subject = "Appointment Confirmed - " . $appointment['service_type'];
        
        ob_start();
        include __DIR__ . '/../templates/emails/appointment-confirmation.php';
        $body = ob_get_clean();
        
        return self::send($appointment['email'], $subject, $body, true);
    }
    
    /**
     * Send appointment reminder email
     */
    public static function sendAppointmentReminder($appointmentId) {
        $appointment = Database::fetchOne(
            "SELECT a.*, u.name, u.email, m.name as mechanic_name
             FROM appointments a
             JOIN users u ON a.user_id = u.id
             LEFT JOIN mechanics m ON a.mechanic_id = m.id
             WHERE a.id = ?",
            [$appointmentId]
        );
        
        if (!$appointment) return false;
        
        $subject = "Appointment Reminder - " . formatDate($appointment['date']);
        
        $body = "<h2>Appointment Reminder</h2>";
        $body .= "<p>Hello " . h($appointment['name']) . ",</p>";
        $body .= "<p>This is a reminder for your appointment:</p>";
        $body .= "<ul>";
        $body .= "<li><strong>Service:</strong> " . h($appointment['service_type']) . "</li>";
        $body .= "<li><strong>Date:</strong> " . formatDate($appointment['date']) . "</li>";
        $body .= "<li><strong>Time:</strong> " . date('g:i A', strtotime($appointment['start_time'])) . "</li>";
        if ($appointment['mechanic_name']) {
            $body .= "<li><strong>Mechanic:</strong> " . h($appointment['mechanic_name']) . "</li>";
        }
        $body .= "</ul>";
        $body .= "<p>We look forward to seeing you!</p>";
        
        return self::send($appointment['email'], $subject, $body, true);
    }
}
