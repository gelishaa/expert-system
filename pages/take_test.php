<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

$test_id = $_GET['id'] ?? null;
if (!$test_id) {
    die("Помилка: Тест не вибрано.");
}

$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = :id");
$stmt->execute([':id' => $test_id]);
$test = $stmt->fetch();

if (!$test) {
    die("Помилка: Такого тесту не існує.");
}

$stmt = $pdo->prepare("SELECT * FROM questions WHERE test_id = :test_id ORDER BY id ASC");
$stmt->execute([':test_id' => $test_id]);
$questions = $stmt->fetchAll();

$is_finished = false;
$score = 0;
$total_questions = count($questions);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($questions as $q) {
        $q_id = $q['id'];
        if (isset($_POST['question_' . $q_id])) {
            $user_answer = $_POST['question_' . $q_id];
            if ($user_answer === $q['correct_option']) {
                $score++; 
            }
        }
    }

    $sql = "INSERT INTO test_results (test_id, user_id, score, total_questions) 
            VALUES (:test_id, :user_id, :score, :total)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':test_id' => $test_id,
        ':user_id' => $_SESSION['user_id'],
        ':score' => $score,
        ':total' => $total_questions
    ]);

    $is_finished = true; 
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Проходження тесту | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .question-card {
            background: var(--white);
            padding: 32px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
            border: 1px solid var(--gray-light);
        }
        .question-text {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--bg-light);
        }
        .option-label {
            display: flex;
            align-items: center;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid var(--gray-light);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: 0.2s;
            background: var(--bg-light);
            font-weight: 500;
        }
        .option-label:hover {
            border-color: var(--primary-blue);
            background: var(--light-blue);
        }
        .option-label input[type="radio"] {
            margin-right: 12px;
            width: 20px;
            height: 20px;
            accent-color: var(--primary-blue);
            cursor: pointer;
        }
        .result-card {
            text-align: center;
            padding: 48px;
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            border: 1px solid #bbf7d0;
            max-width: 600px;
            margin: 40px auto;
        }
        .score-circle-green {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: #16a34a;
            color: white;
            font-size: 48px;
            font-weight: 700;
            margin: 24px 0;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
        }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php if ($is_finished): ?>
            
            <div class="result-card">
                <h1 style="color: #16a34a; margin-top: 0; font-size: 28px;">Тестування завершено!</h1>
                <p style="color: var(--gray-dark); font-size: 16px;">Ваш результат:</p>
                
                <div class="score-circle-green">
                    <?= $score ?> / <?= $total_questions ?>
                </div>
                
                <p style="color: var(--dark); font-weight: 500; margin-bottom: 32px; font-size: 16px;">Дані успішно збережено в системі.</p>
                
                <a href="tests_list.php" class="btn-primary" style="padding: 14px 28px; font-size: 16px; text-decoration: none; display: inline-block;">Повернутися до списку тестів</a>
            </div>

        <?php else: ?>
            
            <div class="page-header">
                <div>
                    <h1><?= htmlspecialchars($test['title']) ?></h1>
                    <p style="color: var(--gray); margin-top: 5px;"><?= htmlspecialchars($test['description']) ?></p>
                </div>
            </div>

            <form method="POST" action="" style="max-width: 800px;">
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-card">
                        <div class="question-text">
                            <?= ($index + 1) ?>. <?= htmlspecialchars($q['question_text']) ?>
                        </div>
                        
                        <label class="option-label">
                            <input type="radio" name="question_<?= $q['id'] ?>" value="A" required> 
                            <?= htmlspecialchars($q['option_a']) ?>
                        </label>
                        <label class="option-label">
                            <input type="radio" name="question_<?= $q['id'] ?>" value="B" required> 
                            <?= htmlspecialchars($q['option_b']) ?>
                        </label>
                        <label class="option-label">
                            <input type="radio" name="question_<?= $q['id'] ?>" value="C" required> 
                            <?= htmlspecialchars($q['option_c']) ?>
                        </label>
                        <label class="option-label">
                            <input type="radio" name="question_<?= $q['id'] ?>" value="D" required> 
                            <?= htmlspecialchars($q['option_d']) ?>
                        </label>
                    </div>
                <?php endforeach; ?>

                <div style="text-align: left; margin-top: 32px;">
                    <button type="submit" class="btn-primary" style="padding: 16px 32px; font-size: 16px; border-radius: 50px;">
                        Завершити тест та отримати результат
                    </button>
                </div>
            </form>
            
        <?php endif; ?>
    </main>
</div>

</body>
</html>