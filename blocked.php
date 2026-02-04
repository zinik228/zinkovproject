<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аккаунт заблокирован — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .blocked-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 80vh;
            padding: 20px;
        }
        .blocked-card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        .blocked-title {
            color: #e31e24;
            font-size: 28px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .blocked-message {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .logout-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .logout-btn:hover {
            background: var(--dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(27, 38, 59, 0.3);
        }
    </style>
</head>
<body>
    <?php session_start(); ?>
    <header class="header-main">
        <div class="header-content">
            <a href="index.php" class="logo">ЗИНКОВ<span>МАРКЕТ</span></a>
        </div>
    </header>
    <main>
        <div class="blocked-container">
            <div class="blocked-card">
                <h1 class="blocked-title">Аккаунт заблокирован</h1>
                <div class="blocked-message">
                    <p>Ваш аккаунт был заблокирован администратором.</p>
                    <p>Если вы считаете, что это произошло по ошибке, обратитесь в службу поддержки.</p>
                    <p><strong>Пользователь:</strong> <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Неизвестно'; ?></p>
                </div>
                <a href="php/logout.php" class="logout-btn">Выйти из аккаунта</a>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>