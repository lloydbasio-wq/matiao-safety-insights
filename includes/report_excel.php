<?php
declare(strict_types=1);

require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Writes the Excel workbook to the browser as a download. */
function excel_report(array $ctx, string $filename): void
{
    $s    = $ctx['stats'];
    $book = new Spreadsheet();

    // Sheet 1: Summary
    $summary = $book->getActiveSheet();
    $summary->setTitle('Summary');
    $summary->fromArray([
        ['Matiao Safety Insights: Survey Results'],
        ['Study area', 'Purok Matahimik-1, Barangay Matiao, Mati City'],
        ['Complete questionnaires', $s['respondents']],
        ['Generated', $ctx['generated']],
        [],
        ['Note', 'Results describe residents\' perceptions. They are not official crime statistics.'],
        [],
        ['Part', 'Section', 'Mean', 'Interpretation'],
    ], null, 'A1');

    foreach ($s['sections'] as $i => $sec) {
        $summary->fromArray([$sec['code'], $sec['title'], $sec['mean'], $sec['label']], null, 'A' . (9 + $i));
    }

    $summary->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $summary->getStyle('A8:D8')->getFont()->setBold(true);
    foreach (['A' => 10, 'B' => 50, 'C' => 12, 'D' => 28] as $col => $width) {
        $summary->getColumnDimension($col)->setWidth($width);
    }

    // Sheet 2: Statements, with counts, percentages, mean, SD, and rank
    $st = $book->createSheet();
    $st->setTitle('Statements');
    $st->fromArray([
        'Part', 'No.', 'Statement',
        'Count 5', 'Count 4', 'Count 3', 'Count 2', 'Count 1',
        '% 5', '% 4', '% 3', '% 2', '% 1',
        'N', 'Mean', 'SD', 'Interpretation', 'Rank',
    ], null, 'A1');

    $rankOf = [];
    foreach ($s['ranking'] as $i => $r) {
        $rankOf[$r['section_code'] . '-' . $r['number']] = $i + 1;
    }

    $row = 2;
    foreach ($s['rows'] as $r) {
        $st->fromArray([
            $r['section_code'], $r['number'], $r['text'],
            $r['counts'][5], $r['counts'][4], $r['counts'][3], $r['counts'][2], $r['counts'][1],
            round($r['pct'][5], 1), round($r['pct'][4], 1), round($r['pct'][3], 1),
            round($r['pct'][2], 1), round($r['pct'][1], 1),
            $r['N'], $r['mean'], $r['sd'], $r['label'],
            $rankOf[$r['section_code'] . '-' . $r['number']],
        ], null, 'A' . $row);
        $row++;
    }

    $st->getStyle('A1:R1')->getFont()->setBold(true);
    $st->getStyle('C2:C26')->getAlignment()->setWrapText(true);
    $st->getStyle('O2:P26')->getNumberFormat()->setFormatCode('0.00');
    $st->getColumnDimension('C')->setWidth(70);
    $st->getColumnDimension('Q')->setWidth(28);
    $st->freezePane('D2');

    // Sheet 3: Raw answers, one row per complete respondent
    $raw = $book->createSheet();
    $raw->setTitle('Raw answers');

    $questions = db()->query(
        'SELECT q.question_id, s.section_code, q.question_number
         FROM survey_questions q
         JOIN survey_sections s ON s.section_id = q.section_id
         ORDER BY s.section_id, q.question_number'
    )->fetchAll();

    $header = ['Respondent'];
    foreach ($questions as $q) {
        $header[] = $q['section_code'] . '.' . $q['question_number'];
    }
    $raw->fromArray($header, null, 'A1');

    $stmt = db()->prepare(
        'SELECT r.respondent_code, a.question_id, a.rating
         FROM survey_answers a
         JOIN respondents r ON r.respondent_id = a.respondent_id
         WHERE a.respondent_id IN (
             SELECT respondent_id FROM survey_answers
             GROUP BY respondent_id HAVING COUNT(*) = ?
         )
         ORDER BY r.respondent_code, a.question_id'
    );
    $stmt->execute([total_questions()]);

    $matrix = [];
    foreach ($stmt->fetchAll() as $a) {
        $matrix[$a['respondent_code']][(int) $a['question_id']] = (int) $a['rating'];
    }

    $line = 2;
    foreach ($matrix as $code => $answers) {
        $values = [$code];
        foreach ($questions as $q) {
            $values[] = $answers[(int) $q['question_id']] ?? '';
        }
        $raw->fromArray($values, null, 'A' . $line);
        $line++;
    }

    $raw->getStyle('A1:Z1')->getFont()->setBold(true);
    $raw->getColumnDimension('A')->setWidth(14);
    $raw->freezePane('B2');

    // Send the file
    $book->setActiveSheetIndex(0);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($book);
    $writer->save('php://output');
}