# Bestdrive Auto Supply - E-Commerce Website

A complete, production-ready full-stack eCommerce website for a car parts store built with **plain PHP** and **MySQL**. The site includes a customer-facing shop, mechanic appointment booking, and a comprehensive admin dashboard.

## Features

### Customer Features
- **Home Page**: Hero banner, featured products, latest promotions
- **Shop**: Paginated product listing with search and filters (brand, category, price range, car model)
- **Product Details**: Multiple images, description, specifications, stock status, related items
- **Shopping Cart**: Add/remove/update quantities, show totals, shipping estimate
- **Checkout**: Customer info, shipping address, order summary with Cash on Delivery and mock payment flows
- **Account Management**: Register/login, view profile, order history, appointment history
- **Appointments**: Book service appointments with date/time selection, vehicle details, and mechanic assignment
- **Email Notifications**: Order and appointment confirmation emails

### Admin Features
- **Admin Dashboard**: Analytics, stats, recent orders, upcoming appointments
- **Product Management**: Full CRUD operations with image upload, specifications, inventory
- **Order Management**: View orders, update status, view customer details
- **Appointment Management**: View, approve, cancel, reschedule, assign mechanics
- **User Management**: View customers and admins, edit user roles
- **Mechanic Management**: Add, edit, delete mechanics with specializations
- **Audit Logs**: Track all admin actions
- **Settings**: Configure site settings, shipping, appointments, email notifications

## Requirements

- **PHP**: 7.4 or higher (tested on PHP 7.4+)
- **MySQL**: 5.7+ or MariaDB 10.2+
- **Web Server**: Apache (recommended) or Nginx
- **PHP Extensions**:
  - PDO
  - PDO_MySQL
  - mbstring
  - fileinfo
  - GD (for image processing)
  - OpenSSL (for password hashing)

### Optional (for email functionality)
- **PHPMailer** (via Composer) - Recommended for better email delivery
- Or use native PHP `mail()` function

## Installation

### 1. Clone/Download the Project

Download or clone the project to your web server directory:
- **XAMPP**: `C:\xampp\htdocs\bestdrive`
- **MAMP**: `/Applications/MAMP/htdocs/bestdrive`
- **Linux**: `/var/www/html/bestdrive`

### 2. Database Setup

1. Create a MySQL database:
   ```sql
   CREATE DATABASE bestdrive_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Import the schema:
   ```bash
   mysql -u root -p bestdrive_db < schema.sql
   ```
   
   Or using phpMyAdmin:
   - Log into phpMyAdmin
   - Select the `bestdrive_db` database
   - Go to Import tab
   - Select `schema.sql` file and click Go

### 3. Configuration

1. Copy the example config file:
   ```bash
   cp config.example.php config.php
   ```

2. Edit `config.php` with your database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'bestdrive_db');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');
   ```

3. Update site URL if needed:
   ```php
   define('SITE_URL', 'http://localhost/bestdrive');
   ```

### 4. File Permissions

Create the uploads directory and set proper permissions:

**Windows:**
- Ensure the `uploads` folder exists (it will be created automatically)
- Make sure the web server has write permissions

**Linux/Mac:**
```bash
mkdir -p uploads/products
chmod -R 755 uploads
chown -R www-data:www-data uploads  # Adjust user/group as needed
```

### 5. Optional: Install PHPMailer (for better email delivery)

If you want to use PHPMailer for emails:

```bash
composer require phpmailer/phpmailer
```

Then update email settings in `config.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@bestdrive.com');
define('SMTP_FROM_NAME', 'Bestdrive Auto Supply');
```

## Running the Application

### Using Built-in PHP Server (Development)

```bash
cd /path/to/bestdrive
php -S localhost:8000
```

Then open `http://localhost:8000` in your browser.

### Using XAMPP

1. Place project in `C:\xampp\htdocs\bestdrive`
2. Start Apache and MySQL from XAMPP Control Panel
3. Open `http://localhost/bestdrive` in your browser

### Using MAMP

1. Place project in `/Applications/MAMP/htdocs/bestdrive`
2. Start MAMP servers
3. Open `http://localhost:8888/bestdrive` in your browser

### Using WAMP

1. Place project in `C:\wamp64\www\bestdrive`
2. Start WAMP services
3. Open `http://localhost/bestdrive` in your browser

## Default Accounts

### Admin Account
- **Email**: `admin@bestdrive.com`
- **Password**: `admin123`
- **⚠️ IMPORTANT**: Change this password immediately after first login!

### Customer Account (Sample)
- **Email**: `customer@example.com`
- **Password**: `customer123`

## Project Structure

```
bestdrive/
├── admin/                 # Admin dashboard pages
│   ├── index.php         # Dashboard
│   ├── products.php      # Product management
│   ├── orders.php        # Order management
│   ├── appointments.php  # Appointment management
│   ├── users.php         # User management
│   ├── mechanics.php     # Mechanic management
│   ├── audit-logs.php    # Audit logs
│   ├── settings.php      # Settings
│   ├── header.php        # Admin header template
│   └── footer.php        # Admin footer template
├── assets/
│   ├── css/
│   │   ├── style.css     # Frontend styles
│   │   └── admin.css     # Admin styles
│   └── js/
│       ├── main.js       # Frontend JavaScript
│       └── admin.js      # Admin JavaScript
├── includes/             # Core PHP files
│   ├── init.php          # Initialization
│   ├── db.php            # Database class
│   ├── auth.php          # Authentication
│   ├── csrf.php          # CSRF protection
│   ├── cart.php          # Shopping cart
│   ├── functions.php     # Utility functions
│   └── email.php         # Email service
├── templates/
│   ├── header.php        # Frontend header
│   ├── footer.php        # Frontend footer
│   └── emails/          # Email templates
├── uploads/              # Uploaded files (created automatically)
│   └── products/         # Product images
├── config.example.php    # Configuration template
├── config.php            # Configuration (create from example)
├── schema.sql           # Database schema and seed data
├── .htaccess            # Apache configuration
├── index.php            # Home page
├── shop.php             # Shop page
├── product.php          # Product detail page
├── cart.php             # Shopping cart
├── checkout.php         # Checkout page
├── order-success.php    # Order confirmation
├── login.php            # Login page
├── register.php         # Registration page
├── account.php          # Account page
├── appointments.php     # Appointment booking
├── logout.php           # Logout handler
├── 404.php              # 404 error page
├── 500.php              # 500 error page
├── 403.php              # 403 error page
└── README.md            # This file
```

## Security Features

- ✅ **Prepared Statements**: All database queries use PDO prepared statements
- ✅ **Password Hashing**: Uses `password_hash()` and `password_verify()`
- ✅ **CSRF Protection**: CSRF tokens on all forms
- ✅ **Input Validation**: Server-side validation on all inputs
- ✅ **Session Security**: Session ID regeneration on login
- ✅ **File Upload Security**: MIME type validation, size limits
- ✅ **SQL Injection Protection**: Prepared statements prevent SQL injection
- ✅ **XSS Protection**: HTML escaping on all output

## Testing Instructions

### 1. Test Customer Features

1. **Registration & Login**:
   - Go to `/register.php`
   - Create a new account
   - Login at `/login.php`

2. **Browse Products**:
   - Visit `/shop.php`
   - Use search and filters
   - Click on a product to view details

3. **Shopping Cart**:
   - Add products to cart
   - Update quantities
   - Remove items
   - View cart totals

4. **Checkout**:
   - Go to `/checkout.php`
   - Fill in shipping information
   - Choose payment method (COD or Card)
   - Place order

5. **Appointments**:
   - Go to `/appointments.php`
   - Fill in appointment details
   - Select date and time
   - Book appointment

### 2. Test Admin Features

1. **Admin Login**:
   - Go to `/admin/` (will redirect to login if not logged in)
   - Login with default admin credentials

2. **Product Management**:
   - Go to `/admin/products.php`
   - Create a new product
   - Upload images
   - Edit existing product
   - Delete a product

3. **Order Management**:
   - Go to `/admin/orders.php`
   - View order details
   - Update order status

4. **Appointment Management**:
   - Go to `/admin/appointments.php`
   - View appointments
   - Approve/assign mechanics
   - Update status

## Database Schema

The database includes the following tables:
- `users` - User accounts (customers, admins, mechanics)
- `products` - Product catalog
- `product_images` - Product images
- `categories` - Product categories
- `carts` - Shopping carts
- `cart_items` - Cart items
- `orders` - Customer orders
- `order_items` - Order line items
- `mechanics` - Mechanic information
- `appointments` - Service appointments
- `audit_logs` - Admin action logs
- `settings` - Site settings

## Customization

### Changing Site Name

Edit `config.php`:
```php
define('SITE_NAME', 'Your Store Name');
```

### Changing Currency

Edit `config.php` or use admin settings panel:
```php
define('CURRENCY', 'EUR');
```

### Email Configuration

For production, configure SMTP settings in `config.php`:
```php
define('SMTP_HOST', 'smtp.your-provider.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@domain.com');
define('SMTP_PASS', 'your-password');
```

## Production Deployment

1. **Security**:
   - Change all default passwords
   - Update `config.php` to disable error display:
     ```php
     error_reporting(0);
     ini_set('display_errors', 0);
     ```
   - Enable HTTPS in `.htaccess` (uncomment HTTPS redirect)
   - Set proper file permissions
   - Move `config.php` outside web root if possible

2. **Performance**:
   - Enable PHP OPcache
   - Use database query caching
   - Optimize images before upload
   - Enable GZIP compression

3. **Backup**:
   - Regularly backup database
   - Backup uploads directory

## Troubleshooting

### Database Connection Error
- Check database credentials in `config.php`
- Ensure MySQL service is running
- Verify database exists

### Image Upload Fails
- Check `uploads/` directory permissions (755 or 777)
- Verify `upload_max_filesize` in `php.ini`
- Check `MAX_FILE_SIZE` in `config.php`

### Email Not Sending
- Configure SMTP settings in `config.php`
- Check PHP `mail()` function is enabled
- Install PHPMailer for better reliability

### Session Issues
- Ensure `session.save_path` is writable
- Check session configuration in `php.ini`

## License

This project is provided as-is for educational and commercial use.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review error logs
3. Ensure all requirements are met
4. Verify database schema is correct

## Credits

Built with:
- **PHP** 7.4+
- **MySQL** 5.7+
- **Bootstrap 5** - Frontend framework
- **Chart.js** - Admin dashboard charts (optional)

---

**Note**: This is a complete, production-ready application. Make sure to:
- Change default admin password
- Configure email settings for production
- Set up proper file permissions
- Enable HTTPS in production
- Regular backups of database and files
