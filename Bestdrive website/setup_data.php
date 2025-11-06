<?php
/**
 * Setup script to add more products and create admin account
 * Access this from browser once, then delete for security
 */

require_once __DIR__ . '/includes/init.php';

// Simple security check - remove this file after use!
$setupKey = $_GET['key'] ?? '';
if ($setupKey !== 'bestdrive2024') {
    die("Access denied. Use: setup_data.php?key=bestdrive2024");
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>BestDrive - Data Setup</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #17a2b8; }
        pre { background: #2a2a2a; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>BestDrive Data Setup</h1>
    <pre>
<?php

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
            'category_id' => 10,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Vented', 'diameter' => '280mm'])
        ],
        [
            'sku' => 'BD-ENG-004',
            'title' => 'Synthetic Engine Oil - 5W-30',
            'description' => 'Full synthetic motor oil providing superior engine protection and performance.',
            'price' => 899.00,
            'stock' => 45,
            'brand' => 'BestDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['viscosity' => '5W-30', 'type' => 'Full Synthetic'])
        ],
        [
            'sku' => 'BD-ENG-005',
            'title' => 'Spark Plugs - Iridium',
            'description' => 'Premium iridium spark plugs for improved fuel efficiency and engine performance.',
            'price' => 599.00,
            'stock' => 60,
            'brand' => 'Ignite Pro',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Iridium', 'life_span' => '100,000 miles'])
        ],
        [
            'sku' => 'BD-SUS-006',
            'title' => 'Shock Absorber - Front Pair',
            'description' => 'High-quality front shock absorbers for smooth ride and improved handling.',
            'price' => 2999.00,
            'stock' => 12,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Gas-filled', 'position' => 'Front'])
        ],
        [
            'sku' => 'BD-SUS-007',
            'title' => 'Coil Spring Set',
            'description' => 'Heavy-duty coil springs for improved vehicle stability and load capacity.',
            'price' => 2499.00,
            'stock' => 18,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Chrome Silicon'])
        ],
        [
            'sku' => 'BD-ELC-008',
            'title' => 'Car Battery - 12V 60Ah',
            'description' => 'Maintenance-free car battery with superior starting power and long life.',
            'price' => 4499.00,
            'stock' => 20,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['voltage' => '12V', 'capacity' => '60Ah', 'cca' => '600'])
        ],
        [
            'sku' => 'BD-ELC-009',
            'title' => 'LED Headlight Bulbs - H4',
            'description' => 'Ultra-bright LED headlight bulbs providing superior visibility and energy efficiency.',
            'price' => 1299.00,
            'stock' => 35,
            'brand' => 'BrightDrive',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'LED', 'base' => 'H4', 'lumen' => '6000'])
        ],
        [
            'sku' => 'BD-BDY-010',
            'title' => 'Car Windshield Wiper Blades - Pair',
            'description' => 'Premium windshield wiper blades for clear visibility in all weather conditions.',
            'price' => 699.00,
            'stock' => 50,
            'brand' => 'ClearView',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Beam blade', 'length' => '24 inch'])
        ],
        [
            'sku' => 'BD-INT-011',
            'title' => 'Car Floor Mats - Premium',
            'description' => 'Durable all-weather car floor mats with deep channels to trap dirt and water.',
            'price' => 999.00,
            'stock' => 30,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Rubber', 'set' => '4-piece'])
        ],
        [
            'sku' => 'BD-ENG-012',
            'title' => 'Timing Belt Kit',
            'description' => 'Complete timing belt kit with tensioner and pulleys for reliable engine performance.',
            'price' => 3999.00,
            'stock' => 8,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['includes' => 'Belt, tensioner, pulleys'])
        ],
        [
            'sku' => 'BD-BRK-013',
            'title' => 'Brake Fluid - DOT 4',
            'description' => 'High-performance DOT 4 brake fluid with high boiling point for safe braking.',
            'price' => 449.00,
            'stock' => 55,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'DOT 4', 'capacity' => '500ml'])
        ],
        [
            'sku' => 'BD-ENG-014',
            'title' => 'Radiator Coolant - Concentrate',
            'description' => 'Premium concentrated antifreeze coolant for optimal engine temperature control.',
            'price' => 549.00,
            'stock' => 40,
            'brand' => 'CoolMax',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Concentrate', 'capacity' => '1 Gallon'])
        ],
        [
            'sku' => 'BD-SUS-015',
            'title' => 'Stabilizer Bar Link',
            'description' => 'Heavy-duty stabilizer bar links for improved cornering and stability.',
            'price' => 799.00,
            'stock' => 25,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Heavy-duty', 'material' => 'Steel'])
        ],
        [
            'sku' => 'BD-ELC-016',
            'title' => 'Alternator - Remanufactured',
            'description' => 'Remanufactured alternator providing reliable charging system performance.',
            'price' => 5999.00,
            'stock' => 6,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['output' => '100 Amps', 'voltage' => '12V'])
        ],
        [
            'sku' => 'BD-BRK-017',
            'title' => 'Brake Master Cylinder',
            'description' => 'High-quality brake master cylinder for reliable brake system operation.',
            'price' => 2499.00,
            'stock' => 10,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Dual circuit', 'bore' => '1 inch'])
        ],
        [
            'sku' => 'BD-ENG-018',
            'title' => 'Water Pump - OEM Quality',
            'description' => 'Reliable water pump ensuring proper engine cooling system operation.',
            'price' => 3499.00,
            'stock' => 14,
            'brand' => 'CoolMax',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Cast iron', 'impeller' => 'Steel'])
        ],
        [
            'sku' => 'BD-ENG-019',
            'title' => 'Fuel Filter - Premium',
            'description' => 'High-efficiency fuel filter protecting your engine from contaminants.',
            'price' => 399.00,
            'stock' => 65,
            'brand' => 'FlowMax',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'In-line', 'filtration' => '10 microns'])
        ],
        [
            'sku' => 'BD-SUS-020',
            'title' => 'Strut Mount - Heavy Duty',
            'description' => 'Premium strut mounts providing smooth ride and noise reduction.',
            'price' => 899.00,
            'stock' => 28,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Rubber', 'type' => 'Heavy duty'])
        ],
        [
            'sku' => 'BD-BDY-021',
            'title' => 'Car Side Mirror - Electric',
            'description' => 'Electric side mirror with power adjustment and heating function.',
            'price' => 2499.00,
            'stock' => 12,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Electric', 'heated' => 'Yes'])
        ],
        [
            'sku' => 'BD-ELC-022',
            'title' => 'Starter Motor - High Torque',
            'description' => 'High-torque starter motor for reliable engine starting in all conditions.',
            'price' => 4499.00,
            'stock' => 8,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'High torque', 'voltage' => '12V'])
        ],
        [
            'sku' => 'BD-BRK-023',
            'title' => 'Brake Caliper - Remanufactured',
            'description' => 'Remanufactured brake caliper with new seals and hardware included.',
            'price' => 3999.00,
            'stock' => 9,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Single piston', 'includes' => 'Seals, hardware'])
        ],
        [
            'sku' => 'BD-INT-024',
            'title' => 'Car Seat Covers - Premium Leather',
            'description' => 'Luxurious leather seat covers providing comfort and protection.',
            'price' => 2999.00,
            'stock' => 15,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Leather', 'set' => '2-piece front'])
        ],
        [
            'sku' => 'BD-ENG-025',
            'title' => 'PCV Valve - Emission Control',
            'description' => 'Positive crankcase ventilation valve for proper engine emissions control.',
            'price' => 249.00,
            'stock' => 70,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'PCV valve', 'material' => 'Brass'])
        ],
        [
            'sku' => 'BD-SUS-026',
            'title' => 'Control Arm - Lower',
            'description' => 'Heavy-duty lower control arm for improved suspension geometry and handling.',
            'price' => 1999.00,
            'stock' => 16,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['position' => 'Lower', 'material' => 'Steel'])
        ],
        [
            'sku' => 'BD-ELC-027',
            'title' => 'Ignition Coil - High Performance',
            'description' => 'High-performance ignition coil for improved spark and engine performance.',
            'price' => 799.00,
            'stock' => 32,
            'brand' => 'Ignite Pro',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Single coil', 'output' => '45kV'])
        ],
        [
            'sku' => 'BD-BDY-028',
            'title' => 'Bumper Guard - Chrome',
            'description' => 'Chrome bumper guard providing protection and style.',
            'price' => 1499.00,
            'stock' => 22,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Chrome', 'position' => 'Rear'])
        ],
        [
            'sku' => 'BD-ENG-029',
            'title' => 'Thermostat - High Performance',
            'description' => 'High-performance thermostat for optimal engine temperature regulation.',
            'price' => 449.00,
            'stock' => 48,
            'brand' => 'CoolMax',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['opening_temp' => '180°F', 'type' => 'High performance'])
        ],
        [
            'sku' => 'BD-INT-030',
            'title' => 'Dashboard Cover - Universal Fit',
            'description' => 'UV-resistant dashboard cover protecting your interior from sun damage.',
            'price' => 799.00,
            'stock' => 20,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Vinyl', 'uv_protection' => 'Yes'])
        ],
        [
            'sku' => 'BD-ENG-031',
            'title' => 'Engine Air Filter - Premium',
            'description' => 'High-efficiency engine air filter for optimal airflow and engine protection.',
            'price' => 649.00,
            'stock' => 55,
            'brand' => 'FlowMax',
            'category_id' => 8,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Premium', 'filtration' => '99.9%', 'life_span' => '12,000 miles'])
        ],
        [
            'sku' => 'BD-ENG-032',
            'title' => 'Oil Filter - Extended Life',
            'description' => 'Premium extended life oil filter with superior filtration technology.',
            'price' => 349.00,
            'stock' => 75,
            'brand' => 'BestDrive',
            'category_id' => 7,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Extended Life', 'filtration' => 'Synthetic media', 'life_span' => '7,500 miles'])
        ],
        [
            'sku' => 'BD-BRK-033',
            'title' => 'Brake Pads - Semi-Metallic Set',
            'description' => 'Durable semi-metallic brake pads offering excellent stopping power for all driving conditions.',
            'price' => 1299.00,
            'stock' => 32,
            'brand' => 'Brake Tech',
            'category_id' => 9,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Semi-Metallic', 'warranty' => '1 year', 'noise_level' => 'Medium'])
        ],
        [
            'sku' => 'BD-BRK-034',
            'title' => 'Brake Line - Stainless Steel',
            'description' => 'High-performance stainless steel brake lines for improved brake feel and reliability.',
            'price' => 1999.00,
            'stock' => 18,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Stainless Steel', 'set' => '4-piece', 'flexible' => 'Yes'])
        ],
        [
            'sku' => 'BD-SUS-035',
            'title' => 'Shock Absorber - Rear Pair',
            'description' => 'Premium rear shock absorbers for improved ride comfort and vehicle control.',
            'price' => 2899.00,
            'stock' => 14,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Gas-filled', 'position' => 'Rear', 'warranty' => '1 year'])
        ],
        [
            'sku' => 'BD-SUS-036',
            'title' => 'Strut Assembly - Complete',
            'description' => 'Complete strut assembly with mount and spring for easy installation.',
            'price' => 4499.00,
            'stock' => 9,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['includes' => 'Strut, mount, spring', 'position' => 'Front', 'ready_to_install' => 'Yes'])
        ],
        [
            'sku' => 'BD-ELC-037',
            'title' => 'Fog Light Bulbs - LED H11',
            'description' => 'Ultra-bright LED fog light bulbs for improved visibility in poor weather conditions.',
            'price' => 899.00,
            'stock' => 42,
            'brand' => 'BrightDrive',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'LED', 'base' => 'H11', 'color_temp' => '6000K', 'lumen' => '3000'])
        ],
        [
            'sku' => 'BD-ELC-038',
            'title' => 'Car Horn - Dual Tone',
            'description' => 'Loud dual-tone car horn for safety and alertness on the road.',
            'price' => 499.00,
            'stock' => 38,
            'brand' => 'AutoSound',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Dual Tone', 'voltage' => '12V', 'decibel' => '120dB'])
        ],
        [
            'sku' => 'BD-BDY-039',
            'title' => 'Car Door Handle - Chrome',
            'description' => 'Premium chrome door handles for enhanced vehicle appearance.',
            'price' => 1499.00,
            'stock' => 25,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Chrome', 'set' => '4-piece', 'finish' => 'Polished'])
        ],
        [
            'sku' => 'BD-BDY-040',
            'title' => 'Car Side Mirror - Manual',
            'description' => 'Manual side mirror with breakaway design for safety and durability.',
            'price' => 1299.00,
            'stock' => 28,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Manual', 'breakaway' => 'Yes', 'heated' => 'No'])
        ],
        [
            'sku' => 'BD-INT-041',
            'title' => 'Car Seat Cover - Neoprene',
            'description' => 'Water-resistant neoprene seat covers providing comfort and protection.',
            'price' => 1799.00,
            'stock' => 22,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Neoprene', 'set' => '4-piece', 'waterproof' => 'Yes'])
        ],
        [
            'sku' => 'BD-ENG-042',
            'title' => 'Engine Coolant - Pre-Mixed',
            'description' => 'Ready-to-use pre-mixed engine coolant for convenient maintenance.',
            'price' => 449.00,
            'stock' => 68,
            'brand' => 'CoolMax',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Pre-Mixed', 'capacity' => '1 Gallon', 'color' => 'Green'])
        ],
        [
            'sku' => 'BD-ENG-043',
            'title' => 'Transmission Fluid - ATF',
            'description' => 'High-quality automatic transmission fluid for smooth shifting and transmission protection.',
            'price' => 749.00,
            'stock' => 52,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'ATF', 'viscosity' => 'Multi-grade', 'capacity' => '1 Quart'])
        ],
        [
            'sku' => 'BD-BRK-044',
            'title' => 'Brake Rotor - Slotted',
            'description' => 'Premium slotted brake rotors for improved heat dissipation and braking performance.',
            'price' => 3999.00,
            'stock' => 11,
            'brand' => 'Brake Tech',
            'category_id' => 10,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Slotted', 'diameter' => '300mm', 'material' => 'Cast Iron'])
        ],
        [
            'sku' => 'BD-SUS-045',
            'title' => 'Sway Bar Link - Heavy Duty',
            'description' => 'Heavy-duty sway bar links for enhanced vehicle stability and cornering.',
            'price' => 699.00,
            'stock' => 31,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Heavy Duty', 'material' => 'Steel', 'position' => 'Front & Rear'])
        ],
        [
            'sku' => 'BD-ELC-046',
            'title' => 'Spark Plug Wires - Performance',
            'description' => 'High-performance spark plug wires for improved ignition and engine power.',
            'price' => 899.00,
            'stock' => 27,
            'brand' => 'Ignite Pro',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Performance', 'resistance' => 'Low', 'set' => '8-wire'])
        ],
        [
            'sku' => 'BD-BDY-047',
            'title' => 'Grille Insert - Black Mesh',
            'description' => 'Stylish black mesh grille insert for modern vehicle appearance.',
            'price' => 2499.00,
            'stock' => 16,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'ABS Plastic', 'color' => 'Black', 'style' => 'Mesh'])
        ],
        [
            'sku' => 'BD-INT-048',
            'title' => 'Steering Wheel Cover - Leather',
            'description' => 'Genuine leather steering wheel cover for comfort and grip.',
            'price' => 599.00,
            'stock' => 44,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Genuine Leather', 'size' => 'Universal', 'color' => 'Black'])
        ],
        [
            'sku' => 'BD-ENG-049',
            'title' => 'Serpentine Belt - Heavy Duty',
            'description' => 'Heavy-duty serpentine belt for reliable engine accessory drive.',
            'price' => 799.00,
            'stock' => 36,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Heavy Duty', 'material' => 'Rubber', 'ribs' => '6-rib'])
        ],
        [
            'sku' => 'BD-ELC-050',
            'title' => 'Fuse Box Kit - Assorted',
            'description' => 'Comprehensive fuse box kit with various amperage fuses for electrical repairs.',
            'price' => 349.00,
            'stock' => 58,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Assorted', 'count' => '120 pieces', 'amperage' => '5A-30A'])
        ],
        [
            'sku' => 'BD-BDY-051',
            'title' => 'Mud Flaps - Universal Set',
            'description' => 'Durable mud flaps protecting your vehicle from road debris and splashes.',
            'price' => 899.00,
            'stock' => 33,
            'brand' => 'AutoVision',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Rubber', 'set' => '4-piece', 'color' => 'Black'])
        ],
        [
            'sku' => 'BD-SUS-052',
            'title' => 'Wheel Bearing - Front',
            'description' => 'Premium wheel bearing assembly for smooth wheel rotation and safety.',
            'price' => 2499.00,
            'stock' => 19,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['position' => 'Front', 'type' => 'Sealed', 'warranty' => '2 years'])
        ],
        [
            'sku' => 'BD-ENG-053',
            'title' => 'Valve Cover Gasket Set',
            'description' => 'Complete valve cover gasket set for engine seal replacement.',
            'price' => 549.00,
            'stock' => 41,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Rubber', 'includes' => 'Gaskets, bolts', 'seal_type' => 'Reusable'])
        ],
        [
            'sku' => 'BD-INT-054',
            'title' => 'Car Phone Mount - Dashboard',
            'description' => 'Universal dashboard phone mount for hands-free navigation and calls.',
            'price' => 499.00,
            'stock' => 62,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['mount_type' => 'Dashboard', 'compatible' => 'All phones', 'adjustable' => 'Yes'])
        ],
        [
            'sku' => 'BD-BRK-055',
            'title' => 'Parking Brake Cable',
            'description' => 'Heavy-duty parking brake cable for reliable parking brake operation.',
            'price' => 1299.00,
            'stock' => 21,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Cable', 'material' => 'Steel', 'length' => 'Variable'])
        ],
        [
            'sku' => 'BD-ENG-056',
            'title' => 'Crankcase Ventilation Filter',
            'description' => 'High-quality crankcase ventilation filter for cleaner engine emissions and performance.',
            'price' => 299.00,
            'stock' => 42,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'PCV Filter', 'filtration' => 'Multi-layer', 'life_span' => '30,000 miles'])
        ],
        [
            'sku' => 'BD-SUS-057',
            'title' => 'Ball Joint - Heavy Duty',
            'description' => 'Premium heavy-duty ball joint for improved steering and suspension performance.',
            'price' => 1499.00,
            'stock' => 19,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Heavy Duty', 'position' => 'Lower', 'greasable' => 'Yes'])
        ],
        [
            'sku' => 'BD-ELC-058',
            'title' => 'Relay Kit - Universal',
            'description' => 'Universal relay kit with various types for electrical system repairs.',
            'price' => 599.00,
            'stock' => 51,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Universal', 'count' => '10 pieces', 'voltage' => '12V'])
        ],
        [
            'sku' => 'BD-BDY-059',
            'title' => 'Headlight Assembly - LED',
            'description' => 'Complete LED headlight assembly with modern styling and superior illumination.',
            'price' => 4999.00,
            'stock' => 7,
            'brand' => 'BrightDrive',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'LED', 'beam_type' => 'Projector', 'warranty' => '2 years'])
        ],
        [
            'sku' => 'BD-INT-060',
            'title' => 'Car Trunk Liner - All Weather',
            'description' => 'Durable all-weather trunk liner protecting cargo area from dirt and spills.',
            'price' => 899.00,
            'stock' => 33,
            'brand' => 'BestDrive',
            'category_id' => 6,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Rubber', 'thickness' => '3mm', 'waterproof' => 'Yes'])
        ],
        [
            'sku' => 'BD-ENG-061',
            'title' => 'EGR Valve - Emission Control',
            'description' => 'Exhaust gas recirculation valve for proper emission control and fuel efficiency.',
            'price' => 1299.00,
            'stock' => 14,
            'brand' => 'ProDrive',
            'category_id' => 1,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'EGR Valve', 'material' => 'Stainless Steel', 'compatible' => 'Universal'])
        ],
        [
            'sku' => 'BD-BRK-062',
            'title' => 'Brake Dust Shield',
            'description' => 'Heat-resistant brake dust shield protecting wheels from brake dust buildup.',
            'price' => 449.00,
            'stock' => 29,
            'brand' => 'Brake Tech',
            'category_id' => 2,
            'car_model' => 'Universal',
            'specifications' => json_encode(['material' => 'Steel', 'set' => '4-piece', 'heat_resistant' => 'Yes'])
        ],
        [
            'sku' => 'BD-SUS-063',
            'title' => 'Strut Assembly - Complete',
            'description' => 'Complete strut assembly with spring and mount for easy installation.',
            'price' => 4499.00,
            'stock' => 10,
            'brand' => 'RidePro',
            'category_id' => 3,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Complete Assembly', 'position' => 'Front', 'includes' => 'Spring, mount'])
        ],
        [
            'sku' => 'BD-ELC-064',
            'title' => 'Window Switch - Power',
            'description' => 'Power window switch for electric window operation.',
            'price' => 799.00,
            'stock' => 37,
            'brand' => 'PowerCell',
            'category_id' => 4,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'Power Switch', 'buttons' => '4-button', 'illuminated' => 'Yes'])
        ],
        [
            'sku' => 'BD-BDY-065',
            'title' => 'Tail Light Assembly - LED',
            'description' => 'Complete LED tail light assembly with modern design and enhanced visibility.',
            'price' => 3499.00,
            'stock' => 9,
            'brand' => 'BrightDrive',
            'category_id' => 5,
            'car_model' => 'Universal',
            'specifications' => json_encode(['type' => 'LED', 'position' => 'Rear', 'includes' => 'Brake, turn, reverse lights'])
        ]
    ];

    $added = 0;
    $skipped = 0;
    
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
            echo "<span class='success'>✓</span> Added product: {$product['title']}\n";
        } else {
            $skipped++;
            echo "<span class='info'>-</span> Product {$product['sku']} already exists, skipping...\n";
        }
    }
    
    echo "\n<span class='success'>✓ Added {$added} new products.</span>\n";
    if ($skipped > 0) {
        echo "<span class='info'>- Skipped {$skipped} existing products.</span>\n";
    }
    
    echo "\n";
    
    // Add more mechanics
    $mechanics = [
        [
            'name' => 'Mike Johnson',
            'specialization' => 'Engine & Transmission',
            'phone' => '555-0200',
            'email' => 'mike@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'Sarah Williams',
            'specialization' => 'Brakes & Suspension',
            'phone' => '555-0201',
            'email' => 'sarah@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'David Chen',
            'specialization' => 'Electrical Systems',
            'phone' => '555-0202',
            'email' => 'david@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'Maria Rodriguez',
            'specialization' => 'AC & Heating',
            'phone' => '555-0203',
            'email' => 'maria@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'James Wilson',
            'specialization' => 'Diagnostics & Tuning',
            'phone' => '555-0204',
            'email' => 'james@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'Emily Brown',
            'specialization' => 'Body & Paint',
            'phone' => '555-0205',
            'email' => 'emily@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'Robert Taylor',
            'specialization' => 'Hybrid & Electric',
            'phone' => '555-0206',
            'email' => 'robert@bestdrive.com',
            'status' => 'active'
        ],
        [
            'name' => 'Lisa Anderson',
            'specialization' => 'General Maintenance',
            'phone' => '555-0207',
            'email' => 'lisa@bestdrive.com',
            'status' => 'active'
        ]
    ];
    
    $mechanicsAdded = 0;
    $mechanicsSkipped = 0;
    
    foreach ($mechanics as $mechanic) {
        // Check if mechanic already exists
        $existing = Database::fetchOne(
            "SELECT id FROM mechanics WHERE email = ? OR (name = ? AND phone = ?)",
            [$mechanic['email'], $mechanic['name'], $mechanic['phone']]
        );
        
        if (!$existing) {
            Database::execute(
                "INSERT INTO mechanics (name, specialization, phone, email, status) 
                 VALUES (?, ?, ?, ?, ?)",
                [
                    $mechanic['name'],
                    $mechanic['specialization'],
                    $mechanic['phone'],
                    $mechanic['email'],
                    $mechanic['status']
                ]
            );
            $mechanicsAdded++;
            echo "<span class='success'>✓</span> Added mechanic: {$mechanic['name']}\n";
        } else {
            $mechanicsSkipped++;
            echo "<span class='info'>-</span> Mechanic {$mechanic['name']} already exists, skipping...\n";
        }
    }
    
    echo "\n<span class='success'>✓ Added {$mechanicsAdded} new mechanics.</span>\n";
    if ($mechanicsSkipped > 0) {
        echo "<span class='info'>- Skipped {$mechanicsSkipped} existing mechanics.</span>\n";
    }
    
    echo "\n";
    
    // Create admin account
    $adminEmail = 'admin@bestdrive.com';
    $adminPassword = 'admin123'; // Change this after first login!
    
    // Check if admin already exists
    $existingAdmin = Database::fetchOne(
        "SELECT id, name FROM users WHERE email = ?",
        [$adminEmail]
    );
    
    if (!$existingAdmin) {
        $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
        Database::execute(
            "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
            ['Admin User', $adminEmail, $passwordHash, '555-0100']
        );
        echo "<span class='success'>✓ Admin account created!</span>\n";
        echo "\n<span class='info'>Admin Credentials:</span>\n";
        echo "Email: <strong>{$adminEmail}</strong>\n";
        echo "Password: <strong>{$adminPassword}</strong>\n";
        echo "\n<span class='error'>⚠ WARNING: Please change the password after first login!</span>\n";
    } else {
        echo "<span class='info'>ℹ Admin account already exists with email: {$adminEmail}</span>\n";
        echo "If you need to reset the password, update it from the admin panel.\n";
    }
    
    echo "\n<span class='success'>✓ Setup Complete!</span>\n";
    echo "\n<span class='error'>⚠ IMPORTANT: Delete this file (setup_data.php) for security!</span>\n";
    
} catch (Exception $e) {
    echo "<span class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</span>\n";
    echo "\nStack trace:\n";
    echo htmlspecialchars($e->getTraceAsString());
}

?>
    </pre>
</body>
</html>

