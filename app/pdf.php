<?php
declare(strict_types=1);

/*
 * Fills the original "Rendezvénybejelentő" form: the scanned page is the background,
 * the values are written on its dotted lines and the chosen options are underlined
 * ("Aláhúzással kérjük jelezni"). Coordinates are in PDF points, taken from the original form.
 */

require_once ROOT . '/lib/tfpdf/tfpdf.php';
require_once ROOT . '/lib/tfpdf/font/unifont/ttfonts.php';

function booking_pdf_path(array $b): string
{
    return DATA_DIR . '/pdf/' . preg_replace('/[^A-Za-z0-9-]/', '', $b['ref']) . '.pdf';
}

final class FormPdf extends tFPDF
{
    public function fit(string $txt, float $x1, float $x2, float $yTop, float $yBot, float $size = 10.5, bool $bold = false): void
    {
        $this->SetFillColor(255, 255, 255);
        $this->Rect($x1 - 1, $yTop, $x2 - $x1 + 2, $yBot - $yTop + 1, 'F');
        $this->SetFont('DejaVu', $bold ? 'B' : '', $size);
        while ($size > 6.5 && $this->GetStringWidth($txt) > ($x2 - $x1)) {
            $size -= 0.5;
            $this->SetFont('DejaVu', $bold ? 'B' : '', $size);
        }
        $this->SetTextColor(15, 35, 66);
        $this->Text($x1 + 1, $yBot - 2.2, $txt);
        $this->SetDrawColor(120, 120, 120);
        $this->SetLineWidth(0.4);
        $this->SetDash(1, 1.5);
        $this->Line($x1, $yBot + 0.5, $x2, $yBot + 0.5);
        $this->SetDash();
    }

    public function mark(float $x1, float $x2, float $yBot): void
    {
        $this->SetDrawColor(15, 35, 66);
        $this->SetLineWidth(1.3);
        $this->Line($x1 - 10, $yBot + 1.6, $x2 + 1, $yBot + 1.6);
    }

    public function SetDash($black = null, $white = null): void
    {
        $s = $black !== null ? sprintf('[%.3F %.3F] 0 d', $black, $white) : '[] 0 d';
        $this->_out($s);
    }
}

function generate_booking_pdf(array $b): string
{
    if (!defined('_SYSTEM_TTFONTS')) define('_SYSTEM_TTFONTS', ROOT . '/lib/tfpdf/font/unifont/');
    $pdf = new FormPdf('P', 'pt', 'A4');
    $pdf->SetAutoPageBreak(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
    $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
    $pdf->SetTitle('Rendezvénybejelentő ' . $b['ref'], true);
    $pdf->AddPage();
    $pdf->Image(ROOT . '/resources/form-bg.png', 0, 0, 595.32, 841.92);

    $t = strtotime($b['bdate']);
    $pdf->fit($b['title'], 199.4, 466.3, 179.4, 191.6, 10.5, true);
    $pdf->fit(date('Y', $t), 162.2, 203.0, 201.3, 211.2, 10);
    $pdf->fit(HU_MONTHS[(int)date('n', $t)], 216.5, 257.9, 201.3, 211.2, 10);
    $pdf->fit((string)(int)date('j', $t), 274.4, 312.9, 201.3, 211.2, 10);
    $pdf->fit($b['start_time'], 334.2, 372.8, 201.3, 211.2, 10);
    $pdf->fit($b['end_time'], 404.0, 442.4, 201.3, 211.2, 10);
    $pdf->fit($b['headcount'] . ' fő', 219.8, 467.4, 218.7, 230.9);
    $pdf->fit($b['organizer'], 187.2, 467.8, 238.3, 250.6);
    $pdf->fit($b['contact_name'] . ', ' . $b['phone'] . ', ' . $b['email'], 224.7, 469.6, 258.0, 270.2);
    $pdf->fit($b['entry_name'], 187.4, 468.0, 277.6, 289.8);

    // Room
    $roomPos = [
        'vii' => [80.2, 140.6, 352.5],
        '661' => [186.5, 248.1, 352.5],
        '374' => [292.7, 354.4, 352.5],
        'frakcio' => [398.9, 505.6, 352.5],
    ];
    if (isset($roomPos[$b['pdf_option']])) {
        [$x1, $x2, $y] = $roomPos[$b['pdf_option']];
        $pdf->mark($x1, $x2, $y);
    } else {
        $pdf->SetFont('DejaVu', 'B', 10.5);
        $pdf->SetTextColor(15, 35, 66);
        $pdf->Text(160, 321.5, $b['room_name']);
        $pdf->SetDrawColor(15, 35, 66);
        $pdf->SetLineWidth(1.3);
        $pdf->Line(159, 325, 161 + $pdf->GetStringWidth($b['room_name']), 325);
    }

    // Services
    $svcPos = [
        'hang' => [80.3, 129.2, 411.2], 'video' => [80.2, 107.1, 424.6],
        'kivetito' => [186.4, 222.6, 411.2], 'hatter' => [186.5, 213.9, 424.6],
        'prezentacio' => [292.7, 344.0, 411.2], 'gepeles' => [292.7, 383.4, 424.6],
        'tolmacs' => [434.2, 489.9, 411.2], 'masolas' => [434.3, 471.0, 424.6],
    ];
    foreach (array_filter(explode(',', $b['services'])) as $k) {
        if (isset($svcPos[$k])) $pdf->mark(...$svcPos[$k]);
    }

    // Other needs (one line, a second line if long)
    $other = trim((string)$b['other_needs']) ?: '—';
    $other = preg_replace('/\s+/u', ' ', $other);
    $pdf->SetFont('DejaVu', '', 9.5);
    if ($pdf->GetStringWidth($other) <= 330) {
        $pdf->fit($other, 142.2, 472.3, 465.6, 477.8, 9.5);
    } else {
        $words = explode(' ', $other);
        $l1 = '';
        while ($words && $pdf->GetStringWidth($l1 . ' ' . $words[0]) <= 325) $l1 = trim($l1 . ' ' . array_shift($words));
        $pdf->fit($l1, 142.2, 472.3, 465.6, 477.8, 9.5);
        $pdf->fit(implode(' ', $words), 230, 520, 481.3, 493.0, 9.5);
    }

    // Requester's e-signature
    $pdf->SetTextColor(15, 35, 66);
    $pdf->SetFont('DejaVu', '', 7.5);
    $pdf->Text(356, 577, 'Elektronikusan beküldve: ' . hu_dt($b['created_at']));
    $pdf->SetFont('DejaVu', 'B', 10);
    $pdf->Text(356, 588, $b['contact_name']);

    // Decision
    if ($b['status'] === 'approved') {
        $by = trim(($b['decider_name'] ?? '') . (isset(APPROVER_ROLES[$b['decider_role'] ?? '']) ? ' (' . APPROVER_ROLES[$b['decider_role']] . ')' : ''));
        $pdf->SetTextColor(21, 92, 59);
        $pdf->SetFont('DejaVu', '', 7.5);
        $pdf->Text(72, 655, 'Engedélyezve: ' . hu_dt($b['decided_at']));
        $pdf->SetFont('DejaVu', 'B', 10);
        $pdf->Text(72, 666, $by);
    } elseif ($b['status'] === 'rejected') {
        $pdf->SetTextColor(161, 40, 40);
        $pdf->SetFont('DejaVu', 'B', 10);
        $pdf->Text(72, 666, 'ELUTASÍTVA – ' . hu_dt($b['decided_at']));
    } elseif ($b['status'] === 'cancelled') {
        $pdf->SetTextColor(90, 96, 112);
        $pdf->SetFont('DejaVu', 'B', 10);
        $pdf->Text(72, 666, 'LEMONDVA');
    }

    // Reference
    $pdf->SetTextColor(90, 96, 112);
    $pdf->SetFont('DejaVu', '', 8);
    $pdf->Text(420, 60, 'Azonosító: ' . $b['ref']);

    $path = booking_pdf_path($b);
    $pdf->Output('F', $path);
    return $path;
}
