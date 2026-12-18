<?php

namespace App\Models;

use Core\Database;
use Core\Model;

class Employee extends Model
{
    protected static string $table = 'employees';
    protected static bool $softDeletes = true;
    protected static array $fillable = [
        'user_id', 'employee_code', 'role_id', 'position_id',
        'department_id', 'join_date', 'status', 'office_id', 'work_shift_id',
    ];
    protected static array $casts = [
        'join_date' => 'date',
    ];

    public function user(): ?User
    {
        return $this->user_id ? User::find($this->user_id) : null;
    }

    public function role(): ?Role
    {
        return $this->role_id ? Role::find($this->role_id) : null;
    }

    public function position(): ?Position
    {
        return $this->position_id ? Position::find($this->position_id) : null;
    }

    public function department(): ?Department
    {
        return $this->department_id ? Department::find($this->department_id) : null;
    }

    public function office(): ?Office
    {
        return $this->office_id ? Office::find($this->office_id) : null;
    }

    public function workShift(): ?WorkShift
    {
        return $this->work_shift_id ? WorkShift::find($this->work_shift_id) : null;
    }

    public function attendancesCount(): int
    {
        return Attendance::countWhere('employee_id = ?', [$this->id]);
    }

    public function loadRelations(array $names = ['user', 'position', 'department']): static
    {
        foreach ($names as $name) {
            if (method_exists($this, $name)) {
                $this->setRelation($name, $this->{$name}());
            }
        }
        return $this;
    }

    public static function generateEmployeeCode(): string
    {
        return Database::transaction(function () {
            $lock = Database::driver() === 'sqlite' ? '' : ' FOR UPDATE';
            $rows = Database::fetchAll(
                "SELECT employee_code FROM employees WHERE employee_code LIKE 'EMP-%'{$lock}"
            );
            $max = 0;
            foreach ($rows as $row) {
                if (preg_match('/EMP-(\d+)/', (string) $row['employee_code'], $matches)) {
                    $num = (int) $matches[1];
                    if ($num > $max) {
                        $max = $num;
                    }
                }
            }
            return 'EMP-' . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
        });
    }
}
