<?php
$host = 'localhost';
$dbname = 'fpw_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        middle_name VARCHAR(100),
        email VARCHAR(255) NOT NULL UNIQUE,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        age INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        middle_name VARCHAR(100),
        email VARCHAR(255),
        contact_number VARCHAR(20),
        event_name VARCHAR(255) NOT NULL,
        event_date VARCHAR(50) NOT NULL,
        seat_section VARCHAR(50) NOT NULL,
        seat_label VARCHAR(100) NOT NULL,
        ticket_type ENUM('PRIORITY','STANDARD') NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        receipt_number VARCHAR(30) NOT NULL UNIQUE,
        booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS email VARCHAR(255) AFTER middle_name");
    $pdo->exec("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS contact_number VARCHAR(20) AFTER email");
    $pdo->exec("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NOT NULL DEFAULT 'COD' AFTER price");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        item_name VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        quantity INT DEFAULT 1,
        ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS wrestlers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ring_name VARCHAR(150) NOT NULL,
        weight VARCHAR(50),
        division ENUM('Men\\'s','Women\\'s') NOT NULL DEFAULT 'Men\\'s',
        status ENUM('Active','Injured','Inactive','Retired') NOT NULL DEFAULT 'Active',
        total_matches INT NOT NULL DEFAULT 0,
        wins INT NOT NULL DEFAULT 0,
        losses INT NOT NULL DEFAULT 0,
        subtitle VARCHAR(255),
        image_path VARCHAR(500),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    try { $pdo->exec("ALTER TABLE wrestlers ADD COLUMN wins INT NOT NULL DEFAULT 0 AFTER total_matches"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE wrestlers ADD COLUMN losses INT NOT NULL DEFAULT 0 AFTER wins"); } catch (PDOException $e) {}

    try { $pdo->exec("ALTER TABLE wrestlers ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0 AFTER status"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE wrestlers ADD COLUMN subtitle VARCHAR(255) AFTER losses"); } catch (PDOException $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS wrestler_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wrestler_id INT NOT NULL,
        image_path VARCHAR(500) NOT NULL,
        is_primary TINYINT(1) NOT NULL DEFAULT 1,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (wrestler_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS matches_pool (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wrestler1_id INT NOT NULL,
        wrestler2_id INT NOT NULL,
        match_type VARCHAR(100) NOT NULL DEFAULT 'Singles',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (wrestler1_id) REFERENCES wrestlers(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler2_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");

    // Add new columns for flexible multi-wrestler matches
    try { $pdo->exec("ALTER TABLE matches_pool ADD COLUMN match_title VARCHAR(255) DEFAULT NULL AFTER id"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE matches_pool ADD COLUMN blue_count INT NOT NULL DEFAULT 1 AFTER match_type"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE matches_pool ADD COLUMN red_count INT NOT NULL DEFAULT 1 AFTER blue_count"); } catch (PDOException $e) {}

    // Blue side wrestlers for a match
    $pdo->exec("CREATE TABLE IF NOT EXISTS match_pool_blue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        match_id INT NOT NULL,
        wrestler_id INT NOT NULL,
        FOREIGN KEY (match_id) REFERENCES matches_pool(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");

    // Red side wrestlers for a match
    $pdo->exec("CREATE TABLE IF NOT EXISTS match_pool_red (
        id INT AUTO_INCREMENT PRIMARY KEY,
        match_id INT NOT NULL,
        wrestler_id INT NOT NULL,
        FOREIGN KEY (match_id) REFERENCES matches_pool(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS event_matches (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        match_pool_id INT,
        wrestler1_id INT NOT NULL,
        wrestler2_id INT NOT NULL,
        match_type VARCHAR(100) NOT NULL DEFAULT 'Singles',
        match_order INT NOT NULL DEFAULT 1,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        FOREIGN KEY (match_pool_id) REFERENCES matches_pool(id) ON DELETE SET NULL,
        FOREIGN KEY (wrestler1_id) REFERENCES wrestlers(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler2_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");
    try { $pdo->exec("ALTER TABLE event_matches ADD COLUMN match_pool_id INT AFTER event_id"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE event_matches ADD COLUMN match_title VARCHAR(255) DEFAULT NULL AFTER match_pool_id"); } catch (PDOException $e) {}

    // Event match blue/red side wrestlers
    $pdo->exec("CREATE TABLE IF NOT EXISTS event_match_blue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_match_id INT NOT NULL,
        wrestler_id INT NOT NULL,
        FOREIGN KEY (event_match_id) REFERENCES event_matches(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS event_match_red (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_match_id INT NOT NULL,
        wrestler_id INT NOT NULL,
        FOREIGN KEY (event_match_id) REFERENCES event_matches(id) ON DELETE CASCADE,
        FOREIGN KEY (wrestler_id) REFERENCES wrestlers(id) ON DELETE CASCADE
    )");

    try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(500) DEFAULT NULL"); } catch (PDOException $e) {}

    try { $pdo->exec("ALTER TABLE merch_orders ADD COLUMN region VARCHAR(100) DEFAULT NULL AFTER province"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE merch_orders ADD COLUMN latitude DECIMAL(10,8) DEFAULT NULL"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE merch_orders ADD COLUMN longitude DECIMAL(11,8) DEFAULT NULL"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE merch_orders ADD COLUMN barangay VARCHAR(255) DEFAULT NULL AFTER city"); } catch (PDOException $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS ph_regions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        code VARCHAR(20) NOT NULL UNIQUE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ph_provinces (
        id INT AUTO_INCREMENT PRIMARY KEY,
        region_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ph_cities (
        id INT AUTO_INCREMENT PRIMARY KEY,
        province_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        postal_code VARCHAR(10) NOT NULL,
        FOREIGN KEY (province_id) REFERENCES ph_provinces(id) ON DELETE CASCADE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ph_barangays (
        id INT AUTO_INCREMENT PRIMARY KEY,
        city_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        FOREIGN KEY (city_id) REFERENCES ph_cities(id) ON DELETE CASCADE
    )");

    $regionCount = $pdo->query("SELECT COUNT(*) FROM ph_regions")->fetchColumn();
    if ($regionCount == 0) {

        $pdo->exec("INSERT INTO ph_regions (name, code) VALUES
            ('National Capital Region', 'NCR'),
            ('Cordillera Administrative Region', 'CAR'),
            ('Ilocos Region', 'Region I'),
            ('Cagayan Valley', 'Region II'),
            ('Central Luzon', 'Region III'),
            ('CALABARZON', 'Region IV-A'),
            ('MIMAROPA', 'Region IV-B'),
            ('Bicol Region', 'Region V'),
            ('Western Visayas', 'Region VI'),
            ('Central Visayas', 'Region VII'),
            ('Eastern Visayas', 'Region VIII'),
            ('Zamboanga Peninsula', 'Region IX'),
            ('Northern Mindanao', 'Region X'),
            ('Davao Region', 'Region XI'),
            ('SOCCSKSARGEN', 'Region XII'),
            ('Caraga', 'Region XIII'),
            ('Bangsamoro', 'BARMM')
        ");

        $rIds = [];
        foreach ($pdo->query("SELECT id, code FROM ph_regions") as $r) { $rIds[$r['code']] = $r['id']; }

        $provinces = [
            ['Metro Manila', 'NCR'],
            ['Abra', 'CAR'], ['Apayao', 'CAR'], ['Benguet', 'CAR'], ['Ifugao', 'CAR'], ['Kalinga', 'CAR'], ['Mountain Province', 'CAR'],
            ['Ilocos Norte', 'Region I'], ['Ilocos Sur', 'Region I'], ['La Union', 'Region I'], ['Pangasinan', 'Region I'],
            ['Batanes', 'Region II'], ['Cagayan', 'Region II'], ['Isabela', 'Region II'], ['Nueva Vizcaya', 'Region II'], ['Quirino', 'Region II'],
            ['Aurora', 'Region III'], ['Bataan', 'Region III'], ['Bulacan', 'Region III'], ['Nueva Ecija', 'Region III'], ['Pampanga', 'Region III'], ['Tarlac', 'Region III'], ['Zambales', 'Region III'],
            ['Batangas', 'Region IV-A'], ['Cavite', 'Region IV-A'], ['Laguna', 'Region IV-A'], ['Quezon', 'Region IV-A'], ['Rizal', 'Region IV-A'],
            ['Marinduque', 'Region IV-B'], ['Occidental Mindoro', 'Region IV-B'], ['Oriental Mindoro', 'Region IV-B'], ['Palawan', 'Region IV-B'], ['Romblon', 'Region IV-B'],
            ['Albay', 'Region V'], ['Camarines Norte', 'Region V'], ['Camarines Sur', 'Region V'], ['Catanduanes', 'Region V'], ['Masbate', 'Region V'], ['Sorsogon', 'Region V'],
            ['Aklan', 'Region VI'], ['Antique', 'Region VI'], ['Capiz', 'Region VI'], ['Guimaras', 'Region VI'], ['Iloilo', 'Region VI'], ['Negros Occidental', 'Region VI'],
            ['Bohol', 'Region VII'], ['Cebu', 'Region VII'], ['Negros Oriental', 'Region VII'], ['Siquijor', 'Region VII'],
            ['Biliran', 'Region VIII'], ['Eastern Samar', 'Region VIII'], ['Leyte', 'Region VIII'], ['Northern Samar', 'Region VIII'], ['Samar', 'Region VIII'], ['Southern Leyte', 'Region VIII'],
            ['Zamboanga del Norte', 'Region IX'], ['Zamboanga del Sur', 'Region IX'], ['Zamboanga Sibugay', 'Region IX'],
            ['Bukidnon', 'Region X'], ['Camiguin', 'Region X'], ['Lanao del Norte', 'Region X'], ['Misamis Occidental', 'Region X'], ['Misamis Oriental', 'Region X'],
            ['Davao de Oro', 'Region XI'], ['Davao del Norte', 'Region XI'], ['Davao del Sur', 'Region XI'], ['Davao Occidental', 'Region XI'], ['Davao Oriental', 'Region XI'],
            ['Cotabato', 'Region XII'], ['Sarangani', 'Region XII'], ['South Cotabato', 'Region XII'], ['Sultan Kudarat', 'Region XII'],
            ['Agusan del Norte', 'Region XIII'], ['Agusan del Sur', 'Region XIII'], ['Dinagat Islands', 'Region XIII'], ['Surigao del Norte', 'Region XIII'], ['Surigao del Sur', 'Region XIII'],
            ['Basilan', 'BARMM'], ['Lanao del Sur', 'BARMM'], ['Maguindanao del Norte', 'BARMM'], ['Maguindanao del Sur', 'BARMM'], ['Sulu', 'BARMM'], ['Tawi-Tawi', 'BARMM'],
        ];

        $provStmt = $pdo->prepare("INSERT INTO ph_provinces (region_id, name) VALUES (?, ?)");
        foreach ($provinces as $p) {
            $provStmt->execute([$rIds[$p[1]], $p[0]]);
        }

        $pIds = [];
        foreach ($pdo->query("SELECT id, name FROM ph_provinces") as $p) { $pIds[$p['name']] = $p['id']; }

        $cities = [
            ['Metro Manila', 'Manila', '1000'],
            ['Abra', 'Bangued', '2800'], ['Apayao', 'Kabugao', '3809'], ['Benguet', 'La Trinidad', '2601'], ['Ifugao', 'Lagawe', '3600'], ['Kalinga', 'Tabuk City', '3800'], ['Mountain Province', 'Bontoc', '2616'],
            ['Ilocos Norte', 'Laoag City', '2900'], ['Ilocos Sur', 'Vigan City', '2700'], ['La Union', 'San Fernando City', '2500'], ['Pangasinan', 'Lingayen', '2401'],
            ['Batanes', 'Basco', '3900'], ['Cagayan', 'Tuguegarao City', '3500'], ['Isabela', 'Ilagan City', '3300'], ['Nueva Vizcaya', 'Bayombong', '3700'], ['Quirino', 'Cabarroguis', '3400'],
            ['Aurora', 'Baler', '3200'], ['Bataan', 'Balanga City', '2100'], ['Bulacan', 'Malolos City', '3000'], ['Nueva Ecija', 'Palayan City', '3132'], ['Pampanga', 'San Fernando City', '2000'], ['Tarlac', 'Tarlac City', '2300'], ['Zambales', 'Iba', '2201'],
            ['Batangas', 'Batangas City', '4200'], ['Cavite', 'Imus City', '4103'], ['Laguna', 'Santa Cruz', '4009'], ['Quezon', 'Lucena City', '4301'], ['Rizal', 'Antipolo City', '1870'],
            ['Marinduque', 'Boac', '4900'], ['Occidental Mindoro', 'Mamburao', '5106'], ['Oriental Mindoro', 'Calapan City', '5200'], ['Palawan', 'Puerto Princesa City', '5300'], ['Romblon', 'Romblon', '5500'],
            ['Albay', 'Legazpi City', '4500'], ['Camarines Norte', 'Daet', '4600'], ['Camarines Sur', 'Pili', '4418'], ['Catanduanes', 'Virac', '4800'], ['Masbate', 'Masbate City', '5400'], ['Sorsogon', 'Sorsogon City', '4700'],
            ['Aklan', 'Kalibo', '5600'], ['Antique', 'San Jose de Buenavista', '5700'], ['Capiz', 'Roxas City', '5800'], ['Guimaras', 'Jordan', '5045'], ['Iloilo', 'Iloilo City', '5000'], ['Negros Occidental', 'Bacolod City', '6100'],
            ['Bohol', 'Tagbilaran City', '6300'], ['Cebu', 'Cebu City', '6000'], ['Negros Oriental', 'Dumaguete City', '6200'], ['Siquijor', 'Siquijor', '6225'],
            ['Biliran', 'Naval', '6560'], ['Eastern Samar', 'Borongan City', '6800'], ['Leyte', 'Tacloban City', '6500'], ['Northern Samar', 'Catarman', '6400'], ['Samar', 'Catbalogan City', '6700'], ['Southern Leyte', 'Maasin City', '6600'],
            ['Zamboanga del Norte', 'Dipolog City', '7100'], ['Zamboanga del Sur', 'Pagadian City', '7016'], ['Zamboanga Sibugay', 'Ipil', '7001'],
            ['Bukidnon', 'Malaybalay City', '8700'], ['Camiguin', 'Mambajao', '9100'], ['Lanao del Norte', 'Tubod', '9209'], ['Misamis Occidental', 'Oroquieta City', '7207'], ['Misamis Oriental', 'Cagayan de Oro City', '9000'],
            ['Davao de Oro', 'Nabunturan', '8800'], ['Davao del Norte', 'Tagum City', '8100'], ['Davao del Sur', 'Digos City', '8002'], ['Davao Occidental', 'Malita', '8012'], ['Davao Oriental', 'Mati City', '8200'],
            ['Cotabato', 'Kidapawan City', '9400'], ['Sarangani', 'Alabel', '9501'], ['South Cotabato', 'Koronadal City', '9506'], ['Sultan Kudarat', 'Isulan', '9805'],
            ['Agusan del Norte', 'Butuan City', '8600'], ['Agusan del Sur', 'Prosperidad', '8500'], ['Dinagat Islands', 'San Jose', '8427'], ['Surigao del Norte', 'Surigao City', '8400'], ['Surigao del Sur', 'Tandag City', '8300'],
            ['Basilan', 'Isabela City', '7300'], ['Lanao del Sur', 'Marawi City', '9700'], ['Maguindanao del Norte', 'Datu Odin Sinsuat', '9601'], ['Maguindanao del Sur', 'Buluan', '9616'], ['Sulu', 'Jolo', '7400'], ['Tawi-Tawi', 'Bongao', '7500'],
        ];

        $cityStmt = $pdo->prepare("INSERT INTO ph_cities (province_id, name, postal_code) VALUES (?, ?, ?)");
        foreach ($cities as $c) {
            $cityStmt->execute([$pIds[$c[0]], $c[1], $c[2]]);
        }

        $cIds = [];
        foreach ($pdo->query("SELECT id, name, province_id FROM ph_cities") as $c) { $cIds[$c['province_id'] . '_' . $c['name']] = $c['id']; }

        $brgyStmt = $pdo->prepare("INSERT INTO ph_barangays (city_id, name) VALUES (?, ?)");
        $brgys = [
            ['Metro Manila', 'Manila', 'Ermita'],
            ['Abra', 'Bangued', 'Poblacion'],
            ['Apayao', 'Kabugao', 'Poblacion'],
            ['Benguet', 'La Trinidad', 'Poblacion'],
            ['Ifugao', 'Lagawe', 'Poblacion'],
            ['Kalinga', 'Tabuk City', 'Poblacion'],
            ['Mountain Province', 'Bontoc', 'Poblacion'],
            ['Ilocos Norte', 'Laoag City', 'Poblacion'],
            ['Ilocos Sur', 'Vigan City', 'Poblacion'],
            ['La Union', 'San Fernando City', 'Poblacion'],
            ['Pangasinan', 'Lingayen', 'Poblacion'],
            ['Batanes', 'Basco', 'Poblacion'],
            ['Cagayan', 'Tuguegarao City', 'Poblacion'],
            ['Isabela', 'Ilagan City', 'Poblacion'],
            ['Nueva Vizcaya', 'Bayombong', 'Poblacion'],
            ['Quirino', 'Cabarroguis', 'Poblacion'],
            ['Aurora', 'Baler', 'Poblacion'],
            ['Bataan', 'Balanga City', 'Poblacion'],
            ['Bulacan', 'Malolos City', 'Poblacion'],
            ['Nueva Ecija', 'Palayan City', 'Poblacion'],
            ['Pampanga', 'San Fernando City', 'Poblacion'],
            ['Tarlac', 'Tarlac City', 'Poblacion'],
            ['Zambales', 'Iba', 'Poblacion'],
            ['Batangas', 'Batangas City', 'Poblacion'],
            ['Cavite', 'Imus City', 'Poblacion'],
            ['Laguna', 'Santa Cruz', 'Poblacion'],
            ['Quezon', 'Lucena City', 'Poblacion'],
            ['Rizal', 'Antipolo City', 'Poblacion'],
            ['Marinduque', 'Boac', 'Poblacion'],
            ['Occidental Mindoro', 'Mamburao', 'Poblacion'],
            ['Oriental Mindoro', 'Calapan City', 'Poblacion'],
            ['Palawan', 'Puerto Princesa City', 'Poblacion'],
            ['Romblon', 'Romblon', 'Poblacion'],
            ['Albay', 'Legazpi City', 'Poblacion'],
            ['Camarines Norte', 'Daet', 'Poblacion'],
            ['Camarines Sur', 'Pili', 'Poblacion'],
            ['Catanduanes', 'Virac', 'Poblacion'],
            ['Masbate', 'Masbate City', 'Poblacion'],
            ['Sorsogon', 'Sorsogon City', 'Poblacion'],
            ['Aklan', 'Kalibo', 'Poblacion'],
            ['Antique', 'San Jose de Buenavista', 'Poblacion'],
            ['Capiz', 'Roxas City', 'Poblacion'],
            ['Guimaras', 'Jordan', 'Poblacion'],
            ['Iloilo', 'Iloilo City', 'Poblacion'],
            ['Negros Occidental', 'Bacolod City', 'Poblacion'],
            ['Bohol', 'Tagbilaran City', 'Poblacion'],
            ['Cebu', 'Cebu City', 'Poblacion'],
            ['Negros Oriental', 'Dumaguete City', 'Poblacion'],
            ['Siquijor', 'Siquijor', 'Poblacion'],
            ['Biliran', 'Naval', 'Poblacion'],
            ['Eastern Samar', 'Borongan City', 'Poblacion'],
            ['Leyte', 'Tacloban City', 'Poblacion'],
            ['Northern Samar', 'Catarman', 'Poblacion'],
            ['Samar', 'Catbalogan City', 'Poblacion'],
            ['Southern Leyte', 'Maasin City', 'Poblacion'],
            ['Zamboanga del Norte', 'Dipolog City', 'Poblacion'],
            ['Zamboanga del Sur', 'Pagadian City', 'Poblacion'],
            ['Zamboanga Sibugay', 'Ipil', 'Poblacion'],
            ['Bukidnon', 'Malaybalay City', 'Poblacion'],
            ['Camiguin', 'Mambajao', 'Poblacion'],
            ['Lanao del Norte', 'Tubod', 'Poblacion'],
            ['Misamis Occidental', 'Oroquieta City', 'Poblacion'],
            ['Misamis Oriental', 'Cagayan de Oro City', 'Poblacion'],
            ['Davao de Oro', 'Nabunturan', 'Poblacion'],
            ['Davao del Norte', 'Tagum City', 'Poblacion'],
            ['Davao del Sur', 'Digos City', 'Poblacion'],
            ['Davao Occidental', 'Malita', 'Poblacion'],
            ['Davao Oriental', 'Mati City', 'Poblacion'],
            ['Cotabato', 'Kidapawan City', 'Poblacion'],
            ['Sarangani', 'Alabel', 'Poblacion'],
            ['South Cotabato', 'Koronadal City', 'Poblacion'],
            ['Sultan Kudarat', 'Isulan', 'Poblacion'],
            ['Agusan del Norte', 'Butuan City', 'Poblacion'],
            ['Agusan del Sur', 'Prosperidad', 'Poblacion'],
            ['Dinagat Islands', 'San Jose', 'Poblacion'],
            ['Surigao del Norte', 'Surigao City', 'Poblacion'],
            ['Surigao del Sur', 'Tandag City', 'Poblacion'],
            ['Basilan', 'Isabela City', 'Poblacion'],
            ['Lanao del Sur', 'Marawi City', 'Poblacion'],
            ['Maguindanao del Norte', 'Datu Odin Sinsuat', 'Poblacion'],
            ['Maguindanao del Sur', 'Buluan', 'Poblacion'],
            ['Sulu', 'Jolo', 'Poblacion'],
            ['Tawi-Tawi', 'Bongao', 'Poblacion'],
        ];
        foreach ($brgys as $b) {
            $key = $pIds[$b[0]] . '_' . $b[1];
            if (isset($cIds[$key])) {
                $brgyStmt->execute([$cIds[$key], $b[2]]);
            }
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_name VARCHAR(255) NOT NULL,
        event_date VARCHAR(50) NOT NULL,
        venue VARCHAR(255),
        location VARCHAR(255),
        price_vip DECIMAL(10,2) NOT NULL DEFAULT 0,
        price_premium DECIMAL(10,2) NOT NULL DEFAULT 0,
        price_standard DECIMAL(10,2) NOT NULL DEFAULT 0,
        price_general DECIMAL(10,2) NOT NULL DEFAULT 0,
        status ENUM('On Sale','Upcoming','Draft','Completed') NOT NULL DEFAULT 'Upcoming',
        poster_path VARCHAR(500),
        total_capacity INT NOT NULL DEFAULT 5000,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS merchandise (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(255) NOT NULL,
        category VARCHAR(100) NOT NULL DEFAULT 'Apparel',
        description TEXT,
        size VARCHAR(50),
        color VARCHAR(100),
        price DECIMAL(10,2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        unisex ENUM('Yes','No') NOT NULL DEFAULT 'Yes',
        image_path VARCHAR(500),
        extra_images TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    try { $pdo->exec("ALTER TABLE merchandise ADD COLUMN description TEXT AFTER category"); } catch (PDOException $e) {}

    try { $pdo->exec("ALTER TABLE merchandise ADD COLUMN extra_images TEXT AFTER image_path"); } catch (PDOException $e) {}

    try { $pdo->exec("ALTER TABLE merchandise ADD COLUMN has_sizes TINYINT(1) NOT NULL DEFAULT 0 AFTER unisex"); } catch (PDOException $e) {}

    // Per-size stock tracking
    $pdo->exec("CREATE TABLE IF NOT EXISTS merch_sizes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        merch_id INT NOT NULL,
        size_label VARCHAR(50) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        FOREIGN KEY (merch_id) REFERENCES merchandise(id) ON DELETE CASCADE
    )");
    $merchCount = $pdo->query("SELECT COUNT(*) FROM merchandise")->fetchColumn();
    if ($merchCount == 0) {
        $pdo->exec("INSERT INTO merchandise (item_name, category, description, size, price, stock, unisex) VALUES
            ('FPW Classic Tee',           'Apparel',      'Official FPW classic t-shirt. Made from premium cotton.',           'M',        850,  50, 'Yes'),
            ('FPW Hoodie – Gold Edition', 'Apparel',      'Limited edition gold hoodie. Warm fleece lining.',                  'L',       1800,  30, 'Yes'),
            ('Thunder Poster',            'Collectibles', 'Premium quality poster of Thunder, the Heavyweight Champion.',     '',         250, 100, 'Yes'),
            ('Championship Belt Replica', 'Collectibles', 'Full-size replica of the FPW Championship Belt.',                  '',        4500,  10, 'Yes'),
            ('FPW Snapback Cap',          'Apparel',      'Adjustable snapback cap with embroidered FPW logo.',               'One Size', 650,  60, 'Yes'),
            ('FPW Training Shorts',       'Apparel',      'Comfortable training shorts with FPW branding.',                   'M',        950,  40, 'Yes'),
            ('Wrestler Action Figure',    'Collectibles', 'Detailed action figure of a FPW wrestler.',                        '',        1200,  25, 'Yes'),
            ('FPW Sticker Pack',          'Collectibles', 'Pack of 10 premium vinyl stickers.',                               '',         150, 200, 'Yes'),
            ('FPW Wristband Set',         'Accessories',  'Set of 2 silicone wristbands in gold and black.',                  'One Size', 300,  80, 'Yes'),
            ('FPW Lanyard',               'Accessories',  'Premium lanyard with FPW logo and detachable clip.',               '',         180, 120, 'Yes')
        ");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(500) NOT NULL,
        category ENUM('Announcement','Match Promo','Interview','Recap','General') NOT NULL DEFAULT 'General',
        status ENUM('Published','Draft') NOT NULL DEFAULT 'Draft',
        cover_image VARCHAR(500),
        content TEXT,
        published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS homepage_content (
        id INT AUTO_INCREMENT PRIMARY KEY,
        section_key VARCHAR(100) NOT NULL UNIQUE,
        title VARCHAR(255),
        subtitle VARCHAR(500),
        image_path VARCHAR(500),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $pdo->exec("INSERT IGNORE INTO homepage_content (section_key, title, subtitle) VALUES
        ('hero_banner',  'FPW APRIL 1 MAIN EVENT BANNER', 'MAIN EVENT — CHAMPIONSHIP NIGHT'),
        ('featured_wrestler', 'Featured Wrestler', 'Highlighting FPW\\'s finest'),
        ('merch_promo', 'Merch Promo Banner', 'Official FPW Merchandise')
    ");

    $pdo->exec("CREATE TABLE IF NOT EXISTS merch_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        order_number VARCHAR(30) NOT NULL UNIQUE,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        city VARCHAR(100),
        province VARCHAR(100),
        zip_code VARCHAR(10),
        payment_method VARCHAR(50) NOT NULL DEFAULT 'COD',
        subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
        shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
        total DECIMAL(10,2) NOT NULL DEFAULT 0,
        status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
        ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS merch_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        merch_id INT,
        item_name VARCHAR(255) NOT NULL,
        size VARCHAR(50),
        price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        FOREIGN KEY (order_id) REFERENCES merch_orders(id) ON DELETE CASCADE,
        FOREIGN KEY (merch_id) REFERENCES merchandise(id) ON DELETE SET NULL
    )");
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
