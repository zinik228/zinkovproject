<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ЗинковМаркет — Оружейный Центр</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
<?php session_start(); 
require_once 'php/db.php';
require_once 'php/rating_functions.php';
require_once 'php/check_blocked.php';
checkUserBlocked($conn);
$fresh_result = $conn->query("
    SELECT p.*, c.id as cat_id 
    FROM products p 
    LEFT JOIN categories c ON p.category = c.name 
    ORDER BY p.created_at DESC 
    LIMIT 6
");
$fresh_products = [];
if ($fresh_result) {
    while ($row = $fresh_result->fetch_assoc()) {
        $fresh_products[] = $row;
    }
}
$popular_result = $conn->query("
    SELECT p.*, c.id as cat_id, COUNT(oi.id) as orders_count 
    FROM products p 
    LEFT JOIN order_items oi ON p.id = oi.product_id 
    LEFT JOIN categories c ON p.category = c.name
    GROUP BY p.id 
    ORDER BY orders_count DESC 
    LIMIT 6
");
$popular_products = [];
if ($popular_result) {
    while ($row = $popular_result->fetch_assoc()) {
        $popular_products[] = $row;
    }
}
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
        <section>
            <h2>Свежие поступления</h2>
            <div class="products-grid fresh-products">
                <?php if (!empty($fresh_products)): ?>
                    <?php 
                    $count = 0;
                    foreach ($fresh_products as $product): 
                        if ($count >= 3) break; 
                        $rating_data = getProductRating($product['id'], $conn);
                        $stars = getStarRating($rating_data['rating']);
                        $final_price = $product['price'] * (1 - ($product['discount'] ?? 0) / 100);
                        $count++;
                    ?>
                    <div class='product-card' data-id='<?php echo $product['id']; ?>' data-name='<?php echo htmlspecialchars(stripslashes($product['name'])); ?>' data-price='<?php echo $final_price; ?>' data-description='<?php echo htmlspecialchars(stripslashes($product['description'] ?? '')); ?>' data-category='<?php echo htmlspecialchars(stripslashes($product['category'] ?? '')); ?>' data-quantity='<?php echo $product['quantity']; ?>'>
                        <img src='<?php echo htmlspecialchars($product['image'] ?? 'img/no-image.png'); ?>' alt='<?php echo htmlspecialchars(stripslashes($product['name'])); ?>'>
                        <h3><?php echo htmlspecialchars(stripslashes($product['name'])); ?></h3>
                        <?php if (($product['discount'] ?? 0) > 0): ?>
                            <p class='price'><span class='old-price'>₽ <?php echo number_format($product['price'], 0, ',', ' '); ?></span> ₽ <?php echo number_format($final_price, 0, ',', ' '); ?></p>
                        <?php else: ?>
                            <p class='price'>₽ <?php echo number_format($product['price'], 0, ',', ' '); ?></p>
                        <?php endif; ?>
                        <?php 
                        $quantity = (int)$product['quantity'];
                        if ($quantity > 0) {
                            if ($quantity <= 5) {
                                echo "<p class='stock-info low-stock'>Осталось: {$quantity} шт.</p>";
                            } else {
                                echo "<p class='stock-info in-stock'>В наличии: {$quantity} шт.</p>";
                            }
                        } else {
                            echo "<p class='stock-info out-of-stock'>Нет в наличии</p>";
                        }
                        ?>
                        <div class='rating' style='display: flex; flex-direction: column; gap: 8px;'>
                            <div style='display: flex; justify-content: flex-start; align-items: center; gap: 10px;'>
                                <span style='font-size: 12px; color: #999;'><?php echo $rating_data['count'] > 0 ? $rating_data['count'] . ' отзывов' : 'Нет отзывов'; ?></span>
                                <span style='font-size: 14px; color: #666;'>(<?php echo $rating_data['rating']; ?>)</span>
                            </div>
                            <div style='font-size: 18px; color: gold; text-align: left;'><?php echo $stars; ?></div>
                        </div>
                        <div class='button-group popular-buttons'>
                            <a href='catalog.php?category=<?php echo urlencode($product['cat_id'] ?? ''); ?>' class='btn-primary btn-single'>Подробнее</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Нет новых поступлений</p>
                <?php endif; ?>
            </div>
        </section>
        <section>
            <h2>Категории</h2>
            <div class="category-list">
                <?php
                $cat_list = $conn->query("SELECT id, name, image FROM categories WHERE name IN ('Страйкбол', 'Акции и скидки', 'Пневматические винтовки', 'Первое ружье') ORDER BY name");
                if ($cat_list) {
                    while ($cat = $cat_list->fetch_assoc()) {
                        if ($cat['name'] === 'Акции и скидки') {
                            echo "<a href='sales.php' class='cat-btn'>" . htmlspecialchars(stripslashes($cat['name'])) . "</a>";
                        } else {
                            echo "<a href='catalog.php?category=" . $cat['id'] . "' class='cat-btn'>" . htmlspecialchars(stripslashes($cat['name'])) . "</a>";
                        }
                    }
                }
                ?>
            </div>
        </section>
        <section>
            <h2>Популярное</h2>
            <div class="products-grid">
                <?php if (!empty($popular_products)): ?>
                    <?php foreach ($popular_products as $prod): 
                        $rating_data = getProductRating($prod['id'], $conn);
                        $stars = getStarRating($rating_data['rating']);
                        $final_price = $prod['price'] * (1 - $prod['discount'] / 100);
                    ?>
                    <div class='product-card' data-id='<?php echo $prod['id']; ?>' data-name='<?php echo htmlspecialchars(stripslashes($prod['name'])); ?>' data-price='<?php echo $final_price; ?>' data-description='<?php echo htmlspecialchars(stripslashes($prod['description'] ?? '')); ?>' data-category='<?php echo htmlspecialchars(stripslashes($prod['category'])); ?>' data-quantity='<?php echo $prod['quantity']; ?>'>
                        <img src='<?php echo htmlspecialchars($prod['image'] ?? 'img/no-image.png'); ?>' alt='<?php echo htmlspecialchars(stripslashes($prod['name'])); ?>' style='cursor: pointer;' onclick='showDetails(<?php echo $prod['id']; ?>)'>
                        <h3><?php echo htmlspecialchars(stripslashes($prod['name'])); ?></h3>
                        <?php if ($prod['discount'] > 0): ?>
                            <p class='price'><span class='old-price'>₽ <?php echo number_format($prod['price'], 0, ',', ' '); ?></span> ₽ <?php echo number_format($final_price, 0, ',', ' '); ?></p>
                        <?php else: ?>
                            <p class='price'>₽ <?php echo number_format($prod['price'], 0, ',', ' '); ?></p>
                        <?php endif; ?>
                        <?php 
                        $quantity = (int)$prod['quantity'];
                        if ($quantity > 0) {
                            if ($quantity <= 5) {
                                echo "<p class='stock-info low-stock'>Осталось: {$quantity} шт.</p>";
                            } else {
                                echo "<p class='stock-info in-stock'>В наличии: {$quantity} шт.</p>";
                            }
                        } else {
                            echo "<p class='stock-info out-of-stock'>Нет в наличии</p>";
                        }
                        ?>
                        <div class='rating' style='display: flex; flex-direction: column; gap: 8px;'>
                            <div style='display: flex; justify-content: flex-start; align-items: center; gap: 10px;'>
                                <span style='font-size: 12px; color: #999;'><?php echo $rating_data['count'] > 0 ? $rating_data['count'] . ' отзывов' : 'Нет отзывов'; ?></span>
                                <span style='font-size: 14px; color: #666;'>(<?php echo $rating_data['rating']; ?>)</span>
                            </div>
                            <div style='font-size: 18px; color: gold; text-align: left;'><?php echo $stars; ?></div>
                        </div>
                        <div class='button-group popular-buttons'>
                            <a href='catalog.php?category=<?php echo urlencode($prod['cat_id'] ?? ''); ?>' class='btn-primary btn-single'>Подробнее</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Нет популярных товаров</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <section class="info-section">
        <h2>Маркетплейс гражданского оружия ЗинковМаркет</h2>
        <p>
ЗинковМаркет – первый в России оружейный маркетплейс, объединивший на одной платформе предложения лучших специализированных магазинов России. На нашем сайте представлен только актуальный ассортимент и цены наших розничных партнеров, благодаря чему вы можете выбрать удобный магазин, найти интересующий вас товар и зарезервировать его онлайн без личного посещения и обзвона магазинов. <br> <br>
Основной ассортимент сайта – это продукция предприятий: гладкоствольное, нарезное, травматическое и пневматическое оружие марок АК и Baikal, а также продукция, выпускаемая другими производителями: патроны, ножи, фонари, оружейный тюнинг и многое другое. <br> <br>
Помимо этого, на маркетплейсе можно также зарезервировать и затем купить в магазине-партнере товары других марок, которые популярны среди покупателей: коллиматорные прицелы Holosun, магазины PufGun и т.д. <br> <br>
Наша миссия – сделать доступным процесс онлайн выбора и поиска оружия и сопутствующих товаров для всех жителей России, поэтому мы приглашаем к сотрудничеству все оружейные магазины, а также производителей качественных товаров из смежных категорий. Наш маркетплейс – это доступная онлайн-платформа, на которой покупатели легко найдут ваше предложение. <br> <br>    
* Внимание! В соответствии с ограничениями, установленными действующим законодательством РФ, оружие и иные товары, ограниченные в обороте, не продаются дистанционно. Через маркетплейс Калашников Market вы можете зарезервировать выбранное оружие и иные товары в магазине-партнере. Продажа оружия и иных товаров, ограниченных в обороте, осуществляется при личном визите покупателя в магазин и только при предъявлении документов, предусмотренных законодательством РФ.</p>
    </section>
    <?php include 'footer.php'; ?>
<script>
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
        function addToCart(productId) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const product = document.querySelector(`[data-id="${productId}"]`);
            const item = {
                id: productId,
                name: product.dataset.name,
                price: product.dataset.price,
                image: product.querySelector('img').src
            };
            cart.push(item);
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            alert('Товар добавлен в корзину!');
        }
        function showDetails(productId) {
            const product = document.querySelector(`[data-id="${productId}"]`);
            const modal = document.getElementById('product-modal');
            document.getElementById('modal-title').textContent = product.dataset.name;
            document.getElementById('modal-image').src = product.querySelector('img').src;
            const description = product.dataset.description || 'Описание не указано';
            const category = product.dataset.category || 'Категория не указана';
            document.getElementById('modal-description').innerHTML = `<strong>Категория:</strong> ${category}<br><br>${description}`;
            document.getElementById('modal-specs').textContent = product.dataset.specs;
            document.getElementById('modal-price').textContent = 'Цена: ₽ ' + product.dataset.price;
            document.getElementById('modal-add-cart').onclick = () => addToCart(productId);
            modal.classList.add('show');
        }
        function closeModal() {
            const modal = document.getElementById('product-modal');
            modal.classList.remove('show');
        }
        function viewProduct(productId) {
            showDetails(productId);
        }
        updateCartCount();
        updateCartCount();
    });
</script>
<script>
    function showDetails(productId) {
        const product = document.querySelector(`[data-id="${productId}"]`);
        if (!product) return;
        const modal = document.getElementById('product-modal');
        const quantity = parseInt(product.dataset.quantity || 0);
        document.getElementById('modal-title').textContent = product.dataset.name;
        const description = product.dataset.description || 'Описание не указано';
        const category = product.dataset.category || 'Категория не указана';
        document.getElementById('modal-description').innerHTML = `<strong>Категория:</strong> ${category}<br><br>${description}`;
        document.getElementById('modal-price').textContent = 'Цена: ₽ ' + product.dataset.price;
        document.getElementById('modal-product-id').value = productId;
        document.getElementById('modal-image').src = product.querySelector('img').src;
        let stockText = '';
        if (quantity > 0) {
            if (quantity <= 5) {
                stockText = `<p class="stock-info low-stock">Осталось: ${quantity} шт.</p>`;
            } else {
                stockText = `<p class="stock-info in-stock">В наличии: ${quantity} шт.</p>`;
            }
        } else {
            stockText = `<p class="stock-info out-of-stock">Нет в наличии</p>`;
        }
        const priceElement = document.getElementById('modal-price');
        if (priceElement) {
            let existingStock = priceElement.nextElementSibling;
            if (existingStock && existingStock.classList.contains('stock-info')) {
                existingStock.remove();
            }
            priceElement.insertAdjacentHTML('afterend', stockText);
        }
        const addCartBtn = document.getElementById('modal-add-cart');
        if (addCartBtn) {
            if (quantity > 0) {
                addCartBtn.onclick = () => addToCart(productId);
                addCartBtn.disabled = false;
                addCartBtn.textContent = 'Добавить в корзину';
                addCartBtn.classList.remove('btn-disabled');
                addCartBtn.style.opacity = '1';
                addCartBtn.style.cursor = 'pointer';
            } else {
                addCartBtn.onclick = null;
                addCartBtn.disabled = true;
                addCartBtn.textContent = 'Нет в наличии';
                addCartBtn.classList.add('btn-disabled');
                addCartBtn.style.opacity = '0.5';
                addCartBtn.style.cursor = 'not-allowed';
            }
        }
        modal.classList.add('show');
    }
    function closeModal() {
        const modal = document.getElementById('product-modal');
        modal.classList.remove('show');
    }
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('product-modal');
        if (event.target === modal) {
            closeModal();
        }
    });
    function addToCart(productId) {
        <?php if (isset($_SESSION['user_id'])): ?>
            const product = document.querySelector(`[data-id="${productId}"]`);
            const quantity = parseInt(product.dataset.quantity || 0);
            if (quantity <= 0) {
                alert('Товар закончился');
                return;
            }
            fetch('php/get_product_quantity.php?product_id=' + productId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.quantity > 0) {
                        let cart = JSON.parse(localStorage.getItem('cart')) || [];
                        const existingItemIndex = cart.findIndex(item => item.id == productId);
                        if (existingItemIndex !== -1) {
                            cart[existingItemIndex].quantity = (cart[existingItemIndex].quantity || 1) + 1;
                        } else {
                            const item = {
                                id: productId,
                                name: product.dataset.name,
                                price: product.dataset.price,
                                image: product.querySelector('img').src,
                                quantity: 1
                            };
                            cart.push(item);
                        }
                        localStorage.setItem('cart', JSON.stringify(cart));
                        updateCartCount();
                        alert('Товар добавлен в корзину!');
                        if (data.quantity !== quantity) {
                            product.dataset.quantity = data.quantity;
                            updateProductQuantityDisplay(productId, data.quantity);
                        }
                    } else if (data.quantity <= 0) {
                        alert('Товар закончился');
                        product.dataset.quantity = 0;
                        updateProductQuantityDisplay(productId, 0);
                    } else {
                        alert('Товар не найден');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка при проверке товара');
                });
        <?php else: ?>
            window.location.href = 'login.php';
        <?php endif; ?>
    }
    function updateProductQuantityDisplay(productId, quantity) {
        const product = document.querySelector(`[data-id="${productId}"]`);
        if (!product) return;
        const stockInfo = product.querySelector('.stock-info');
        const addToCartBtn = product.querySelector('.btn-secondary:not(.btn-disabled)');
        if (quantity > 0) {
            if (quantity <= 5) {
                stockInfo.textContent = `Осталось: ${quantity} шт.`;
                stockInfo.className = 'stock-info low-stock';
            } else {
                stockInfo.textContent = `В наличии: ${quantity} шт.`;
                stockInfo.className = 'stock-info in-stock';
            }
            if (addToCartBtn) {
                addToCartBtn.disabled = false;
                addToCartBtn.textContent = 'Добавить в корзину';
                addToCartBtn.classList.remove('btn-disabled');
                addToCartBtn.style.opacity = '1';
                addToCartBtn.style.cursor = 'pointer';
            }
        } else {
            stockInfo.textContent = 'Нет в наличии';
            stockInfo.className = 'stock-info out-of-stock';
            if (addToCartBtn) {
                addToCartBtn.disabled = true;
                addToCartBtn.textContent = 'Нет в наличии';
                addToCartBtn.classList.add('btn-disabled');
                addToCartBtn.style.opacity = '0.5';
                addToCartBtn.style.cursor = 'not-allowed';
            }
        }
    }
</script>
<button class="scroll-to-top">▲</button>
<div id="product-modal" class="modal">
    <div class="modal-content">
        <button onclick="closeModal()" style="position: absolute; top: 10px; right: 10px; background: none; border: none; font-size: 20px; cursor: pointer;">×</button>
        <h2 id="modal-title"></h2>
        <img id="modal-image" src="" alt="" style="width: 100%; height: auto; margin: 10px 0;">
        <input type="hidden" id="modal-product-id" name="product_id" value="">
        <p id="modal-description"></p>
        <p id="modal-specs"></p>
        <p id="modal-price"></p>
        <?php if (isset($_SESSION['user_id'])): ?>
        <button class="btn-primary" id="modal-add-cart">Добавить в корзину</button>
        <?php else: ?>
        <a href="login.php" class="btn-primary">Войти для добавления</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
