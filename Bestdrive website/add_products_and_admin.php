<?php
/**
 * Script to add more products and create an admin account
 * Run this once to populate the database with additional products
 */

require_once __DIR__ . '/includes/init.php';

// Check if running from command line or allow browser access with warning
if (php_sapi_name() !== 'cli') {
    die("This script should be run from command line or deleted after use for security.");
}

echo "Adding products and admin account...\n\n";

try {
    // Add more products
    $products = [
        [
            'sku' => 'BD-BRK-001',
            'title' => 'Brake pads - Premium Ceramic',
            'description' => 'High-performance ceramic brake pads for superior stopping power and durability.',
            'price' => 1499.00,
            'stock' => 24,
            'brand' => 'Brake Tech',
            'category_id' => 9, // Brake Pads
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Ceramic',
                'warranty' => '2 years',
                'noise_level' => 'Low',
                'material' => 'Ceramic composite'
            ])
        ],
        [
            'sku' => 'BD-BRK-003',
            'title' => 'Brake Rotor - Vented Disc',
            'description' => 'Premium vented brake rotors for improved heat dissipation and longer brake life.',
            'price' => 3499.00,
            'stock' => 15,
            'brand' => 'Brake Tech',
            'category_id' => 10, // Brake Rotors
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Vented',
                'diameter' => '280mm',
                'thickness' => '28mm'
            ])
        ],
        [
            'sku' => 'BD-ENG-004',
            'title' => 'Synthetic Engine Oil - 5W-30',
            'description' => 'Full synthetic motor oil providing superior engine protection and performance.',
            'price' => 899.00,
            'stock' => 45,
            'brand' => 'BestDrive',
            'category_id' => 1, // Engine Parts
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'viscosity' => '5W-30',
                'type' => 'Full Synthetic',
                'capacity' => '1 Liter',
                'api_rating' => 'SN Plus'
            ])
        ],
        [
            'sku' => 'BD-ENG-005',
            'title' => 'Spark Plugs - Iridium',
            'description' => 'Premium iridium spark plugs for improved fuel efficiency and engine performance.',
            'price' => 599.00,
            'stock' => 60,
            'brand' => 'Ignite Pro',
            'category_id' => 1, // Engine Parts
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Iridium',
                'gap' => '0.044 inch',
                'life_span' => '100,000 miles'
            ])
        ],
        [
            'sku' => 'BD-SUS-006',
            'title' => 'Shock Absorber - Front Pair',
            'description' => 'High-quality front shock absorbers for smooth ride and improved handling.',
            'price' => 2999.00,
            'stock' => 12,
            'brand' => 'RidePro',
            'category_id' => 3, // Suspension
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Gas-filled',
                'position' => 'Front',
                'warranty' => '1 year'
            ])
        ],
        [
            'sku' => 'BD-SUS-007',
            'title' => 'Coil Spring Set',
            'description' => 'Heavy-duty coil springs for improved vehicle stability and load capacity.',
            'price' => 2499.00,
            'stock' => 18,
            'brand' => 'RidePro',
            'category_id' => 3, // Suspension
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'material' => 'Chrome Silicon',
                'load_rating' => 'Standard'
            ])
        ],
        [
            'sku' => 'BD-ELC-008',
            'title' => 'Car Battery - 12V 60Ah',
            'description' => 'Maintenance-free car battery with superior starting power and long life.',
            'price' => 4499.00,
            'stock' => 20,
            'brand' => 'PowerCell',
            'category_id' => 4, // Electrical
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'voltage' => '12V',
                'capacity' => '60Ah',
                'cca' => '600',
                'warranty' => '2 years'
            ])
        ],
        [
            'sku' => 'BD-ELC-009',
            'title' => 'LED Headlight Bulbs - H4',
            'description' => 'Ultra-bright LED headlight bulbs providing superior visibility and energy efficiency.',
            'price' => 1299.00,
            'stock' => 35,
            'brand' => 'BrightDrive',
            'category_id' => 4, // Electrical
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'LED',
                'base' => 'H4',
                'lumen' => '6000',
                'color_temp' => '6000K'
            ])
        ],
        [
            'sku' => 'BD-BDY-010',
            'title' => 'Car Windshield Wiper Blades - Pair',
            'description' => 'Premium windshield wiper blades for clear visibility in all weather conditions.',
            'price' => 699.00,
            'stock' => 50,
            'brand' => 'ClearView',
            'category_id' => 5, // Body & Exterior
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Beam blade',
                'length' => '24 inch',
                'material' => 'Synthetic rubber'
            ])
        ],
        [
            'sku' => 'BD-INT-011',
            'title' => 'Car Floor Mats - Premium',
            'description' => 'Durable all-weather car floor mats with deep channels to trap dirt and water.',
            'price' => 999.00,
            'stock' => 30,
            'brand' => 'BestDrive',
            'category_id' => 6, // Interior
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'material' => 'Rubber',
                'set' => '4-piece',
                'thickness' => '10mm'
            ])
        ],
        [
            'sku' => 'BD-ENG-012',
            'title' => 'Timing Belt Kit',
            'description' => 'Complete timing belt kit with tensioner and pulleys for reliable engine performance.',
            'price' => 3999.00,
            'stock' => 8,
            'brand' => 'ProDrive',
            'category_id' => 1, // Engine Parts
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'includes' => 'Belt, tensioner, pulleys',
                'warranty' => '1 year'
            ])
        ],
        [
            'sku' => 'BD-BRK-013',
            'title' => 'Brake Fluid - DOT 4',
            'description' => 'High-performance DOT 4 brake fluid with high boiling point for safe braking.',
            'price' => 449.00,
            'stock' => 55,
            'brand' => 'Brake Tech',
            'category_id' => 2, // Brake System
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'DOT 4',
                'capacity' => '500ml',
                'dry_boiling_point' => '260°C'
            ])
        ],
        [
            'sku' => 'BD-ENG-014',
            'title' => 'Radiator Coolant - Concentrate',
            'description' => 'Premium concentrated antifreeze coolant for optimal engine temperature control.',
            'price' => 549.00,
            'stock' => 40,
            'brand' => 'CoolMax',
            'category_id' => 1, // Engine Parts
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Concentrate',
                'capacity' => '1 Gallon',
                'protection' => '-34°F to 265°F'
            ])
        ],
        [
            'sku' => 'BD-SUS-015',
            'title' => 'Stabilizer Bar Link',
            'description' => 'Heavy-duty stabilizer bar links for improved cornering and stability.',
            'price' => 799.00,
            'stock' => 25,
            'brand' => 'RidePro',
            'category_id' => 3, // Suspension
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'type' => 'Heavy-duty',
                'material' => 'Steel'
            ])
        ],
        [
            'sku' => 'BD-ELC-016',
            'title' => 'Alternator - Remanufactured',
            'description' => 'Remanufactured alternator providing reliable charging system performance.',
            'price' => 5999.00,
            'stock' => 6,
            'brand' => 'PowerCell',
            'category_id' => 4, // Electrical
            'car_model' => 'Universal',
            'specifications' => json_encode([
                'output' => '100 Amps',
                'voltage' => '12V',
                'warranty' => '1 year'
            ])
        ]
    ];

    $added = 0;
    foreach ($products as $product) {
        // Check if product already exists
        $existing = Database::fetchOne(
            "SELECT id FROM products WHERE sku = ?",
            [$product['sku']]
        );
        
        if (!$existing) {
            Database::execute(
                "INSERT INTO products (sku, title, description, price, stock, brand, category_id, car_model, specifications, status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')",
                [
                    $product['sku'],
                    $product['title'],
                    $product['description'],
                    $product['price'],
                    $product['stock'],
                    $product['brand'],
                    $product['category_id'],
                    $product['car_model'],
                    $product['specifications']
                ]
            );
            $added++;
            echo "Added product: {$product['title']}\n";
        } else {
            echo "Product {$product['sku']} already exists, skipping...\n";
        }
    }
    
    echo "\nAdded {$added} new products.\n\n";
    
    // Create admin account
    $adminEmail = 'admin@bestdrive.com';
    $adminPassword = 'admin123'; // Change this after first login!
    
    // Check if admin already exists
    $existingAdmin = Database::fetchOne(
        "SELECT id FROM users WHERE email = ?",
        [$adminEmail]
    );
    
    if (!$existingAdmin) {
        $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
        Database::execute(
            "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
            ['Admin User', $adminEmail, $passwordHash, '555-0100']
        );
        echo "Admin account created!\n";
        echo "Email: {$adminEmail}\n";
        echo "Password: {$adminPassword}\n";
        echo "WARNING: Please change the password after first login!\n";
    } else {
        echo "Admin account already exists with email: {$adminEmail}\n";
        echo "If you need to reset the password, update it from the admin panel.\n";
    }
    
    echo "\nDone!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

