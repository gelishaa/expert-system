<?php
require_once '../config/db.php';

$message = '';
$msg_class = '';
$username_val = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_val = trim($_POST['username']);
    $email_val = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!empty($username_val) && !empty($email_val) && !empty($password) && !empty($role)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $sql = "INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :pass, :role)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username_val, ':email' => $email_val, ':pass' => $password_hash, ':role' => $role]);
            
            $message = "Успішно! Тепер ви можете увійти.";
            $msg_class = 'success';
            $username_val = '';
            $email_val = '';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "Цей email вже зареєстрований.";
            } else {
                $message = "Помилка: " . $e->getMessage();
            }
            $msg_class = 'error';
        }
    } else {
        $message = "Заповніть всі поля.";
        $msg_class = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Реєстрація | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
</head>
<body class="auth-wrapper">

    <button id="theme-toggle" class="theme-toggle-btn" style="position: absolute; top: 24px; right: 24px; width: auto; color: #ffffff !important;">
        🌙 Темна тема
    </button>

    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="logo" style="justify-content: center; padding: 0; font-size: 28px;">
                <span style="color: var(--primary-blue);">●</span> Expert System
            </div>
            <p style="color: var(--gray); margin-top: 5px;">Створіть новий акаунт</p>
        </div>
        
        <?php if($message): ?>
            <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; text-align: center; 
                background: <?= $msg_class === 'success' ? '#dcfce7' : '#fee2e2' ?>; 
                color: <?= $msg_class === 'success' ? '#166534' : '#b91c1c' ?>;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>ПІБ Повністю</label>
            <input type="text" name="username" value="<?= htmlspecialchars($username_val) ?>" required placeholder="Іванов Іван Іванович">

            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email_val) ?>" required placeholder="name@example.com">

            <label>Пароль</label>
            <input type="password" name="password" required placeholder="Створіть надійний пароль">

            <label>Ваша роль у системі</label>
            <select name="role">
                <option value="expert">Я Експерт (проходжу тестування)</option>
                <option value="evaluator">Я Оцінювач (перевіряю інших)</option>
            </select>

            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 24px; padding: 14px; font-size: 16px;">Зареєструватися</button>
        </form>
        
        <p style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--gray);">
            Вже є акаунт? <a href="login.php" style="font-weight: 600;">Увійти</a>
        </p>
    </div>

    <script>
        const themeToggleBtn = document.getElementById('theme-toggle');
        
        function updateBtnText(theme) {
            if (theme === 'dark') {
                themeToggleBtn.innerText = '☀️ Світла тема';
            } else {
                themeToggleBtn.innerText = '🌙 Темна тема';
            }
        }

        if (localStorage.getItem('theme') === 'dark') {
            updateBtnText('dark');
        }

        themeToggleBtn.addEventListener('click', () => {
            let currentTheme = document.documentElement.getAttribute('data-theme');
            let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateBtnText(newTheme);
        });
    </script>
</body>
</html>