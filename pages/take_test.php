<?php
session_start();
require_once '../config/db.php';

// Перевірка: чи це Експерт
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

// Отримуємо ID тесту з посилання
$test_id = $_GET['id'] ?? null;
if (!$test_id) {
    die("Помилка: Тест не вибрано.");
}

// Отримуємо інформацію про тест
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = :id");
$stmt->execute([':id' => $test_id]);
$test = $stmt->fetch();

if (!$test) {
    die("Помилка: Такого тесту не існує.");
}

// Отримуємо всі питання для цього тесту
$stmt = $pdo->prepare("SELECT * FROM questions WHERE test_id = :test_id ORDER BY id ASC");
$stmt->execute([':test_id' => $test_id]);
$questions = $stmt->fetchAll();

$is_finished = false;
$score = 0;
$total_questions = count($questions);

// ОБРОБКА ВІДПОВІДЕЙ (якщо експерт натиснув "Завершити тест")
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Перевіряємо кожне питання
    foreach ($questions as $q) {
        $q_id = $q['id'];
        // Якщо користувач вибрав якийсь варіант для цього питання
        if (isset($_POST['question_' . $q_id])) {
            $user_answer = $_POST['question_' . $q_id];
            // Порівнюємо відповідь користувача з правильною
            if ($user_answer === $q['correct_option']) {
                $score++; // Додаємо 1 бал
            }
        }
    }

    // Зберігаємо результат у базу даних
    $sql = "INSERT INTO test_results (test_id, user_id, score, total_questions) 
            VALUES (:test_id, :user_id, :score, :total)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':test_id' => $test_id,
        ':user_id' => $_SESSION['user_id'],
        ':score' => $score,
        ':total' => $total_questions
    ]);

    $is_finished = true; // Змінюємо статус, щоб показати результати замість питань
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Проходження тесту: <?= htmlspecialchars($test['title']) ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .question-block {
            background: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .question-text {
            font-weight: bold;
            font-size: 1.1em;
            margin-bottom: 15px;
        }
        .option-label {
            display: block;
            margin-bottom: 10px;
            cursor: pointer;
            padding: 8px;
            border-radius: 4px;
        }
        .option-label:hover {
            background: #f8f9fa;
        }
        .result-box {
            text-align: center;
            background: #d4edda;
            color: #155724;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #c3e6cb;
            margin-top: 20px;
        }
        .result-box h1 { margin-top: 0; }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if ($is_finished): ?>
            <div class="result-box">
                <h1>Тест завершено!</h1>
                <p>Ваш результат:</p>
                <h2 style="font-size: 48px; margin: 10px 0;"><?= $score ?> / <?= $total_questions ?></h2>
                <p>Дані успішно збережено в системі.</p>
                <br>
                <a href="tests_list.php" class="btn-secondary" style="background: #007bff;">Повернутися до списку тестів</a>
            </div>

        <?php else: ?>
            <a href="tests_list.php" class="btn-secondary">← Скасувати і вийти</a>
            
            <h2><?= htmlspecialchars($test['title']) ?></h2>
            <p><?= htmlspecialchars($test['description']) ?></p>
            <hr>

            <form method="POST" action="">
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-block">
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

                <button type="submit" style="background: #28a745; font-size: 1.1em; padding: 15px;">✅ Завершити тест та отримати результат</button>
            </form>
        <?php endif; ?>

    </div>
</body>
</html>