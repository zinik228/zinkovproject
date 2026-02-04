<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <style>
        .sort-filter {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        .sort-filter form {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        .sort-filter label {
            font-weight: 500;
            color: #495057;
            margin: 0;
        }
        .sort-filter select {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background: white;
            min-width: 200px;
            font-size: 14px;
            cursor: pointer;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .sort-filter select:focus {
            border-color: var(--accent);
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(255, 165, 0, 0.25);
        }
        @media (max-width: 768px) {
            .sort-filter form {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .sort-filter select {
                width: 100%;
                min-width: auto;
            }
        }
    </style>
</head>
<body>
<?php 
session_start(); 
require_once 'php/rating_functions.php';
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
                <a href="catalog.php" style="color: var(--accent);">КАТАЛОГ</a>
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
        <?php
        require_once 'php/db.php';
        $category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
        if ($category_id > 0) {
            $cat_stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
            $cat_stmt->bind_param("i", $category_id);
            $cat_stmt->execute();
            $cat_result = $cat_stmt->get_result();
            if ($cat_result->num_rows > 0) {
                $category_data = $cat_result->fetch_assoc();
                $category_name = $category_data['name'];
            } else {
                $category_name = '';
            }
        } else {
            $category_name = '';
        }
        ?>
        <?php if($category_id > 0): ?>
        <h2><?php echo htmlspecialchars($category_name); ?></h2>
        <?php if (!empty($category_data['description'])): ?>
        <div class="category-description">
            <?php 
            $description = $category_data['description'];
            // Убираем экранирование слешей
            $description = stripslashes($description);
            // Заменяем все варианты переносов на обычные переносы
            $description = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $description);
            // Применяем nl2br для HTML переносов
            echo nl2br(htmlspecialchars($description)); 
            ?>
        </div>
        <?php endif; ?>
        <div class="sort-filter">
            <form method="GET" action="catalog.php" id="sortForm">
                <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                <label for="sort">Сортировать по:</label>
                <select name="sort" id="sort">
                    <option value="newest" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'newest') ? 'selected' : ''; ?>>Новинки (сначала новые)</option>
                    <option value="oldest" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'oldest') ? 'selected' : ''; ?>>Новинки (сначала старые)</option>
                    <option value="price_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : ''; ?>>Цена (по возрастанию)</option>
                    <option value="price_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : ''; ?>>Цена (по убыванию)</option>
                    <option value="rating_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'rating_desc') ? 'selected' : ''; ?>>Оценка (высокие сначала)</option>
                    <option value="rating_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'rating_asc') ? 'selected' : ''; ?>>Оценка (низкие сначала)</option>
                    <option value="popular_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'popular_desc') ? 'selected' : ''; ?>>Популярность (высокая сначала)</option>
                    <option value="popular_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'popular_asc') ? 'selected' : ''; ?>>Популярность (низкая сначала)</option>
                </select>
            </form>
        </div>
        <?php else: ?>
        <h2>Каталог товаров</h2>
        <p style="color: #666;">Выберите интересующую категорию:</p>
        <?php endif; ?>
        <?php
        if($category_id > 0) {
            $cat_stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
            $cat_stmt->bind_param("i", $category_id);
            $cat_stmt->execute();
            $cat_result = $cat_stmt->get_result();
            if ($cat_result->num_rows > 0) {
                $cat_row = $cat_result->fetch_assoc();
                $category_name = $cat_row['name'];
                $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
                $order_clause = '';
                switch($sort) {
                    case 'newest':
                        $order_clause = 'ORDER BY p.created_at DESC, p.id DESC';
                        break;
                    case 'oldest':
                        $order_clause = 'ORDER BY p.created_at ASC, p.id ASC';
                        break;
                    case 'price_asc':
                        $order_clause = 'ORDER BY (p.price * (1 - p.discount / 100)) ASC';
                        break;
                    case 'price_desc':
                        $order_clause = 'ORDER BY (p.price * (1 - p.discount / 100)) DESC';
                        break;
                    case 'rating_desc':
                        $order_clause = 'ORDER BY avg_rating DESC, rating_count DESC';
                        break;
                    case 'rating_asc':
                        $order_clause = 'ORDER BY avg_rating ASC, rating_count ASC';
                        break;
                    case 'popular_desc':
                        $order_clause = 'ORDER BY rating_count DESC, avg_rating DESC, p.id DESC';
                        break;
                    case 'popular_asc':
                        $order_clause = 'ORDER BY rating_count ASC, avg_rating ASC, p.id ASC';
                        break;
                    default:
                        $order_clause = 'ORDER BY p.created_at DESC, p.id DESC';
                }
                $sql = "SELECT p.*, 
                        COALESCE(AVG(r.rating), 0) as avg_rating,
                        COUNT(DISTINCT r.id) as rating_count
                        FROM products p 
                        LEFT JOIN reviews r ON p.id = r.product_id 
                        WHERE p.category = ? 
                        GROUP BY p.id, p.name, p.price, p.discount, p.image, p.images, p.description, p.category, p.quantity, p.created_at
                        {$order_clause}";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $category_name);
                $stmt->execute();
                $products_result = $stmt->get_result();
            } else {
                $products_result = null;
            }
            if ($products_result && $products_result->num_rows > 0) {
                    $total_products = $products_result->num_rows;
                    echo "<div class='results-count' style='margin: 20px 0; padding: 10px 0; border-bottom: 1px solid #eee;'>";
                    echo "<p style='color: #666; margin: 0; font-size: 14px;'>Найдено товаров: <strong>{$total_products}</strong></p>";
                    echo "</div>";
                    echo "<div class='products-grid'>";
                    while ($product = $products_result->fetch_assoc()) {
                        $final_price = $product['price'] * (1 - $product['discount'] / 100);
                        $product_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
                        if (!is_array($product_images)) {
                            $product_images = !empty($product['image']) ? [$product['image']] : [];
                        }
                        $images_json = htmlspecialchars(json_encode($product_images));
                        echo "<div class='product-card' data-id='{$product['id']}' data-name='" . htmlspecialchars(stripslashes($product['name'])) . "' data-price='{$final_price}' data-description='" . htmlspecialchars(stripslashes($product['description'])) . "' data-category='" . htmlspecialchars(stripslashes($product['category'])) . "' data-images='{$images_json}' data-quantity='{$product['quantity']}'>";
                        $image_src = !empty($product['image']) ? $product['image'] : 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjVGNUY1Ii8+CjxwYXRoIGQ9Ik03NSA3NUgxMjVWMTI1SDc1Vjc1WiIgZmlsbD0iI0NDQ0NDQyIvPgo8L3N2Zz4K';
                        echo "<img src='{$image_src}' alt='" . htmlspecialchars(stripslashes($product['name'])) . "' loading='lazy'>";
                        echo "<h3>" . htmlspecialchars(stripslashes($product['name'])) . "</h3>";
                        if ($product['discount'] > 0) {
                            echo "<p class='price'><span class='old-price'>₽ {$product['price']}</span> ₽ {$final_price}</p>";
                        } else {
                            echo "<p class='price'>₽ {$product['price']}</p>";
                        }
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
                        $rating_data = getProductRating($product['id'], $conn);
                        $stars = getStarRating($rating_data['rating']);
                        $stars_esc = htmlspecialchars($stars, ENT_QUOTES);
                        echo "<div class='rating' data-rating-value='{$rating_data['rating']}' data-rating-count='{$rating_data['count']}' data-rating-stars='{$stars_esc}'>" . $stars . " ({$rating_data['rating']}) " . ($rating_data['count'] > 0 ? "{$rating_data['count']} отзывов" : "Нет отзывов") . "</div>";
                        echo "<div class='button-group' style='display:flex; gap:10px;'>";
                        echo "<button class='btn-primary' onclick='showDetails({$product['id']})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Подробнее</button>";
                        if (isset($_SESSION['user_id'])) {
                            if ($quantity > 0) {
                                echo "<button class='btn-secondary' onclick='addToCart({$product['id']})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Добавить в корзину</button>";
                            } else {
                                echo "<button class='btn-secondary btn-disabled' disabled style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; opacity:0.5; cursor:not-allowed;'>Нет в наличии</button>";
                            }
                        } else {
                            echo "<a href='login.php' class='btn-secondary' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; text-decoration: none;'>Войти</a>";
                        }
                        echo "</div>";
                        echo "</div>";
                    }
                    echo "</div>";
                } else {
                    echo "<div class='products-grid'>";
                    echo "<div style='grid-column: 1 / -1; text-align: center; margin: 50px 0;'>";
                    echo "<p style='color: #666; font-size: 18px;'>Товары в этой категории пока не добавлены.</p>";
                    echo "</div>";
                    echo "</div>";
                }
                if ($stmt) $stmt->close();
            echo "<a href='catalog.php' class='btn-secondary' style='display: inline-block; margin: 20px auto; padding: 8px 16px; font-size: 14px;'>Назад к категориям</a>";
        } else {
            $cat_result = $conn->query("SELECT * FROM categories ORDER BY name");
            echo "<div class='categories-grid'>";
            if ($cat_result) {
                while ($cat = $cat_result->fetch_assoc()) {
                    echo "<a href='catalog.php?category=" . $cat['id'] . "' class='cat-card'>";
                    echo "<div class='cat-image'>";
                    if (!empty($cat['image']) && file_exists($cat['image'])) {
                        echo "<img src='" . htmlspecialchars($cat['image']) . "' alt='" . htmlspecialchars($cat['name']) . "' style='width: 100%; height: 100%; object-fit: cover;'>";
                    } else {
                        echo "[ ]";
                    }
                    echo "</div>";
                    echo "<div class='cat-title'>" . htmlspecialchars($cat['name']) . "</div>";
                    echo "</a>";
                }
            }
            echo "</div>";
        }
        ?>
    </main>
<?php include 'footer.php'; ?>
    <div id="age-verify-modal">
        <div class="age-card">
            <h2>ВНИМАНИЕ!</h2>
            <p>Доступ только для лиц старше 18 лет.</p>
            <button onclick="closeAgeModal()">МНЕ УЖЕ ЕСТЬ 18 ЛЕТ</button>
        </div>
    </div>
    <script>
        function loadProducts(categoryId, sortType) {
            const productsGrid = document.querySelector('.products-grid');
            const resultsCount = document.querySelector('.results-count');
            if (productsGrid) {
                productsGrid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 50px;"><p>Загрузка товаров...</p></div>';
            }
            fetch(`php/sort_products.php?category_id=${categoryId}&sort=${sortType}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.products) {
                        if (resultsCount) {
                            resultsCount.innerHTML = `<p style='color: #666; margin: 0; font-size: 14px;'>Найдено товаров: <strong>${data.total_count}</strong></p>`;
                        }
                        if (data.products.length > 0) {
                            let html = '';
                            data.products.forEach(product => {
                                const imagesJson = JSON.stringify(product.images).replace(/"/g, '&quot;');
                                const productName = product.name.replace(/'/g, '&#39;').replace(/"/g, '&quot;');
                                const productDescription = product.description.replace(/'/g, '&#39;').replace(/"/g, '&quot;');
                                const productCategory = product.category.replace(/'/g, '&#39;').replace(/"/g, '&quot;');
                                html += `<div class='product-card' data-id='${product.id}' data-name='${productName}' data-price='${product.final_price}' data-description='${productDescription}' data-category='${productCategory}' data-images='${imagesJson}' data-quantity='${product.quantity}'>`;
                                html += `<img src='${product.image}' alt='${productName}' loading='lazy'>`;
                                html += `<h3>${productName}</h3>`;
                                if (product.discount > 0) {
                                    html += `<p class='price'><span class='old-price'>₽ ${product.price}</span> ₽ ${product.final_price}</p>`;
                                } else {
                                    html += `<p class='price'>₽ ${product.price}</p>`;
                                }
                                html += `<p class='stock-info ${product.stock_class}'>${product.stock_text}</p>`;
                                html += `<div class='rating' data-rating-value='${product.rating}' data-rating-count='${product.rating_count}' data-rating-stars='${product.stars}'>${product.stars} (${product.rating}) ${product.rating_count > 0 ? product.rating_count + ' отзывов' : 'Нет отзывов'}</div>`;
                                html += `<div class='button-group' style='display:flex; gap:10px;'>`;
                                html += `<button class='btn-primary' onclick='showDetails(${product.id})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Подробнее</button>`;
                                <?php if (isset($_SESSION['user_id'])): ?>
                                if (product.quantity > 0) {
                                    html += `<button class='btn-secondary' onclick='addToCart(${product.id})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Добавить в корзину</button>`;
                                } else {
                                    html += `<button class='btn-secondary btn-disabled' disabled style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; opacity:0.5; cursor:not-allowed;'>Нет в наличии</button>`;
                                }
                                <?php else: ?>
                                html += `<a href='login.php' class='btn-secondary' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; text-decoration: none;'>Войти</a>`;
                                <?php endif; ?>
                                html += `</div></div>`;
                            });
                            productsGrid.innerHTML = html;
                            updateAllProductsCartDisplay();
                        } else {
                            productsGrid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; margin: 50px 0;"><p style="color: #666; font-size: 18px;">Товары в этой категории пока не добавлены.</p></div>';
                        }
                    } else {
                        console.error('Error loading products:', data.error);
                        productsGrid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; margin: 50px 0;"><p style="color: #f44336; font-size: 18px;">Ошибка загрузки товаров</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    productsGrid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; margin: 50px 0;"><p style="color: #f44336; font-size: 18px;">Ошибка загрузки товаров</p></div>';
                });
        }
        document.addEventListener('DOMContentLoaded', function() {
            const sortSelect = document.getElementById('sort');
            const categoryId = <?php echo $category_id; ?>;
            if (sortSelect && categoryId > 0) {
                sortSelect.addEventListener('change', function() {
                    const sortType = this.value;
                    loadProducts(categoryId, sortType);
                    const url = new URL(window.location);
                    url.searchParams.set('sort', sortType);
                    window.history.pushState({}, '', url);
                });
            }
        });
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
        function addToCart(productId) {
            <?php if (isset($_SESSION['user_id'])): ?>
                const product = document.querySelector(`[data-id="${productId}"]`);
                const maxQuantity = parseInt(product.dataset.quantity || 0);
                if (maxQuantity <= 0) {
                    alert('Товар закончился');
                    return;
                }
                let cart = JSON.parse(localStorage.getItem('cart')) || [];
                const existingItem = cart.find(item => item.id == productId);
                const currentQuantity = existingItem ? (existingItem.quantity || 1) : 0;
                if (currentQuantity >= maxQuantity) {
                    alert(`Нельзя добавить больше ${maxQuantity} шт. этого товара`);
                    return;
                }
                fetch('php/get_product_quantity.php?product_id=' + productId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.quantity > 0) {
                            if (currentQuantity >= data.quantity) {
                                alert(`Нельзя добавить больше ${data.quantity} шт. этого товара`);
                                return;
                            }
                            const existingItemIndex = cart.findIndex(item => item.id == productId);
                            if (existingItemIndex !== -1) {
                                cart[existingItemIndex].quantity = (cart[existingItemIndex].quantity || 1) + 1;
                                cart[existingItemIndex].maxQuantity = data.quantity;
                            } else {
                                const item = {
                                    id: productId,
                                    name: product.dataset.name,
                                    price: product.dataset.price,
                                    image: product.querySelector('img').src,
                                    quantity: 1,
                                    maxQuantity: data.quantity
                                };
                                cart.push(item);
                            }
                            localStorage.setItem('cart', JSON.stringify(cart));
                            updateCartCount();
                            updateProductCartDisplay(productId);
                            alert('Товар добавлен в корзину!');
                            if (data.quantity !== maxQuantity) {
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
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const totalCount = cart.reduce((total, item) => total + (item.quantity || 1), 0);
            const countElements = document.querySelectorAll('.cart-count');
            countElements.forEach(el => el.textContent = totalCount);
        }
        function updateProductCartDisplay(productId) {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const cartItem = cart.find(item => item.id == productId);
            const product = document.querySelector(`[data-id="${productId}"]`);
            if (!product) return;
            const buttonGroup = product.querySelector('.button-group');
            if (!buttonGroup) return;
            if (cartItem && cartItem.quantity > 0) {
                buttonGroup.innerHTML = `
                    <div class="quantity-controls">
                        <button class="quantity-btn" onclick="changeCartQuantity(${productId}, -1)">−</button>
                        <span class="quantity-display">${cartItem.quantity}</span>
                        <button class="quantity-btn" onclick="changeCartQuantity(${productId}, 1)">+</button>
                    </div>
                `;
            } else {
                const quantity = parseInt(product.dataset.quantity || 0);
                if (quantity > 0) {
                    buttonGroup.innerHTML = `
                        <button class='btn-primary' onclick='showDetails(${productId})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Подробнее</button>
                        <button class='btn-secondary' onclick='addToCart(${productId})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Добавить в корзину</button>
                    `;
                } else {
                    buttonGroup.innerHTML = `
                        <button class='btn-primary' onclick='showDetails(${productId})' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Подробнее</button>
                        <button class='btn-secondary btn-disabled' disabled style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; opacity:0.5; cursor:not-allowed;'>Нет в наличии</button>
                    `;
                }
            }
        }
        function changeCartQuantity(productId, change) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const itemIndex = cart.findIndex(item => item.id == productId);
            const product = document.querySelector(`[data-id="${productId}"]`);
            const maxQuantity = parseInt(product.dataset.quantity || 0);
            if (itemIndex !== -1) {
                const newQuantity = (cart[itemIndex].quantity || 1) + change;
                if (newQuantity <= 0) {
                    cart.splice(itemIndex, 1);
                } else if (newQuantity > maxQuantity) {
                    alert(`Нельзя добавить больше ${maxQuantity} шт. этого товара`);
                    return;
                } else {
                    cart[itemIndex].quantity = newQuantity;
                    cart[itemIndex].maxQuantity = maxQuantity;
                }
                localStorage.setItem('cart', JSON.stringify(cart));
                updateCartCount();
                updateProductCartDisplay(productId);
            }
        }
        function updateAllProductsCartDisplay() {
            const products = document.querySelectorAll('[data-id]');
            products.forEach(product => {
                const productId = product.dataset.id;
                if (productId) {
                    updateProductCartDisplay(productId);
                }
            });
        }
        function showDetails(productId) {
            const product = document.querySelector(`[data-id="${productId}"]`);
            const modal = document.getElementById('product-modal');
            const images = JSON.parse(product.dataset.images || '[]');
            document.getElementById('modal-title').textContent = product.dataset.name;
            const description = product.dataset.description || 'Описание не указано';
            const category = product.dataset.category || 'Категория не указана';
            document.getElementById('modal-description').innerHTML = `<strong>Категория:</strong> ${category}<br><br>${description}`;
            document.getElementById('modal-price').textContent = 'Цена: ₽ ' + product.dataset.price;
            document.getElementById('modal-product-id').value = productId;
            const addCartBtn = document.getElementById('modal-add-cart');
            const quantity = parseInt(product.dataset.quantity || 0);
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
            const galleryContainer = document.getElementById('modal-gallery');
            if (images && images.length > 0) {
                let galleryHTML = '<div class="gallery-main">';
                galleryHTML += '<img id="gallery-main-image" src="' + images[0] + '" alt="' + product.dataset.name + '" style="width: 100%; height: auto; border-radius: 6px; margin-bottom: 15px;">';
                galleryHTML += '</div>';
                if (images.length > 1) {
                    galleryHTML += '<div class="gallery-thumbnails" style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px;">';
                    images.forEach((img, idx) => {
                        const isActive = idx === 0 ? ' style="border: 2px solid gold;"' : '';
                        galleryHTML += '<img src="' + img + '" alt="Photo ' + (idx+1) + '" class="gallery-thumb" data-idx="' + idx + '" style="width: 80px; height: 80px; object-fit: cover; cursor: pointer; border-radius: 4px; border: 2px solid transparent; transition: border 0.3s;"' + (idx === 0 ? ' style="width: 80px; height: 80px; object-fit: cover; cursor: pointer; border-radius: 4px; border: 2px solid gold;"' : '') + '>';
                    });
                    galleryHTML += '</div>';
                }
                galleryContainer.innerHTML = galleryHTML;
                document.querySelectorAll('.gallery-thumb').forEach(thumb => {
                    thumb.addEventListener('click', function() {
                        const mainImg = document.getElementById('gallery-main-image');
                        mainImg.src = images[this.dataset.idx];
                        document.querySelectorAll('.gallery-thumb').forEach(t => {
                            t.style.border = '2px solid transparent';
                        });
                        this.style.border = '2px solid gold';
                    });
                });
            } else {
                galleryContainer.innerHTML = '<img id="gallery-main-image" src="' + product.querySelector('img').src + '" alt="' + product.dataset.name + '" style="width: 100%; height: auto; border-radius: 6px;">';
            }
            modal.classList.add('show');
            const reviewBtn = document.querySelector('button[onclick="showReviewForm()"]');
            if (reviewBtn) {
                fetch('php/check_user_review.php?product_id=' + productId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.has_review) {
                            reviewBtn.textContent = 'Ваш отзыв уже добавлен';
                            reviewBtn.disabled = true;
                            reviewBtn.style.opacity = '0.6';
                            reviewBtn.style.cursor = 'not-allowed';
                            reviewBtn.onclick = null;
                        } else {
                            reviewBtn.textContent = 'Оставить отзыв';
                            reviewBtn.disabled = false;
                            reviewBtn.style.opacity = '1';
                            reviewBtn.style.cursor = 'pointer';
                            reviewBtn.onclick = function() { showReviewForm(); };
                        }
                    });
            }
            loadReviews(productId);
        }
        function closeModal() {
            const modal = document.getElementById('product-modal');
            modal.classList.remove('show');
            document.getElementById('review-form').style.display = 'none';
            document.querySelector('form').reset();
        }
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('product-modal');
            if (event.target === modal) {
                closeModal();
            }
        });
        function loadReviews(productId) {
            fetch('php/get_reviews.php?product_id=' + productId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('HTTP error: ' + response.status);
                    }
                    return response.json();
                })
                .then(reviews => {
                    const reviewsContent = document.getElementById('reviews-content');
                    if (Array.isArray(reviews) && reviews.length === 0) {
                        reviewsContent.innerHTML = '<p style="color: #666; text-align: center;">Нет отзывов. Будьте первым!</p>';
                    } else if (Array.isArray(reviews) && reviews.length > 0) {
                        let html = '';
                        reviews.forEach(review => {
                            html += `
                                <div style="padding: 10px; border-bottom: 1px solid #eee; margin-bottom: 10px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <strong>${review.user_name}</strong>
                                        <span style="color: gold; font-size: 16px;">${review.stars}</span>
                                    </div>
                                    <p style="margin: 5px 0; font-size: 12px; color: #999;">${review.created_at}</p>
                                    <p style="margin: 5px 0; color: #333;">${review.comment || 'Без комментария'}</p>
                                </div>
                            `;
                        });
                        reviewsContent.innerHTML = html;
                    } else {
                        reviewsContent.innerHTML = '<p style="color: #666; text-align: center;">Нет отзывов. Будьте первым!</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading reviews:', error);
                    document.getElementById('reviews-content').innerHTML = '<p style="color: #666; text-align: center;">Не удалось загрузить отзывы</p>';
                });
        }
        updateCartCount();
        updateAllProductsCartDisplay();
        window.addToCart = addToCart;
        window.updateProductCartDisplay = updateProductCartDisplay;
        window.changeCartQuantity = changeCartQuantity;
        window.updateAllProductsCartDisplay = updateAllProductsCartDisplay;
        window.showDetails = showDetails;
        window.closeModal = closeModal;
        window.updateCartCount = updateCartCount;
    </script>
    <div id="product-modal" class="modal">
        <div class="modal-content">
            <button onclick="closeModal()" style="position: absolute; top: 10px; right: 10px; background: none; border: none; font-size: 20px; cursor: pointer;">×</button>
            <h2 id="modal-title"></h2>
            <div id="modal-gallery" style="margin: 15px 0;"></div>
            <p id="modal-description"></p>
            <p id="modal-price"></p>
            <div id="modal-rating" class="rating" style="margin: 15px 0;"></div>
            <div style="display: flex; gap: 10px; margin: 15px 0; align-items: stretch;">
                <?php if (isset($_SESSION['user_id'])): ?>
                <button class="btn-primary" id="modal-add-cart" style="flex: 1; min-height: 44px; display: flex; align-items: center; justify-content: center;">Добавить в корзину</button>
                <button class="btn-secondary" onclick="showReviewForm()" style="flex: 1; min-height: 44px; display: flex; align-items: center; justify-content: center;">Оставить отзыв</button>
                <?php else: ?>
                <a href="login.php" class="btn-primary" style="flex: 1; min-height: 44px; display: flex; align-items: center; justify-content: center; text-decoration: none;">Войти для добавления</a>
                <?php endif; ?>
            </div>
            <div id="review-form" style="display: none; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3 style="margin: 0; flex: 1;">Оставить отзыв</h3>
                    <div style="display: flex; gap: 5px; flex-direction: row-reverse;">
                        <input type="radio" name="rating" value="5" id="star5" required style="display: none;">
                        <label for="star5" style="font-size: 24px; color: #ddd; cursor: pointer; margin: 0;">☆</label>
                        <input type="radio" name="rating" value="4" id="star4" style="display: none;">
                        <label for="star4" style="font-size: 24px; color: #ddd; cursor: pointer; margin: 0;">☆</label>
                        <input type="radio" name="rating" value="3" id="star3" style="display: none;">
                        <label for="star3" style="font-size: 24px; color: #ddd; cursor: pointer; margin: 0;">☆</label>
                        <input type="radio" name="rating" value="2" id="star2" style="display: none;">
                        <label for="star2" style="font-size: 24px; color: #ddd; cursor: pointer; margin: 0;">☆</label>
                        <input type="radio" name="rating" value="1" id="star1" style="display: none;">
                        <label for="star1" style="font-size: 24px; color: #ddd; cursor: pointer; margin: 0;">☆</label>
                    </div>
                </div>
                <style>
                    input[id="star5"]:checked ~ div label[for="star5"],
                    input[id="star5"]:checked ~ div label[for="star4"],
                    input[id="star5"]:checked ~ div label[for="star3"],
                    input[id="star5"]:checked ~ div label[for="star2"],
                    input[id="star5"]:checked ~ div label[for="star1"],
                    input[id="star4"]:checked ~ div label[for="star4"],
                    input[id="star4"]:checked ~ div label[for="star3"],
                    input[id="star4"]:checked ~ div label[for="star2"],
                    input[id="star4"]:checked ~ div label[for="star1"],
                    input[id="star3"]:checked ~ div label[for="star3"],
                    input[id="star3"]:checked ~ div label[for="star2"],
                    input[id="star3"]:checked ~ div label[for="star1"],
                    input[id="star2"]:checked ~ div label[for="star2"],
                    input[id="star2"]:checked ~ div label[for="star1"],
                    input[id="star1"]:checked ~ div label[for="star1"],
                    #review-form div label:hover,
                    #review-form div label:hover ~ label {
                        color: gold;
                    }
                </style>
                <form id="review-form-inner" style="display: flex; flex-direction: column; gap: 10px;">
                    <input type="hidden" id="modal-product-id" name="product_id" value="">
                    <textarea name="comment" placeholder="Ваш отзыв (опционально)" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-height: 80px;"></textarea>
                    <button type="submit" class="btn-primary">Отправить отзыв</button>
                </form>
            </div>
            <div id="reviews-list" style="margin-top: 20px;">
                <h3>Отзывы покупателей</h3>
                <div id="reviews-content" style="max-height: 300px; overflow-y: auto;">
                    <p style="color: #666;">Загрузка отзывов...</p>
                </div>
            </div>
        </div>
    </div>
    <script>
        function showReviewForm() {
            document.getElementById('review-form').style.display = 'block';
            document.querySelector('#review-form textarea').focus();
        }
        const stars = document.querySelectorAll('#review-form label[for^="star"]');
        const starInputs = document.querySelectorAll('input[name="rating"]');
        if (stars.length > 0) {
            stars.forEach((star, index) => {
                star.addEventListener('click', function() {
                    starInputs[index].checked = true;
                    updateStars(index);
                });
                star.addEventListener('mouseover', function() {
                    highlightStars(index);
                });
            });
            const reviewForm = document.getElementById('review-form');
            if (reviewForm) {
                reviewForm.addEventListener('mouseout', function() {
                    const checkedIndex = Array.from(starInputs).findIndex(input => input.checked);
                    if (checkedIndex >= 0) {
                        updateStars(checkedIndex);
                    } else {
                        resetStars();
                    }
                });
            }
        }
        function highlightStars(index) {
            stars.forEach((star, i) => {
                star.style.color = i <= index ? 'gold' : '#ddd';
            });
        }
        function updateStars(index) {
            stars.forEach((star, i) => {
                star.style.color = i <= index ? 'gold' : '#ddd';
            });
        }
        function resetStars() {
            stars.forEach(star => {
                star.style.color = '#ddd';
            });
        }
        const reviewFormInner = document.getElementById('review-form-inner');
        if (reviewFormInner) {
            reviewFormInner.addEventListener('submit', function(e) {
                e.preventDefault();
                const productId = document.getElementById('modal-product-id').value;
                const rating = document.querySelector('input[name="rating"]:checked');
                const comment = document.querySelector('textarea[name="comment"]').value;
                if (!rating) {
                    alert('Пожалуйста, выберите рейтинг');
                    return;
                }
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('rating', rating.value);
                formData.append('comment', comment);
                fetch('php/add_review.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        reviewFormInner.reset();
                        document.getElementById('review-form').style.display = 'none';
                        resetStars();
                        loadReviews(productId);
                    } else {
                        alert('Ошибка: ' + (data.error || 'Не удалось сохранить отзыв'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка при отправке отзыва');
                });
            });
        }
    </script>
<button class="scroll-to-top">▲</button>
</body>
</html>
