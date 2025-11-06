<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #17a2b8; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f8f9fa; }
        .appointment-details { background-color: white; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo SITE_NAME; ?></h1>
            <h2>Appointment Confirmation</h2>
        </div>
        
        <div class="content">
            <p>Dear <?php echo h($appointment['name']); ?>,</p>
            
            <p>Your appointment request has been received and is pending approval.</p>
            
            <div class="appointment-details">
                <h3>Appointment Details</h3>
                <p><strong>Service Type:</strong> <?php echo h($appointment['service_type']); ?></p>
                <p><strong>Vehicle:</strong> <?php echo h($appointment['vehicle_make']); ?> <?php echo h($appointment['vehicle_model']); ?></p>
                <?php if ($appointment['vehicle_year']): ?>
                    <p><strong>Year:</strong> <?php echo h($appointment['vehicle_year']); ?></p>
                <?php endif; ?>
                <p><strong>Date:</strong> <?php echo formatDate($appointment['date']); ?></p>
                <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['start_time'])); ?></p>
                <?php if ($appointment['mechanic_name']): ?>
                    <p><strong>Mechanic:</strong> <?php echo h($appointment['mechanic_name']); ?></p>
                <?php else: ?>
                    <p><strong>Mechanic:</strong> To be assigned</p>
                <?php endif; ?>
                <p><strong>Status:</strong> <?php echo ucfirst($appointment['status']); ?></p>
                <?php if ($appointment['notes']): ?>
                    <p><strong>Notes:</strong> <?php echo nl2br(h($appointment['notes'])); ?></p>
                <?php endif; ?>
            </div>
            
            <p>We will review your appointment request and send you a confirmation email once it's approved.</p>
            
            <p>If you need to make any changes, please contact us as soon as possible.</p>
            
            <p>Thank you for choosing <?php echo SITE_NAME; ?>!</p>
        </div>
        
        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
