<?php
require_once '../config/db.php';

$message = '';
$msg_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!empty($username) && !empty($email) && !empty($password) && !empty($role)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $sql = "INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :pass, :role)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username, ':email' => $email, ':pass' => $password_hash, ':role' => $role]);
            
            $message = "Успішно! Тепер ви можете увійти.";
            $msg_class = 'success';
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
    <script>
    if (localStorage.getItem('theme') === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
</script>
<head>
    <meta charset="UTF-8">
    <title>Реєстрація | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<button id="theme-toggle" style="position: absolute; top: 24px; right: 24px; background: transparent; border: 1px solid var(--gray-light); color: var(--dark); padding: 8px 16px; border-radius: var(--radius-md); cursor: pointer; font-size: 13px; font-weight: 500; transition: 0.2s;">
    🌙 Темна тема
</button>

<script>
    const themeToggleBtn = document.getElementById('theme-toggle');
    
    function updateBtnText(theme) {
        if (theme === 'dark') {
            themeToggleBtn.innerText = '☀️ Світла тема';
            themeToggleBtn.style.background = 'var(--bg-light)';
        } else {
            themeToggleBtn.innerText = '🌙 Темна тема';
            themeToggleBtn.style.background = 'transparent';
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
<body class="auth-wrapper">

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
            <label>ПІБ (Повне ім'я)</label>
            <input type="text" name="username" required placeholder="Іванов Іван">

            <label>Email адреса</label>
            <input type="email" name="email" required placeholder="name@example.com">

            <label>Пароль</label>
            <input type="password" name="password" required placeholder="Створіть надійний пароль">

            <label>Ваша роль у системі</label>
            <select name="role">
                <option value="expert">Я Експерт (проходжу тестування)</option>
                <option value="evaluator">Я Оцінювач (перевіряю інших)</option>
                <option value="admin">Я Адміністратор (керую системою)</option>
            </select>

            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 24px; padding: 14px; font-size: 16px;">Зареєструватися</button>
        </form>
        
        <p style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--gray);">
            Вже є акаунт? <a href="login.php" style="font-weight: 600;">Увійти</a>
        </p>
    </div>

</body>
</html>