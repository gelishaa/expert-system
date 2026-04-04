<?php
session_start();
require_once '../config/db.php';
require_once '../functions/math_algo.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'evaluator') {
    header("Location: dashboard.php");
    exit;
}

$expert_id = $_GET['expert_id'] ?? null;
if (!$expert_id) {
    die("Експерта не знайдено.");
}

$stmt = $pdo->prepare("SELECT u.email, p.* FROM users u LEFT JOIN expert_profiles p ON u.id = p.user_id WHERE u.id = :id AND u.role = 'expert'");
$stmt->execute([':id' => $expert_id]);
$expert = $stmt->fetch();

if (!$expert) {
    die("Експерта не існує або профіль не заповнено.");
}

$stmt = $pdo->prepare("
    SELECT SUM(best_score) as total_score, SUM(t_questions) as max_score 
    FROM (
        SELECT MAX(score) as best_score, MAX(total_questions) as t_questions 
        FROM test_results 
        WHERE user_id = :id 
        GROUP BY test_id
    ) as unique_tests
");
$stmt->execute([':id' => $expert_id]);
$test_data = $stmt->fetch();

$auto_test_score_10 = 0;
if ($test_data['max_score'] > 0) {
    $percent = $test_data['total_score'] / $test_data['max_score'];
    $auto_test_score_10 = round($percent * 10, 1); 
}

$stmt_list = $pdo->prepare("
    SELECT t.title, MAX(tr.score) as max_score, MAX(tr.total_questions) as total_questions 
    FROM test_results tr 
    JOIN tests t ON tr.test_id = t.id 
    WHERE tr.user_id = :id 
    GROUP BY t.id, t.title 
    ORDER BY t.title ASC
");
$stmt_list->execute([':id' => $expert_id]);
$individual_tests = $stmt_list->fetchAll();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edu_score = floatval($_POST['education_score']);
    $exp_score = floatval($_POST['experience_score']);
    
    $weights = [0.5, 0.3, 0.2];
    $scores = [$auto_test_score_10, $exp_score, $edu_score]; 

    $final_competence = calculateCompetenceFuzzy($scores, $weights);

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
    <title>Оцінювання експерта | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .eval-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .info-section h3 { font-size: 18px; margin-top: 0; margin-bottom: 16px; color: var(--dark-blue); }
        .data-box { background: var(--bg-light); padding: 16px; border-radius: var(--radius-md); margin-bottom: 16px; border: 1px solid var(--gray-light); }
        .data-box h4 { margin: 0 0 8px 0; font-size: 14px; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 0.5px; }
        .data-box p { margin: 0; font-size: 15px; color: var(--dark); line-height: 1.6; }
        
        .score-display { background: var(--bg-light); color: var(--dark); border: 1px solid var(--gray-light); padding: 24px; border-radius: var(--radius-md); text-align: center; margin-bottom: 24px; }
        .score-display .big-score { font-size: 36px; font-weight: 700; margin-top: 8px; }
        
        .test-list-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed var(--gray-light); font-size: 14px; }
        .test-list-item:last-child { border-bottom: none; padding-bottom: 0; }
        
        @media (max-width: 900px) { .eval-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Оцінювання: <?= htmlspecialchars($expert['full_name'] ?? 'Невідомо') ?></h1>
                <p style="color: var(--gray); margin-top: 5px;">Проаналізуйте анкету та виставте бали</p>
            </div>
        </div>

        <?php if($message): ?>
            <div style="padding: 16px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 16px; font-weight: 500; background: #dcfce7; color: #166534; text-align: center; border: 1px solid #bbf7d0;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="eval-grid">
            <div class="card info-section">
                <h3>Анкета експерта</h3>
                
                <div class="data-box">
                    <h4>🎓 Освіта</h4>
                    <p><?= nl2br(htmlspecialchars($expert['education'] ?? 'Не вказано')) ?></p>
                </div>
                
                <div class="data-box">
                    <h4>💼 Досвід роботи</h4>
                    <p><?= nl2br(htmlspecialchars($expert['experience'] ?? 'Не вказано')) ?></p>
                </div>
                
                <div class="data-box">
                    <h4>🛠 Навички</h4>
                    <p><?= nl2br(htmlspecialchars($expert['skills'] ?? 'Не вказано')) ?></p>
                </div>
            </div>

            <div class="card info-section">
                <h3>Панель Оцінювача</h3>
                
                <div class="score-display">
                    <div style="font-size: 14px; font-weight: 600; text-transform: uppercase; color: var(--gray-dark);">Загальний бал за тести</div>
                    <div class="big-score"><?= $auto_test_score_10 ?> <span style="font-size: 20px; color: var(--primary-blue);">/ 10</span></div>
                    
                    <div style="margin-top: 20px; border-top: 1px solid var(--gray-light); padding-top: 16px; text-align: left;">
                        <div style="font-size: 12px; font-weight: 600; color: var(--gray); text-transform: uppercase; margin-bottom: 8px;">Найкращі результати за унікальними тестами:</div>
                        
                        <?php if (empty($individual_tests)): ?>
                            <div style="font-size: 13px; color: var(--gray-dark); font-style: italic;">Експерт ще не пройшов жодного тесту.</div>
                        <?php else: ?>
                            <?php foreach ($individual_tests as $t): ?>
                                <div class="test-list-item">
                                    <span style="color: var(--dark);"><?= htmlspecialchars($t['title']) ?></span>
                                    <span style="color: var(--primary-blue); font-weight: 600;"><?= $t['max_score'] ?> / <?= $t['total_questions'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" action="">
                    <div style="margin-bottom: 16px; font-size: 14px; color: var(--gray-dark);">
                        Оцініть дані експерта за шкалою від 0 до 10:
                    </div>
                    
                    <label>Оцінка за Освіту (0 - 10):</label>
                    <input type="number" name="education_score" min="0" max="10" step="0.5" required>

                    <label>Оцінка за Досвід (0 - 10):</label>
                    <input type="number" name="experience_score" min="0" max="10" step="0.5" required>

                    <button type="submit" class="btn-primary" style="width: 100%; margin-top: 24px; font-size: 16px; padding: 14px;">
                        Розрахувати компетентність
                    </button>
                </form>
            </div>
        </div>
    </main>

</div>

</body>
</html>