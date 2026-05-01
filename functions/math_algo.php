<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expert_id = $_POST['expert_id'];
    $evaluator_id = $_POST['evaluator_id'];
    $criteria_scores = $_POST['criteria_scores'];

    foreach ($criteria_scores as $criterion_id => $score) {
        $score = (float)$score;
        $stmt = $pdo->prepare("INSERT INTO expert_criteria_scores (expert_id, evaluator_id, criterion_id, score) 
                               VALUES (?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE score = VALUES(score)");
        $stmt->execute([$expert_id, $evaluator_id, $criterion_id, $score]);
    }

    function calculateGroupScore($pdo, $expert_id, $group_type) {
        $sql = "SELECT s.score, c.weight 
                FROM expert_criteria_scores s
                JOIN evaluation_criteria c ON s.criterion_id = c.id
                WHERE s.expert_id = ? AND c.group_type = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$expert_id, $group_type]);
        $results = $stmt->fetchAll();

        $total_weighted_score = 0;
        $total_weights = 0;

        foreach ($results as $row) {
            $total_weighted_score += $row['score'] * $row['weight'];
            $total_weights += $row['weight'];
        }

        return ($total_weights > 0) ? ($total_weighted_score / $total_weights) : 0;
    }

    $score_edu = calculateGroupScore($pdo, $expert_id, 'education');
    $score_exp = calculateGroupScore($pdo, $expert_id, 'experience');

    $sql_tests = "SELECT MAX(tr.score_percent) as best_result, t.weight 
                  FROM test_results tr
                  JOIN tests t ON tr.test_id = t.id
                  WHERE tr.user_id = ?
                  GROUP BY tr.test_id";
    $stmt_tests = $pdo->prepare($sql_tests);
    $stmt_tests->execute([$expert_id]);
    $test_results = $stmt_tests->fetchAll();

    $test_weighted_sum = 0;
    $test_total_weights = 0;

    foreach ($test_results as $row) {
        $test_score_10 = $row['best_result'] / 10; 
        $test_weighted_sum += $test_score_10 * $row['weight'];
        $test_total_weights += $row['weight'];
    }

    $score_tests = ($test_total_weights > 0) ? ($test_weighted_sum / $test_total_weights) : 0;

    
    $w_tests = 0.5;
    $w_exp = 0.3;
    $w_edu = 0.2;

    function getTriangular($val) {
        $error = 0.5;
        return [
            'a' => max(0, $val - $error),
            'b' => $val,
            'c' => min(10, $val + $error)
        ];
    }

    $fuzzy_tests = getTriangular($score_tests);
    $fuzzy_exp = getTriangular($score_exp);
    $fuzzy_edu = getTriangular($score_edu);

    $final_a = ($fuzzy_tests['a'] * $w_tests) + ($fuzzy_exp['a'] * $w_exp) + ($fuzzy_edu['a'] * $w_edu);
    $final_b = ($fuzzy_tests['b'] * $w_tests) + ($fuzzy_exp['b'] * $w_exp) + ($fuzzy_edu['b'] * $w_edu);
    $final_c = ($fuzzy_tests['c'] * $w_tests) + ($fuzzy_exp['c'] * $w_exp) + ($fuzzy_edu['c'] * $w_edu);

    $final_score_10 = ($final_a + $final_b + $final_c) / 3;
    $final_percentage = $final_score_10 * 10; 

    $stmt = $pdo->prepare("UPDATE expert_profiles SET competence_score = ?, last_evaluated_at = NOW() WHERE user_id = ?");
    $stmt->execute([round($final_percentage, 2), $expert_id]);

    header("Location: evaluate_experts.php?success=1&expert_id=" . $expert_id);
    exit;
}