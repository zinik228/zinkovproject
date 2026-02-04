<?php
error_reporting(E_ALL & ~E_NOTICE);
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db.php';
require_once 'check_blocked.php';
checkUserBlocked($conn);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет — ЗинковМаркет</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<?php session_start(); ?>
<header class="header-main">
    <div class="header-content">
        <a href="../index.php" class="logo">ЗИНКОВ<span>МАРКЕТ</span></a>
        <div class="search-container">
            <input type="text" placeholder="Поиск по каталогу...">
            <button class="search-btn">Найти</button>
        </div>
        <nav class="main-nav" id="mainNav">
            <a href="../catalog.php">КАТАЛОГ</a>
            <a href="../sales.php">АКЦИИ</a>
            <a href="../shops.php">МАГАЗИНЫ</a>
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
    <main style="padding: 50px; background: #f4f4f4; min-height: 100vh;">
        <div style="max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            <?php 
                if (isset($_SESSION['error'])): 
            ?>
                <div style="background: #fee; border: 1px solid #fcc; color: #c00; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            <?php 
                if (isset($_SESSION['success'])): 
            ?>
                <div style="background: #efe; border: 1px solid #cfc; color: #060; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <h1 style="color: var(--primary); margin-bottom: 10px;">Привет, <?php echo $_SESSION['user_name']; ?>!</h1>
            <p style="color: #666; margin-bottom: 30px;">Добро пожаловать в личный кабинет. Здесь вы можете управлять своими данными и заказами.</p>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border-left: 4px solid var(--accent);">
                    <h3 style="margin-top: 0; color: var(--primary);">Мои данные</h3>
                    <p><strong>Имя:</strong> <?php echo $_SESSION['user_name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $_SESSION['user_email'] ?? 'Не указан'; ?></p>
                    <p><strong>Статус:</strong> <b><?php echo ($_SESSION['role'] == 'admin') ? 'Администратор' : 'Покупатель'; ?></b></p>
                    <a href="#" style="color: var(--accent); text-decoration: none;">Редактировать профиль</a>
                </div>
                <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border-left: 4px solid var(--primary);">
                    <h3 style="margin-top: 0; color: var(--primary);">Мои заказы</h3>
                    <p id="orders-count" style="margin: 0;">Загрузка...</p>
                    <a href="../cart.php" style="color: var(--accent); text-decoration: none;">Перейти в корзину</a>
                </div>
            </div>
            <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <h2 style="margin-top: 0; color: var(--primary);">История заказов</h2>
                <div id="orders-list" style="min-height: 100px;">
                    <p style="text-align: center; color: #999;">Загрузка...</p>
                </div>
            </div>
            <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <h2 style="margin-top: 0; color: var(--primary);">Мои отзывы</h2>
                <div id="reviews-list" style="min-height: 100px;">
                    <p style="text-align: center; color: #999;">Загрузка...</p>
                </div>
            </div>
            <div id="edit-review-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 5000; align-items: center; justify-content: center; backdrop-filter: blur(3px);">
                <div class="modal-content" style="background: white; padding: 30px; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: 0 15px 35px rgba(0,0,0,0.2); animation: modalSlideIn 0.3s ease-out;">
                    <h2 style="margin-top: 0; margin-bottom: 25px; color: var(--primary); font-size: 22px; text-align: center; border-bottom: 2px solid var(--accent); padding-bottom: 10px;">Редактировать отзыв</h2>
                    <form id="edit-review-form" style="display: flex; flex-direction: column; gap: 20px;">
                        <input type="hidden" id="edit-review-id" name="review_id" value="">
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Рейтинг (1-5 звезд)</label>
                            <div class="edit-star-group">
                                <input type="radio" name="rating" value="5" id="edit-star5">
                                <label for="edit-star5">☆</label>
                                <input type="radio" name="rating" value="4" id="edit-star4">
                                <label for="edit-star4">☆</label>
                                <input type="radio" name="rating" value="3" id="edit-star3">
                                <label for="edit-star3">☆</label>
                                <input type="radio" name="rating" value="2" id="edit-star2">
                                <label for="edit-star2">☆</label>
                                <input type="radio" name="rating" value="1" id="edit-star1">
                                <label for="edit-star1">☆</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit-comment" style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Комментарий</label>
                            <textarea id="edit-comment" name="comment" placeholder="Ваш отзыв (опционально)" style="width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; min-height: 100px; resize: vertical; transition: border-color 0.3s ease, box-shadow 0.3s ease; box-sizing: border-box; font-family: inherit;"></textarea>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <button type="submit" style="background: var(--primary); color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; flex: 1; min-height: 44px;">Сохранить</button>
                            <button type="button" onclick="closeEditReviewModal()" style="background: #6c757d; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; flex: 1; min-height: 44px;">Отмена</button>
                        </div>
                    </form>
                </div>
            </div>
            <div style="background: #f9f9f9; padding: 20px; border-radius: 8px;">
                <h3 style="margin-top: 0; color: var(--primary);">Настройки аккаунта</h3>
                <p><a href="#" onclick="openPasswordModal(); return false;" style="color: var(--accent); text-decoration: none;">Изменить пароль</a></p>
                <p><a href="#" style="color: var(--accent); text-decoration: none;">Настройки уведомлений</a></p>
                <p><a href="logout.php" style="color: #e31e24; text-decoration: none;">Выйти из аккаунта</a></p>
            </div>
            <div id="password-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 5000; align-items: center; justify-content: center; backdrop-filter: blur(3px);">
                <div class="modal-content" style="background: white; padding: 30px; border-radius: 12px; max-width: 450px; width: 90%; box-shadow: 0 15px 35px rgba(0,0,0,0.2); animation: modalSlideIn 0.3s ease-out;">
                    <h2 style="margin-top: 0; margin-bottom: 25px; color: var(--primary); font-size: 22px; text-align: center; border-bottom: 2px solid var(--accent); padding-bottom: 10px;">Изменить пароль</h2>
                    <form method="POST" action="change_password.php" style="display: flex; flex-direction: column; gap: 20px;">
                        <div class="form-group">
                            <label for="old_password" style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Текущий пароль *</label>
                            <input type="password" id="old_password" name="old_password" required style="width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease, box-shadow 0.3s ease; box-sizing: border-box;">
                        </div>
                        <div class="form-group">
                            <label for="new_password" style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Новый пароль *</label>
                            <input type="password" id="new_password" name="new_password" required style="width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease, box-shadow 0.3s ease; box-sizing: border-box;">
                            <small style="color: #888; font-size: 12px; margin-top: 5px; display: block;">Минимум 6 символов</small>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px;">Подтверждение пароля *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required style="width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease, box-shadow 0.3s ease; box-sizing: border-box;">
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <button type="submit" style="background: var(--primary); color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; flex: 1; min-height: 44px;">Изменить пароль</button>
                            <button type="button" onclick="closePasswordModal()" style="background: #6c757d; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; flex: 1; min-height: 44px;">Отмена</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
<script>
function getStatusInRussian(status) {
    const statuses = {
        'pending': 'Ожидание обработки',
        'completed': 'Завершен',
        'cancelled': 'Отменен'
    };
    return statuses[status] || status;
}
document.addEventListener('DOMContentLoaded', function() {
    loadOrders();
});
function loadOrders() {
    fetch('get_user_orders.php')
        .then(response => response.json())
        .then(data => {
            const ordersList = document.getElementById('orders-list');
            const ordersCount = document.getElementById('orders-count');
            if (data.orders.length === 0) {
                ordersList.innerHTML = '<p style="text-align: center; color: #999;">У вас пока нет заказов. <a href="../cart.php" style="color: var(--accent);">Начните покупки</a></p>';
                ordersCount.textContent = 'У вас пока нет заказов';
            } else {
                ordersCount.textContent = 'Всего заказов: ' + data.orders.length;
                let html = '';
                data.orders.forEach(order => {
                    html += `
                    <div style="background: white; padding: 15px; margin-bottom: 15px; border-radius: 8px; border: 1px solid #eee;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <div>
                                <strong style="font-size: 18px;">Заказ №${order.id}</strong>
                                <p style="margin: 5px 0; color: #666;">Дата: ${new Date(order.created_at).toLocaleDateString('ru-RU')}</p>
                            </div>
                            <div style="text-align: right;">
                                <span style="background: var(--accent); color: white; padding: 5px 10px; border-radius: 4px; font-size: 12px;">${getStatusInRussian(order.status)}</span>
                            </div>
                        </div>
                        <p style="margin: 5px 0;"><strong>ФИО:</strong> ${order.fio}</p>
                        <p style="margin: 5px 0;"><strong>Телефон:</strong> ${order.phone}</p>
                        <p style="margin: 5px 0;"><strong>Магазин:</strong> ${order.shop_name}</p>
                        <div style="background: #f9f9f9; padding: 10px; border-radius: 4px; margin-top: 10px;">
                            <strong>Товары:</strong>
                            <ul style="margin: 5px 0; padding-left: 20px;">
                                ${order.items.map(item => `<li>${item.product_name} - ₽ ${item.price}</li>`).join('')}
                            </ul>
                        </div>
                    </div>
                    `;
                });
                ordersList.innerHTML = html;
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            document.getElementById('orders-list').innerHTML = '<p style="color: red;">Ошибка при загрузке заказов</p>';
        });
}
function updateCartCount() {
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    const totalCount = cart.reduce((total, item) => total + (item.quantity || 1), 0);
    const countElements = document.querySelectorAll('.cart-count');
    countElements.forEach(el => el.textContent = totalCount);
}
window.addEventListener('load', updateCartCount);
function openPasswordModal() {
    document.getElementById('password-modal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closePasswordModal() {
    document.getElementById('password-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
}
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('password-modal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closePasswordModal();
            }
        });
    }
});
</script>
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
        loadUserReviews();
    });
</script>
<script>
    function loadUserReviews() {
        fetch('get_user_reviews.php')
            .then(response => response.json())
            .then(data => {
                const reviewsList = document.getElementById('reviews-list');
                if (data.length === 0) {
                    reviewsList.innerHTML = '<p style="text-align: center; color: #999;">У вас нет отзывов</p>';
                    return;
                }
                let html = '<div style="display: grid; gap: 15px;">';
                data.forEach(review => {
                    const stars = '★'.repeat(review.rating) + '☆'.repeat(5 - review.rating);
                    html += `
                        <div style="border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: white;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                <div>
                                    <h4 style="margin: 0; color: var(--primary);">${review.product_name}</h4>
                                    <div style="color: gold; font-size: 16px; margin: 5px 0;">${stars}</div>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <button onclick="editReview(${review.id}, ${review.product_id}, ${review.rating}, '${review.comment.replace(/'/g, "\\'") }' )" class="btn-edit">Редактировать</button>
                                    <button onclick="deleteReview(${review.id})" class="btn-delete">Удалить</button>
                                </div>
                            </div>
                            <p style="margin: 5px 0; color: #333; line-height: 1.5;">${review.comment || 'Комментарий не добавлен'}</p>
                            <p style="margin: 10px 0 0; color: #999; font-size: 12px;">Добавлен: ${review.created_at}</p>
                        </div>
                    `;
                });
                html += '</div>';
                reviewsList.innerHTML = html;
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('reviews-list').innerHTML = '<p style="color: red;">Ошибка при загрузке отзывов</p>';
            });
    }
    function editReview(reviewId, productId, rating, comment) {
        document.getElementById('edit-review-id').value = reviewId;
        document.getElementById('edit-comment').value = comment;
        document.querySelector(`input[name="rating"][value="${rating}"]`).checked = true;
        document.getElementById('edit-review-modal').style.display = 'flex';
    }
    function closeEditReviewModal() {
        document.getElementById('edit-review-modal').style.display = 'none';
    }
    function deleteReview(reviewId) {
        if (confirm('Вы уверены, что хотите удалить этот отзыв?')) {
            fetch('delete_review.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'review_id=' + reviewId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Отзыв удален');
                    loadUserReviews();
                } else {
                    alert('Ошибка: ' + data.error);
                }
            });
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        const starInputs = document.querySelectorAll('input[name="rating"]');
        const starGroup = document.querySelector('.edit-star-group');
        function updateStarColors() {
            starInputs.forEach(input => {
                const label = document.querySelector(`label[for="${input.id}"]`);
                if (input.checked) {
                    label.style.color = 'gold';
                } else {
                    label.style.color = '#ddd';
                }
            });
        }
        starInputs.forEach(input => {
            input.addEventListener('change', updateStarColors);
            const label = document.querySelector(`label[for="${input.id}"]`);
            label.addEventListener('mouseenter', function() {
                starInputs.forEach(inp => {
                    const lbl = document.querySelector(`label[for="${inp.id}"]`);
                    if (parseInt(inp.value) <= parseInt(input.value)) {
                        lbl.style.color = 'gold';
                    } else {
                        lbl.style.color = '#ddd';
                    }
                });
            });
        });
        starGroup.addEventListener('mouseleave', updateStarColors);
        const editReviewForm = document.getElementById('edit-review-form');
        if (editReviewForm) {
            editReviewForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const reviewId = document.getElementById('edit-review-id').value;
                const rating = document.querySelector('input[name="rating"]:checked').value;
                const comment = document.getElementById('edit-comment').value;
                const formData = new FormData();
                formData.append('review_id', reviewId);
                formData.append('rating', rating);
                formData.append('comment', comment);
                fetch('update_review.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Отзыв обновлен');
                        closeEditReviewModal();
                        loadUserReviews();
                    } else {
                        alert('Ошибка: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка при обновлении отзыва');
                });
            });
        }
    });
</script>
<button class="scroll-to-top">▲</button>
</body>
</html>