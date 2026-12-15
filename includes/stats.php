<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Likert interpretation from the blueprint's mean ranges.
 * The mean is rounded to 2 decimals first, so 4.205 becomes 4.21 (Strongly Agree).
 */
function likert_label(float $mean): string
{
    $m = round($mean, 2);

    return match (true) {
        $m >= 4.21 => 'Strongly Agree',
        $m >= 3.41 => 'Agree',
        $m >= 2.61 => 'Neither Agree nor Disagree',
        $m >= 1.81 => 'Disagree',
        default    => 'Strongly Disagree',
    };
}

/**
 * Builds all statistics from complete questionnaires only.
 */
function build_statistics(): array
{
    $pdo   = db();
    $total = total_questions();

    // Respondents who have answered every statement
    $completeSql = 'SELECT respondent_id FROM survey_answers
                    GROUP BY respondent_id HAVING COUNT(*) = ?';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ($completeSql) AS complete_sets");
    $countStmt->execute([$total]);
    $n = (int) $countStmt->fetchColumn();

    // Frequency of each rating per question, from complete questionnaires only
    $freqStmt = $pdo->prepare(
        "SELECT question_id, rating, COUNT(*) AS f
         FROM survey_answers
         WHERE respondent_id IN ($completeSql)
         GROUP BY question_id, rating"
    );
    $freqStmt->execute([$total]);

    $freq = [];
    foreach ($freqStmt->fetchAll() as $row) {
        $freq[(int) $row['question_id']][(int) $row['rating']] = (int) $row['f'];
    }

    $questions = $pdo->query(
        'SELECT q.question_id, q.question_number, q.question_text,
                s.section_id, s.section_code, s.title
         FROM survey_questions q
         JOIN survey_sections s ON s.section_id = q.section_id
         ORDER BY s.section_id, q.question_number'
    )->fetchAll();

    $rows = [];
    foreach ($questions as $q) {
        $qid    = (int) $q['question_id'];
        $counts = [];
        $N      = 0;
        $sum    = 0;

        for ($r = 1; $r <= 5; $r++) {
            $f = $freq[$qid][$r] ?? 0;
            $counts[$r] = $f;
            $N   += $f;
            $sum += $f * $r;          // f × r, for the weighted mean
        }

        $mean = $N > 0 ? $sum / $N : 0.0;

        // Sample standard deviation: sqrt( Σ f(r − mean)² / (N − 1) )
        $ss = 0.0;
        for ($r = 1; $r <= 5; $r++) {
            $ss += $counts[$r] * (($r - $mean) ** 2);
        }
        $sd = $N > 1 ? sqrt($ss / ($N - 1)) : 0.0;

        $pct = [];
        foreach ($counts as $r => $f) {
            $pct[$r] = $N > 0 ? $f / $N * 100 : 0.0;
        }

        $rows[] = [
            'section_id'    => (int) $q['section_id'],
            'section_code'  => $q['section_code'],
            'section_title' => $q['title'],
            'number'        => (int) $q['question_number'],
            'text'          => $q['question_text'],
            'counts'        => $counts,
            'pct'           => $pct,
            'N'             => $N,
            'mean_raw'      => $mean,
            'mean'          => round($mean, 2),
            'sd'            => round($sd, 2),
            'label'         => likert_label($mean),
        ];
    }

    // Section means: the mean of the five statement means in each section
    $grouped = [];
    foreach ($rows as $row) {
        $sid = $row['section_id'];
        $grouped[$sid]['code']    = $row['section_code'];
        $grouped[$sid]['title']   = $row['section_title'];
        $grouped[$sid]['means'][] = $row['mean_raw'];
    }

    $sections = [];
    foreach ($grouped as $g) {
        $m = array_sum($g['means']) / count($g['means']);
        $sections[] = [
            'code'  => $g['code'],
            'title' => $g['title'],
            'mean'  => round($m, 2),
            'label' => likert_label($m),
        ];
    }

    // Ranking: highest agreement mean first
    $ranking = $rows;
    usort($ranking, fn ($a, $b) => $b['mean_raw'] <=> $a['mean_raw']);

    return [
        'respondents' => $n,
        'rows'        => $rows,
        'sections'    => $sections,
        'ranking'     => $ranking,
    ];
}