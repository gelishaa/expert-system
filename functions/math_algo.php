<?php
/**
 * Функція для розрахунку компетентності на основі трикутних нечітких чисел.
 * Приймає масив оцінок (від 0 до 10) та масив ваг критеріїв.
 * Повертає фінальний рейтинг (від 0 до 1).
 */
function calculateCompetenceFuzzy($scores_out_of_10, $weights) {
    $fuzzy_scores = [];
    
    // 1. Нормалізація (перетворюємо 0-10 у 0-1) та Фазифікація
    foreach ($scores_out_of_10 as $score) {
        $normalized = $score / 10; // Тепер бал від 0 до 1
        
        // Створюємо трикутне нечітке число (a, b, c)
        $a = max(0, $normalized - 0.2); // Мінімальна межа
        $b = $normalized;               // Найбільш ймовірна
        $c = min(1, $normalized + 0.2); // Максимальна межа
        
        $fuzzy_scores[] = ['a' => $a, 'b' => $b, 'c' => $c];
    }

    // 2. Агрегація (множимо на вагу критеріїв)
    $a_total = 0; $b_total = 0; $c_total = 0;

    for ($i = 0; $i < count($fuzzy_scores); $i++) {
        $w = $weights[$i];
        $a_total += $fuzzy_scores[$i]['a'] * $w;
        $b_total += $fuzzy_scores[$i]['b'] * $w;
        $c_total += $fuzzy_scores[$i]['c'] * $w;
    }

    // 3. Дефазифікація (Center of Gravity)
    $final_score = ($a_total + 4 * $b_total + $c_total) / 6;

    // Повертаємо округлений результат (наприклад, 0.85)
    return round($final_score, 2); 
}
?>