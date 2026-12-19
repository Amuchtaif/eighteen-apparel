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
use App\Services\AuditLogService;
use App\Services\RbacService;
use Core\Auth;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class EmployeeController extends Controller
{
    private function requirePermission(Request $request, string $permission): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::can($user, $permission)) {
            $msg = "Akses ditolak: Anda tidak memiliki izin ({$permission}).";
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function requireSuperAdmin(Request $request): void
    {
        $user = Auth::user();
        if (!$user || !RbacService::isSuperAdmin($user)) {
            $msg = 'Akses ditolak: Hanya Super Admin yang berwenang mengatur Full Access karyawan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 403);
            }
            Response::abort(403, $msg);
        }
    }

    private function denyForbidden(Request $request, string $message): never
    {
        if ($request->expectsJson()) {
            Response::json(['success' => false, 'message' => $message], 403);
        }
        Response::abort(403, $message);
    }

    private function getSelectableRoles(): array
    {
        $actor = Auth::user();
        if (RbacService::isSuperAdmin($actor)) {
            return Role::hydrateMany(Database::fetchAll(
                "SELECT * FROM roles WHERE is_active = 1 AND name != 'Customer' ORDER BY name ASC"
            ));
        }

        return Role::hydrateMany(Database::fetchAll(
            "SELECT * FROM roles WHERE is_active = 1 AND name NOT IN ('Customer', 'Super Admin') ORDER BY name ASC"
        ));
    }

    private function extractAdditionalRoleIds(Request $request, int $primaryRoleId): array
    {
        $raw = $request->input('additional_role_ids', []);
        if (!is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $val) {
            $id = (int) $val;
            if ($id > 0 && $id !== $primaryRoleId) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    private function validateAssignableRoles(Request $request, User $actor, int $primaryRoleId, array $additionalRoleIds): void
    {
        try {
            RbacService::assertCanAssignRole($actor, $primaryRoleId);
            foreach ($additionalRoleIds as $rid) {
                $role = Role::find($rid);
                if (!$role || !$role->is_active) {
                    throw new Exception('Salah satu peran tambahan tidak ditemukan atau tidak aktif.');
                }
                RbacService::assertCanAssignRole($actor, $rid);
            }
        } catch (Exception $e) {
            $isPrivEscalation = str_contains($e->getMessage(), 'Super Admin') || str_contains($e->getMessage(), 'tidak berwenang');
            if ($isPrivEscalation) {
                $this->denyForbidden($request, $e->getMessage());
            }
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage(), 'errors' => ['role_id' => [$e->getMessage()]]], 422);
            }
            Response::back(['error' => $e->getMessage()], true);
        }
    }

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

        $showAllLogs = (($_GET['logs'] ?? '') === 'all');
        $totalLogs = (int) (Database::fetch(
            'SELECT COUNT(*) AS c FROM attendances WHERE employee_id = ?',
            [$employee->id]
        )['c'] ?? 0);
        $logLimit = $showAllLogs ? 100 : 3;
        $recentLogs = Attendance::hydrateMany(Database::fetchAll(
            'SELECT * FROM attendances WHERE employee_id = ? ORDER BY check_in_time DESC LIMIT ' . $logLimit,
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
            'showAllLogs',
            'totalLogs',
            'offices'
        ));
    }

    public function index(Request $request): void
    {
        $this->requirePermission($request, 'employees.view');

        $search = trim((string) $request->input('search', ''));
        $where = 'e.deleted_at IS NULL';
        $params = [];

        if ($search !== '') {
            $like = "%{$search}%";
            $where .= ' AND (e.employee_code LIKE ? OR p.name LIKE ? OR d.name LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR r.name LIKE ?)';
            $params = [$like, $like, $like, $like, $like, $like];
        }

        $employees = Employee::paginateQuery(
            'SELECT e.*',
            'FROM employees e LEFT JOIN users u ON u.id = e.user_id LEFT JOIN roles r ON r.id = u.role_id LEFT JOIN positions p ON p.id = e.position_id LEFT JOIN departments d ON d.id = e.department_id',
            $where,
            $params,
            'ORDER BY e.employee_code ASC',
            10
        );

        $userIds = [];
        foreach ($employees as $emp) {
            $emp->loadRelations(['user', 'position', 'department', 'role']);
            if ($emp->user_id) {
                $userIds[] = (int) $emp->user_id;
            }
        }

        // Batch-load all active roles (primary + additional) per user to avoid N+1 queries
        $userRolesMap = [];
        $userSuperAdminMap = [];
        if (!empty($userIds)) {
            $uniqueUserIds = array_values(array_unique($userIds));
            $placeholders = implode(',', array_fill(0, count($uniqueUserIds), '?'));
            $rows = Database::fetchAll(
                "SELECT ur.user_id, r.id AS role_id, r.name AS role_name
                 FROM user_roles ur
                 JOIN roles r ON r.id = ur.role_id AND r.is_active = 1
                 WHERE ur.user_id IN ({$placeholders})
                 ORDER BY r.name ASC",
                $uniqueUserIds
            );
            foreach ($rows as $row) {
                $uid = (int) $row['user_id'];
                $userRolesMap[$uid][(int) $row['role_id']] = (string) $row['role_name'];
                if ($row['role_name'] === 'Super Admin') {
                    $userSuperAdminMap[$uid] = true;
                }
            }
        }

        foreach ($employees as $emp) {
            $uid = (int) ($emp->user_id ?? 0);
            if ($uid > 0 && $emp->user && $emp->user->role_id) {
                $primaryRole = $emp->role ?? $emp->user->role();
                if ($primaryRole && $primaryRole->is_active) {
                    $userRolesMap[$uid][(int) $primaryRole->id] = (string) $primaryRole->name;
                    if ($primaryRole->name === 'Super Admin') {
                        $userSuperAdminMap[$uid] = true;
                    }
                }
            }
        }

        view('employees.index', compact('employees', 'search', 'userRolesMap', 'userSuperAdminMap'));
    }

    public function show(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'employees.view');

        $employee = Employee::findOrFail($id);
        $employee->loadRelations(['user', 'position', 'department', 'role']);

        if ($request->expectsJson()) {
            Response::json($employee);
        }
        redirect_route('employees.index');
    }

    public function create(Request $request): void
    {
        $this->requirePermission($request, 'employees.create');

        $roles = $this->getSelectableRoles();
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
        $this->requirePermission($request, 'employees.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'additional_role_ids' => 'nullable|array',
            'position_id' => 'required|exists:positions,id',
            'department_id' => 'required|exists:departments,id',
            'join_date' => 'required|date',
            'status' => 'required|string|max:50',
            'office_id' => 'required|exists:offices,id',
            'work_shift_id' => 'required|exists:work_shifts,id',
        ]);

        $actor = Auth::user();
        $primaryRoleId = (int) $validated['role_id'];
        $additionalRoleIds = $this->extractAdditionalRoleIds($request, $primaryRoleId);
        $this->validateAssignableRoles($request, $actor, $primaryRoleId, $additionalRoleIds);

        $employee = Database::transaction(function () use ($validated, $actor, $primaryRoleId, $additionalRoleIds) {
            $user = User::create([
                'name' => trim((string) $validated['name']),
                'email' => trim((string) $validated['email']),
                'password' => password_hash((string) $validated['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                'role_id' => $primaryRoleId,
                'is_active' => $validated['status'] === 'active' ? 1 : 0,
                'is_full_access' => 0,
            ]);

            RbacService::syncUserRoles($actor, $user, array_merge([$primaryRoleId], $additionalRoleIds));

            $employeeCode = Employee::generateEmployeeCode();

            $emp = Employee::create([
                'user_id' => $user->id,
                'employee_code' => $employeeCode,
                'role_id' => $primaryRoleId,
                'position_id' => (int) $validated['position_id'],
                'department_id' => (int) $validated['department_id'],
                'join_date' => $validated['join_date'],
                'status' => $validated['status'],
                'office_id' => (int) $validated['office_id'],
                'work_shift_id' => (int) $validated['work_shift_id'],
            ]);

            AuditLogService::record(
                'employee.created',
                'employee',
                $emp->id,
                null,
                [
                    'employee_code' => $emp->employee_code,
                    'user_id' => (int) $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role_id' => $primaryRoleId,
                    'roles' => RbacService::getUserRoleNames($user),
                    'position_id' => (int) $emp->position_id,
                    'department_id' => (int) $emp->department_id,
                    'office_id' => (int) $emp->office_id,
                    'work_shift_id' => (int) $emp->work_shift_id,
                    'join_date' => (string) $validated['join_date'],
                    'status' => $emp->status,
                ]
            );

            return $emp;
        });

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Profil karyawan berhasil dibuat.',
                'data' => $employee->loadRelations(['user', 'position', 'department', 'role']),
            ], 201);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil dibuat.']);
    }

    public function edit(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'employees.edit');

        $employee = Employee::findOrFail($id);
        $employee->loadRelations(['user', 'position', 'department', 'role']);

        if ($employee->user && RbacService::isSuperAdmin($employee->user) && !RbacService::isSuperAdmin(Auth::user())) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang mengubah data akun Super Admin.');
        }

        if ($request->expectsJson()) {
            $roles = $this->getSelectableRoles();
            $positions = Position::hydrateMany(Database::fetchAll('SELECT * FROM positions WHERE is_active = 1 ORDER BY name ASC'));
            $departments = Department::hydrateMany(Database::fetchAll('SELECT * FROM departments WHERE is_active = 1 ORDER BY name ASC'));
            $offices = Office::hydrateMany(Database::fetchAll('SELECT * FROM offices WHERE is_active = 1'));
            $workShifts = WorkShift::hydrateMany(Database::fetchAll('SELECT * FROM work_shifts WHERE is_active = 1'));

            $additionalRoleIds = [];
            if ($employee->user) {
                $primaryId = (int) $employee->user->role_id;
                $rows = Database::fetchAll(
                    'SELECT ur.role_id FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.is_active = 1',
                    [$employee->user->id]
                );
                foreach ($rows as $row) {
                    $rid = (int) $row['role_id'];
                    if ($rid !== $primaryId) {
                        $additionalRoleIds[] = $rid;
                    }
                }
            }

            Response::json([
                'employee' => $employee,
                'additional_role_ids' => array_values(array_unique($additionalRoleIds)),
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
        $this->requirePermission($request, 'employees.edit');

        $employee = Employee::findOrFail($id);
        $targetUser = $employee->user();
        $actor = Auth::user();

        if ($targetUser && RbacService::isSuperAdmin($targetUser) && !RbacService::isSuperAdmin($actor)) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang mengubah data akun Super Admin.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $employee->user_id,
            'password' => 'nullable|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'additional_role_ids' => 'nullable|array',
            'position_id' => 'required|exists:positions,id',
            'department_id' => 'required|exists:departments,id',
            'join_date' => 'required|date',
            'status' => 'required|string|max:50',
            'office_id' => 'required|exists:offices,id',
            'work_shift_id' => 'required|exists:work_shifts,id',
        ]);

        $primaryRoleId = (int) $validated['role_id'];
        $hasAdditionalRolesInput = $request->has('additional_role_ids');
        $additionalRoleIds = $hasAdditionalRolesInput
            ? $this->extractAdditionalRoleIds($request, $primaryRoleId)
            : [];

        $this->validateAssignableRoles($request, $actor, $primaryRoleId, $additionalRoleIds);

        $beforeRoles = $targetUser ? RbacService::getUserRoleNames($targetUser) : [];
        $oldPrimaryRoleId = $targetUser ? (int) $targetUser->role_id : (int) $employee->role_id;
        $before = [
            'employee_code' => $employee->employee_code,
            'name' => $targetUser?->name,
            'email' => $targetUser?->email,
            'role_id' => $oldPrimaryRoleId,
            'roles' => $beforeRoles,
            'position_id' => (int) $employee->position_id,
            'department_id' => (int) $employee->department_id,
            'office_id' => (int) $employee->office_id,
            'work_shift_id' => (int) $employee->work_shift_id,
            'join_date' => $employee->join_date ? $employee->join_date->toDateString() : null,
            'status' => $employee->status,
        ];

        Database::transaction(function () use (
            $request,
            $validated,
            $employee,
            $targetUser,
            $actor,
            $primaryRoleId,
            $oldPrimaryRoleId,
            $hasAdditionalRolesInput,
            $additionalRoleIds,
            $before
        ) {
            $employee->update([
                'role_id' => $primaryRoleId,
                'position_id' => (int) $validated['position_id'],
                'department_id' => (int) $validated['department_id'],
                'join_date' => $validated['join_date'],
                'status' => $validated['status'],
                'office_id' => (int) $validated['office_id'],
                'work_shift_id' => (int) $validated['work_shift_id'],
            ]);

            $passwordChanged = false;
            if ($targetUser) {
                $userData = [
                    'name' => trim((string) $validated['name']),
                    'email' => trim((string) $validated['email']),
                    'role_id' => $primaryRoleId,
                    'is_active' => $validated['status'] === 'active' ? 1 : 0,
                ];
                if ($request->filled('password')) {
                    $userData['password'] = password_hash((string) $validated['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                    $passwordChanged = true;
                }
                $targetUser->update($userData);

                if ($hasAdditionalRolesInput) {
                    $rolesToSync = array_merge([$primaryRoleId], $additionalRoleIds);
                } else {
                    $existingRows = Database::fetchAll('SELECT role_id FROM user_roles WHERE user_id = ?', [$targetUser->id]);
                    $existingIds = array_map(fn($r) => (int) $r['role_id'], $existingRows);
                    $preserved = array_values(array_filter($existingIds, fn($rid) => $rid !== $oldPrimaryRoleId));
                    $rolesToSync = array_merge([$primaryRoleId], $preserved);
                }
                RbacService::syncUserRoles($actor, $targetUser, $rolesToSync);
            }

            $after = [
                'employee_code' => $employee->employee_code,
                'name' => $targetUser?->name,
                'email' => $targetUser?->email,
                'role_id' => $primaryRoleId,
                'roles' => $targetUser ? RbacService::getUserRoleNames($targetUser) : [],
                'position_id' => (int) $employee->position_id,
                'department_id' => (int) $employee->department_id,
                'office_id' => (int) $employee->office_id,
                'work_shift_id' => (int) $employee->work_shift_id,
                'join_date' => (string) $validated['join_date'],
                'status' => $employee->status,
                'password_changed' => $passwordChanged,
            ];

            AuditLogService::record(
                'employee.updated',
                'employee',
                $employee->id,
                $before,
                $after
            );
        });

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => 'Profil karyawan berhasil diperbarui.',
                'data' => $employee->loadRelations(['user', 'position', 'department', 'role']),
            ]);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil diperbarui.']);
    }

    public function destroy(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'employees.delete');

        $employee = Employee::findOrFail($id);
        $targetUser = $employee->user();
        $actor = Auth::user();

        if ($targetUser && (int) $targetUser->id === (int) $actor->id) {
            $msg = 'Anda tidak dapat menghapus akun karyawan milik Anda sendiri.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        if ($targetUser && RbacService::isSuperAdmin($targetUser) && !RbacService::isSuperAdmin($actor)) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang menghapus akun Super Admin.');
        }

        if ($employee->attendancesCount() > 0) {
            $msg = 'Tidak dapat menghapus karyawan. Karyawan memiliki catatan kehadiran aktif.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $before = [
            'employee_code' => $employee->employee_code,
            'user_id' => $employee->user_id ? (int) $employee->user_id : null,
            'name' => $targetUser?->name,
            'email' => $targetUser?->email,
            'roles' => $targetUser ? RbacService::getUserRoleNames($targetUser) : [],
            'is_full_access' => $targetUser ? (bool) $targetUser->is_full_access : false,
            'status' => $employee->status,
        ];

        Database::transaction(function () use ($employee, $targetUser, $before) {
            $empId = $employee->id;
            $employee->delete();

            if ($targetUser) {
                $targetUser->delete();
            }

            AuditLogService::record(
                'employee.deleted',
                'employee',
                $empId,
                $before,
                null
            );
        });

        if ($request->expectsJson()) {
            Response::json(['success' => true, 'message' => 'Profil karyawan berhasil dihapus.']);
        }

        redirect_route('employees.index', [], ['success' => 'Profil karyawan berhasil dihapus.']);
    }

    public function toggleFullAccess(Request $request, int|string $id): void
    {
        $this->requireSuperAdmin($request);

        $employee = Employee::findOrFail($id);
        $targetUser = $employee->user();

        if (!$targetUser) {
            $msg = 'Akun pengguna untuk karyawan ini tidak ditemukan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'reason' => 'nullable|string|max:500',
        ]);

        $enabled = (bool) $validated['enabled'];
        $reason = isset($validated['reason']) && trim((string) $validated['reason']) !== ''
            ? trim((string) $validated['reason'])
            : null;

        try {
            RbacService::setFullAccess(Auth::user(), $targetUser, $enabled, $reason);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Response::back(['error' => $e->getMessage()]);
        }

        $msg = $enabled
            ? "Full Access operasional berhasil diaktifkan untuk {$targetUser->name}."
            : "Full Access operasional berhasil dicabut dari {$targetUser->name}.";

        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'employee_id' => (int) $employee->id,
                    'user_id' => (int) $targetUser->id,
                    'is_full_access' => $enabled,
                ],
            ]);
        }

        redirect_route('employees.index', [], ['success' => $msg]);
    }

    public function resetPassword(Request $request, int|string $id): void
    {
        $this->requirePermission($request, 'employees.edit');

        $employee = Employee::findOrFail($id);
        $targetUser = $employee->user();
        $actor = Auth::user();

        if (!$targetUser) {
            $msg = 'Akun pengguna untuk karyawan ini tidak ditemukan.';
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => $msg], 422);
            }
            Response::back(['error' => $msg]);
        }

        if (RbacService::isSuperAdmin($targetUser) && !RbacService::isSuperAdmin($actor)) {
            $this->denyForbidden($request, 'Hanya Super Admin yang berwenang mereset password akun Super Admin.');
        }

        $validated = $request->validate([
            'new_password' => 'required|string|min:8|max:128',
            'new_password_confirmation' => 'required|string|min:8|max:128',
            'reason' => 'nullable|string|max:500',
        ]);

        if ((string) $validated['new_password'] !== (string) $validated['new_password_confirmation']) {
            $msg = 'Konfirmasi password baru tidak cocok.';
            if ($request->expectsJson()) {
                Response::json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => ['new_password_confirmation' => [$msg]],
                ], 422);
            }
            Response::back(['error' => $msg], true);
        }

        $reason = isset($validated['reason']) && trim((string) $validated['reason']) !== ''
            ? trim((string) $validated['reason'])
            : 'Reset password oleh admin melalui manajemen karyawan';

        Database::transaction(function () use ($targetUser, $employee, $actor, $validated, $reason) {
            Database::query(
                'UPDATE users SET password = ?, remember_token = NULL, updated_at = ? WHERE id = ?',
                [
                    password_hash((string) $validated['new_password'], PASSWORD_BCRYPT, ['cost' => 12]),
                    date('Y-m-d H:i:s'),
                    $targetUser->id,
                ]
            );

            AuditLogService::record(
                'employee.password_reset',
                'user',
                $targetUser->id,
                null,
                [
                    'employee_id' => (int) $employee->id,
                    'employee_code' => (string) $employee->employee_code,
                    'user_name' => (string) $targetUser->name,
                    'user_email' => (string) $targetUser->email,
                ],
                $reason,
                (int) $actor->id
            );
        });

        $msg = "Password untuk {$targetUser->name} berhasil direset.";
        if ($request->expectsJson()) {
            Response::json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        redirect_route('employees.index', [], ['success' => $msg]);
    }
}
