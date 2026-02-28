<?php
session_start();
require_once '../config/db.php';
require_once '../functions/math_algo.php'; // Підключаємо нашу математику!

// Перевірка: чи це Оцінювач
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'evaluator') {
    header("Location: dashboard.php");
    exit;
}

$expert_id = $_GET['expert_id'] ?? null;
if (!$expert_id) {
    die("Експерта не знайдено.");
}

// 1. Отримуємо дані профілю експерта
$stmt = $pdo->prepare("SELECT u.email, p.* FROM users u LEFT JOIN expert_profiles p ON u.id = p.user_id WHERE u.id = :id AND u.role = 'expert'");
$stmt->execute([':id' => $expert_id]);
$expert = $stmt->fetch();

if (!$expert) {
    die("Експерта не існує або профіль не заповнено.");
}

// 2. Рахуємо середній бал за тести (у відсотках, потім переводимо в 10-бальну шкалу)
$stmt = $pdo->prepare("SELECT SUM(score) as total_score, SUM(total_questions) as max_score FROM test_results WHERE user_id = :id");
$stmt->execute([':id' => $expert_id]);
$test_data = $stmt->fetch();

$auto_test_score_10 = 0;
if ($test_data['max_score'] > 0) {
    // Якщо максимум 10 питань, а відповів на 8 -> 80% -> 8 балів з 10
    $percent = $test_data['total_score'] / $test_data['max_score'];
    $auto_test_score_10 = round($percent * 10, 1); 
}

$message = '';

// 3. ОБРОБКА ФОРМИ ОЦІНЮВАННЯ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edu_score = floatval($_POST['education_score']);
    $exp_score = floatval($_POST['experience_score']);
    
    // Вага критеріїв: Тести (0.5), Досвід (0.3), Освіта (0.2)
    $weights = [0.5, 0.3, 0.2];
    $scores = [$auto_test_score_10, $exp_score, $edu_score]; // Порядок має співпадати з вагами!

    // ВИКЛИКАЄМО НАШ АЛГОРИТМ!
    $final_competence = calculateCompetenceFuzzy($scores, $weights);

    // Зберігаємо в БД
    $sql = "INSERT INTO evaluations (expert_id, evaluator_id, education_score, experience_score, test_score, final_competence) 
            VALUES (:exp, :eval, :edu, :exp_sc, :test, :final)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':exp' => $expert_id,
        ':eval' => $_SESSION['user_id'],
        ':edu' => $edu_score,
        ':exp_sc' => $exp_score,
        ':test' => $auto_test_score_10,
        ':final' => $final_competence
    ]);

    $message = "Оцінювання успішно завершено! Фінальний рівень компетентності: " . ($final_competence * 100) . "%";
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Оцінювання експерта</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .data-card { background: #fdfdfd; padding: 15px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px; }
        .data-card h4 { margin-top: 0; color: #555; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        .highlight { font-weight: bold; color: #007bff; font-size: 1.2em; }
    </style>
</head>
<body>
    <div class="container">
        <a href="evaluate_list.php" class="btn-secondary">← До списку експертів</a>
        
        <h2>Оцінювання: <?= htmlspecialchars($expert['full_name'] ?? 'Невідомо') ?></h2>

        <?php if($message): ?>
            <div class="success" style="font-size: 1.2em; text-align: center;">
                <strong><?= $message ?></strong>
            </div>
        <?php endif; ?>

        <div style="display: flex; gap: 20px;">
            <div style="flex: 1;">
                <h3>Анкета експерта</h3>
                <div class="data-card">
                    <h4>🎓 Освіта</h4>
                    <p><?= nl2br(htmlspecialchars($expert['education'] ?? 'Не вказано')) ?></p>
                </div>
                <div class="data-card">
                    <h4>💼 Досвід роботи</h4>
                    <p><?= nl2br(htmlspecialchars($expert['experience'] ?? 'Не вказано')) ?></p>
                </div>
                <div class="data-card">
                    <h4>🛠 Навички</h4>
                    <p><?= nl2br(htmlspecialchars($expert['skills'] ?? 'Не вказано')) ?></p>
                </div>
            </div>

            <div style="flex: 1;">
                <h3>Панель Оцінювача</h3>
                <div class="data-card" style="background: #e9ecef; border-color: #ccc;">
                    <h4>📊 Автоматичний бал за тести</h4>
                    <p>На основі пройдених тестів експерт отримує:<br> 
                    <span class="highlight"><?= $auto_test_score_10 ?> / 10 балів</span></p>
                </div>

                <form method="POST" action="" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
                    <p><em>Оцініть дані експерта за шкалою від 0 до 10:</em></p>
                    
                    <label>Оцінка за Освіту (0 - 10):</label>
                    <input type="number" name="education_score" min="0" max="10" step="0.5" required>

                    <label>Оцінка за Досвід (0 - 10):</label>
                    <input type="number" name="experience_score" min="0" max="10" step="0.5" required>

                    <button type="submit" style="background: #28a745;">🧮 Розрахувати компетентність</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>