<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$q_id = $_GET['id'] ?? null;
if (!$q_id) {
    header("Location: manage_tests.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM questions WHERE id = :id");
$stmt->execute([':id' => $q_id]);
$question = $stmt->fetch();

if (!$question) {
    header("Location: manage_tests.php");
    exit;
}

$test_id = $question['test_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM test_results WHERE test_id = :id");
$stmt->execute([':id' => $test_id]);
if ($stmt->fetchColumn() > 0) {
    die("Помилка: Цей тест вже проходили експерти. Редагування заблоковано.");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q_text = trim($_POST['question_text']);
    $opt_a = trim($_POST['option_a']);
    $opt_b = trim($_POST['option_b']);
    $opt_c = trim($_POST['option_c']);
    $opt_d = trim($_POST['option_d']);
    $correct = $_POST['correct_option'];

    if (!empty($q_text) && !empty($opt_a) && !empty($opt_b) && !empty($opt_c) && !empty($opt_d)) {
        $stmt = $pdo->prepare("UPDATE questions SET question_text = :q_text, option_a = :a, option_b = :b, option_c = :c, option_d = :d, correct_option = :correct WHERE id = :id");
        $stmt->execute([
            ':q_text' => $q_text,
            ':a' => $opt_a,
            ':b' => $opt_b,
            ':c' => $opt_c,
            ':d' => $opt_d,
            ':correct' => $correct,
            ':id' => $q_id
        ]);
        $message = "Питання успішно оновлено!";
        
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = :id");
        $stmt->execute([':id' => $q_id]);
        $question = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагування питання | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Редагування питання</h1>
                <p style="color: var(--gray); margin-top: 5px;">Внесіть зміни у вибране запитання</p>
            </div>
            <a href="edit_test.php?id=<?= $test_id ?>" style="color: var(--dark); font-weight: 500;">← Повернутися до тесту</a>
        </div>

        <div class="card">
            <?php if($message): ?>
                <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <label>Текст питання:</label>
                <textarea name="question_text" rows="3" required><?= htmlspecialchars($question['question_text']) ?></textarea>

                <div class="grid-2-col">
                    <div>
                        <label>Варіант А:</label>
                        <input type="text" name="option_a" value="<?= htmlspecialchars($question['option_a']) ?>" required>
                    </div>
                    <div>
                        <label>Варіант В:</label>
                        <input type="text" name="option_b" value="<?= htmlspecialchars($question['option_b']) ?>" required>
                    </div>
                    <div>
                        <label>Варіант С:</label>
                        <input type="text" name="option_c" value="<?= htmlspecialchars($question['option_c']) ?>" required>
                    </div>
                    <div>
                        <label>Варіант D:</label>
                        <input type="text" name="option_d" value="<?= htmlspecialchars($question['option_d']) ?>" required>
                    </div>
                </div>

                <label>Правильна відповідь:</label>
                <select name="correct_option" required>
                    <option value="A" <?= $question['correct_option'] === 'A' ? 'selected' : '' ?>>Варіант А</option>
                    <option value="B" <?= $question['correct_option'] === 'B' ? 'selected' : '' ?>>Варіант В</option>
                    <option value="C" <?= $question['correct_option'] === 'C' ? 'selected' : '' ?>>Варіант С</option>
                    <option value="D" <?= $question['correct_option'] === 'D' ? 'selected' : '' ?>>Варіант D</option>
                </select>

                <button type="submit" class="btn-primary" style="margin-top: 24px;">Зберегти зміни</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>