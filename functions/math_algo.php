<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define('WEIGHT_TESTS', 0.5);
define('WEIGHT_EXPERIENCE', 0.3);
define('WEIGHT_EDUCATION', 0.2);

function calculateWeightedTestScore($tests_data) {
    $total_score = 0;
    $total_weight = 0;

    foreach ($tests_data as $t) {
        if ($t['total_questions'] > 0) {
            $score_out_of_10 = ($t['max_score'] / $t['total_questions']) * 10;
            $total_score += ($score_out_of_10 * $t['weight']);
            $total_weight += $t['weight'];
        }
    }

    return ($total_weight > 0) ? round($total_score / $total_weight, 1) : 0;
}


function calculateWeightedGroupScore($input_scores, $criteria_db, $group_name) {
    $weighted_sum = 0;
    $weights_total = 0;

    foreach ($criteria_db as $c) {
        if ($c['group_type'] === $group_name) {
            $c_id = $c['id'];
            if (isset($input_scores[$c_id])) {
                $score = (float)$input_scores[$c_id];
                $weight = (float)$c['weight'];
                
                $weighted_sum += $score * $weight;
                $weights_total += $weight;
            }
        }
    }

    return ($weights_total > 0) ? round($weighted_sum / $weights_total, 1) : 0;
}

/**
 * Функція розрахунку компетентності за методом нечіткої логіки 
 * @param array $scores Масив балів (від 0 до 10) [Тести, Досвід, Освіта]
 * @param array $weights Масив вагових коефіцієнтів [0.5, 0.3, 0.2]
 * @return float Фінальний коефіцієнт компетентності (від 0.00 до 1.00)
 */
function calculateCompetenceFuzzy($scores, $weights) {
    $final_a = 0;
    $final_b = 0;
    $final_c = 0;
    
    $error = 0.5; 
    
    for ($i = 0; $i < count($scores); $i++) {
        $val = $scores[$i];
        $w = $weights[$i];
        
        $a = max(0, $val - $error);
        $b = $val;
        $c = min(10, $val + $error);
        
        $final_a += $a * $w;
        $final_b += $b * $w;
        $final_c += $c * $w;
    }
    
    $final_score_10 = ($final_a + $final_b + $final_c) / 3;
    
    $final_percentage = $final_score_10 / 10;
    
    return round($final_percentage, 4);
}
?>