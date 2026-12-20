<?php
/**
 * Java in Paradise - Database Connection & Migration
 * 100% PDO Prepared Statements
 */

require_once __DIR__ . '/config.php';

function get_db_connection() {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    try {
        if (DB_TYPE === 'sqlite') {
            $dbDir = dirname(DB_SQLITE_PATH);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }
            $dsn = 'sqlite:' . DB_SQLITE_PATH;
            $pdo = new PDO($dsn);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $dsn = 'mysql:host=' . DB_MYSQL_HOST . ';dbname=' . DB_MYSQL_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_MYSQL_USER, DB_MYSQL_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
        }

        // Initialize schema if not exists
        init_db_schema($pdo);

        return $pdo;
    } catch (PDOException $e) {
        die('Database Connection Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}

function init_db_schema(PDO $pdo) {
    // Check if tables already exist
    $tableCheck = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='admins'")->fetch();
    if ($tableCheck) {
        return; // Schema already initialized
    }

    // 1. Admins table
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        full_name TEXT NOT NULL,
        role TEXT DEFAULT 'admin',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_login DATETIME
    );");

    // 2. Glamping Types table
    $pdo->exec("CREATE TABLE IF NOT EXISTS glamping_types (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        short_desc TEXT,
        full_desc TEXT,
        capacity INTEGER NOT NULL DEFAULT 2,
        bed_type TEXT DEFAULT 'Queen Bed',
        price_per_night REAL NOT NULL,
        weekend_price REAL,
        image TEXT,
        is_available INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    // 3. Facilities Master Data
    $pdo->exec("CREATE TABLE IF NOT EXISTS facilities (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        icon TEXT,
        category TEXT DEFAULT 'glamping'
    );");

    // 4. Glamping - Facilities Pivot
    $pdo->exec("CREATE TABLE IF NOT EXISTS glamping_facilities (
        glamping_id INTEGER,
        facility_id INTEGER,
        PRIMARY KEY (glamping_id, facility_id),
        FOREIGN KEY (glamping_id) REFERENCES glamping_types(id) ON DELETE CASCADE,
        FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
    );");

    // 5. Cafe Menu table
    $pdo->exec("CREATE TABLE IF NOT EXISTS cafe_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        category TEXT NOT NULL,
        description TEXT,
        price REAL NOT NULL,
        image TEXT,
        is_popular INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    // 6. Bookings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_code TEXT UNIQUE NOT NULL,
        guest_name TEXT NOT NULL,
        guest_phone TEXT NOT NULL,
        guest_email TEXT NOT NULL,
        glamping_id INTEGER NOT NULL,
        check_in DATE NOT NULL,
        check_out DATE NOT NULL,
        total_guests INTEGER NOT NULL DEFAULT 2,
        total_nights INTEGER NOT NULL DEFAULT 1,
        subtotal REAL NOT NULL,
        extra_package REAL DEFAULT 0,
        extra_package_name TEXT,
        unique_code INTEGER DEFAULT 0,
        grand_total REAL NOT NULL,
        status TEXT DEFAULT 'Pending',
        payment_method TEXT DEFAULT 'QRIS',
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        confirmed_at DATETIME,
        FOREIGN KEY (glamping_id) REFERENCES glamping_types(id)
    );");

    // 7. Settings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key TEXT PRIMARY KEY,
        setting_value TEXT
    );");

    // 8. Login Rate Limiting table (for brute-force prevention)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        ip_address TEXT PRIMARY KEY,
        attempts INTEGER DEFAULT 1,
        last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    // 9. Gallery Items (9:16 vertical reels / photos)
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        caption TEXT,
        media_type TEXT DEFAULT 'image',
        media_url TEXT NOT NULL,
        category TEXT DEFAULT 'Glamping',
        is_featured INTEGER DEFAULT 1,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    // Insert Default Seed Data
    seed_default_data($pdo);
    seed_gallery_data($pdo);
}

function seed_gallery_data(PDO $pdo) {
    // Check if gallery items already exist
    $count = $pdo->query("SELECT COUNT(*) FROM gallery_items")->fetchColumn();
    if ($count > 0) return;

    $items = [
        ['Sunrise dari Geodome Glamping', 'Pagi hari berselimut kabut sejuk di teras kayu Geodome Suite.', 'image', 'assets/images/hero_glamping.jpg', 'Glamping', 1, 1],
        ['Suasana Senja di Cafe Rimba', 'Lentera gantung hangat dan obrolan santai di bawah rindang pinus.', 'image', 'assets/images/cafe_nature.jpg', 'Cafe Alam', 1, 2],
        ['Malam Api Unggun Bohemian Safari', 'Kenyamanan tenda safari mewah dipadukan kehangatan api unggun di bawah bintang.', 'image', 'assets/images/glamping_safari.jpg', 'Glamping', 1, 3],
        ['Video Pesona Kabut Hutan Pinus', 'Kabut pagi yang mistis dan menenangkan di lereng bukit Java in Paradise.', 'video', 'https://assets.mixkit.co/videos/preview/mixkit-fog-over-a-green-pine-forest-41551-large.mp4', 'Suasana Rimba', 1, 4],
        ['Seduhan Manual Brew Kopi Lereng', 'Aroma semerbak arabika single origin hasil panen kebun edukasi setempat.', 'image', 'assets/images/cafe_nature.jpg', 'Cafe Alam', 1, 5],
        ['Tur Edukasi Botani & Tanaman Obat', 'Pengalaman mengenal dan memetik tanaman herbal organik bersama pemandu lokal.', 'image', 'assets/images/hero_glamping.jpg', 'Edu-Tourisme', 1, 6]
    ];

    $stmt = $pdo->prepare("INSERT INTO gallery_items (title, caption, media_type, media_url, category, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($items as $it) {
        $stmt->execute($it);
    }
}

function seed_default_data(PDO $pdo) {
    // 1. Default Admin (Password: Paradise@2026!)
    $defaultAdminPass = password_hash('Paradise@2026!', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO admins (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['admin', $defaultAdminPass, 'Manager Java in Paradise', 'superadmin']);

    // 2. Default Settings
    $settings = [
        'site_name' => 'Java in Paradise',
        'site_tagline' => 'Edu-Tourisme, Eco-Luxury Glamping & Forest Cafe',
        'whatsapp_number' => '6281234567890',
        'qris_merchant_name' => 'JAVA IN PARADISE ECO TOUR',
        'address' => 'Kawasan Wisata Lereng Pinus, Desa Alam Indah, Jawa Barat',
        'email' => 'reservation@javainparadise.id',
        'bank_name' => 'Bank Central Asia (BCA)',
        'bank_account' => '827-091-2384',
        'bank_holder' => 'Java in Paradise Official',
        'hero_title' => 'Harmoni Alam, Kenyamanan Glamping Mewah & Nuansa Cafe Rimba',
        'hero_subtitle' => 'Rasakan pengalaman edu-tourisme autentik di tengah sejuknya perbukitan pinus dengan kenyamanan glamping kelas dunia dan aroma kopi istimewa.'
    ];
    $stmtSet = $pdo->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($settings as $key => $val) {
        $stmtSet->execute([$key, $val]);
    }

    // 3. Default Facilities
    $facilities = [
        ['King-Size Ergonomic Bed', 'bi-door-open', 'glamping'],
        ['Ensuite Bathroom & Water Heater', 'bi-droplet', 'glamping'],
        ['Private Mountain View Deck', 'bi-compass', 'glamping'],
        ['Private Bonfire / Api Unggun Area', 'bi-fire', 'glamping'],
        ['Free Breakfast Cafe Alam 2 Pax', 'bi-cup-hot', 'glamping'],
        ['High-Speed Starlink Wi-Fi', 'bi-wifi', 'glamping'],
        ['Artisan Tea & Coffee Bar', 'bi-cup', 'glamping'],
        ['Electric Outlets & Warm Ambient Lights', 'bi-lightning-charge', 'glamping']
    ];
    $stmtFac = $pdo->prepare("INSERT INTO facilities (name, icon, category) VALUES (?, ?, ?)");
    foreach ($facilities as $fac) {
        $stmtFac->execute($fac);
    }

    // 4. Default Glamping Units
    $units = [
        [
            'name' => 'Geodome Sunrise Valley Suite',
            'slug' => 'geodome-sunrise-valley',
            'short_desc' => 'Tenda kubah futuristik transparan dengan pemandangan langsung sunrise lembah pegunungan dan kabut pinus.',
            'full_desc' => 'Geodome Sunrise Valley Suite menawarkan pengalaman glamping premium dengan dinding kubah transparan tahan cuaca. Dilengkapi kasur King-size berstandar hotel bintang 5, kamar mandi privat dengan air panas belerang alami, teras kayu luas, dan private bonfire untuk malam penuh kehangatan di bawah taburan bintang.',
            'capacity' => 2,
            'bed_type' => '1 King Bed Suite',
            'price_per_night' => 850000,
            'weekend_price' => 1050000,
            'image' => 'assets/images/hero_glamping.jpg',
            'is_available' => 1,
            'facility_ids' => [1, 2, 3, 4, 5, 6, 7, 8]
        ],
        [
            'name' => 'Bohemian Safari Canvas Villa',
            'slug' => 'bohemian-safari-canvas',
            'short_desc' => 'Tenda kanvas premium berkonsep safari etnik Afrika-Jawa dengan teras kayu gantung menghadap perbukitan hijau.',
            'full_desc' => 'Rasakan sensasi petualangan autentik dalam balutan kemewahan Bohemian Safari Canvas. Dikelilingi pohon pinus tinggi dan perkebunan teh organik. Setiap unit dilengkapi hammock santai, area santai terbuka dengan lentera antik, kamar mandi semi-outdoor beratap kaca, dan sarapan ala carte dari Cafe Rimba.',
            'capacity' => 3,
            'bed_type' => '1 King Bed + 1 Daybed',
            'price_per_night' => 650000,
            'weekend_price' => 800000,
            'image' => 'assets/images/glamping_safari.jpg',
            'is_available' => 1,
            'facility_ids' => [1, 2, 3, 4, 5, 6, 7]
        ],
        [
            'name' => 'Riverside Pine Wood Cottage',
            'slug' => 'riverside-pine-cottage',
            'short_desc' => 'Cottage kayu jati daur ulang tepat di samping gemericik sungai jernih pegunungan dengan private plunge pool air hangat.',
            'full_desc' => 'Pilihan istimewa untuk keluarga atau liburan intim. Riverside Cottage dibangun dari kayu jati berkualitas dengan desain arsitektur ramah lingkungan. Dilengkapi suara alami gemericik aliran sungai pegunungan, balkon santai di atas air, dan akses langsung ke kebun edukasi tanaman herbal.',
            'capacity' => 4,
            'bed_type' => '2 Queen Beds',
            'price_per_night' => 1250000,
            'weekend_price' => 1450000,
            'image' => 'assets/images/hero_glamping.jpg',
            'is_available' => 1,
            'facility_ids' => [1, 2, 3, 4, 5, 6, 7, 8]
        ]
    ];

    $stmtUnit = $pdo->prepare("INSERT INTO glamping_types (name, slug, short_desc, full_desc, capacity, bed_type, price_per_night, weekend_price, image, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtUnitFac = $pdo->prepare("INSERT INTO glamping_facilities (glamping_id, facility_id) VALUES (?, ?)");

    foreach ($units as $u) {
        $stmtUnit->execute([
            $u['name'], $u['slug'], $u['short_desc'], $u['full_desc'],
            $u['capacity'], $u['bed_type'], $u['price_per_night'], $u['weekend_price'],
            $u['image'], $u['is_available']
        ]);
        $glampingId = $pdo->lastInsertId();
        foreach ($u['facility_ids'] as $fid) {
            $stmtUnitFac->execute([$glampingId, $fid]);
        }
    }

    // 5. Default Cafe Menu
    $cafeItems = [
        ['Paradise Cold Brew Nitro', 'Kopi Spesial', 'Kopi arabika single origin lereng gunung diseduh dingin 18 jam dengan infus nitrogen menghasilkan tekstur lembut creamy alami.', 32000, 'assets/images/cafe_nature.jpg', 1],
        ['Pine Forest Smoked Latte', 'Kopi Spesial', 'Espresso double shot dipadukan dengan susu segar lokal dan sentuhan aroma kayu pinus serta gula aren organik.', 28000, 'assets/images/cafe_nature.jpg', 1],
        ['Wedang Rempah Mahadewi', 'Minuman Herbal Tradisional', 'Minuman herbal hangat racikan sereh segar, jahe merah bakar, kayu manis, cengkeh, dan madu hutan murni.', 24000, 'assets/images/cafe_nature.jpg', 1],
        ['Sunrise Smoked Beef Brisket Rice', 'Hidangan Utama', 'Daging sapi asap pilihan 12 jam dengan sambal matah kecombrang segar dan nasi daun jeruk harum.', 48000, 'assets/images/cafe_nature.jpg', 1],
        ['Almond Cinnamon Pine Croissant', 'Pastry & Roti Alam', 'Croissant mentega renyah berlapis dengan taburan kacang almond panggang dan bubuk kayu manis hutan.', 26000, 'assets/images/cafe_nature.jpg', 0],
        ['Singkong Krispi Garlic Herbs', 'Camilan Santai', 'Singkong empuk gurih rempah bawang putih lokal disajikan dengan cocolan sambal roa pedas manis.', 22000, 'assets/images/cafe_nature.jpg', 0]
    ];

    $stmtCafe = $pdo->prepare("INSERT INTO cafe_items (name, category, description, price, image, is_popular) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($cafeItems as $item) {
        $stmtCafe->execute($item);
    }
}
