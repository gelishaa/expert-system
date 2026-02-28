<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$msg_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... (код обробки той самий, що і раніше) ...
    $full_name = trim($_POST['full_name']);
    $education = trim($_POST['education']);
    $experience = trim($_POST['experience']);
    $skills = trim($_POST['skills']);

    // Робимо унікальні мітки для оновлення (додаємо u_ на початку)
    $sql = "INSERT INTO expert_profiles (user_id, full_name, education, experience, skills) 
            VALUES (:user_id, :full_name, :education, :experience, :skills)
            ON DUPLICATE KEY UPDATE 
            full_name = :u_full_name, 
            education = :u_education, 
            experience = :u_experience, 
            skills = :u_skills";
    
    $stmt = $pdo->prepare($sql);
    
    // Передаємо всі параметри: і для вставки, і для оновлення
    $stmt->execute([
        ':user_id' => $user_id, 
        ':full_name' => $full_name, 
        ':education' => $education, 
        ':experience' => $experience, 
        ':skills' => $skills,
        ':u_full_name' => $full_name, 
        ':u_education' => $education, 
        ':u_experience' => $experience, 
        ':u_skills' => $skills
    ]);

    $message = "Профіль успішно оновлено!";
    $msg_class = "success";
}

$stmt = $pdo->prepare("SELECT * FROM expert_profiles WHERE user_id = :user_id");
$stmt->execute([':user_id' => $user_id]);
$profile = $stmt->fetch();

$full_name = $profile['full_name'] ?? '';
$education = $profile['education'] ?? '';
$experience = $profile['experience'] ?? '';
$skills = $profile['skills'] ?? '';
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Мій профіль</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary">← Назад у кабінет</a>
        
        <h2>Редагування профілю</h2>

        <?php if($message): ?>
            <div class="<?= $msg_class ?>"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>ПІБ (Повне ім'я):</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required>

            <label>Освіта (ВНЗ, спеціальність, рік випуску):</label>
            <textarea name="education" rows="3"><?= htmlspecialchars($education) ?></textarea>

            <label>Досвід роботи (Роки, посади, компанії):</label>
            <textarea name="experience" rows="3"><?= htmlspecialchars($experience) ?></textarea>

            <label>Навички та компетенції (через кому):</label>
            <textarea name="skills" rows="3"><?= htmlspecialchars($skills) ?></textarea>
            <small style="color: #666;">Наприклад: PHP, MySQL, Менеджмент, Аналітика</small>

            <br><br>
            <button type="submit">💾 Зберегти зміни</button>
        </form>
    </div>
</body>
</html>