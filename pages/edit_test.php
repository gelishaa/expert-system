<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$test_id = $_GET['id'] ?? null;
if (!$test_id) {
    header("Location: manage_tests.php");
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM test_results WHERE test_id = :id");
$stmt->execute([':id' => $test_id]);
if ($stmt->fetchColumn() > 0) {
    die("Помилка: Цей тест вже проходили експерти. Редагування заблоковано.");
}

$message = '';

if (isset($_GET['delete_q_id'])) {
    $del_q_id = (int)$_GET['delete_q_id'];
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id = :id AND test_id = :test_id");
    $stmt->execute([':id' => $del_q_id, ':test_id' => $test_id]);
    $message = "Питання успішно видалено.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'edit_test') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        if (!empty($title)) {
            $stmt = $pdo->prepare("UPDATE tests SET title = :title, description = :description WHERE id = :id");
            $stmt->execute([':title' => $title, ':description' => $description, ':id' => $test_id]);
            $message = "Основну інформацію збережено!";
        }
    } elseif ($action === 'add_question') {
        $q_text = trim($_POST['question_text']);
        $opt_a = trim($_POST['option_a']);
        $opt_b = trim($_POST['option_b']);
        $opt_c = trim($_POST['option_c']);
        $opt_d = trim($_POST['option_d']);
        $correct = $_POST['correct_option'];

        if (!empty($q_text) && !empty($opt_a) && !empty($opt_b) && !empty($opt_c) && !empty($opt_d)) {
            $stmt = $pdo->prepare("INSERT INTO questions (test_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (:test_id, :q_text, :a, :b, :c, :d, :correct)");
            $stmt->execute([
                ':test_id' => $test_id,
                ':q_text' => $q_text,
                ':a' => $opt_a,
                ':b' => $opt_b,
                ':c' => $opt_c,
                ':d' => $opt_d,
                ':correct' => $correct
            ]);
            $message = "Нове питання успішно додано!";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = :id");
$stmt->execute([':id' => $test_id]);
$test = $stmt->fetch();

if (!$test) {
    header("Location: manage_tests.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM questions WHERE test_id = :id ORDER BY id ASC");
$stmt->execute([':id' => $test_id]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагування тесту | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .question-item { padding: 16px; border: 1px solid var(--gray-light); border-radius: var(--radius-md); margin-bottom: 16px; display: flex; justify-content: space-between; align-items: flex-start; background: var(--white); }
        .question-content { flex-grow: 1; padding-right: 16px; }
        .btn-danger { background: #ef4444; color: white; padding: 6px 12px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; border: none; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
        .btn-danger:hover { background: #dc2626; }
        .btn-edit { background: var(--primary-blue); color: white; padding: 6px 12px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; text-decoration: none; display: inline-block; white-space: nowrap; margin-right: 8px; }
        .btn-edit:hover { background: var(--dark-blue); }
        .section-title { font-size: 18px; color: var(--dark-blue); margin-top: 0; margin-bottom: 16px; border-bottom: 2px solid var(--bg-light); padding-bottom: 8px; }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Редагування тесту</h1>
                <p style="color: var(--gray); margin-top: 5px;">Зміна основної інформації та керування питаннями</p>
            </div>
            <a href="manage_tests.php" style="color: var(--dark); font-weight: 500;">← Повернутися до списку</a>
        </div>
        
        <?php if($message): ?>
            <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="section-title">Основна інформація</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_test">
                
                <label>Назва тесту</label>
                <input type="text" name="title" value="<?= htmlspecialchars($test['title']) ?>" required>

                <label>Опис тесту</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($test['description']) ?></textarea>

                <button type="submit" class="btn-primary" style="margin-top: 16px;">Зберегти інформацію</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Додати нове питання</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_question">
                
                <label>Текст питання:</label>
                <textarea name="question_text" rows="2" required></textarea>

                <div class="grid-2-col">
                    <div>
                        <label>Варіант А:</label>
                        <input type="text" name="option_a" required>
                    </div>
                    <div>
                        <label>Варіант В:</label>
                        <input type="text" name="option_b" required>
                    </div>
                    <div>
                        <label>Варіант С:</label>
                        <input type="text" name="option_c" required>
                    </div>
                    <div>
                        <label>Варіант D:</label>
                        <input type="text" name="option_d" required>
                    </div>
                </div>

                <label>Правильна відповідь:</label>
                <select name="correct_option" required>
                    <option value="A">Варіант А</option>
                    <option value="B">Варіант В</option>
                    <option value="C">Варіант С</option>
                    <option value="D">Варіант D</option>
                </select>

                <button type="submit" class="btn-primary" style="margin-top: 16px; background: #16a34a;">+ Додати питання</button>
            </form>
        </div>

        <div class="card" style="background: var(--bg-light);">
            <h2 class="section-title">Список питань у тесті (<?= count($questions) ?>)</h2>
            
            <?php if (empty($questions)): ?>
                <p style="color: var(--gray-dark);">У цьому тесті поки немає питань.</p>
            <?php else: ?>
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-item">
                        <div class="question-content">
                            <strong style="font-size: 16px; color: var(--dark-blue);"><?= $index + 1 ?>. <?= htmlspecialchars($q['question_text']) ?></strong>
                            <div style="color: var(--gray-dark); font-size: 14px; margin-top: 8px;">
                                A: <?= htmlspecialchars($q['option_a']) ?> | 
                                B: <?= htmlspecialchars($q['option_b']) ?> | 
                                C: <?= htmlspecialchars($q['option_c']) ?> | 
                                D: <?= htmlspecialchars($q['option_d']) ?>
                            </div>
                            <div style="color: #16a34a; font-size: 14px; margin-top: 8px; font-weight: 600;">
                                Правильна відповідь: <?= htmlspecialchars($q['correct_option']) ?>
                            </div>
                        </div>
                        <div>
                            <a href="edit_question.php?id=<?= $q['id'] ?>" class="btn-edit">Редагувати</a>
                            <a href="edit_test.php?id=<?= $test_id ?>&delete_q_id=<?= $q['id'] ?>" class="btn-danger" onclick="return confirm('Ви впевнені, що хочете видалити це питання?');">Видалити</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>