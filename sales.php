<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Акции — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <style>
        .tab-btn {
            background: #f0f0f0;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            border-radius: 4px 4px 0 0;
        }
        .tab-btn.active {
            background: var(--primary);
            color: white;
        }
        .tab-content {
            padding: 20px;
            border: 1px solid #ddd;
            border-top: none;
        }
        .rating {
            color: gold;
            font-size: 18px;
        }
        .rating-input {
            display: flex;
            direction: rtl;
        }
        .rating-input input {
            display: none;
        }
        .rating-input label {
            font-size: 40px;
            color: #ddd;
            cursor: pointer;
        }
        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label {
            color: gold;
        }
    </style>
</head>
<body>
<?php session_start(); 
require_once 'php/db.php';
require_once 'php/check_blocked.php';
require_once 'php/rating_functions.php';
checkUserBlocked($conn);
$sales_query = "SELECT * FROM products WHERE discount > 0 ORDER BY discount DESC, created_at DESC";
$sales_result = $conn->query($sales_query);
$sales_products = [];
if ($sales_result && $sales_result->num_rows > 0) {
    while ($row = $sales_result->fetch_assoc()) {
        $sales_products[] = $row;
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
            <a href="sales.php" style="color: var(--accent);">АКЦИИ</a>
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
    <h2 style="color: var(--primary); margin: 40px 0;">Горячие Акции и Скидки</h2>
    <p style="color: #666; margin-bottom: 50px;">Не упустите возможность сэкономить на качественном оружии и аксессуарах!</p>
    <?php if (!empty($sales_products)): ?>
        <div class="products-grid">
            <?php foreach ($sales_products as $product): 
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
                echo "<p class='price'><span class='old-price'>₽ {$product['price']}</span> ₽ {$final_price}</p>";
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
            endforeach; ?>
        </div>
    <?php else: ?>
        <div class="sales-grid" style="min-height: 300px; display: flex; align-items: center; justify-content: center;">
            <p style="font-size: 20px; color: #666; text-align: center;">На данный момент нет активных акций. Проверьте наш <a href="catalog.php" style="color: var(--accent); text-decoration: none;">каталог</a> для получения всех доступных товаров!</p>
        </div>
    <?php endif; ?>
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
            const ratingData = product.dataset.ratingStars || '';
            const ratingValue = product.dataset.ratingValue || '0';
            const ratingCount = product.dataset.ratingCount || '0';
            document.getElementById('modal-rating').innerHTML = ratingData + ' (' + ratingValue + ') ' + (ratingCount > 0 ? ratingCount + ' отзывов' : 'Нет отзывов');
            modal.classList.add('show');
            loadReviews(productId);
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
                            reviewBtn.onclick = showReviewForm;
                        }
                    })
                    .catch(error => {
                        console.error('Error checking user review:', error);
                    });
            }
        }
        function showReviewForm() {
            document.getElementById('review-form').style.display = 'block';
            document.querySelector('#review-form textarea').focus();
        }
        function loadReviews(productId) {
            fetch(`php/get_reviews.php?product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    const reviewsContent = document.getElementById('reviews-content');
                    if (data.length > 0) {
                        let html = '';
                        data.forEach(review => {
                            const stars = '★'.repeat(review.rating) + '☆'.repeat(5 - review.rating);
                            html += `
                                <div style="border-bottom: 1px solid #eee; padding: 15px 0;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <strong>${review.user_name}</strong>
                                        <span style="color: gold; font-size: 16px;">${stars}</span>
                                    </div>
                                    <p style="margin: 0; color: #666; line-height: 1.4;">${review.comment || 'Без комментария'}</p>
                                    <small style="color: #999;">${new Date(review.created_at).toLocaleDateString('ru-RU')}</small>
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
        function closeModal() {
            document.getElementById('product-modal').classList.remove('show');
        }
        window.showDetails = showDetails;
        window.addToCart = addToCart;
        window.closeModal = closeModal;
        window.showReviewForm = showReviewForm;
        window.changeCartQuantity = changeCartQuantity;
        window.updateProductCartDisplay = updateProductCartDisplay;
        function showTab(tabName, btn) {
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(c => c.style.display = 'none');
            document.getElementById('tab-' + tabName).style.display = 'block';
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }
        window.showTab = showTab;
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        if (mobileMenuToggle && mainNav) {
            mobileMenuToggle.addEventListener('click', function() {
                mainNav.classList.toggle('active');
            });
            mainNav.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    mainNav.classList.remove('active');
                });
            });
        }
        updateCartCount();
        updateAllProductsCartDisplay();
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
                        loadReviews(productId);
                        const reviewBtn = document.querySelector('button[onclick="showReviewForm()"]');
                        if (reviewBtn) {
                            reviewBtn.textContent = 'Ваш отзыв уже добавлен';
                            reviewBtn.disabled = true;
                            reviewBtn.style.opacity = '0.6';
                            reviewBtn.style.cursor = 'not-allowed';
                            reviewBtn.onclick = null;
                        }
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
    });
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
<div id="age-verify-modal">
    <div class="age-card">
        <h2>ВНИМАНИЕ!</h2>
        <p>Доступ к сайту разрешен только лицам, достигшим 18 лет.</p>
        <p style="font-size: 13px; color: #888;">Пользуясь этим сайтом, вы подтверждаете, что вам уже исполнилось 18 лет.</p>
        <button onclick="closeAgeModal()">МНЕ УЖЕ ЕСТЬ 18 ЛЕТ</button>
    </div>
</div>
<button class="scroll-to-top">↑</button>
</body>
</html>