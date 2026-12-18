<?php

namespace App\Models;

use Core\Model;

class Attendance extends Model
{
    protected static string $table = 'attendances';
    protected static array $fillable = [
        'employee_id', 'office_id', 'work_shift_id',
        'check_in_time', 'check_in_latitude', 'check_in_longitude', 'check_in_distance', 'check_in_photo',
        'check_out_time', 'check_out_latitude', 'check_out_longitude', 'check_out_distance', 'check_out_photo',
        'attendance_status', 'location_validation_status', 'ip_address', 'user_agent', 'device_info', 'notes',
    ];
    protected static array $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'check_in_latitude' => 'float',
        'check_in_longitude' => 'float',
        'check_out_latitude' => 'float',
        'check_out_longitude' => 'float',
        'check_in_distance' => 'integer',
        'check_out_distance' => 'integer',
    ];

    public function employee(): ?Employee
    {
        return $this->employee_id ? Employee::find($this->employee_id) : null;
    }

    public function office(): ?Office
    {
        return $this->office_id ? Office::find($this->office_id) : null;
    }

    public function workShift(): ?WorkShift
    {
        return $this->work_shift_id ? WorkShift::find($this->work_shift_id) : null;
    }
}
