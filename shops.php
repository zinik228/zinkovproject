<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Наши магазины — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .shop-container { 
            display: flex; 
            flex-direction: column; 
            gap: 40px; 
            margin: 40px 0; 
        }
        .shop-card { 
            background: white; 
            border-radius: 12px; 
            overflow: hidden; 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border: 1px solid #eee;
        }
        .shop-info { padding: 40px; }
        .shop-info h3 { font-size: 24px; color: var(--primary); margin-bottom: 15px; }
        .shop-map { 
            background: #f0f2f5; 
            min-height: 350px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: #888; 
            font-style: italic;
            border-left: 1px solid #eee;
            position: relative;
            overflow: hidden;
        }
        .shop-map iframe {
            width: 100% !important;
            height: 350px !important;
            border: 0 !important;
            position: absolute;
            top: 0;
            left: 0;
        }
        .shop-map > div {
            width: 100% !important;
            height: 100% !important;
            position: relative;
        }
        .shop-map iframe,
        .shop-map iframe[style],
        .shop-map div[style] {
            width: 100% !important;
            height: 350px !important;
            max-width: none !important;
            max-height: none !important;
            min-width: 100% !important;
            min-height: 350px !important;
        }
        .shop-map div[style*="300px"],
        .shop-map div[style*="354px"] {
            width: 100% !important;
            height: 100% !important;
        }
        .shop-map .ymaps-2-1-79-map,
        .shop-map [class*="ymaps"] {
            width: 100% !important;
            height: 350px !important;
        }
        .shop-map [class*="gm-"],
        .shop-map [id*="gmap"] {
            width: 100% !important;
            height: 350px !important;
        }
        .main-badge { 
            background: var(--accent); 
            color: black; 
            padding: 5px 12px; 
            border-radius: 4px; 
            font-size: 11px; 
            font-weight: bold; 
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 10px;
        }
        .contact-item { margin-bottom: 12px; font-size: 15px; }
        .contact-item b { color: var(--primary); }
    </style>
</head>
<body>
<?php session_start(); 
require_once 'php/db.php';
require_once 'php/check_blocked.php';
checkUserBlocked($conn);
?>
    <header class="header-main">
        <div class="header-content">
            <a href="index.php" class="logo">ЗИНКОВ<span>МАРКЕТ</span></a>
            <div class="search-container">
                <form action="php/search.php" method="GET" style="display: flex; width: 100%;">
                    <input type="text" name="q" placeholder="Поиск по каталогу..." style="flex: 1;">
                    <button type="submit" class="search-btn">Найти</button>
                </form>
            </div>
            <nav class="main-nav" id="mainNav">
                <a href="catalog.php">КАТАЛОГ</a>
                <a href="sales.php">АКЦИИ</a>
                <a href="shops.php" style="color: var(--accent);">МАГАЗИНЫ</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="login.php" style="color: white; text-decoration: none; font-weight: bold;">Вход</a>
                <?php endif; ?>
            </nav>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-menu">
                <button type="button" class="user-menu-toggle"><?php echo $_SESSION['user_name']; ?></button>
                <div class="user-menu-dropdown">
                    <a href="php/profile.php">Личный кабинет</a>
                    <a href="cart.php">Корзина <span class="cart-count">0</span></a>
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                    <a href="admin_panel.php">Админ-панель</a>
                    <?php endif; ?>
                    <a href="php/logout.php">Выход</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </header>
    <main>
        <h2>Наши филиалы</h2>
        <?php
        $conn->query("CREATE TABLE IF NOT EXISTS shops (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            working_hours VARCHAR(255) NOT NULL,
            phone VARCHAR(50) NOT NULL,
            description TEXT,
            map_iframe TEXT,
            is_main_warehouse BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        $columns_to_check = [
            'working_hours' => 'VARCHAR(255) NOT NULL DEFAULT ""',
            'phone' => 'VARCHAR(50) NOT NULL DEFAULT ""',
            'description' => 'TEXT',
            'map_iframe' => 'TEXT',
            'is_main_warehouse' => 'BOOLEAN DEFAULT FALSE',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ];
        foreach ($columns_to_check as $column => $definition) {
            $check_column = $conn->query("SHOW COLUMNS FROM shops LIKE '$column'");
            if ($check_column->num_rows == 0) {
                $conn->query("ALTER TABLE shops ADD COLUMN $column $definition");
            }
        }
        $shops_result = $conn->query("SELECT * FROM shops ORDER BY is_main_warehouse DESC, name ASC");
        if (!$shops_result || $shops_result->num_rows == 0) {
            $insert_sql = "INSERT INTO shops (name, address, working_hours, phone, description, map_iframe, is_main_warehouse) VALUES 
            ('ЗинковМаркет Сарапул', 'г. Сарапул, ул. Примерная, д. 11', 'Пн-Вс: 09:00 — 21:00', '+7 (3412) 00-00-00', 'Основной сервисный центр и самый большой выставочный зал оружия. Более 5000 наименований в наличии.', '<iframe src=\"https://yandex.ru/map-widget/v1/?um=constructor%3A123456789&amp;source=constructor\" width=\"100%\" height=\"400\" frameborder=\"0\"></iframe>', 1)";
            $conn->query($insert_sql);
            $shops_result = $conn->query("SELECT * FROM shops ORDER BY is_main_warehouse DESC, name ASC");
        }
        if ($shops_result && $shops_result->num_rows > 0):
            while ($shop = $shops_result->fetch_assoc()):
        ?>
            <div class="shop-container">
                <div class="shop-card">
                    <div class="shop-info">
                        <?php if ($shop['is_main_warehouse']): ?>
                            <div class="main-badge">Центральный склад</div>
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($shop['name']); ?></h3>
                        <div class="contact-item">
                            <b>Адрес:</b> <?php echo htmlspecialchars($shop['address']); ?>
                        </div>
                        <div class="contact-item">
                            <b>Режим работы:</b> <?php echo htmlspecialchars($shop['working_hours'] ?? 'Не указан'); ?>
                        </div>
                        <div class="contact-item">
                            <b>Телефон:</b> <a href="tel:<?php echo htmlspecialchars($shop['phone'] ?? ''); ?>" style="color: var(--accent); text-decoration: none;"><?php echo htmlspecialchars($shop['phone'] ?? 'Не указан'); ?></a>
                        </div>
                        <?php if (!empty($shop['description'])): ?>
                            <div style="margin-top: 20px; color: #666; line-height: 1.6;">
                                <?php echo htmlspecialchars($shop['description']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="shop-map">
                        <?php if (!empty($shop['map_iframe'])): ?>
                            <?php 
                            $clean_iframe = $shop['map_iframe'];
                            $clean_iframe = preg_replace('/width\s*=\s*["\'][^"\']*["\']/', '', $clean_iframe);
                            $clean_iframe = preg_replace('/height\s*=\s*["\'][^"\']*["\']/', '', $clean_iframe);
                            $clean_iframe = preg_replace('/style\s*=\s*["\'][^"\']*["\']/', '', $clean_iframe);
                            echo $clean_iframe; 
                            ?>
                        <?php else: ?>
                            <p>Карта временно недоступна</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php 
            endwhile;
        else:
        ?>
            <div class="shop-container">
                <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05);">
                    <h3 style="color: #666; margin-bottom: 15px;">Информация о магазинах</h3>
                    <p style="color: #999;">Данные о наших филиалах обновляются. Пожалуйста, свяжитесь с нами по телефону для получения актуальной информации.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>
    <section class="info-section">
        <h2>Посетите наши магазины</h2>
        <p>В наших розничных магазинах вы можете не только забрать зарезервированный товар, но и получить профессиональную консультацию от опытных охотников и спортсменов. Пожалуйста, помните, что для покупки оружия и патронов необходимо иметь при себе оригинал паспорта и соответствующую лицензию.</p>
    </section>
<?php include 'footer.php'; ?>
    <div id="age-verify-modal">
        <div class="age-card">
            <h2>ВНИМАНИЕ!</h2>
            <p>Сайт содержит информацию об оружии. Доступ разрешен только лицам, достигшим 18 лет.</p>
            <button onclick="closeAgeModal()">МНЕ УЖЕ ЕСТЬ 18 ЛЕТ</button>
        </div>
    </div>
<script>
    function setCookie(name, value, days) {
        let expires = "";
        if (days) {
            let date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }
    function getCookie(name) {
        let nameEQ = name + "=";
        let ca = document.cookie.split(';');
        for(let i=0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    }
    window.onload = function() {
        const modal = document.getElementById('age-verify-modal');
        const isConfirmed = getCookie("age_confirmed");
        if (isConfirmed) {
            modal.style.display = 'none';
        } else {
            modal.style.display = 'flex';
        }
    };
    function closeAgeModal() {
        setCookie("age_confirmed", "true", 30); 
        document.getElementById('age-verify-modal').style.display = 'none';
    }
    document.addEventListener('DOMContentLoaded', function() {
        window.addEventListener('scroll', function() {
            const scrollBtn = document.querySelector('.scroll-to-top');
            if (window.scrollY > 300) {
                scrollBtn.classList.add('show');
            } else {
                scrollBtn.classList.remove('show');
            }
        });
        document.querySelector('.scroll-to-top').addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const totalCount = cart.reduce((total, item) => total + (item.quantity || 1), 0);
            const countElements = document.querySelectorAll('.cart-count');
            countElements.forEach(el => el.textContent = totalCount);
        }
        updateCartCount();
    });
</script>
<button class="scroll-to-top">↑</button>
</body>
</html>
