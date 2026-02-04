<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body style="background-color: #f4f4f4;">
<?php session_start(); ?>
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
            <a href="login.php" style="color: white; text-decoration: none; font-weight: bold;">Вход</a>
        </nav>
        <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
    </div>
</header>
    <main class="auth-container" style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 70px); background: #f4f4f4;">
        <div class="auth-card" style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 450px;">
            <h2 style="text-align: center; margin-bottom: 10px;">Регистрация</h2>
            <p style="text-align: center; color: #666; font-size: 14px; margin-bottom: 30px;">Создайте аккаунт, чтобы отслеживать заказы.</p>
            <form action="php/register.php" method="POST">
                <div class="input-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">ФИО</label>
                    <input type="text" name="full_name" placeholder="Иванов Иван Иванович" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <div class="input-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">E-mail</label>
                    <input type="email" name="email" placeholder="example@mail.ru" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <div class="input-group" style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Пароль</label>
                    <input type="password" name="password" placeholder="Мин. 6 символов" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <div class="input-group" style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Подтвердите пароль</label>
                    <input type="password" name="password_confirm" placeholder="Повторите пароль" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <button type="submit" class="btn" style="width: 100%; padding: 15px; font-weight: bold; background: #1a2b48; color: white; border: none; cursor: pointer;">ЗАРЕГИСТРИРОВАТЬСЯ</button>
                <div style="text-align: center; margin-top: 15px; font-size: 14px;">
                    Уже есть аккаунт? <a href="login.php" style="color: #e31e24;">Войти</a>
                </div>
            </form>
        </div>
    </main>
<?php include 'footer.php'; ?>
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
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('age-verify-modal');
        const isConfirmed = getCookie("age_confirmed");
        if (isConfirmed) {
            modal.style.display = 'none';
        } else {
            modal.style.display = 'flex';
        }
        initMobileMenu();
    });
    function closeAgeModal() {
        setCookie("age_confirmed", "true", 30); 
        document.getElementById('age-verify-modal').style.display = 'none';
    }
    function initMobileMenu() {
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        if (mobileMenuToggle && mainNav) {
            mobileMenuToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                mainNav.classList.toggle('active');
            });
            mainNav.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    mainNav.classList.remove('active');
                });
            });
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.header-content')) {
                    mainNav.classList.remove('active');
                }
            });
        }
    }
</script>
<div id="age-verify-modal">
    <div class="age-card">
        <h2>ВНИМАНИЕ!</h2>
        <p>Доступ к сайту разрешен только лицам, достигшим 18 лет.</p>
        <p style="font-size: 13px; color: #888;">Пользуясь этим сайтом, вы подтверждаете, что вам уже исполнилось 18 лет.</p>
        <button onclick="closeAgeModal()">МНЕ УЖЕ ЕСТЬ 18 ЛЕТ</button>
    </div>
</div>
</body>
</html>
