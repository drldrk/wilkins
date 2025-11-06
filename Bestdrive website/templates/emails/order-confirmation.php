<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #0d6efd; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f8f9fa; }
        .order-details { background-color: white; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        .table th, .table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background-color: #f8f9fa; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo SITE_NAME; ?></h1>
            <h2>Order Confirmation</h2>
        </div>
        
        <div class="content">
            <p>Dear <?php echo h($order['name']); ?>,</p>
            
            <p>Thank you for your order! We have received your order and it is being processed.</p>
            
            <div class="order-details">
                <h3>Order Details</h3>
                <p><strong>Order Number:</strong> <?php echo h($order['order_number']); ?></p>
                <p><strong>Order Date:</strong> <?php echo formatDateTime($order['created_at']); ?></p>
                <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                <p><strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
            </div>
            
            <div class="order-details">
                <h3>Order Items</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><?php echo h($item['product_title']); ?></td>
                                <td><?php echo $item['qty']; ?></td>
                                <td><?php echo formatCurrency($item['price']); ?></td>
                                <td><?php echo formatCurrency($item['subtotal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Subtotal:</th>
                            <th><?php echo formatCurrency($order['subtotal']); ?></th>
                        </tr>
                        <tr>
                            <th colspan="3">Shipping:</th>
                            <th><?php echo formatCurrency($order['shipping']); ?></th>
                        </tr>
                        <tr>
                            <th colspan="3">Total:</th>
                            <th><?php echo formatCurrency($order['total']); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="order-details">
                <h3>Shipping Address</h3>
                <p><?php echo nl2br(h($order['shipping_address'])); ?></p>
            </div>
            
            <p>We will send you another email when your order ships.</p>
            
            <p>If you have any questions, please contact us.</p>
            
            <p>Thank you for shopping with <?php echo SITE_NAME; ?>!</p>
        </div>
        
        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
