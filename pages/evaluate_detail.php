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

$stmt = $pdo->prepare("SELECT * FROM evaluation_criteria WHERE group_type = 'education'");
$stmt->execute();
$education_criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM evaluation_criteria WHERE group_type = 'experience'");
$stmt->execute();
$experience_criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$expert) {
    die("Експерта не існує або профіль не заповнено.");
}

$stmt_list = $pdo->prepare("
    SELECT t.id, t.title, t.weight, 
           MAX(tr.score) as max_score, 
           MAX(tr.total_questions) as total_questions 
    FROM test_results tr 
    JOIN tests t ON tr.test_id = t.id 
    WHERE tr.user_id = :id 
    GROUP BY t.id, t.title, t.weight 
    ORDER BY t.title ASC
");
$stmt_list->execute([':id' => $expert_id]);
$individual_tests = $stmt_list->fetchAll();

$auto_test_score_10 = calculateWeightedTestScore($individual_tests);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $criteria_scores = $_POST['criteria_scores'] ?? [];
    
    $stmt = $pdo->query("SELECT id, group_type, weight FROM evaluation_criteria");
    $all_criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $edu_score = calculateWeightedGroupScore($criteria_scores, $all_criteria, 'education');
    $exp_score = calculateWeightedGroupScore($criteria_scores, $all_criteria, 'experience');
    
    $weights = [WEIGHT_TESTS, WEIGHT_EXPERIENCE, WEIGHT_EDUCATION]; 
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

    $message = "Оцінювання успішно завершено! Фінальний рівень: " . round($final_competence * 100, 1) . "%";
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Оцінювання | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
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
                    <div style="font-size: 14px; font-weight: 600; text-transform: uppercase; color: var(--gray-dark);">Зважений бал за тести</div>
                    <div class="big-score"><?= $auto_test_score_10 ?> <span style="font-size: 20px; color: var(--primary-blue);">/ 10</span></div>
                    
                    <div style="margin-top: 20px; border-top: 1px solid var(--gray-light); padding-top: 16px; text-align: left;">
                        <div style="font-size: 12px; font-weight: 600; color: var(--gray); text-transform: uppercase; margin-bottom: 8px;">Деталізація найкращих результатів:</div>
                        
                        <?php if (empty($individual_tests)): ?>
                            <div style="font-size: 13px; color: var(--gray-dark); font-style: italic;">Експерт ще не пройшов жодного тесту.</div>
                        <?php else: ?>
                            <?php foreach ($individual_tests as $t): ?>
                                <div class="test-list-item">
                                    <span style="color: var(--dark);">
                                        <?= htmlspecialchars($t['title']) ?> 
                                        <span style="color: var(--gray); font-size: 12px;">(Вага: <?= $t['weight'] ?>)</span>
                                    </span>
                                    <span style="color: var(--primary-blue); font-weight: 600;"><?= $t['max_score'] ?> / <?= $t['total_questions'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="expert_id" value="<?= $expert_id ?>">
                    <input type="hidden" name="evaluator_id" value="<?= $_SESSION['user_id'] ?>">

                    <h4 style="margin-bottom: 10px; margin-top: 20px; color: var(--primary-blue);">Група: Освіта</h4>
                    <?php if (empty($education_criteria)): ?>
                        <p style="color: var(--gray); font-size: 14px;">Критерії ще не додані адміністратором.</p>
                    <?php else: ?>
                        <?php foreach ($education_criteria as $criterion): ?>
                            <label><?= htmlspecialchars($criterion['question_text']) ?> (Вага: <?= $criterion['weight'] ?>)</label>
                            <input type="number" name="criteria_scores[<?= $criterion['id'] ?>]" min="0" max="10" step="0.1" required placeholder="Від 0 до 10">
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <h4 style="margin-bottom: 10px; margin-top: 20px; color: var(--primary-blue);">Група: Досвід роботи</h4>
                    <?php if (empty($experience_criteria)): ?>
                        <p style="color: var(--gray); font-size: 14px;">Критерії ще не додані адміністратором.</p>
                    <?php else: ?>
                        <?php foreach ($experience_criteria as $criterion): ?>
                            <label><?= htmlspecialchars($criterion['question_text']) ?> (Вага: <?= $criterion['weight'] ?>)</label>
                            <input type="number" name="criteria_scores[<?= $criterion['id'] ?>]" min="0" max="10" step="0.1" required placeholder="Від 0 до 10">
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <button type="submit" class="btn-primary" style="margin-top: 24px; width: 100%;">Зберегти оцінки та розрахувати компетентність</button>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>