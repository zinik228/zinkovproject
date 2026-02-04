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
            <a href="shops.php">МАГАЗИНЫ</a>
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