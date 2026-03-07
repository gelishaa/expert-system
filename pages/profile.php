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
    $full_name = trim($_POST['full_name']);
    $education = trim($_POST['education']);
    $experience = trim($_POST['experience']);
    $skills = trim($_POST['skills']);

    $sql = "INSERT INTO expert_profiles (user_id, full_name, education, experience, skills) 
            VALUES (:user_id, :full_name, :education, :experience, :skills)
            ON DUPLICATE KEY UPDATE 
            full_name = :u_full_name, 
            education = :u_education, 
            experience = :u_experience, 
            skills = :u_skills";
    
    $stmt = $pdo->prepare($sql);
    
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
    <title>Мій профіль | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Мій профіль</h1>
                <p style="color: var(--gray); margin-top: 5px;">Заповніть інформацію про вашу освіту та досвід для оцінювання</p>
            </div>
        </div>

        <div class="card" style="max-width: 700px;">
            <?php if($message): ?>
                <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; background: #dcfce7; color: #166534;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <label>ПІБ (Повне ім'я)</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required placeholder="Наприклад: Шевченко Тарас Григорович">

                <label>Освіта (ВНЗ, спеціальність, рік випуску)</label>
                <textarea name="education" rows="3" placeholder="Наприклад: КПІ ім. Ігоря Сікорського, Інженерія ПЗ, 2023"><?= htmlspecialchars($education) ?></textarea>

                <label>Досвід роботи (Роки, посади, компанії)</label>
                <textarea name="experience" rows="3" placeholder="Наприклад: 3 роки, Розробник у компанії X"><?= htmlspecialchars($experience) ?></textarea>

                <label>Навички та компетенції (через кому)</label>
                <textarea name="skills" rows="3" placeholder="Наприклад: PHP, Веб-дизайн, Аналітика"><?= htmlspecialchars($skills) ?></textarea>

                <button type="submit" class="btn-primary" style="margin-top: 24px;">Зберегти зміни</button>
            </form>
        </div>
    </main>

</div>

</body>
</html>