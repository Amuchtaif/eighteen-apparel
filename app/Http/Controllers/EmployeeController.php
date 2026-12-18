<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Office;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkShift;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;

class EmployeeController extends Controller
{
    public function dashboard(): void
    {
        $user = Auth::user();
        $employee = Employee::firstWhere('user_id', $user->id);

        if (!$employee) {
            Auth::logout();
            redirect_route('login', [], ['error' => 'Profil karyawan tidak ditemukan untuk akun Anda. Silakan hubungi HRD/Admin.']);
        }

        $todayStr = today()->toDateString();
        $todayRow = Database::fetch(
            'SELECT * FROM attendances WHERE employee_id = ? AND DATE(check_in_time) = ? ORDER BY check_in_time DESC LIMIT 1',
            [$employee->id, $todayStr]
        );
        $todayAttendance = $todayRow ? Attendance::hydrate($todayRow) : null;

        $hoursWorked = 0;
        $overtimeHours = 0;
        $progressPercent = 0;

        if ($todayAttendance) {
            $checkIn = $todayAttendance->check_in_time;
            $checkOut = $todayAttendance->check_out_time ?? now();
            $hoursWorked = round($checkIn->diffInMinutes($checkOut) / 60, 1);
            $overtimeHours = max(0, round($hoursWorked - 8, 1));
            $progressPercent = min(100, round(($hoursWorked / 8) * 100));
        }

        $recentLogs = Attendance::hydrateMany(Database::fetchAll(
            'SELECT * FROM attendances WHERE employee_id = ? ORDER BY check_in_time DESC LIMIT 5',
            [$employee->id]
        ));

        $offices = Office::hydrateMany(Database::fetchAll(
            'SELECT * FROM offices WHERE is_active = 1 ORDER BY name ASC'
        ));

        view('employees.dashboard', compact(
            'employee',
            'todayAttendance',
            'hoursWorked',
            'overtimeHours',
            'progressPercent',
            'recentLogs',
            'offices'
        ));
    }

    public function index(Request $request): void
    {
        $search = $request->input('search');
        $where = 'e.deleted_at IS NULL';
        $params = [];

        if ($search) {
            $like = "%{$search}%";
            $where .= ' AND (e.employee_code LIKE ? OR p.name LIKE ? OR d.name LIKE ? OR u.name LIKE ?)';
            $params = [$like, $like, $like, $like];
        }

        $employees = Employee::paginateQuery(
            'SELECT e.*',
            'FROM employees e LEFT JOIN users u ON u.id = e.user_id LEFT JOIN positions p ON p.id = e.position_id LEFT JOIN departments d ON d.id = e.department_id',
            $where,
            $params,
            'ORDER BY e.employee_code ASC',
            10
        );

        foreach ($employees as $emp) {
            $emp->loadRelations(['user', 'position', 'department']);
        }

        view('employees.index', compact('employees', 'search'));
    }

    public function show(Request $request, int|string $id): void
    {
        $employee = Employee::findOrFail($id);
        $employee->loadRelations(['user', 'position', 'department']);

        if ($request->expectsJson()) {
            Response::json($employee);
        }
        redirect_route('employees.index');
    }

    public function create(Request $request): void
    {
        $roles = Role::hydrateMany(Database::fetchAll("SELECT * FROM roles WHERE is_active = 1 AND name != 'Customer' ORDER BY name ASC"));
        $positions = Position::hydrateMany(Database::fetchAll('SELECT * FROM positions WHERE is_active = 1 ORDER BY name ASC'));
        $departments = Department::hydrateMany(Database::fetchAll('SELECT * FROM departments WHERE is_active = 1 ORDER BY name ASC'));
        $offices = Office::hydrateMany(Database::fetchAll('SELECT * FROM offices WHERE is_active = 1'));
        $workShifts = WorkShift::hydrateMany(Database::fetchAll('SELECT * FROM work_shifts WHERE is_active = 1'));
        $employeeCode = Employee::generateEmployeeCode();

        if ($request->expectsJson()) {
            Response::json([
                'roles' => $roles,
                'positions' => $positions,
                'departments' => $departments,
                'offices' => $offices,
                'workShifts' => $workShifts,
                'employee_code' => $employeeCode,
            ]);
        }
        redirect_route('employees.index');
    }

    public function store(Request $request): void
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'position_id' => 'required|exists:positions,id',
            'department_id' => 'required|exists:departments,id',
            'join_date' => 'required|date',
            'status' => 'required|string|max:50',
            'office_id' => 'required|exists:offices,id',
            'work_shift_id' => 'required|exists:work_shifts,id',
        ]);

        $employee = Database::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'password' => password_hash((string) $request->input('password'), PASSWORD_BCRYPT, ['cost' => 12]),
                'role_id' => $request->input('role_id'),
                'is_active' => 1,
            ]);

            $employeeCode = Employee::generateEmployeeCode();

            return Employee::create([
                'user_id' => $user->id,
                'employee_code' => $employeeCode,
                'role_id' => $request->input('role_id'),
                'position_id' => $request->input('position_id'),
                'department_id' => $request->input('department_id'),
                'join_date' => $request->input('join_date'),
                'status' => $request->input('status'),
                'office_id' => $request->input('office_id'),
                'work_shift_id' => $request->input('work_shift_id'),
            ]);
        });

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Profil karyawan berhasil dibuat.',
                'data' => $employee->loadRelations(['user', 'position', 'department']),
            ], 201);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil dibuat.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $employee = Employee::findOrFail($id);
        $employee->loadRelations(['user', 'position', 'department']);

        if ($request->expectsJson()) {
            $roles = Role::hydrateMany(Database::fetchAll("SELECT * FROM roles WHERE is_active = 1 AND name != 'Customer' ORDER BY name ASC"));
            $positions = Position::hydrateMany(Database::fetchAll('SELECT * FROM positions WHERE is_active = 1 ORDER BY name ASC'));
            $departments = Department::hydrateMany(Database::fetchAll('SELECT * FROM departments WHERE is_active = 1 ORDER BY name ASC'));
            $offices = Office::hydrateMany(Database::fetchAll('SELECT * FROM offices WHERE is_active = 1'));
            $workShifts = WorkShift::hydrateMany(Database::fetchAll('SELECT * FROM work_shifts WHERE is_active = 1'));

            Response::json([
                'employee' => $employee,
                'roles' => $roles,
                'positions' => $positions,
                'departments' => $departments,
                'offices' => $offices,
                'workShifts' => $workShifts,
            ]);
        }

        redirect_route('employees.index');
    }

    public function update(Request $request, int|string $id): void
    {
        $employee = Employee::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $employee->user_id,
            'password' => 'nullable|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'position_id' => 'required|exists:positions,id',
            'department_id' => 'required|exists:departments,id',
            'join_date' => 'required|date',
            'status' => 'required|string|max:50',
            'office_id' => 'required|exists:offices,id',
            'work_shift_id' => 'required|exists:work_shifts,id',
        ]);

        Database::transaction(function () use ($request, $employee) {
            $employee->update($request->only([
                'role_id', 'position_id', 'department_id', 'join_date', 'status', 'office_id', 'work_shift_id',
            ]));

            if ($employee->user) {
                $userData = [
                    'name' => $request->input('name'),
                    'email' => $request->input('email'),
                    'role_id' => $request->input('role_id'),
                ];
                if ($request->filled('password')) {
                    $userData['password'] = password_hash((string) $request->input('password'), PASSWORD_BCRYPT, ['cost' => 12]);
                }
                $employee->user->update($userData);
            }
        });

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Profil karyawan berhasil diperbarui.',
                'data' => $employee->loadRelations(['user', 'position', 'department']),
            ]);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $employee = Employee::findOrFail($id);

        if ($employee->attendancesCount() > 0) {
            $msg = 'Tidak dapat menghapus karyawan. Karyawan memiliki catatan kehadiran aktif.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $userId = $employee->user_id;
        $employee->delete();

        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                $user->delete();
            }
        }

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Profil karyawan berhasil dihapus.']);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil dihapus.']);
    }
}
