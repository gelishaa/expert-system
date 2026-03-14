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
    SELECT t.id, t.title, 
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
    <style>
        .modern-table { width: 100%; border-collapse: collapse; text-align: left; }
        .modern-table th { background-color: var(--bg-light); color: var(--gray-dark); padding: 16px; font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--gray-light); }
        .modern-table td { padding: 16px; border-bottom: 1px solid var(--gray-light); font-size: 14px; color: var(--dark); vertical-align: middle; }
        .modern-table tr:hover { background-color: #f8fafc; }
        .btn-danger { background: #ef4444; color: white; padding: 6px 12px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; border: none; cursor: pointer; text-decoration: none; }
        .btn-danger:hover { background: #dc2626; }
        .btn-edit { background: var(--primary-blue); color: white; padding: 6px 12px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; text-decoration: none; margin-right: 8px; display: inline-block; }
        .btn-edit:hover { background: var(--dark-blue); }
        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
        .stat-box { background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--gray-light); display: flex; align-items: center; justify-content: space-between; }
        .stat-box .number { font-size: 32px; font-weight: 700; color: var(--primary-blue); }
        .badge-score { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 50px; font-weight: 600; font-size: 12px; }
    </style>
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

        <div class="stats-grid">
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
                            <th>Кількість питань</th>
                            <th>Дії</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tests as $t): ?>
                            <tr>
                                <td style="color: var(--gray-dark);">#<?= $t['id'] ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($t['title']) ?></td>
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