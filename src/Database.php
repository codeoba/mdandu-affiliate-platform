<?php

namespace App;

use PDO;

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(?string $dbPath = null): PDO
    {
        if (self::$pdo !== null && $dbPath === null) {
            return self::$pdo;
        }

        $path = $dbPath ?? (__DIR__ . '/../storage/app.sqlite');
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');

        self::migrate($pdo);
        self::seed($pdo);

        if ($dbPath === null) {
            self::$pdo = $pdo;
        }
        return $pdo;
    }

    public static function setConnection(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                phone TEXT NOT NULL DEFAULT '',
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL CHECK(role IN ('admin','merchant','affiliate','buyer')) DEFAULT 'affiliate',
                ref_code TEXT NOT NULL UNIQUE,
                sponsor_id INTEGER DEFAULT NULL,
                wallet_balance REAL NOT NULL DEFAULT 0,
                total_earned REAL NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL
            );

            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                merchant_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                category TEXT NOT NULL DEFAULT 'Digital',
                description TEXT NOT NULL DEFAULT '',
                price REAL NOT NULL,
                commission_type TEXT NOT NULL CHECK(commission_type IN ('percent','fixed')) DEFAULT 'percent',
                commission_value REAL NOT NULL DEFAULT 50,
                recurring_percent REAL NOT NULL DEFAULT 0,
                billing_cycle TEXT NOT NULL CHECK(billing_cycle IN ('one_time','monthly','yearly')) DEFAULT 'one_time',
                product_type TEXT NOT NULL CHECK(product_type IN ('physical','digital')) DEFAULT 'physical',
                digital_file_path TEXT NOT NULL DEFAULT '',
                auto_license_key INTEGER NOT NULL DEFAULT 0,
                gravity_score REAL NOT NULL DEFAULT 12.5,
                total_sales INTEGER NOT NULL DEFAULT 0,
                sales_page_url TEXT NOT NULL DEFAULT '',
                affiliate_tools TEXT NOT NULL DEFAULT '',
                bump_title TEXT NOT NULL DEFAULT '',
                bump_price REAL NOT NULL DEFAULT 0,
                jv_user_id INTEGER DEFAULT NULL,
                jv_share_percent REAL NOT NULL DEFAULT 0,
                stock_qty INTEGER NOT NULL DEFAULT 999,
                image_url TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL,
                FOREIGN KEY (merchant_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS clicks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                affiliate_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL DEFAULT 0,
                tid TEXT NOT NULL DEFAULT '',
                ip_hash TEXT NOT NULL DEFAULT '',
                user_agent TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                FOREIGN KEY (affiliate_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_code TEXT NOT NULL UNIQUE,
                product_id INTEGER NOT NULL,
                merchant_id INTEGER NOT NULL,
                affiliate_id INTEGER DEFAULT NULL,
                tier2_affiliate_id INTEGER DEFAULT NULL,
                tid TEXT NOT NULL DEFAULT '',
                bump_added INTEGER NOT NULL DEFAULT 0,
                buyer_name TEXT NOT NULL,
                buyer_phone TEXT NOT NULL,
                buyer_location TEXT NOT NULL DEFAULT '',
                quantity INTEGER NOT NULL DEFAULT 1,
                unit_price REAL NOT NULL,
                gross_amount REAL NOT NULL,
                commission_amount REAL NOT NULL DEFAULT 0,
                tier2_commission REAL NOT NULL DEFAULT 0,
                platform_fee REAL NOT NULL DEFAULT 0,
                merchant_net REAL NOT NULL DEFAULT 0,
                payment_method TEXT NOT NULL DEFAULT 'cod',
                payment_status TEXT NOT NULL DEFAULT 'unpaid',
                gateway_ref TEXT NOT NULL DEFAULT '',
                license_key TEXT NOT NULL DEFAULT '',
                download_token TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL CHECK(status IN ('pending','shipped','completed','cancelled')) DEFAULT 'pending',
                created_at INTEGER NOT NULL,
                completed_at INTEGER DEFAULT NULL,
                FOREIGN KEY (product_id) REFERENCES products(id),
                FOREIGN KEY (merchant_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS wallet_ledger (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                order_id INTEGER DEFAULT NULL,
                tx_type TEXT NOT NULL,
                amount REAL NOT NULL,
                balance_after REAL NOT NULL,
                note TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS payouts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                amount REAL NOT NULL,
                method TEXT NOT NULL,
                account TEXT NOT NULL,
                status TEXT NOT NULL CHECK(status IN ('pending','paid','rejected')) DEFAULT 'pending',
                admin_note TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                processed_at INTEGER DEFAULT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS fraud_alerts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                affiliate_id INTEGER DEFAULT NULL,
                order_id INTEGER DEFAULT NULL,
                reason TEXT NOT NULL,
                ip_hash TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL
            );

            CREATE TABLE IF NOT EXISTS short_links (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                affiliate_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                tid TEXT NOT NULL DEFAULT '',
                clicks INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL,
                FOREIGN KEY (affiliate_id) REFERENCES users(id),
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS subscriptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                merchant_id INTEGER NOT NULL,
                affiliate_id INTEGER DEFAULT NULL,
                tier2_affiliate_id INTEGER DEFAULT NULL,
                buyer_name TEXT NOT NULL,
                buyer_phone TEXT NOT NULL,
                amount REAL NOT NULL,
                billing_cycle TEXT NOT NULL DEFAULT 'monthly',
                status TEXT NOT NULL CHECK(status IN ('active','paused','cancelled')) DEFAULT 'active',
                next_billing_at INTEGER NOT NULL,
                cycles_paid INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL,
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS notifications_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                channel TEXT NOT NULL CHECK(channel IN ('whatsapp','sms','email')) DEFAULT 'whatsapp',
                recipient TEXT NOT NULL,
                subject TEXT NOT NULL DEFAULT '',
                message TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'sent',
                created_at INTEGER NOT NULL
            );

            CREATE TABLE IF NOT EXISTS promo_assets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER NOT NULL,
                merchant_id INTEGER NOT NULL,
                asset_type TEXT NOT NULL CHECK(asset_type IN ('swipe','banner','video')) DEFAULT 'swipe',
                title TEXT NOT NULL,
                content TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS disputes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                buyer_phone TEXT NOT NULL,
                reason TEXT NOT NULL,
                status TEXT NOT NULL CHECK(status IN ('open','approved_refund','rejected')) DEFAULT 'open',
                admin_note TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                resolved_at INTEGER DEFAULT NULL,
                FOREIGN KEY (order_id) REFERENCES orders(id)
            );

            CREATE TABLE IF NOT EXISTS reviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER NOT NULL,
                user_id INTEGER DEFAULT NULL,
                reviewer_name TEXT NOT NULL,
                rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5),
                comment TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS watchlist (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                created_at INTEGER NOT NULL,
                UNIQUE(user_id, product_id),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (product_id) REFERENCES products(id)
            );

            CREATE TABLE IF NOT EXISTS support_tickets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                subject TEXT NOT NULL,
                message TEXT NOT NULL,
                admin_reply TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL CHECK(status IN ('open','answered','closed')) DEFAULT 'open',
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS admin_audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER NOT NULL,
                action TEXT NOT NULL,
                details TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL,
                FOREIGN KEY (admin_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS pages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                meta_description TEXT NOT NULL DEFAULT '',
                content TEXT NOT NULL DEFAULT '',
                show_in_nav INTEGER NOT NULL DEFAULT 0,
                show_in_footer INTEGER NOT NULL DEFAULT 1,
                is_published INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL,
                updated_at INTEGER NOT NULL
            );
        ");

        // Safe column upgrades if upgrading an existing v1.0 SQLite DB
        $cols = $pdo->query("PRAGMA table_info(products)")->fetchAll(\PDO::FETCH_COLUMN, 1);
        $alters = [
            'recurring_percent' => 'ALTER TABLE products ADD COLUMN recurring_percent REAL NOT NULL DEFAULT 0',
            'billing_cycle' => "ALTER TABLE products ADD COLUMN billing_cycle TEXT NOT NULL DEFAULT 'one_time'",
            'gravity_score' => 'ALTER TABLE products ADD COLUMN gravity_score REAL NOT NULL DEFAULT 12.5',
            'total_sales' => 'ALTER TABLE products ADD COLUMN total_sales INTEGER NOT NULL DEFAULT 0',
            'sales_page_url' => "ALTER TABLE products ADD COLUMN sales_page_url TEXT NOT NULL DEFAULT ''",
            'affiliate_tools' => "ALTER TABLE products ADD COLUMN affiliate_tools TEXT NOT NULL DEFAULT ''",
            'bump_title' => "ALTER TABLE products ADD COLUMN bump_title TEXT NOT NULL DEFAULT ''",
            'bump_price' => 'ALTER TABLE products ADD COLUMN bump_price REAL NOT NULL DEFAULT 0',
            'jv_user_id' => 'ALTER TABLE products ADD COLUMN jv_user_id INTEGER DEFAULT NULL',
            'jv_share_percent' => 'ALTER TABLE products ADD COLUMN jv_share_percent REAL NOT NULL DEFAULT 0',
            'product_type' => "ALTER TABLE products ADD COLUMN product_type TEXT NOT NULL DEFAULT 'physical'",
            'digital_file_path' => "ALTER TABLE products ADD COLUMN digital_file_path TEXT NOT NULL DEFAULT ''",
            'auto_license_key' => 'ALTER TABLE products ADD COLUMN auto_license_key INTEGER NOT NULL DEFAULT 0',
        ];
        foreach ($alters as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                $pdo->exec($sql);
            }
        }
        $uCols = $pdo->query("PRAGMA table_info(users)")->fetchAll(\PDO::FETCH_COLUMN, 1);
        if (!in_array('sponsor_id', $uCols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN sponsor_id INTEGER DEFAULT NULL');
        }
        if (!in_array('api_key', $uCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN api_key TEXT NOT NULL DEFAULT ''");
        }
        foreach ([
            'bio' => "ALTER TABLE users ADD COLUMN bio TEXT NOT NULL DEFAULT ''",
            'avatar_url' => "ALTER TABLE users ADD COLUMN avatar_url TEXT NOT NULL DEFAULT ''",
            'payout_method' => "ALTER TABLE users ADD COLUMN payout_method TEXT NOT NULL DEFAULT 'M-Pesa'",
            'payout_account' => "ALTER TABLE users ADD COLUMN payout_account TEXT NOT NULL DEFAULT ''",
            'location' => "ALTER TABLE users ADD COLUMN location TEXT NOT NULL DEFAULT ''",
            'is_verified' => 'ALTER TABLE users ADD COLUMN is_verified INTEGER NOT NULL DEFAULT 0',
        ] as $col => $sql) {
            if (!in_array($col, $uCols, true)) {
                $pdo->exec($sql);
            }
        }
        $cCols = $pdo->query("PRAGMA table_info(clicks)")->fetchAll(\PDO::FETCH_COLUMN, 1);
        if (!in_array('tid', $cCols, true)) {
            $pdo->exec("ALTER TABLE clicks ADD COLUMN tid TEXT NOT NULL DEFAULT ''");
        }
        $oCols = $pdo->query("PRAGMA table_info(orders)")->fetchAll(\PDO::FETCH_COLUMN, 1);
        foreach ([
            'tier2_affiliate_id' => 'ALTER TABLE orders ADD COLUMN tier2_affiliate_id INTEGER DEFAULT NULL',
            'tid' => "ALTER TABLE orders ADD COLUMN tid TEXT NOT NULL DEFAULT ''",
            'bump_added' => 'ALTER TABLE orders ADD COLUMN bump_added INTEGER NOT NULL DEFAULT 0',
            'tier2_commission' => 'ALTER TABLE orders ADD COLUMN tier2_commission REAL NOT NULL DEFAULT 0',
            'payment_method' => "ALTER TABLE orders ADD COLUMN payment_method TEXT NOT NULL DEFAULT 'cod'",
            'payment_status' => "ALTER TABLE orders ADD COLUMN payment_status TEXT NOT NULL DEFAULT 'unpaid'",
            'gateway_ref' => "ALTER TABLE orders ADD COLUMN gateway_ref TEXT NOT NULL DEFAULT ''",
            'license_key' => "ALTER TABLE orders ADD COLUMN license_key TEXT NOT NULL DEFAULT ''",
            'download_token' => "ALTER TABLE orders ADD COLUMN download_token TEXT NOT NULL DEFAULT ''",
        ] as $col => $sql) {
            if (!in_array($col, $oCols, true)) {
                $pdo->exec($sql);
            }
        }
    }

    public static function seed(PDO $pdo): void
    {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $now = time();
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['platform_fee_percent', '5']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['tier2_override_percent', '5']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['monthly_bonus_pool', '250000']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['gateway_webhook_secret', 'mdandu_webhook_secret_2026']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['notification_webhook_url', '']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['gateway_mode', 'sandbox']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['azampay_client_id', '']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['azampay_api_key', '']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['mpesa_shortcode', '']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['site_name', 'MdanduBank']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['site_domain', 'http://localhost:8080']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['site_tagline', 'ClickBank-Style Performance Affiliate & Vendor Marketplace']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['support_email', 'support@mdandu.co.tz']);
        $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)')->execute(['support_phone', '+255 712 000 001']);

        $users = [
            ['Admin Mkuu', 'admin@mdandu.co.tz', '0712000001', 'Admin123!', 'admin', 'ADM001'],
            ['Bongo Digital Academy', 'merchant@mdandu.co.tz', '0754000002', 'Merchant123!', 'merchant', 'MER001'],
            ['Swahili SaaS & Gadgets', 'zuri@mdandu.co.tz', '0784000003', 'Merchant123!', 'merchant', 'MER002'],
            ['Juma Promoter', 'affiliate@mdandu.co.tz', '0655000004', 'Affiliate123!', 'affiliate', 'JUMA10'],
            ['Amina Sales', 'amina@mdandu.co.tz', '0688000005', 'Affiliate123!', 'affiliate', 'AMINA20'],
        ];

        $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, ref_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($users as $u) {
            $stmt->execute([$u[0], $u[1], $u[2], password_hash($u[3], PASSWORD_DEFAULT), $u[4], $u[5], $now]);
        }

        $products = [
            [
                2, 'Masterclass ya Biashara Mtandaoni & Ads', 'E-Business & Marketing',
                'Kozi kamili ya video (masaa 12) ya kutengeneza matangazo yanayouza Facebook, Instagram & TikTok.',
                60000, 'percent', 50, 0, 'one_time', 84.6, 142,
                'https://mdandu.co.tz/offers/ads-masterclass',
                "WhatsApp Swipe:\n\"Unataka kukuza mauzo yako Instagram & TikTok? Jiunge na Masterclass hii leo kwa TZS 60,000 tu!\"",
                999, 'Bonus: 100+ Winning Ad Copy Templates', 15000
            ],
            [
                3, 'PosSmart Cloud — Mfumo wa Mauzo ya Duka', 'Software & SaaS',
                'Programu ya kusimamia duka, stock, na faida kila siku kwa simu au kompyuta (Malipo ya Kila Mwezi).',
                45000, 'percent', 40, 30, 'monthly', 68.2, 89,
                'https://mdandu.co.tz/offers/possmart',
                "Promo Hook:\n\"Acha kupoteza hesabu za duka! Tumia PosSmart Cloud kwa TZS 45,000/mwezi.\"",
                999
            ],
            [
                2, 'Mwongozo wa Afya & Kupunguza Uzito (28-Day Plan)', 'Health & Fitness',
                'Ratiba ya vyakula vya Kitanzania na mazoezi ya nyumbani bila kwenda Gym (PDF + Video).',
                35000, 'percent', 60, 0, 'one_time', 92.4, 215,
                'https://mdandu.co.tz/offers/28-day-fit',
                "TikTok Caption:\n\"Punguza uzito ndani ya siku 28 kwa vyakula vyetu vya nyumbani! Bonyeza link kwenye bio.\"",
                999
            ],
            [
                3, 'Smartwatch Ultra X + Earbuds Bundle', 'E-Commerce Gadgets',
                'Saa janja yenye Bluetooth calls + Earbuds za kisasa. Tunatuma mikoa yote.',
                85000, 'fixed', 15000, 0, 'one_time', 54.0, 64,
                'https://mdandu.co.tz/offers/ultra-bundle',
                "WhatsApp Status:\n\"Ofa ya Leo! Smartwatch + Earbuds kwa TZS 85,000 tu. Lipia ukipokea!\"",
                40
            ],
            [
                2, 'Canva & CapCut Pro Templates Pack (500+)', 'Design & Creator Tools',
                'Mkusanyiko wa templates 500+ za matangazo ya biashara na reels za kisasa.',
                25000, 'percent', 65, 0, 'one_time', 47.8, 76,
                'https://mdandu.co.tz/offers/creator-pack',
                "Instagram Story:\n\"Tengeneza matangazo makali ndani ya dakika 2 na templates 500+!\"",
                999
            ],
            [
                3, 'BongoDropship Suppliers Directory 2026', 'E-Business & Marketing',
                'Orodha ya wauzaji wa jumla Kariakoo, China & Dubai + namba zao za WhatsApp.',
                40000, 'percent', 50, 20, 'monthly', 77.1, 118,
                'https://mdandu.co.tz/offers/suppliers-dir',
                "Promo Script:\n\"Pata wauzaji wa jumla wa moja kwa moja bila madalali!\"",
                999
            ],
        ];

        $pStmt = $pdo->prepare('
            INSERT INTO products (
                merchant_id, title, category, description, price,
                commission_type, commission_value, recurring_percent, billing_cycle,
                gravity_score, total_sales, sales_page_url, affiliate_tools, stock_qty, bump_title, bump_price, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($products as $p) {
            $pStmt->execute([
                $p[0], $p[1], $p[2], $p[3], $p[4],
                $p[5], $p[6], $p[7], $p[8],
                $p[9], $p[10], $p[11], $p[12], $p[13], $p[14] ?? '', $p[15] ?? 0, $now
            ]);
        }
        $pdo->exec('UPDATE users SET sponsor_id = 4 WHERE id = 5');
        $pdo->exec("UPDATE users SET api_key = 'mdk_mer001_demo2026', is_verified = 1 WHERE id = 2");
        $pdo->exec("UPDATE users SET api_key = 'mdk_mer002_demo2026', is_verified = 1 WHERE id = 3");
        $pdo->exec("UPDATE products SET product_type = 'digital', auto_license_key = 1 WHERE id IN (1, 2, 3, 5, 6)");

        $revStmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, reviewer_name, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $revStmt->execute([1, 4, 'Juma Promoter', 5, 'Kozi bora sana, inauzika kirahisi sana kupitia WhatsApp na TikTok!', $now]);
        $revStmt->execute([2, 5, 'Amina Sales', 5, 'Wateja wenye maduka wanaipenda sana PosSmart Cloud.', $now]);

        $paStmt = $pdo->prepare('INSERT INTO promo_assets (product_id, merchant_id, asset_type, title, content, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $paStmt->execute([1, 2, 'swipe', 'WhatsApp Status & Broadcast Script', "Je, unatumia simu yako kutengeneza kipato? Jiunge na Masterclass ya Ads leo uanze kuuza mtandaoni kama pro!", $now]);
        $paStmt->execute([2, 3, 'swipe', 'TikTok / Reels Hook Kwa Wenye Maduka', "Acha kupoteza hesabu za duka! PosSmart Cloud inarekodi mauzo na faida kila siku kwa TZS 45,000/mwezi tu.", $now]);
        $paStmt->execute([1, 2, 'video', 'Video ya Utangulizi (Promo VSL)', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $now]);

        $pagesSeed = [
            ['about', 'Kuhusu MdanduBank', 'Kuhusu jukwaa la affiliate na wafanyabiashara la MdanduBank.', "MdanduBank ni jukwaa la kibiashara linalowaunganisha Wafanyabiashara (Vendors) wenye bidhaa bora na Ma-Affiliate (Promoters) wanaouza bidhaa hizo mtandaoni na kulipwa kamisheni papo hapo.\n\nLengo letu ni kuwawezesha vijana na wauzaji wa Afrika Mashariki kujenga kipato halali mtandaoni.", 1, 1],
            ['how-it-works', 'Jinsi Inavyofanya Kazi', 'Mwongozo wa kuanza kuuza au kutangaza bidhaa kwenye MdanduBank.', "1. Fungua akaunti bure kama Affiliate au Merchant.\n2. Chagua bidhaa yenye Gravity na Kamisheni kubwa sokoni.\n3. Nakili HopLink au Short-Link yako na usambaze WhatsApp, TikTok, au Instagram.\n4. Mteja akinunua, kamisheni inaingia moja kwa moja kwenye Wallet yako!", 0, 1],
            ['terms', 'Vigezo na Masharti', 'Sheria na masharti ya matumizi ya MdanduBank.', "Kwa kutumia MdanduBank, unakubali kuuza na kutangaza bidhaa halali kwa uaminifu bila udanganyifu (click spam au self-referral). Akaunti zinazokiuka masharti zinaweza kusitishwa.", 0, 1],
            ['privacy', 'Sera ya Faragha', 'Namna tunavyolinda taarifa zako binafsi.', "Tunahifadhi taarifa zako za mawasiliano na malipo kwa usalama wa hali ya juu na hatuziuzi kwa watu wa nje.", 0, 1],
            ['faq', 'Maswali ya Mara kwa Mara (FAQ)', 'Majibu ya maswali yanayoulizwa sana kuhusu MdanduBank.', "Swali: Kima cha chini cha kutoa pesa ni kiasi gani?\nJibu: TZS 5,000 kupitia M-Pesa, Tigo Pesa, Airtel Money, au Benki.\n\nSwali: Cookie ya HopLink inadumu kwa muda gani?\nJibu: Siku 60 kamili.", 0, 1],
        ];
        $pgStmt = $pdo->prepare('INSERT OR IGNORE INTO pages (slug, title, meta_description, content, show_in_nav, show_in_footer, is_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)');
        foreach ($pagesSeed as $pg) {
            $pgStmt->execute([$pg[0], $pg[1], $pg[2], $pg[3], $pg[4], $pg[5], $now, $now]);
        }
    }
}
