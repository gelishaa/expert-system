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
            
            $message = "Реєстрація успішна! <a href='login.php'>Увійдіть тут</a>";
            $msg_class = 'success';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "Такий email вже зареєстрований.";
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
    <title>Реєстрація</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container auth-container">
        <h2>Реєстрація</h2>
        
        <?php if($message): ?>
            <div class="<?= $msg_class ?>"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Ім'я користувача (ПІБ):</label>
            <input type="text" name="username" required placeholder="Іванов Іван">

            <label>Email:</label>
            <input type="email" name="email" required placeholder="email@example.com">

            <label>Пароль:</label>
            <input type="password" name="password" required>

            <label>Роль:</label>
            <select name="role">
                <option value="expert">Експерт</option>
                <option value="evaluator">Оцінювач</option>
                <option value="admin">Адміністратор</option>
            </select>

            <button type="submit">Зареєструватися</button>
        </form>
        
        <p style="margin-top: 20px;">
            Вже є акаунт? <a href="login.php">Увійти</a>
        </p>
    </div>
</body>
</html>