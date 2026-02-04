<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: white; margin: 0; }
    </style>
</head>
<body>
<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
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
            <a href="shops.php">МАГАЗИНЫ</a>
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
    <div id="empty-cart" style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background: white;">
        <a href="catalog.php" style="text-align: center; color: #666; font-size: 24px; text-decoration: none; font-weight: 500; padding: 20px; border-radius: 10px; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.1); transition: all 0.3s ease;" onmouseover="this.style.color='#e31e24'; this.style.boxShadow='0 6px 20px rgba(0,0,0,0.15)';" onmouseout="this.style.color='#666'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)';">Ваша корзина пуста.<br>Добавьте товары из каталога!</a>
    </div>
    <div id="cart-content" style="max-width: 800px; margin: 50px auto; display: none;">
        <h2>Ваша корзина</h2>
        <div style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
            <h3 style="margin-top: 0; color: var(--primary); font-size: 18px;">Самовывоз из магазина</h3>
            <p style="color: #666; margin-bottom: 0; line-height: 1.5;">
                Для покупки товаров этим способом требуется личное посещение выбранного магазина. 
                В случае если в заказе присутствует лицензируемая продукция (оружие/патроны/пневматические винтовки и 
                пистолеты с дульной энергией свыше 3 Дж и т.д.), при покупке потребуется предъявить необходимые документы в 
                соответствии с Законом об оружии (паспорт РФ/лицензия установленного образца/разрешение на хранение 
                оружия).
            </p>
        </div>
        <div id="cart-items"></div>
        <div id="cart-total" style="text-align: right; font-size: 20px; margin-top: 20px;"></div>
        <button class="btn-primary" id="checkout-btn" style="margin-top: 20px; width: 100%;">Оформить заказ</button>
    </div>
    <div id="checkout-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 5000; align-items: center; justify-content: center; animation: fadeIn 0.3s ease-out;">
        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3); animation: slideUp 0.4s ease-out;">
            <h2 style="margin-top: 0;">Оформление заказа</h2>
            <form id="checkout-form" style="display: flex; flex-direction: column; gap: 15px;">
                <div>
                    <label for="fio" style="display: block; margin-bottom: 5px; font-weight: bold;">ФИО *</label>
                    <input type="text" id="fio" name="fio" placeholder="Иван Иванов Иванович" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px;">
                </div>
                <div>
                    <label for="phone" style="display: block; margin-bottom: 5px; font-weight: bold;">Номер телефона *</label>
                    <input type="tel" id="phone" name="phone" placeholder="+7-900-123-45-67" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px;">
                </div>
                <div>
                    <label for="email" style="display: block; margin-bottom: 5px; font-weight: bold;">Email (Необязательно)</label>
                    <input type="email" id="email" name="email" placeholder="example@mail.com" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px;">
                </div>
                <div>
                    <label for="shop_id" style="display: block; margin-bottom: 5px; font-weight: bold;">Выберите магазин *</label>
                    <select id="shop_id" name="shop_id" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 14px;">
                        <option value="">-- Загрузка магазинов --</option>
                    </select>
                </div>
                <div style="background: linear-gradient(135deg, #fff9e6 0%, #ffe6e6 100%); padding: 15px; border-radius: 6px; border: 2px solid var(--accent);">
                    <label style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer; margin: 0;">
                        <input type="checkbox" id="age_confirmed" name="age_confirmed" required style="width: 18px; height: 18px; cursor: pointer; margin-top: 2px; accent-color: var(--accent);">
                        <span style="font-size: 14px; line-height: 1.4;">Я подтверждаю, что мне исполнилось <strong>18 лет</strong> и я ознакомлен(а) с законодательством Российской Федерации об обороте оружия</span>
                    </label>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 10px;">
                    <button type="submit" class="btn-primary" style="flex: 1; padding: 16px 20px; font-size: 16px; height: 50px; min-height: 50px; display: flex; align-items: center; justify-content: center;">Подтвердить заказ</button>
                    <button type="button" onclick="closeCheckoutModal()" class="btn-secondary" style="flex: 1; padding: 16px 20px; font-size: 16px; height: 50px; min-height: 50px; display: flex; align-items: center; justify-content: center;">Отмена</button>
                </div>
            </form>
        </div>
    </div>
    <style>
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        #checkout-modal[style*="display: flex"] {
            animation: fadeIn 0.3s ease-out;
        }
        #checkout-modal[style*="display: flex"] > div {
            animation: slideUp 0.4s ease-out;
        }
    </style>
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
    window.onload = function() {
        const modal = document.getElementById('age-verify-modal');
        if (!getCookie("age_confirmed")) {
            modal.style.display = 'flex';
        } else {
            modal.style.display = 'none';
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
    });
</script>
<div id="age-verify-modal">
    <div class="age-card">
        <h2>ВНИМАНИЕ!</h2>
        <p>Доступ к сайту разрешен только лицам, достигшим 18 лет.</p>
        <p style="font-size: 13px; color: #888;">Пользуясь этим сайтом, вы подтверждаете, что вам уже исполнилось 18 лет.</p>
        <button onclick="closeAgeModal()">МНЕ УЖЕ ЕСТЬ 18 ЛЕТ</button>
    </div>
</div>
<button class="scroll-to-top"></button>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        loadCart();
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
    });
    function loadCart() {
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        const emptyCart = document.getElementById('empty-cart');
        const cartContent = document.getElementById('cart-content');
        const cartItems = document.getElementById('cart-items');
        const cartTotal = document.getElementById('cart-total');
        if (cart.length === 0) {
            emptyCart.style.display = 'flex';
            cartContent.style.display = 'none';
            return;
        }
        emptyCart.style.display = 'none';
        cartContent.style.display = 'block';
        cartItems.innerHTML = '';
        let total = 0;
        cart.forEach((item, index) => {
            const itemDiv = document.createElement('div');
            itemDiv.style.display = 'flex';
            itemDiv.style.alignItems = 'center';
            itemDiv.style.marginBottom = '20px';
            itemDiv.style.padding = '15px';
            itemDiv.style.border = '1px solid #ddd';
            itemDiv.style.borderRadius = '8px';
            itemDiv.style.backgroundColor = 'white';
            const quantity = item.quantity || 1;
            const itemPrice = parseInt(item.price);
            const totalItemPrice = itemPrice * quantity;
            fetch(`php/get_product_quantity.php?product_id=${item.id}`)
                .then(response => response.json())
                .then(data => {
                    let stockInfo = '';
                    if (data.success) {
                        const availableQty = data.quantity;
                        if (availableQty > 0) {
                            if (availableQty <= 5) {
                                stockInfo = `<p style="color: #856404; font-size: 12px; margin: 2px 0;">Осталось в наличии: ${availableQty} шт.</p>`;
                            } else {
                                stockInfo = `<p style="color: #155724; font-size: 12px; margin: 2px 0;">В наличии: ${availableQty} шт.</p>`;
                            }
                        } else {
                            stockInfo = `<p style="color: #721c24; font-size: 12px; margin: 2px 0;">Нет в наличии</p>`;
                        }
                        const infoDiv = itemDiv.querySelector('.item-info');
                        if (infoDiv) {
                            infoDiv.innerHTML = `
                                <h4>${item.name}</h4>
                                <p>Цена за единицу: ₽ ${itemPrice}</p>
                                <p>Количество в корзине: ${quantity} шт.</p>
                                ${stockInfo}
                                <p><strong>Итого: ₽ ${totalItemPrice}</strong></p>
                            `;
                        }
                    }
                })
                .catch(error => {
                    console.error('Ошибка при получении количества товара:', error);
                });
            itemDiv.innerHTML = `
                <img src="${item.image}" alt="${item.name}" style="width: 160px; height: 120px; margin-right: 20px; object-fit: contain; background: white; padding: 5px; border-radius: 4px;">
                <div class="item-info" style="flex-grow: 1;">
                    <h4>${item.name}</h4>
                    <p>Цена за единицу: ₽ ${itemPrice}</p>
                    <p>Количество в корзине: ${quantity} шт.</p>
                    <p style="color: #666; font-size: 12px; margin: 2px 0;">Загрузка информации о наличии...</p>
                    <p><strong>Итого: ₽ ${totalItemPrice}</strong></p>
                </div>
                <button onclick="removeFromCart(${index})" style="background: #e74c3c; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">Удалить</button>
            `;
            cartItems.appendChild(itemDiv);
            total += totalItemPrice;
        });
        cartTotal.textContent = `Итого: ₽ ${total}`;
        updateCartCount();
    }
    function removeFromCart(index) {
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        cart.splice(index, 1);
        localStorage.setItem('cart', JSON.stringify(cart));
        loadCart();
    }
    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        const totalCount = cart.reduce((total, item) => total + (item.quantity || 1), 0);
        const countElements = document.querySelectorAll('.cart-count');
        countElements.forEach(el => el.textContent = totalCount);
    }
    function openCheckoutModal() {
        const modal = document.getElementById('checkout-modal');
        modal.style.display = 'flex';
        loadShops();
    }
    function closeCheckoutModal() {
        const modal = document.getElementById('checkout-modal');
        modal.style.display = 'none';
    }
    function loadShops() {
        fetch('php/get_shops.php')
            .then(response => response.json())
            .then(shops => {
                const shopSelect = document.getElementById('shop_id');
                shopSelect.innerHTML = '<option value="">-- Выберите магазин --</option>';
                shops.forEach(shop => {
                    const option = document.createElement('option');
                    option.value = shop.id;
                    option.textContent = shop.name + ' - ' + shop.address;
                    shopSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Ошибка при загрузке магазинов:', error);
                alert('Ошибка при загрузке списка магазинов');
            });
    }
    document.addEventListener('DOMContentLoaded', function() {
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', openCheckoutModal);
        }
        const checkoutForm = document.getElementById('checkout-form');
        if (checkoutForm) {
            checkoutForm.addEventListener('submit', function(e) {
                e.preventDefault();
                submitCheckout();
            });
        }
    });
    function submitCheckout() {
        const fio = document.getElementById('fio').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const email = document.getElementById('email').value.trim();
        const shop_id = document.getElementById('shop_id').value;
        const age_confirmed = document.getElementById('age_confirmed').checked ? 1 : 0;
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        if (!fio || !phone || !shop_id) {
            alert('Пожалуйста, заполните все обязательные поля');
            return;
        }
        if (!age_confirmed) {
            alert('Вы должны подтвердить, что вам 18 лет');
            return;
        }
        const formData = new FormData();
        formData.append('fio', fio);
        formData.append('phone', phone);
        formData.append('email', email);
        formData.append('shop_id', shop_id);
        formData.append('age_confirmed', age_confirmed);
        formData.append('cart', JSON.stringify(cart));
        fetch('php/create_order.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Заказ успешно оформлен! Номер заказа: ' + data.order_id);
                localStorage.removeItem('cart');
                updateCartCount();
                closeCheckoutModal();
                document.getElementById('checkout-form').reset();
                loadCart();
            } else {
                alert('Ошибка: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Ошибка при отправке заказа:', error);
            alert('Ошибка при оформлении заказа');
        });
    }
    window.addEventListener('click', function(e) {
        const modal = document.getElementById('checkout-modal');
        if (e.target === modal) {
            closeCheckoutModal();
        }
    });
</script>
</body>
</html>
