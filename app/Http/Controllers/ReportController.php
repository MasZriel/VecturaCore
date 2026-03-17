<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Tasks;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    // -------------------------------------------------------------------------
    // Palette warna untuk styling Excel
    // -------------------------------------------------------------------------
    private const COLOR_PRIMARY     = '4F46E5'; // Indigo-600
    private const COLOR_PRIMARY_LIGHT = 'EEF2FF'; // Indigo-50
    private const COLOR_SUCCESS     = '059669'; // Emerald-600
    private const COLOR_SUCCESS_LIGHT = 'ECFDF5'; // Emerald-50
    private const COLOR_DANGER      = 'E11D48'; // Rose-600
    private const COLOR_DANGER_LIGHT  = 'FFF1F2'; // Rose-50
    private const COLOR_HEADER_BG   = '1E1B4B'; // Indigo-950 (judul utama)
    private const COLOR_WHITE       = 'FFFFFF';
    private const COLOR_GRAY_LIGHT  = 'F8FAFC'; // Slate-50
    private const COLOR_GRAY_BORDER = 'E2E8F0'; // Slate-200
    private const COLOR_TEXT_DARK   = '0F172A'; // Slate-900
    private const COLOR_TEXT_MUTED  = '64748B'; // Slate-500

    public function index(Request $request)
    {
        $startDate   = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate     = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $projectId   = $request->input('project_id');
        $userId      = $request->input('user_id');
        $currentUser = auth()->user();

        $visibleUserQuery = User::query()->select('id', 'full_name', 'username');

        if ($currentUser->hasRole('admin')) {
            $visibleUserQuery->whereDoesntHave('roles', fn ($q) => $q->where('role_name', 'admin'));
        } elseif ($currentUser->hasRole('auditor')) {
            $visibleUserQuery->whereHas('roles', fn ($q) => $q->whereIn('role_name', ['project_manager', 'staff']));
        } elseif ($currentUser->hasRole('project_manager')) {
            $visibleUserQuery->whereHas('roles', fn ($q) => $q->where('role_name', 'staff'));
        } else {
            $visibleUserQuery->where('id', '0');
        }

        $visibleUserIds  = $visibleUserQuery->pluck('id')->toArray();
        $usersForDropdown = $visibleUserQuery->get();

        // --- SECURITY CHECK (Anti-URL Injection) ---
        // Jika user mencoba memasukkan user_id yang bukan haknya melalui URL
        if ($userId && !in_array($userId, $visibleUserIds)) {
            $userId = null; 
        }
        
        // Pastikan project_id juga valid jika ada pembatasan project nantinya
        if ($projectId && !Project::where('id', $projectId)->exists()) {
            $projectId = null;
        }

        $userWorkHours = User::whereIn('id', $visibleUserIds)
            ->select('id', 'full_name', 'username')
            // Tambahkan filter ini agar baris tabel ikut berkurang saat user_id dipilih
            ->when($userId, function ($query, $userId) {
                $query->where('id', $userId);
            })
            ->withSum(['activityLogs as total_hours' => function ($query) use ($startDate, $endDate, $projectId) {
                $query->whereBetween('activity_date', [$startDate, $endDate])
                      ->where('status', 'approved')
                      ->where('is_current_version', true);
                if ($projectId) {
                    $query->whereHas('task', fn ($q) => $q->where('project_id', $projectId));
                }
            }], 'duration_hours')
            ->get();

        $projectWorkload = $this->getProjectWorkload($startDate, $endDate, $userId, $projectId);
        $delayedTasks    = $this->getDelayedTasks($startDate, $endDate);

        return Inertia::render('Auditor/Reports/Index', [
            'data' => [
                'userWorkHours'   => $userWorkHours,
                'projectWorkload' => $projectWorkload,
                'delayedTasks'    => $delayedTasks,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'project_id' => $projectId,
                'user_id'    => $userId,
            ],
            'projects' => Project::all(['id', 'project_name', 'project_code']),
            'users'    => $usersForDropdown,
        ]);
    }

    // -------------------------------------------------------------------------
    // EXPORT — menghasilkan file .xlsx dengan styling profesional
    // -------------------------------------------------------------------------
    public function export(Request $request)
    {
        $startDate   = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate     = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $projectId   = $request->input('project_id');
        $userId      = $request->input('user_id');

        $userWorkHours   = $this->getUserWorkHours($startDate, $endDate, $projectId, $userId);
        $projectWorkload = $this->getProjectWorkload($startDate, $endDate, $userId, $projectId);
        $delayedTasks    = $this->getDelayedTasks($startDate, $endDate);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(auth()->user()->full_name)
            ->setTitle('Productivity Report')
            ->setDescription("Report period: {$startDate} to {$endDate}");

        // Buat 3 sheet
        $sheetSummary  = $spreadsheet->getActiveSheet()->setTitle('Summary');
        $sheetUsers    = $spreadsheet->createSheet()->setTitle('Working Hours');
        $sheetProjects = $spreadsheet->createSheet()->setTitle('Project Workload');
        $sheetDelayed  = $spreadsheet->createSheet()->setTitle('Delayed Tasks');

        $this->buildSummarySheet($sheetSummary, $startDate, $endDate, $userWorkHours, $projectWorkload, $delayedTasks);
        $this->buildUserSheet($sheetUsers, $userWorkHours, $startDate, $endDate);
        $this->buildProjectSheet($sheetProjects, $projectWorkload, $startDate, $endDate);
        $this->buildDelayedSheet($sheetDelayed, $delayedTasks, $startDate, $endDate);

        // Kembali ke sheet pertama
        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'productivity_report_' . now()->format('Ymd_His') . '.xlsx';

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = ob_get_clean();

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $startDate   = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate     = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $projectId   = $request->input('project_id');
        $userId      = $request->input('user_id');

        $userWorkHours   = $this->getUserWorkHours($startDate, $endDate, $projectId, $userId);
        $projectWorkload = $this->getProjectWorkload($startDate, $endDate, $userId, $projectId);
        $delayedTasks    = $this->getDelayedTasks($startDate, $endDate);

        $totalHours = $userWorkHours->sum('total_hours');
        $totalHoursFormatted = $this->formatToTime($totalHours);

        $pdf = Pdf::loadView('reports.productivity', [
            'data' => [
                'userWorkHours'   => $userWorkHours,
                'projectWorkload' => $projectWorkload,
                'delayedTasks'    => $delayedTasks,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ],
            'totalHoursFormatted' => $totalHoursFormatted,
            'formatDuration'      => fn($h) => $this->formatToTime($h)
        ]);

        $filename = 'productivity_report_' . now()->format('Ymd_His') . '.pdf';
        
        return $pdf->stream($filename);
    }

    // =========================================================================
    // SHEET 1 — SUMMARY
    // =========================================================================
    private function buildSummarySheet($sheet, $startDate, $endDate, $userWorkHours, $projectWorkload, $delayedTasks): void
    {
        $sheet->getDefaultColumnDimension()->setWidth(18);
        $sheet->getColumnDimension('A')->setWidth(32);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);

        // ── Cover / Judul ──
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'PRODUCTIVITY & ANALYTICS REPORT');
        $this->styleCell($sheet, 'A1:D1', [
            'font'      => ['bold' => true, 'size' => 16, 'color' => self::COLOR_WHITE],
            'fill'      => self::COLOR_HEADER_BG,
            'alignment' => 'center',
            'height'    => 36,
        ]);

        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', "Report Period: {$startDate}  →  {$endDate}");
        $this->styleCell($sheet, 'A2:D2', [
            'font'      => ['size' => 10, 'color' => 'A5B4FC'],
            'fill'      => '312E81',
            'alignment' => 'center',
            'height'    => 20,
        ]);

        $sheet->mergeCells('A3:D3');
        $sheet->setCellValue('A3', 'Generated: ' . now()->format('d M Y, H:i') . '  |  By: ' . auth()->user()->full_name);
        $this->styleCell($sheet, 'A3:D3', [
            'font'      => ['size' => 9, 'color' => 'C7D2FE'],
            'fill'      => '3730A3',
            'alignment' => 'center',
            'height'    => 18,
        ]);

        $sheet->getRowDimension(4)->setRowHeight(12);

        // ── KPI Cards ──
        $totalHours    = $userWorkHours->sum('total_hours');
        $totalProjects = $projectWorkload->count();
        $totalUsers    = $userWorkHours->count();
        $totalDelayed  = $delayedTasks->count();

        $kpis = [
            ['A5', 'B5', '👥 Total Users Monitored', $totalUsers,    'users',    self::COLOR_PRIMARY,  self::COLOR_PRIMARY_LIGHT],
            ['C5', 'D5', '⏱️ Total Hours Logged',     $this->formatToTime($totalHours), 'hours', self::COLOR_SUCCESS, self::COLOR_SUCCESS_LIGHT],
            ['A8', 'B8', '📁 Active Projects',        $totalProjects, 'projects', self::COLOR_PRIMARY,  self::COLOR_PRIMARY_LIGHT],
            ['C8', 'D8', '⚠️ Delayed Tasks',          $totalDelayed,  'tasks',    self::COLOR_DANGER,   self::COLOR_DANGER_LIGHT],
        ];

        foreach ($kpis as [$labelCell, $valueCell, $label, $value, $unit, $color, $bgColor]) {
            [$col1, $row1] = Coordinate::coordinateFromString($labelCell);
            [$col2, $row2] = Coordinate::coordinateFromString($valueCell);

            $mergeLabel = "{$col1}{$row1}:{$col2}{$row1}";
            $mergeValue = "{$col1}" . ($row1 + 1) . ":{$col2}" . ($row1 + 1);

            $sheet->mergeCells($mergeLabel);
            $sheet->setCellValue($labelCell, $label);
            $this->styleCell($sheet, $mergeLabel, [
                'font'      => ['size' => 9, 'color' => $color],
                'fill'      => $bgColor,
                'alignment' => 'center',
                'border'    => $color,
                'height'    => 22,
            ]);

            $sheet->mergeCells($mergeValue);
            $sheet->setCellValue("{$col1}" . ($row1 + 1), $value);
            $this->styleCell($sheet, $mergeValue, [
                'font'      => ['bold' => true, 'size' => 18, 'color' => $color],
                'fill'      => $bgColor,
                'alignment' => 'center',
                'border'    => $color,
                'height'    => 32,
            ]);
        }

        // Spacer
        $sheet->getRowDimension(10)->setRowHeight(16);

        // ── Top 5 Users ──
        $this->writeSectionHeader($sheet, 'A11:D11', '🏆 TOP 5 USERS BY WORKING HOURS');
        $this->writeTableHeader($sheet, 12, ['A' => '#', 'B' => 'Full Name', 'C' => 'Username', 'D' => 'Total Hours']);

        $top5 = $userWorkHours->sortByDesc('total_hours')->take(5)->values();
        foreach ($top5 as $i => $user) {
            $row  = 13 + $i;
            $even = $i % 2 === 0;
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $user->full_name);
            $sheet->setCellValue("C{$row}", '@' . $user->username);
            $sheet->setCellValue("D{$row}", $this->formatToTime($user->total_hours));
            $this->styleRow($sheet, "A{$row}:D{$row}", $even, 18);
        }

        if ($top5->isEmpty()) {
            $sheet->mergeCells('A13:D13');
            $sheet->setCellValue('A13', 'No data available');
            $this->styleCell($sheet, 'A13:D13', ['font' => ['color' => self::COLOR_TEXT_MUTED], 'alignment' => 'center', 'height' => 20]);
        }
    }

    // =========================================================================
    // SHEET 2 — WORKING HOURS PER USER
    // =========================================================================
    private function buildUserSheet($sheet, $userWorkHours, $startDate, $endDate): void
    {
        $this->setupSheet($sheet, [28, 20, 22, 22, 22]);

        $this->writeSheetTitle($sheet, 'A1:E1', '⏱️  WORKING HOURS PER USER', $startDate, $endDate);

        // Stats baris
        $sheet->getRowDimension(4)->setRowHeight(10);
        $totalHours = $userWorkHours->sum('total_hours');
        $avgHours   = $userWorkHours->count() ? $totalHours / $userWorkHours->count() : 0;

        $sheet->setCellValue('A5', 'Total Users');
        $sheet->setCellValue('B5', $userWorkHours->count());
        $sheet->setCellValue('C5', 'Total Hours');
        $sheet->setCellValue('D5', $this->formatToTime($totalHours));
        $sheet->setCellValue('E5', 'Avg per User: ' . $this->formatToTime($avgHours));

        foreach (['A5', 'C5', 'E5'] as $cell) {
            $this->styleCell($sheet, $cell, ['font' => ['bold' => true, 'size' => 9, 'color' => self::COLOR_TEXT_MUTED]]);
        }
        foreach (['B5', 'D5'] as $cell) {
            $this->styleCell($sheet, $cell, ['font' => ['bold' => true, 'size' => 11, 'color' => self::COLOR_PRIMARY]]);
        }

        $sheet->getRowDimension(6)->setRowHeight(10);

        // Header tabel
        $this->writeTableHeader($sheet, 7, [
            'A' => 'No',
            'B' => 'Full Name',
            'C' => 'Username',
            'D' => 'Total Hours (Decimal)',
            'E' => 'Duration (HH:MM:SS)',
        ]);

        $sorted = $userWorkHours->sortByDesc('total_hours')->values();
        foreach ($sorted as $i => $user) {
            $row  = 8 + $i;
            $even = $i % 2 === 0;
            $hours = $user->total_hours ?? 0;

            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $user->full_name);
            $sheet->setCellValue("C{$row}", '@' . $user->username);
            $sheet->setCellValue("D{$row}", number_format($hours, 2));
            $sheet->setCellValue("E{$row}", $this->formatToTime($hours));
            $this->styleRow($sheet, "A{$row}:E{$row}", $even, 20);

            // Align angka ke kanan
            $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        if ($sorted->isEmpty()) {
            $sheet->mergeCells('A8:E8');
            $sheet->setCellValue('A8', 'No user activity found for this period.');
            $this->styleCell($sheet, 'A8:E8', ['font' => ['color' => self::COLOR_TEXT_MUTED], 'alignment' => 'center', 'height' => 24]);
        }

        // Total row
        $lastRow     = 8 + $sorted->count();
        $totalRowNum = $lastRow;
        $sheet->mergeCells("A{$totalRowNum}:C{$totalRowNum}");
        $sheet->setCellValue("A{$totalRowNum}", 'TOTAL');
        $sheet->setCellValue("D{$totalRowNum}", number_format($totalHours, 2));
        $sheet->setCellValue("E{$totalRowNum}", $this->formatToTime($totalHours));
        $this->styleCell($sheet, "A{$totalRowNum}:E{$totalRowNum}", [
            'font'   => ['bold' => true, 'color' => self::COLOR_WHITE],
            'fill'   => self::COLOR_PRIMARY,
            'height' => 22,
        ]);
        $sheet->getStyle("D{$totalRowNum}:E{$totalRowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    // =========================================================================
    // SHEET 3 — PROJECT WORKLOAD
    // =========================================================================
    private function buildProjectSheet($sheet, $projectWorkload, $startDate, $endDate): void
    {
        $this->setupSheet($sheet, [30, 18, 22, 22]);

        $this->writeSheetTitle($sheet, 'A1:D1', '📁  WORKLOAD PER PROJECT', $startDate, $endDate);

        $sheet->getRowDimension(4)->setRowHeight(10);

        $this->writeTableHeader($sheet, 5, [
            'A' => 'Project Name',
            'B' => 'Project Code',
            'C' => 'Total Hours (Decimal)',
            'D' => 'Duration (HH:MM:SS)',
        ]);

        $sorted = $projectWorkload->sortByDesc('total_hours')->values();
        $max    = $sorted->max('total_hours') ?: 1;

        foreach ($sorted as $i => $project) {
            $row   = 6 + $i;
            $even  = $i % 2 === 0;
            $hours = $project->total_hours ?? 0;
            $pct   = round(($hours / $max) * 100);

            $sheet->setCellValue("A{$row}", $project->project_name);
            $sheet->setCellValue("B{$row}", $project->project_code);
            $sheet->setCellValue("C{$row}", number_format($hours, 2));
            $sheet->setCellValue("D{$row}", $this->formatToTime($hours) . "  ({$pct}%)");
            $this->styleRow($sheet, "A{$row}:D{$row}", $even, 20);
            $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        if ($sorted->isEmpty()) {
            $sheet->mergeCells('A6:D6');
            $sheet->setCellValue('A6', 'No project activity found for this period.');
            $this->styleCell($sheet, 'A6:D6', ['font' => ['color' => self::COLOR_TEXT_MUTED], 'alignment' => 'center', 'height' => 24]);
        }

        // Total
        $total    = $projectWorkload->sum('total_hours');
        $totalRow = 6 + $sorted->count();
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'GRAND TOTAL');
        $sheet->setCellValue("C{$totalRow}", number_format($total, 2));
        $sheet->setCellValue("D{$totalRow}", $this->formatToTime($total));
        $this->styleCell($sheet, "A{$totalRow}:D{$totalRow}", [
            'font'   => ['bold' => true, 'color' => self::COLOR_WHITE],
            'fill'   => self::COLOR_SUCCESS,
            'height' => 22,
        ]);
        $sheet->getStyle("C{$totalRow}:D{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    // =========================================================================
    // SHEET 4 — DELAYED TASKS
    // =========================================================================
    private function buildDelayedSheet($sheet, $delayedTasks, $startDate, $endDate): void
    {
        $this->setupSheet($sheet, [28, 24, 18, 16, 16, 16, 20]);

        $this->writeSheetTitle($sheet, 'A1:G1', '⚠️  DELAYED TASKS (COMPLETED AFTER DEADLINE)', $startDate, $endDate, self::COLOR_DANGER);

        $sheet->getRowDimension(4)->setRowHeight(10);

        // Summary kecil
        $sheet->setCellValue('A5', 'Total Delayed Tasks:');
        $sheet->setCellValue('B5', $delayedTasks->count());
        $this->styleCell($sheet, 'A5', ['font' => ['bold' => true, 'size' => 9, 'color' => self::COLOR_DANGER]]);
        $this->styleCell($sheet, 'B5', ['font' => ['bold' => true, 'size' => 12, 'color' => self::COLOR_DANGER]]);

        $sheet->getRowDimension(6)->setRowHeight(10);

        $this->writeTableHeader($sheet, 7, [
            'A' => 'Task Name',
            'B' => 'Project',
            'C' => 'Assigned Staff',
            'D' => 'Deadline',
            'E' => 'Completed At',
            'F' => 'Days Late',
            'G' => 'Status',
        ], self::COLOR_DANGER);

        foreach ($delayedTasks as $i => $task) {
            $row   = 8 + $i;
            $even  = $i % 2 === 0;
            $delay = $this->calcDelay($task->end_date, $task->last_activity_date);
            $staff = $task->assignedUsers->pluck('full_name')->join(', ') ?: '-';

            $sheet->setCellValue("A{$row}", $task->task_name);
            $sheet->setCellValue("B{$row}", $task->project?->project_name ?? '-');
            $sheet->setCellValue("C{$row}", $staff);
            $sheet->setCellValue("D{$row}", $task->end_date);
            $sheet->setCellValue("E{$row}", $task->last_activity_date);
            $sheet->setCellValue("F{$row}", $delay);
            $sheet->setCellValue("G{$row}", 'LATE');

            $bgColor = $even ? 'FFF1F2' : self::COLOR_WHITE;
            $this->styleRow($sheet, "A{$row}:G{$row}", $even, 20, $bgColor);

            // Highlight days late
            $this->styleCell($sheet, "F{$row}", ['font' => ['bold' => true, 'color' => self::COLOR_DANGER]]);
            $sheet->getStyle("F{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Badge LATE
            $this->styleCell($sheet, "G{$row}", [
                'font' => ['bold' => true, 'size' => 8, 'color' => self::COLOR_WHITE],
                'fill' => self::COLOR_DANGER,
            ]);
        }

        if ($delayedTasks->isEmpty()) {
            $sheet->mergeCells('A8:G8');
            $sheet->setCellValue('A8', '🎉 No delayed tasks found. Great compliance!');
            $this->styleCell($sheet, 'A8:G8', [
                'font'      => ['bold' => true, 'color' => self::COLOR_SUCCESS],
                'fill'      => self::COLOR_SUCCESS_LIGHT,
                'alignment' => 'center',
                'height'    => 28,
            ]);
        }
    }

    // =========================================================================
    // HELPER — Styling utilities
    // =========================================================================

    private function setupSheet($sheet, array $widths): void
    {
        $cols = range('A', 'Z');
        foreach ($widths as $i => $w) {
            $sheet->getColumnDimension($cols[$i])->setWidth($w);
        }
        $sheet->getDefaultRowDimension()->setRowHeight(18);
    }

    private function writeSheetTitle($sheet, string $merge, string $title, string $start, string $end, string $color = self::COLOR_HEADER_BG): void
    {
        $sheet->mergeCells($merge);
        $sheet->setCellValue(explode(':', $merge)[0], $title);
        $this->styleCell($sheet, $merge, [
            'font'      => ['bold' => true, 'size' => 14, 'color' => self::COLOR_WHITE],
            'fill'      => $color,
            'alignment' => 'center',
            'height'    => 32,
        ]);

        // Sub-title periode
        $mergeCoords = explode(':', $merge);
        [$col1, $row1] = Coordinate::coordinateFromString($mergeCoords[0]);
        [$col2]        = Coordinate::coordinateFromString($mergeCoords[1]);
        $subRow        = (int)$row1 + 1;
        $subMerge      = "{$col1}{$subRow}:{$col2}{$subRow}";
        $sheet->mergeCells($subMerge);
        $sheet->setCellValue("{$col1}{$subRow}", "Period: {$start}  →  {$end}   |   Generated: " . now()->format('d M Y, H:i'));
        $this->styleCell($sheet, $subMerge, [
            'font'      => ['size' => 9, 'color' => 'A5B4FC'],
            'fill'      => '312E81',
            'alignment' => 'center',
            'height'    => 18,
        ]);
    }

    private function writeSectionHeader($sheet, string $merge, string $title): void
    {
        $sheet->mergeCells($merge);
        $sheet->setCellValue(explode(':', $merge)[0], $title);
        $this->styleCell($sheet, $merge, [
            'font'      => ['bold' => true, 'size' => 10, 'color' => self::COLOR_WHITE],
            'fill'      => self::COLOR_PRIMARY,
            'alignment' => 'left',
            'height'    => 24,
            'padding'   => true,
        ]);
    }

    private function writeTableHeader($sheet, int $row, array $cols, string $color = self::COLOR_PRIMARY): void
    {
        foreach ($cols as $col => $label) {
            $cell = "{$col}{$row}";
            $sheet->setCellValue($cell, $label);
        }
        $firstCol = array_key_first($cols);
        $lastCol  = array_key_last($cols);
        $this->styleCell($sheet, "{$firstCol}{$row}:{$lastCol}{$row}", [
            'font'      => ['bold' => true, 'size' => 9, 'color' => self::COLOR_WHITE],
            'fill'      => $color,
            'alignment' => 'center',
            'height'    => 22,
            'border'    => $color,
        ]);
    }

    private function styleRow($sheet, string $range, bool $even, int $height = 20, ?string $forceColor = null): void
    {
        $bg = $forceColor ?? ($even ? self::COLOR_GRAY_LIGHT : self::COLOR_WHITE);
        $this->styleCell($sheet, $range, [
            'fill'      => $bg,
            'font'      => ['size' => 10, 'color' => self::COLOR_TEXT_DARK],
            'alignment' => 'left',
            'height'    => $height,
            'border'    => self::COLOR_GRAY_BORDER,
        ]);
    }

    /**
     * Universal cell styler.
     * Options:
     *   font      => ['bold', 'size', 'color']
     *   fill      => hex string
     *   alignment => 'center' | 'left' | 'right'
     *   border    => hex string (thin border color)
     *   height    => int (row height, applies to first row of range)
     */
    private function styleCell($sheet, string $range, array $opts): void
    {
        $style = $sheet->getStyle($range);

        // Font
        if (isset($opts['font'])) {
            $f = $opts['font'];
            $fontStyle = $style->getFont();
            if (!empty($f['bold']))  $fontStyle->setBold(true);
            if (!empty($f['size']))  $fontStyle->setSize($f['size']);
            if (!empty($f['color'])) $fontStyle->getColor()->setARGB('FF' . ltrim($f['color'], '#'));
            $fontStyle->setName('Arial');
        }

        // Fill
        if (isset($opts['fill'])) {
            $style->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF' . ltrim($opts['fill'], '#'));
        }

        // Alignment
        if (isset($opts['alignment'])) {
            $map = [
                'center' => Alignment::HORIZONTAL_CENTER,
                'left'   => Alignment::HORIZONTAL_LEFT,
                'right'  => Alignment::HORIZONTAL_RIGHT,
            ];
            $style->getAlignment()
                ->setHorizontal($map[$opts['alignment']] ?? Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(false);
        } else {
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Border
        if (isset($opts['border'])) {
            $style->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FF' . ltrim($opts['border'], '#'));
        }

        // Row height
        if (isset($opts['height'])) {
            [$row] = Coordinate::coordinateFromString(explode(':', $range)[0]);
            $sheet->getRowDimension($row)->setRowHeight($opts['height']);
        }
    }

    // =========================================================================
    // HELPER — Data queries
    // =========================================================================

    private function getUserWorkHours($startDate, $endDate, $projectId, $userId = null)
    {
        $currentUser = auth()->user();
        $query = User::query();

        if ($currentUser->hasRole('project_manager') && ! $currentUser->hasRole('admin')) {
            $query->whereHas('roles', fn ($q) => $q->where('role_name', 'staff'));
        } elseif ($currentUser->hasRole('auditor') && ! $currentUser->hasRole('admin')) {
            $query->whereHas('roles', fn ($q) => $q->whereIn('role_name', ['project_manager', 'staff']));
        }

        return $query->select('id', 'full_name', 'username')
            ->when($userId, function ($q, $uId) {
                $q->where('id', $uId);
            })
            ->withSum(['activityLogs as total_hours' => function ($query) use ($startDate, $endDate, $projectId) {
                $query->whereBetween('activity_date', [$startDate, $endDate])
                      ->where('status', 'approved')
                      ->where('is_current_version', true);
                if ($projectId) {
                    $query->whereHas('task', fn ($q) => $q->where('project_id', $projectId));
                }
            }], 'duration_hours')
            ->get();
    }

    private function getProjectWorkload($startDate, $endDate, $userId, $projectId = null)
    {
        return Project::select('id', 'project_name', 'project_code')
            ->when($projectId, function ($query, $projectId) {
                $query->where('id', $projectId);
            })
            ->withSum(['activityLogs as total_hours' => function ($query) use ($startDate, $endDate, $userId) {
                $query->whereBetween('activity_logs.activity_date', [$startDate, $endDate])
                      ->where('activity_logs.status', 'approved')
                      ->where('activity_logs.is_current_version', true);
                if ($userId) {
                    $query->where('activity_logs.user_id', $userId);
                }
            }], 'duration_hours')
            ->get();
    }

    private function getDelayedTasks($startDate, $endDate)
    {
        return Tasks::with(['project', 'assignedUsers'])
            ->where('status', 'done')
            ->whereHas('activityLogs', function ($query) use ($startDate, $endDate) {
                $query->where('status', 'approved')
                      ->where('is_current_version', true)
                      ->whereBetween('activity_date', [$startDate, $endDate]);
            })
            ->get()
            ->map(function ($task) {
                $lastLogDate = ActivityLog::where('task_id', $task->id)
                    ->where('status', 'approved')
                    ->where('is_current_version', true)
                    ->max('activity_date');
                $task->last_activity_date = $lastLogDate;
                $task->is_delayed = Carbon::parse($lastLogDate)->gt(Carbon::parse($task->end_date));
                return $task;
            })
            ->filter(fn ($task) => $task->is_delayed)
            ->values();
    }

    private function formatToTime($hours): string
    {
        $totalSeconds = round(($hours ?? 0) * 3600);
        $h = floor($totalSeconds / 3600);
        $m = floor(($totalSeconds % 3600) / 60);
        $s = $totalSeconds % 60;
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    private function calcDelay($deadline, $completedAt): int
    {
        return (int) abs(Carbon::parse($completedAt)->diffInDays(Carbon::parse($deadline)));
    }
}
