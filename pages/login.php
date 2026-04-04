<?php
session_start();
require_once '../config/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: dashboard.php");
        exit;
    } else {
        $message = "Невірний email або пароль.";
    }
}
?>

<!DOCTYPE html>
<script>
    if (localStorage.getItem('theme') === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
</script>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Вхід | Expert System</title>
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
        <div style="text-align: center; margin-bottom: 32px;">
            <div class="logo" style="justify-content: center; padding: 0; font-size: 28px;">
                <span style="color: var(--primary-blue);">●</span> Expert System
            </div>
            <p style="color: var(--gray); margin-top: 5px;">З поверненням! Будь ласка, увійдіть.</p>
        </div>
        
        <?php if($message): ?>
            <div class="error" style="background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Email адреса</label>
            <input type="email" name="email" required placeholder="name@example.com">

            <label>Пароль</label>
            <input type="password" name="password" required placeholder="••••••••">

            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 24px; padding: 14px; font-size: 16px;">Увійти в систему</button>
        </form>
        
        <p style="margin-top: 24px; text-align: center; font-size: 14px; color: var(--gray);">
            Немає акаунту? <a href="register.php" style="font-weight: 600;">Зареєструватися</a>
        </p>
    </div>

</body>
</html>