    <footer>
        <div class="footer-container">
            <div class="footer-column">
                <a href="../index.php" class="logo">ЗИНКОВ<span>МАРКЕТ</span></a>
                <p style="font-size: 12px; color: #555; margin-top: 20px;">Продажа оружия и патронов осуществляется строго при наличии соответствующих лицензий и разрешений.</p>
            </div>
            <div class="footer-column">
                <h3>Навигация</h3>
                <ul>
                    <li><a href="../catalog.php">Каталог товаров</a></li>
                    <li><a href="../sales.php">Акции и скидки</a></li>
                    <li><a href="../shops.php">Наши магазины</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Покупателю</h3>
                <ul>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="profile.php">Личный кабинет</a></li>
                        <li><a href="../cart.php">Корзина</a></li>
                    <?php else: ?>
                        <li><a href="../login.php">Вход</a></li>
                        <li><a href="../register.php">Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Контакты</h3>
                <ul>
                    <li><a href="tel:+73412000000">+7 (3412) 00-00-00</a></li>
                    <li><a href="mailto:info@zinkovmarket.ru">info@zinkovmarket.ru</a></li>
                    <li><a href="../shops.php">г. Сарапул, ул. Примерная, 11</a></li>
                </ul>
            </div>
        </div>
        <p style="text-align: center; color: #333; margin-top: 40px; font-size: 12px;">© 2025 ЗинковМаркет. Пользуясь этим сайтом, вы подтверждаете, что вам уже исполнилось 18 лет.</p>
    </footer>
    <div id="age-verify-modal">
        <div class="age-card">
            <h2>ВНИМАНИЕ!</h2>
            <p>Доступ к сайту разрешен только лицам, достигшим 18 лет.</p>
            <p style="font-size: 13px; color: #888;">Пользуясь этим сайтом, вы подтверждаете, что вам уже исполнилось 18 лет.</p>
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
        function closeAgeModal() {
            setCookie("age_confirmed", "true", 30);
            document.getElementById('age-verify-modal').style.display = 'none';
        }
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('age-verify-modal');
            const isConfirmed = getCookie("age_confirmed");
            if (isConfirmed) {
                modal.style.display = 'none';
            } else {
                modal.style.display = 'flex';
            }
            window.addEventListener('scroll', function() {
                const scrollBtn = document.querySelector('.scroll-to-top');
                if (scrollBtn && window.scrollY > 300) {
                    scrollBtn.classList.add('show');
                } else if (scrollBtn) {
                    scrollBtn.classList.remove('show');
                }
            });
            const scrollBtn = document.querySelector('.scroll-to-top');
            if (scrollBtn) {
                scrollBtn.addEventListener('click', function() {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const mainNav = document.getElementById('mainNav');
            if (mobileMenuToggle && mainNav) {
                mobileMenuToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    mainNav.classList.toggle('active');
                    mobileMenuToggle.classList.toggle('active');
                });
                mainNav.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', function() {
                        mainNav.classList.remove('active');
                        mobileMenuToggle.classList.remove('active');
                    });
                });
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.header-main')) {
                        mainNav.classList.remove('active');
                        mobileMenuToggle.classList.remove('active');
                    }
                });
            }
            const userMenuToggle = document.querySelector('.user-menu-toggle');
            const userMenu = document.querySelector('.user-menu');
            if (userMenuToggle && userMenu) {
                userMenuToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    userMenu.classList.toggle('open');
                });
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.user-menu')) {
                        userMenu.classList.remove('open');
                    }
                });
            }
        });
    </script>
    <button class="scroll-to-top">▲</button>