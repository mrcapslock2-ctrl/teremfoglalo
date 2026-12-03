<?php
declare(strict_types=1);

/*
 * "Rendezvénybejelentő" nyomtatvány – a hivatalos lap szövegével és sorrendjével,
 * de egységesen szedve: egy betűcsalád (Liberation Serif), azonos betűméret, sorköz és
 * pontozott vonalak. A választott terem és szolgáltatás aláhúzva és félkövérrel jelenik meg
 * („Aláhúzással kérjük jelezni”). Mértékegység: pont (A4 = 595 × 842).
 */

require_once ROOT . '/lib/tfpdf/tfpdf.php';
require_once ROOT . '/lib/tfpdf/font/unifont/ttfonts.php';

function booking_pdf_path(array $b): string
{
    return DATA_DIR . '/pdf/' . preg_replace('/[^A-Za-z0-9-]/', '', $b['ref']) . '.pdf';
}

final class FormPdf extends tFPDF
{
    public const L = 70.0;      // bal margó
    public const R = 525.0;     // jobb margó
    public const FS = 11.0;     // alap betűméret
    public const ROW = 23.0;    // mezősor magassága

    public function f(string $style = '', float $size = self::FS): void
    {
        $this->SetFont('Serif', $style, $size);
    }

    public function ink(int $r = 20, int $g = 20, int $b = 20): void
    {
        $this->SetTextColor($r, $g, $b);
    }

    public function dots(float $x1, float $x2, float $y): void
    {
        if ($x2 - $x1 < 4) return;
        $this->SetDrawColor(110, 110, 110);
        $this->SetLineWidth(0.6);
        $this->_out('[0.6 2.4] 0 d 1 J');
        $this->Line($x1, $y, $x2, $y);
        $this->_out('[] 0 d 0 J');
    }

    /** Szöveg tördelése adott szélességre (szavanként). */
    public function wrap(string $txt, float $w): array
    {
        $words = preg_split('/\s+/u', trim($txt)) ?: [];
        $lines = []; $cur = '';
        foreach ($words as $wd) {
            $try = $cur === '' ? $wd : $cur . ' ' . $wd;
            if ($this->GetStringWidth($try) <= $w || $cur === '') { $cur = $try; continue; }
            $lines[] = $cur; $cur = $wd;
        }
        if ($cur !== '') $lines[] = $cur;
        return $lines ?: [''];
    }

    /** „Címke: érték” sor pontozott vonallal; hosszú értéknél a következő sorban folytatódik. Visszaadja az új y-t. */
    public function field(string $label, string $value, float $y, int $maxLines = 2): float
    {
        $this->f(); $this->ink();
        $this->Text(self::L, $y, $label);
        $x = self::L + $this->GetStringWidth($label) + 5;
        $this->f('B');
        $value = trim(preg_replace('/\s+/u', ' ', $value)) ?: '—';
        $first = $this->wrap($value, self::R - $x - 2);
        $line1 = array_shift($first);
        $this->Text($x + 1, $y, $line1);
        $this->dots($x, self::R, $y + 3);
        $rest = $first ? $this->wrap(implode(' ', $first), self::R - self::L - 2) : [];
        $n = 1;
        foreach ($rest as $ln) {
            if ($n >= $maxLines) break;
            $y += self::ROW - 4;
            $this->Text(self::L + 1, $y, $ln);
            $this->dots(self::L, self::R, $y + 3);
            $n++;
        }
        return $y + self::ROW;
    }

    /** Választható lehetőség („• szöveg”), a kiválasztott félkövér és aláhúzott. */
    public function option(string $txt, float $x, float $y, bool $on): void
    {
        $this->ink();
        $this->f($on ? 'B' : '');
        $this->Text($x, $y, '•');
        $tx = $x + 9;
        $this->Text($tx, $y, $txt);
        if ($on) {
            $this->SetDrawColor(20, 20, 20);
            $this->SetLineWidth(0.9);
            $this->Line($tx - 1, $y + 2.6, $tx + $this->GetStringWidth($txt) + 1, $y + 2.6);
        }
    }

    public function noCellMargin(): void
    {
        $this->cMargin = 0;
    }

    public function centerText(string $txt, float $x1, float $x2, float $y): void
    {
        $this->Text($x1 + ($x2 - $x1 - $this->GetStringWidth($txt)) / 2, $y, $txt);
    }
}

function generate_booking_pdf(array $b): string
{
    if (!defined('_SYSTEM_TTFONTS')) define('_SYSTEM_TTFONTS', ROOT . '/lib/tfpdf/font/unifont/');
    $L = FormPdf::L; $R = FormPdf::R;
    $pdf = new FormPdf('P', 'pt', 'A4');
    $pdf->SetAutoPageBreak(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->AddFont('Serif', '', 'LiberationSerif-Regular.ttf', true);
    $pdf->AddFont('Serif', 'B', 'LiberationSerif-Bold.ttf', true);
    $pdf->AddFont('Serif', 'I', 'LiberationSerif-Italic.ttf', true);
    $pdf->SetTitle('Rendezvénybejelentő ' . $b['ref'], true);
    $pdf->SetAuthor('Teremfoglaló', true);
    $pdf->AddPage();

    // ---- Fejléc ----
    if (is_file(ROOT . '/resources/logo.png')) $pdf->Image(ROOT . '/resources/logo.png', $L, 46, 118);
    $pdf->f('', 11); $pdf->ink();
    $pdf->Text($L, 102, 'Fidesz - Magyar Polgári Szövetség');
    $pdf->Text($L, 115, 'Országgyűlési Képviselőcsoportja');
    $pdf->f('', 8.5); $pdf->ink(100, 100, 100);
    $t = 'Azonosító'; $pdf->Text($R - $pdf->GetStringWidth($t), 56, $t);
    $pdf->f('B', 11); $pdf->ink();
    $pdf->Text($R - $pdf->GetStringWidth($b['ref']), 70, $b['ref']);

    $pdf->f('B', 15);
    $pdf->centerText('RENDEZVÉNYBEJELENTŐ', $L, $R, 160);

    // ---- Adatok ----
    $tm = strtotime($b['bdate']);
    $date = date('Y', $tm) . '. ' . HU_MONTHS[(int)date('n', $tm)] . ' ' . (int)date('j', $tm) . '. (' . mb_strtolower(HU_DAYS[(int)date('w', $tm)]) . '), '
        . $b['start_time'] . ' órától ' . $b['end_time'] . ' óráig';
    $y = 200;
    $y = $pdf->field('A rendezvény megnevezése:', (string)$b['title'], $y);
    $y = $pdf->field('A rendezvény ideje:', $date, $y);
    $y = $pdf->field('A rendezvény tervezett létszáma:', (int)$b['headcount'] . ' fő', $y);
    $y = $pdf->field('A rendezvény szervezője:', (string)$b['organizer'], $y);
    $y = $pdf->field('Kapcsolattartó neve, elérhetősége:', implode(', ', array_filter([$b['contact_name'], $b['phone'], $b['email']])), $y);
    $y = $pdf->field('A beléptetést intéző neve:', (string)$b['entry_name'], $y);

    // ---- Igényelt terem ----
    $cols = [0, 108, 216, 330];
    $y += 12;
    $pdf->f('B'); $pdf->ink(); $pdf->Text($L, $y, 'Igényelt terem: *');
    $y += 22;
    $rooms = ['vii' => 'VII. Tárgyaló', '661' => '661. Tárgyaló', '374' => '374. Tárgyaló', 'frakcio' => 'Parlamenti Frakcióiroda'];
    $i = 0;
    $opt = (string)($b['pdf_option'] ?? '');
    foreach ($rooms as $k => $txt) $pdf->option($txt, $L + $cols[$i++], $y, $opt === (string)$k);
    if ($opt === '' || !isset($rooms[$opt])) {
        $y += 17;
        $pdf->option((string)$b['room_name'], $L, $y, true);
    }

    // ---- Szolgáltatások ----
    $y += 30;
    $pdf->f('B'); $pdf->Text($L, $y, 'Igényelt szolgáltatások: *');
    $y += 22;
    $chosen = array_filter(explode(',', (string)$b['services']));
    $grid = [['hang', 'kivetito', 'prezentacio', 'tolmacs'], ['video', 'hatter', 'gepeles', 'masolas']];
    foreach ($grid as $row) {
        foreach ($row as $c => $k) $pdf->option(SERVICES[$k], $L + $cols[$c], $y, in_array($k, $chosen, true));
        $y += 17;
    }

    // ---- Egyéb igények ----
    $y += 22;
    $pdf->f(); $pdf->ink();
    $label = 'Egyéb igények:';
    $pdf->Text($L, $y, $label);
    $x = $L + $pdf->GetStringWidth($label) + 5;
    $pdf->f('B');
    $other = trim((string)$b['other_needs']);
    $lines = $other !== '' ? $pdf->wrap(preg_replace('/\s+/u', ' ', $other), $R - $x - 2) : ['—'];
    $pdf->Text($x + 1, $y, array_shift($lines));
    $pdf->dots($x, $R, $y + 3);
    if ($lines) {
        foreach (array_slice($pdf->wrap(implode(' ', $lines), $R - $L - 2), 0, 2) as $ln) {
            $y += 19;
            $pdf->Text($L + 1, $y, $ln);
            $pdf->dots($L, $R, $y + 3);
        }
    }
    $y += 15;
    $pdf->f('I', 9.5); $pdf->ink(80, 80, 80);
    $pdf->Text($L, $y, '(pl. ellátás, technikai személyzet)');

    // ---- Tájékoztató ----
    $y += 30;
    $pdf->f('B'); $pdf->ink();
    $pdf->noCellMargin();
    $pdf->SetXY($L, $y - 9);
    $pdf->MultiCell($R - $L, 14, 'Kérjük a bejelentő lapot a tervezett időpont előtt 5 munkanappal kitölteni, és a Hivatalvezetői Titkárságra (VII. em. 709.) eljuttatni szíveskedjen. Tel.: 441-5885/441-5778', 0, 'J');

    // ---- Aláírások (egy magasságban) ----
    $sy = max($pdf->GetY() + 70, 655.0);
    $half = 200.0;
    $lx1 = $L; $lx2 = $L + $half;          // engedélyező
    $rx1 = $R - $half; $rx2 = $R;          // igénylő

    // Igénylő
    $pdf->f('I', 8.5); $pdf->ink(90, 90, 90);
    $pdf->centerText('Elektronikusan beküldve: ' . hu_dt($b['created_at']), $rx1, $rx2, $sy - 20);
    $pdf->f('B'); $pdf->ink();
    $pdf->centerText((string)$b['contact_name'], $rx1, $rx2, $sy - 6);
    $pdf->dots($rx1, $rx2, $sy);
    $pdf->f(); $pdf->centerText('Igénylő aláírása', $rx1, $rx2, $sy + 15);

    // Engedélyező
    $pdf->f(); $pdf->ink();
    $pdf->Text($lx1, $sy - 46, 'A rendezvényt engedélyezem.');
    $role = APPROVER_ROLES[$b['approver_role'] ?? ''] ?? 'Hivatalvezetés';
    if ($b['status'] === 'approved') {
        $pdf->f('I', 8.5); $pdf->ink(21, 92, 59);
        $pdf->centerText('Elektronikusan engedélyezve: ' . hu_dt($b['decided_at']), $lx1, $lx2, $sy - 20);
        $pdf->f('B'); $pdf->ink();
        $pdf->centerText((string)($b['decider_name'] ?? ''), $lx1, $lx2, $sy - 6);
    } elseif ($b['status'] === 'rejected') {
        $pdf->f('B'); $pdf->ink(161, 40, 40);
        $pdf->centerText('ELUTASÍTVA – ' . hu_dt($b['decided_at']), $lx1, $lx2, $sy - 6);
    } elseif ($b['status'] === 'cancelled') {
        $pdf->f('B'); $pdf->ink(90, 90, 90);
        $pdf->centerText('LEMONDVA', $lx1, $lx2, $sy - 6);
    } else {
        $pdf->f('I', 9.5); $pdf->ink(120, 120, 120);
        $pdf->centerText('engedélyezésre vár', $lx1, $lx2, $sy - 6);
    }
    $pdf->dots($lx1, $lx2, $sy);
    $pdf->f(); $pdf->ink();
    $pdf->centerText($role, $lx1, $lx2, $sy + 15);

    // ---- Lábléc ----
    $pdf->f('I', 9.5); $pdf->ink();
    $pdf->Text($L, 760, '* Aláhúzással kérjük jelezni.');
    $pdf->SetDrawColor(200, 200, 200); $pdf->SetLineWidth(0.5);
    $pdf->Line($L, 790, $R, 790);
    $pdf->f('', 8); $pdf->ink(120, 120, 120);
    $pdf->centerText('Teremfoglaló · ' . $b['ref'] . ' · készült: ' . date('Y. m. d. H:i'), $L, $R, 803);

    $path = booking_pdf_path($b);
    $pdf->Output('F', $path);
    return $path;
}
