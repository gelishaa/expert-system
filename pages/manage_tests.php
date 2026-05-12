<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';

if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM tests WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $message = "Тест успішно видалено.";
}

$stmt = $pdo->query("
    SELECT t.id, t.title, t.weight,
           (SELECT COUNT(*) FROM questions WHERE test_id = t.id) as q_count,
           (SELECT COUNT(*) FROM test_results WHERE test_id = t.id) as passes_count
    FROM tests t 
    ORDER BY t.id DESC
");
$tests = $stmt->fetchAll();

$stmt = $pdo->query("SELECT tr.score, tr.total_questions, tr.passed_at, t.title as test_title, u.username as expert_name FROM test_results tr JOIN tests t ON tr.test_id = t.id JOIN users u ON tr.user_id = u.id ORDER BY tr.passed_at DESC");
$results = $stmt->fetchAll();

$total_tests = count($tests);
$total_passes = count($results);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Керування тестами | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Керування тестами</h1>
                <p style="color: var(--gray); margin-top: 5px;">Статистика проходження та редагування бази тестів</p>
            </div>
        </div>

        <?php if($message): ?>
            <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid" style="grid-template-columns: 1fr 1fr;">
            <div class="stat-box">
                <div>
                    <div style="color: var(--gray-dark); font-size: 14px; font-weight: 500; margin-bottom: 8px;">Всього створено тестів</div>
                    <div class="number"><?= $total_tests ?></div>
                </div>
            </div>
            <div class="stat-box">
                <div>
                    <div style="color: var(--gray-dark); font-size: 14px; font-weight: 500; margin-bottom: 8px;">Загальна кількість проходжень</div>
                    <div class="number"><?= $total_passes ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; font-size: 18px; color: var(--dark-blue); margin-bottom: 16px;">Історія проходження тестів експертами</h2>
            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Дата та час</th>
                            <th>Експерт</th>
                            <th>Назва тесту</th>
                            <th>Результат</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $res): ?>
                            <tr>
                                <td style="color: var(--gray-dark);"><?= date('d.m.Y H:i', strtotime($res['passed_at'])) ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($res['expert_name']) ?></td>
                                <td><?= htmlspecialchars($res['test_title']) ?></td>
                                <td><span class="badge-score"><?= $res['score'] ?> / <?= $res['total_questions'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($results)): ?>
                            <tr><td colspan="4" style="text-align: center; color: var(--gray);">Ще немає жодного проходження</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; font-size: 18px; color: var(--dark-blue); margin-bottom: 16px;">База тестів</h2>
            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Назва тесту</th>
                            <th>Вага</th>
                            <th>Кількість питань</th>
                            <th>Дії</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tests as $t): ?>
                            <tr>
                                <td style="color: var(--gray-dark);">#<?= $t['id'] ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($t['title']) ?></td>
                                <td style="color: var(--primary-blue); font-weight: 600;"><?= htmlspecialchars($t['weight']) ?></td>
                                <td><?= $t['q_count'] ?></td>
                                <td>
                                    <?php if ($t['passes_count'] == 0): ?>
                                        <a href="edit_test.php?id=<?= $t['id'] ?>" class="btn-edit">Редагувати</a>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-size: 12px; margin-right: 8px; font-weight: 500;">Заблоковано</span>
                                    <?php endif; ?>
                                    <a href="manage_tests.php?delete_id=<?= $t['id'] ?>" class="btn-danger" onclick="return confirm('Видалити тест? Всі питання та результати цього тесту також зникнуть!');">Видалити</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>