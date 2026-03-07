<?php

function calculateCompetenceFuzzy($scores_out_of_10, $weights) {
    $fuzzy_scores = [];
    
    foreach ($scores_out_of_10 as $score) {
        $normalized = $score / 10; 
        
        $a = max(0, $normalized - 0.2); 
        $b = $normalized;               
        $c = min(1, $normalized + 0.2); 
        
        $fuzzy_scores[] = ['a' => $a, 'b' => $b, 'c' => $c];
    }

    $a_total = 0; $b_total = 0; $c_total = 0;

    for ($i = 0; $i < count($fuzzy_scores); $i++) {
        $w = $weights[$i];
        $a_total += $fuzzy_scores[$i]['a'] * $w;
        $b_total += $fuzzy_scores[$i]['b'] * $w;
        $c_total += $fuzzy_scores[$i]['c'] * $w;
    }

    $final_score = ($a_total + 4 * $b_total + $c_total) / 6;

    return round($final_score, 2); 
}
?>