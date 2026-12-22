<?php
// NSU grading scale: minimum score, letter grade, grade points.
// The grade tracker and the CGPA page both use this list.
define("GRADE_SCALE", [
    [93, "A", 4.0],
    [90, "A-", 3.7],
    [87, "B+", 3.3],
    [83, "B", 3.0],
    [80, "B-", 2.7],
    [77, "C+", 2.3],
    [73, "C", 2.0],
    [70, "C-", 1.7],
    [67, "D+", 1.3],
    [60, "D", 1.0],
    [0, "F", 0.0],
]);

function calculate_grade($score)
{
    foreach (GRADE_SCALE as [$min_score, $letter, $points]) {
        if ($score >= $min_score) {
            return [$letter, $points];
        }
    }
    return ["F", 0.0];
}
