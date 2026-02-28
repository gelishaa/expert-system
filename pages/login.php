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
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Вхід у систему</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container auth-container">
        <h2>Вхід у систему</h2>
        
        <?php if($message): ?>
            <div class="error"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Email:</label>
            <input type="email" name="email" required placeholder="example@mail.com">

            <label>Пароль:</label>
            <input type="password" name="password" required placeholder="Ваш пароль">

            <button type="submit">Увійти</button>
        </form>
        
        <p style="margin-top: 20px;">
            Немає акаунту? <a href="register.php">Зареєструватися</a>
        </p>
    </div>
</body>
</html>