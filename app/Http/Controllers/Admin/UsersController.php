<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Roles;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class UsersController extends Controller
{
    private const COLOR_PRIMARY     = '4F46E5'; // Indigo-600
    private const COLOR_HEADER_BG   = '1E1B4B'; // Indigo-950
    private const COLOR_WHITE       = 'FFFFFF';
    private const COLOR_GRAY_LIGHT  = 'F8FAFC'; // Slate-50
    private const COLOR_GRAY_BORDER = 'E2E8F0'; // Slate-200
    private const COLOR_TEXT_DARK   = '0F172A'; // Slate-900

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('role_name', 'admin');
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->roles, function ($query, $role) {
                $query->whereHas('roles', function ($queryRole) use ($role) {
                    $queryRole->where('role_name', $role);
                });
            })
            ->paginate(10)
            ->appends($request->query());

        return Inertia::render('Admin/Management/Users/Index', [
            'users'   => $users,
            'filters' => $request->only(['search', 'roles']),
        ]);
    }

    public function export(Request $request)
    {
        $users = User::with('roles')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('role_name', 'admin');
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->roles, function ($query, $role) {
                $query->whereHas('roles', function ($queryRole) use ($role) {
                    $queryRole->where('role_name', $role);
                });
            })
            ->get();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(auth()->user()->full_name)
            ->setTitle('Management Users Report');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Users Data');

        // Column Widths
        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->getColumnDimension('C')->setWidth(35);
        $sheet->getColumnDimension('D')->setWidth(30);
        $sheet->getColumnDimension('E')->setWidth(20);

        // Header Style
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'MANAGEMENT USERS REPORT');
        $this->styleCell($sheet, 'A1:E1', [
            'font'      => ['bold' => true, 'size' => 14, 'color' => self::COLOR_WHITE],
            'fill'      => self::COLOR_HEADER_BG,
            'alignment' => 'center',
            'height'    => 30,
        ]);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'Generated: ' . now()->format('d M Y, H:i') . ' | Filter: ' . ($request->roles ?: 'All Roles'));
        $this->styleCell($sheet, 'A2:E2', [
            'font'      => ['size' => 10, 'color' => 'A5B4FC'],
            'fill'      => '312E81',
            'alignment' => 'center',
            'height'    => 20,
        ]);

        // Table Header
        $headers = ['#', 'Username', 'Email', 'Roles', 'Status'];
        foreach ($headers as $index => $label) {
            $col = chr(65 + $index);
            $sheet->setCellValue($col . '4', $label);
        }
        $this->styleCell($sheet, 'A4:E4', [
            'font'      => ['bold' => true, 'color' => self::COLOR_WHITE],
            'fill'      => self::COLOR_PRIMARY,
            'alignment' => 'center',
            'height'    => 20,
        ]);

        // Data
        foreach ($users as $i => $user) {
            $rowNum = 5 + $i;
            $even = $i % 2 === 0;
            
            $roles = $user->roles->pluck('role_name')->map(function($role) {
                return str_replace('_', ' ', ucwords($role, '_'));
            })->join(', ');

            $sheet->setCellValue('A' . $rowNum, $i + 1);
            $sheet->setCellValue('B' . $rowNum, $user->username);
            $sheet->setCellValue('C' . $rowNum, $user->email);
            $sheet->setCellValue('D' . $rowNum, $roles);
            $sheet->setCellValue('E' . $rowNum, ucfirst($user->status));

            $this->styleRow($sheet, "A{$rowNum}:E{$rowNum}", $even);
        }

        $filename = 'users_report_' . now()->format('Ymd_His') . '.xlsx';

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

    private function styleRow($sheet, string $range, bool $even): void
    {
        $bg = $even ? self::COLOR_GRAY_LIGHT : self::COLOR_WHITE;
        $this->styleCell($sheet, $range, [
            'fill'      => $bg,
            'font'      => ['size' => 10, 'color' => self::COLOR_TEXT_DARK],
            'alignment' => 'left',
            'height'    => 20,
            'border'    => self::COLOR_GRAY_BORDER,
        ]);
    }

    private function styleCell($sheet, string $range, array $opts): void
    {
        $style = $sheet->getStyle($range);

        if (isset($opts['font'])) {
            $f = $opts['font'];
            $fontStyle = $style->getFont();
            if (!empty($f['bold']))  $fontStyle->setBold(true);
            if (!empty($f['size']))  $fontStyle->setSize($f['size']);
            if (!empty($f['color'])) $fontStyle->getColor()->setARGB('FF' . ltrim($f['color'], '#'));
        }

        if (isset($opts['fill'])) {
            $style->getFill()->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF' . ltrim($opts['fill'], '#'));
        }

        if (isset($opts['alignment'])) {
            $map = ['center' => Alignment::HORIZONTAL_CENTER, 'left' => Alignment::HORIZONTAL_LEFT, 'right' => Alignment::HORIZONTAL_RIGHT];
            $style->getAlignment()->setHorizontal($map[$opts['alignment']] ?? Alignment::HORIZONTAL_LEFT);
        }
        
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        if (isset($opts['border'])) {
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FF' . ltrim($opts['border'], '#'));
        }

        if (isset($opts['height'])) {
            $row = preg_replace('/[^0-9]/', '', explode(':', $range)[0]);
            $sheet->getRowDimension($row)->setRowHeight($opts['height']);
        }
    }


    public function create(User $user)
    {
        $roles = Roles::whereIn('role_name', ['staff', 'project_manager', 'auditor'])->get();
        return Inertia::render('Admin/Management/Users/Create', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $validate = $request->validate([
            'username' => 'required|string|max:255',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'roles' => 'required|array|min:1'
        ]);

        $user = User::create([
            'username' => $validate['username'],
            'full_name' => $validate['full_name'],
            'email' => $validate['email'],
            'password' => bcrypt($validate['password']),
            'status' => 'active'
        ]);

        if (!empty($validate['roles'])) {
            $pivotData = [];

            foreach ($validate['roles'] as $roleId) {
                $pivotData[$roleId] = [
                    'assigned_at' => now(),
                    'assigned_by' => auth()->id(),
                    'is_active' => true,
                ];
            }
            $user->roles()->sync($pivotData);
            
            $roleNames = \App\Models\Roles::whereIn('id', $validate['roles'])->pluck('role_name')->toArray();
            \Illuminate\Support\Facades\App::make('system_logger')->log(
                'create_user',
                'User',
                $user->id,
                "Admin created user: {$user->full_name} and assigned roles: " . implode(', ', $roleNames),
                null,
                $user->load('roles')->toArray()
            );
        } else {
            $user->roles()->sync([]);
        }

        return redirect()->intended(route('admin.users.index'))->with('success', 'Users Create Successfully.');
    }

    public function edit(User $user)
    {
        $roles = Roles::whereIn('role_name', ['staff', 'project_manager', 'auditor'])->get();
        return Inertia::render('Admin/Management/Users/Edit', [
            'user' => $user->load('roles'),
            'roles' => $roles,
        ]);
    }


    public function update(User $user, Request $request)
    {
        $validate = $request->validate([
            'username' => 'sometimes|string|max:255',
            'full_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8|confirmed',
            'roles' => 'nullable|array'
        ]);

        $user->update([
            'username' => $validate['username'] ?? $user->username,
            'full_name' => $validate['full_name'] ?? $user->full_name,
            'email' => $validate['email'] ?? $user->email,
            'password' => !empty($validate['password']) ? bcrypt($validate['password']) : $user->password,
        ]);

        $pivotData = [];

        if (isset($validate['roles'])) {
            foreach ($validate['roles'] as $roleId) {
                $pivotData[$roleId] = [
                    'assigned_at' => now(),
                    'assigned_by' => auth()->id(),
                    'is_active'   => true,
                ];
            }
            $user->roles()->sync($pivotData);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function softDeletes(User $user)
    {
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Users');
    }
}
