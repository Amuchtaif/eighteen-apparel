<?php

namespace Core;

class Validator
{
    private const SOFT_DELETE_TABLES = ['users', 'customers', 'employees', 'orders'];

    private const MIME_MAP = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
        'pdf'  => ['application/pdf', 'application/x-pdf'],
        'ai'   => ['application/postscript', 'application/pdf', 'application/octet-stream'],
        'cdr'  => ['application/cdr', 'application/coreldraw', 'application/x-cdr', 'application/octet-stream', 'application/zip'],
    ];

    public static function validate(Request $request, array $rules): array
    {
        $data = $request->all();
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleSpec) {
            $ruleList = is_array($ruleSpec) ? $ruleSpec : explode('|', (string) $ruleSpec);

            if (str_contains($field, '.*')) {
                self::validateWildcard($request, $data, $field, $ruleList, $errors, $validated);
                continue;
            }

            $isFileField = self::isFileRule($ruleList);
            $value = $isFileField ? $request->file($field) : ($data[$field] ?? null);

            $fieldErrors = self::checkField($field, $value, $ruleList, $data, $isFileField);
            if (!empty($fieldErrors)) {
                $errors[$field] = $fieldErrors;
            } else {
                $nullable = in_array('nullable', $ruleList, true);
                if (!$isFileField && $nullable && $value === '') {
                    $validated[$field] = null;
                } elseif (in_array('boolean', $ruleList, true) && $value !== null && $value !== '') {
                    $validated[$field] = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
                } else {
                    $validated[$field] = $value;
                }
            }
        }

        if (!empty($errors)) {
            if ($request->expectsJson()) {
                $firstMsg = reset($errors)[0] ?? 'Data yang diberikan tidak valid.';
                Response::json([
                    'message' => $firstMsg,
                    'errors' => $errors,
                ], 422);
            }
            Session::flash('_errors', $errors);
            Session::flashInput($data);
            Response::back();
        }

        return $validated;
    }

    private static function isFileRule(array $ruleList): bool
    {
        foreach ($ruleList as $r) {
            if ($r === 'file' || $r === 'image' || str_starts_with($r, 'mimes:')) {
                return true;
            }
        }
        return false;
    }

    private static function validateWildcard(Request $request, array $data, string $pattern, array $ruleList, array &$errors, array &$validated): void
    {
        $isFileField = self::isFileRule($ruleList);
        if (str_ends_with($pattern, '.*')) {
            $base = substr($pattern, 0, -2);
            if ($isFileField) {
                $files = $request->file($base);
                if ($files instanceof UploadedFile) {
                    $files = [$files];
                }
                if (is_array($files)) {
                    foreach ($files as $idx => $file) {
                        $fieldErrors = self::checkField("{$base}.{$idx}", $file, $ruleList, $data, true);
                        if (!empty($fieldErrors)) {
                            $errors["{$base}.{$idx}"] = $fieldErrors;
                        }
                    }
                    $validated[$base] = $files;
                }
            } else {
                $items = $data[$base] ?? [];
                if (is_array($items)) {
                    foreach ($items as $idx => $val) {
                        $fieldErrors = self::checkField("{$base}.{$idx}", $val, $ruleList, $data, false);
                        if (!empty($fieldErrors)) {
                            $errors["{$base}.{$idx}"] = $fieldErrors;
                        }
                    }
                    $validated[$base] = $items;
                }
            }
            return;
        }

        $parts = explode('.*.', $pattern, 2);
        if (count($parts) === 2) {
            [$arrayKey, $subField] = $parts;
            $items = $data[$arrayKey] ?? [];
            if (is_array($items)) {
                foreach ($items as $idx => $item) {
                    $val = is_array($item) ? ($item[$subField] ?? null) : null;
                    $fieldErrors = self::checkField("{$arrayKey}.{$idx}.{$subField}", $val, $ruleList, $data, false);
                    if (!empty($fieldErrors)) {
                        $errors["{$arrayKey}.{$idx}.{$subField}"] = $fieldErrors;
                    }
                }
                $validated[$arrayKey] = $items;
            }
        }
    }

    private static function checkField(string $field, mixed $value, array $rules, array $allData, bool $isFile): array
    {
        $errs = [];
        $nullable = in_array('nullable', $rules, true);
        $isEmpty = $isFile
            ? ($value === null || (is_array($value) && empty($value)))
            : ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value)));

        foreach ($rules as $r) {
            if (str_starts_with($r, 'required_if:')) {
                [$otherField, $expectedVal] = explode(',', substr($r, 12), 2);
                if (($allData[$otherField] ?? null) == $expectedVal && $isEmpty) {
                    $errs[] = "Kolom {$field} wajib diisi.";
                    return $errs;
                }
            }
        }

        if (in_array('required', $rules, true) && $isEmpty) {
            if (!($value === '0' || $value === 0 || $value === false)) {
                $errs[] = "Kolom {$field} wajib diisi.";
                return $errs;
            }
        }

        if ($isEmpty && ($nullable || !in_array('required', $rules, true))) {
            return [];
        }

        foreach ($rules as $rule) {
            if ($rule === 'required' || $rule === 'nullable' || str_starts_with($rule, 'required_if:')) {
                continue;
            }

            if ($rule === 'string' && !is_string($value)) {
                $errs[] = "Kolom {$field} harus berupa teks.";
            } elseif ($rule === 'array' && !is_array($value)) {
                $errs[] = "Kolom {$field} harus berupa daftar.";
            } elseif ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errs[] = "Format email pada kolom {$field} tidak valid.";
            } elseif ($rule === 'integer' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                $errs[] = "Kolom {$field} harus berupa bilangan bulat.";
            } elseif ($rule === 'numeric' && !is_numeric($value)) {
                $errs[] = "Kolom {$field} harus berupa angka.";
            } elseif ($rule === 'boolean') {
                if (!in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false', 'on', 'off', 'yes', 'no'], true)) {
                    $errs[] = "Kolom {$field} harus berupa nilai boolean.";
                }
            } elseif ($rule === 'date' && strtotime((string) $value) === false) {
                $errs[] = "Kolom {$field} harus berupa tanggal yang valid.";
            } elseif (str_starts_with($rule, 'date_format:')) {
                $formats = explode(',', substr($rule, 12));
                $matched = false;
                foreach ($formats as $fmt) {
                    $dt = \DateTime::createFromFormat('!' . $fmt, (string) $value);
                    if ($dt && $dt->format($fmt) === (string) $value) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    $errs[] = "Format waktu pada kolom {$field} tidak valid.";
                }
            } elseif (str_starts_with($rule, 'after_or_equal:')) {
                $target = substr($rule, 15);
                $targetDate = $target === 'today' ? date('Y-m-d') : ($allData[$target] ?? null);
                $valTs = strtotime((string) $value);
                $targetTs = $targetDate ? strtotime((string) $targetDate) : false;
                if ($valTs !== false && $targetTs !== false && $valTs < $targetTs) {
                    $errs[] = "Kolom {$field} harus sama atau setelah {$target}.";
                }
            } elseif (str_starts_with($rule, 'min:')) {
                $min = (float) substr($rule, 4);
                if (is_array($value)) {
                    if (count($value) < $min) {
                        $errs[] = "Kolom {$field} minimal memiliki {$min} item.";
                    }
                } elseif (in_array('numeric', $rules, true) || in_array('integer', $rules, true)) {
                    if ((float) $value < $min) {
                        $errs[] = "Kolom {$field} minimal bernilai {$min}.";
                    }
                } elseif (is_string($value) && mb_strlen($value) < $min) {
                    $errs[] = "Kolom {$field} minimal {$min} karakter.";
                }
            } elseif (str_starts_with($rule, 'max:')) {
                $max = (float) substr($rule, 4);
                if ($isFile && $value instanceof UploadedFile) {
                    if ($value->getSize() > $max * 1024) {
                        $errs[] = "Ukuran berkas {$field} melebihi batas maksimal ({$max} KB).";
                    }
                } elseif (is_array($value)) {
                    if (count($value) > $max) {
                        $errs[] = "Kolom {$field} maksimal memiliki {$max} item.";
                    }
                } elseif (in_array('numeric', $rules, true) || in_array('integer', $rules, true)) {
                    if ((float) $value > $max) {
                        $errs[] = "Kolom {$field} maksimal bernilai {$max}.";
                    }
                } elseif (is_string($value) && mb_strlen($value) > $max) {
                    $errs[] = "Kolom {$field} maksimal {$max} karakter.";
                }
            } elseif (str_starts_with($rule, 'between:')) {
                [$min, $max] = array_map('floatval', explode(',', substr($rule, 8), 2));
                if ((float) $value < $min || (float) $value > $max) {
                    $errs[] = "Kolom {$field} harus berada di antara {$min} dan {$max}.";
                }
            } elseif (str_starts_with($rule, 'in:')) {
                $allowed = explode(',', substr($rule, 3));
                if (!in_array((string) $value, $allowed, true)) {
                    $errs[] = "Pilihan pada kolom {$field} tidak valid.";
                }
            } elseif ($rule === 'confirmed') {
                $confirmVal = $allData[$field . '_confirmation'] ?? null;
                if ($value !== $confirmVal) {
                    $errs[] = "Konfirmasi {$field} tidak cocok.";
                }
            } elseif (str_starts_with($rule, 'exists:')) {
                $parts = explode(',', substr($rule, 7));
                $table = $parts[0];
                $col = $parts[1] ?? 'id';
                $softSql = in_array($table, self::SOFT_DELETE_TABLES, true) ? ' AND `deleted_at` IS NULL' : '';
                $cnt = (int) Database::fetchColumn("SELECT COUNT(*) FROM `{$table}` WHERE `{$col}` = ?{$softSql}", [$value]);
                if ($cnt === 0) {
                    $errs[] = "Data {$field} yang dipilih tidak ditemukan.";
                }
            } elseif (str_starts_with($rule, 'unique:')) {
                $parts = explode(',', substr($rule, 7));
                $table = $parts[0];
                $col = $parts[1] ?? $field;
                $exceptId = $parts[2] ?? null;
                $softSql = in_array($table, self::SOFT_DELETE_TABLES, true) ? ' AND `deleted_at` IS NULL' : '';
                if ($exceptId !== null && $exceptId !== '') {
                    $cnt = (int) Database::fetchColumn("SELECT COUNT(*) FROM `{$table}` WHERE `{$col}` = ? AND `id` != ?{$softSql}", [$value, $exceptId]);
                } else {
                    $cnt = (int) Database::fetchColumn("SELECT COUNT(*) FROM `{$table}` WHERE `{$col}` = ?{$softSql}", [$value]);
                }
                if ($cnt > 0) {
                    $errs[] = "Nilai {$field} sudah digunakan.";
                }
            } elseif ($rule === 'file') {
                if (!($value instanceof UploadedFile) || !$value->isValid()) {
                    $errs[] = "Berkas {$field} gagal diunggah atau tidak valid.";
                }
            } elseif ($rule === 'image') {
                if (!($value instanceof UploadedFile) || !$value->isValid()) {
                    $errs[] = "Berkas {$field} gagal diunggah atau tidak valid.";
                } else {
                    $ext = $value->getClientOriginalExtension();
                    $imgInfo = @getimagesize($value->tmpName);
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true) || $imgInfo === false) {
                        $errs[] = "Berkas {$field} harus berupa gambar yang valid.";
                    }
                }
            } elseif (str_starts_with($rule, 'mimes:')) {
                if (!($value instanceof UploadedFile) || !$value->isValid()) {
                    $errs[] = "Berkas {$field} gagal diunggah atau tidak valid.";
                } else {
                    $mimes = explode(',', substr($rule, 6));
                    $ext = $value->getClientOriginalExtension();
                    $realMime = strtolower($value->getMimeType());
                    $allowedMimes = self::MIME_MAP[$ext] ?? null;
                    if (!in_array($ext, $mimes, true) || ($allowedMimes !== null && $realMime !== '' && !in_array($realMime, $allowedMimes, true))) {
                        $errs[] = "Format berkas {$field} tidak didukung.";
                    }
                }
            }
        }

        return $errs;
    }
}
