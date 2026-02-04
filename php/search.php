<?php
session_start();
require_once 'db.php';
require_once 'check_blocked.php';
checkUserBlocked($conn);
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
if (empty($search_query)) {
    header("Location: ../catalog.php");
    exit();
}
$stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY name");
$search_param = '%' . $search_query . '%';
$stmt->bind_param("ss", $search_param, $search_param);
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск: <?php echo htmlspecialchars($search_query); ?> — ЗинковМаркет</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo time(); ?>">
</head>
<body>
<header class="header-main">
    <div class="header-content">
        <a href="../index.php" class="logo">ЗИНКОВ<span>МАРКЕТ</span></a>
        <div class="search-container">
            <form action="search.php" method="GET" style="display: flex; width: 100%;">
                <input type="text" name="q" placeholder="Поиск по каталогу..." value="<?php echo htmlspecialchars($search_query); ?>" style="flex: 1;">
                <button type="submit" class="search-btn">Найти</button>
            </form>
        </div>
        <nav class="main-nav" id="mainNav">
            <a href="../catalog.php">КАТАЛОГ</a>
            <a href="../sales.php">АКЦИИ</a>
            <a href="../shops.php">МАГАЗИНЫ</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="../login.php" style="color: white; text-decoration: none; font-weight: bold;">Вход</a>
            <?php endif; ?>
        </nav>
        <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="user-menu">
            <button type="button" class="user-menu-toggle"><?php echo $_SESSION['user_name']; ?></button>
            <div class="user-menu-dropdown">
                <a href="profile.php">Личный кабинет</a>
                <a href="../cart.php">Корзина <span class="cart-count">0</span></a>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="../admin_panel.php">Админ-панель</a>
                <?php endif; ?>
                <a href="logout.php">Выход</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</header>
<main>
    <h2>Результаты поиска: "<?php echo htmlspecialchars($search_query); ?>"</h2>
    <?php if (count($products) > 0): ?>
        <p style="color: #666; margin-bottom: 30px;">Найдено товаров: <?php echo count($products); ?></p>
        <div class="products-grid">
            <?php 
            require_once 'rating_functions.php';
            foreach ($products as $product): 
                $final_price = $product['price'] * (1 - $product['discount'] / 100);
                $rating_data = getProductRating($product['id'], $conn);
                $stars = getStarRating($rating_data['rating']);
                $product_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
                if (!is_array($product_images)) {
                    $product_images = !empty($product['image']) ? [$product['image']] : [];
                }
                $images_json = htmlspecialchars(json_encode($product_images));
            ?>
            <div class='product-card' data-id='<?php echo $product['id']; ?>' data-name='<?php echo htmlspecialchars(stripslashes($product['name'])); ?>' data-price='<?php echo $final_price; ?>' data-description='<?php echo htmlspecialchars(stripslashes($product['description'])); ?>' data-category='<?php echo htmlspecialchars(stripslashes($product['category'])); ?>' data-images='<?php echo $images_json; ?>' data-quantity='<?php echo $product['quantity']; ?>'>
                <?php 
                $image_src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjVGNUY1Ii8+CjxwYXRoIGQ9Ik03NSA3NUgxMjVWMTI1SDc1Vjc1WiIgZmlsbD0iI0NDQ0NDQyIvPgo8L3N2Zz4K'; 
                if (!empty($product['image'])) {
                    if (strpos($product['image'], 'http') === 0) {
                        $image_src = $product['image'];
                    }
                    elseif (strpos($product['image'], 'img/') === 0) {
                        $image_src = '../' . $product['image'];
                    }
                    elseif (strpos($product['image'], '../') === 0) {
                        $image_src = $product['image'];
                    }
                    else {
                        $image_src = '../' . $product['image'];
                    }
                }
                ?>
                <img src='<?php echo $image_src; ?>' alt='<?php echo htmlspecialchars(stripslashes($product['name'])); ?>' loading='lazy'>
                <h3><?php echo htmlspecialchars(stripslashes($product['name'])); ?></h3>
                <?php if ($product['discount'] > 0): ?>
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
                <div class='rating'><?php echo $stars; ?> (<?php echo $rating_data['rating']; ?>) <?php echo $rating_data['count'] > 0 ? $rating_data['count'] . ' отзывов' : 'Нет отзывов'; ?></div>
                <div class='button-group' style='display:flex; gap:10px;'>
                    <button class='btn-primary' onclick='showDetails(<?php echo $product['id']; ?>)' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Подробнее</button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($quantity > 0): ?>
                            <button class='btn-secondary' onclick='addToCart(<?php echo $product['id']; ?>)' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center;'>Добавить в корзину</button>
                        <?php else: ?>
                            <button class='btn-secondary btn-disabled' disabled style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; opacity:0.5; cursor:not-allowed;'>Нет в наличии</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href='../login.php' class='btn-secondary' style='flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; text-decoration: none;'>Войти</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; margin: 50px 0;">
            <p style="color: #666; font-size: 18px;">По запросу "<?php echo htmlspecialchars($search_query); ?>" ничего не найдено.</p>
            <p style="color: #999; margin-top: 10px;">Попробуйте изменить поисковый запрос или <a href="../catalog.php" style="color: var(--accent);">перейти в каталог</a>.</p>
        </div>
    <?php endif; ?>
</main>
<?php include 'footer.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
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
    });
    function addToCart(productId) {
        <?php if (isset($_SESSION['user_id'])): ?>
            const product = document.querySelector(`[data-id="${productId}"]`);
            const quantity = parseInt(product.dataset.quantity || 0);
            if (quantity <= 0) {
                alert('Товар закончился');
                return;
            }
            fetch('get_product_quantity.php?product_id=' + productId)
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
                        updateProductCartDisplay(productId);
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
            window.location.href = '../login.php';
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
        if (itemIndex !== -1) {
            cart[itemIndex].quantity = (cart[itemIndex].quantity || 1) + change;
            if (cart[itemIndex].quantity <= 0) {
                cart.splice(itemIndex, 1);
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
        if (addCartBtn) {
            addCartBtn.onclick = () => addToCart(productId);
        }
        const galleryContainer = document.getElementById('modal-gallery');
        if (images && images.length > 0) {
            let galleryHTML = '<div class="gallery-main">';
            let mainImageSrc = images[0];
            if (mainImageSrc && !mainImageSrc.startsWith('http') && !mainImageSrc.startsWith('../')) {
                mainImageSrc = '../' + mainImageSrc;
            }
            galleryHTML += '<img id="gallery-main-image" src="' + mainImageSrc + '" alt="' + product.dataset.name + '" style="width: 100%; height: auto; border-radius: 6px; margin-bottom: 15px;">';
            galleryHTML += '</div>';
            if (images.length > 1) {
                galleryHTML += '<div class="gallery-thumbnails" style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px;">';
                images.forEach((img, idx) => {
                    let imgSrc = img;
                    if (imgSrc && !imgSrc.startsWith('http') && !imgSrc.startsWith('../')) {
                        imgSrc = '../' + imgSrc;
                    }
                    galleryHTML += '<img src="' + imgSrc + '" alt="Photo ' + (idx+1) + '" class="gallery-thumb" data-idx="' + idx + '" style="width: 80px; height: 80px; object-fit: cover; cursor: pointer; border-radius: 4px; border: 2px solid ' + (idx === 0 ? 'gold' : 'transparent') + ';">';
                });
                galleryHTML += '</div>';
            }
            galleryContainer.innerHTML = galleryHTML;
            document.querySelectorAll('.gallery-thumb').forEach(thumb => {
                thumb.addEventListener('click', function() {
                    const mainImg = document.getElementById('gallery-main-image');
                    let newSrc = images[this.dataset.idx];
                    if (newSrc && !newSrc.startsWith('http') && !newSrc.startsWith('../')) {
                        newSrc = '../' + newSrc;
                    }
                    mainImg.src = newSrc;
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
</script>
<div id="product-modal" class="modal">
    <div class="modal-content">
        <button onclick="closeModal()" style="position: absolute; top: 10px; right: 10px; background: none; border: none; font-size: 20px; cursor: pointer;">×</button>
        <h2 id="modal-title"></h2>
        <div id="modal-gallery" style="margin: 15px 0;"></div>
        <p id="modal-description"></p>
        <p id="modal-price"></p>
        <div style="display: flex; gap: 10px; margin: 15px 0; align-items: stretch;">
            <?php if (isset($_SESSION['user_id'])): ?>
            <button class="btn-primary" id="modal-add-cart" style="flex: 1; min-height: 44px; display: flex; align-items: center; justify-content: center;">Добавить в корзину</button>
            <?php else: ?>
            <a href="../login.php" class="btn-primary" style="flex: 1; min-height: 44px; display: flex; align-items: center; justify-content: center; text-decoration: none;">Войти для добавления</a>
            <?php endif; ?>
        </div>
        <input type="hidden" id="modal-product-id" name="product_id" value="">
    </div>
</div>
</body>
</html>