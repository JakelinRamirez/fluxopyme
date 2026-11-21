<?php
declare(strict_types=1);

/**
 * Validación de datos de entrada.
 *
 * Uso:
 *   $errores = Validator::make($_POST, [
 *       'monto' => 'required|decimal|gt:0',
 *       'fecha' => 'required|date',
 *       'tipo'  => 'required|in:INGRESO,GASTO',
 *   ], ['monto' => 'Monto']);
 *
 * Reglas: required, max:n, min:n, numeric, decimal, int, gt:n, gte:n, lte:n,
 *         date, email, in:a,b,c, nit, nrc, dui, telefono, codigo_cuenta, password
 */
final class Validator
{
    public static function make(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $rulesList = explode('|', $ruleString);
            $empty = $value === null || $value === '' || $value === [];

            foreach ($rulesList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name === 'required') {
                    if ($empty) {
                        $errors[$field] = "$label es obligatorio.";
                        break;
                    }
                    continue;
                }
                if ($empty) {
                    continue; // reglas opcionales sobre campos vacíos
                }
                $msg = self::check($name, $param, $value, $label);
                if ($msg !== null) {
                    $errors[$field] = $msg;
                    break;
                }
            }
        }
        return $errors;
    }

    private static function check(string $name, ?string $param, mixed $value, string $label): ?string
    {
        $str = is_scalar($value) ? (string) $value : '';
        switch ($name) {
            case 'max':
                return mb_strlen($str) > (int) $param ? "$label no debe superar $param caracteres." : null;
            case 'min':
                return mb_strlen($str) < (int) $param ? "$label debe tener al menos $param caracteres." : null;
            case 'numeric':
                return is_numeric($str) ? null : "$label debe ser un número.";
            case 'decimal':
                return preg_match('/^-?\d{1,13}(\.\d{1,2})?$/', $str) ? null : "$label debe ser un monto válido (máximo 2 decimales).";
            case 'int':
                return preg_match('/^-?\d+$/', $str) ? null : "$label debe ser un número entero.";
            case 'gt':
                return is_numeric($str) && (float) $str > (float) $param ? null : "$label debe ser mayor que $param.";
            case 'gte':
                return is_numeric($str) && (float) $str >= (float) $param ? null : "$label debe ser mayor o igual que $param.";
            case 'lte':
                return is_numeric($str) && (float) $str <= (float) $param ? null : "$label debe ser menor o igual que $param.";
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $str);
                return ($d && $d->format('Y-m-d') === $str) ? null : "$label debe ser una fecha válida.";
            case 'email':
                return filter_var($str, FILTER_VALIDATE_EMAIL) ? null : "$label debe ser un correo válido.";
            case 'in':
                return in_array($str, explode(',', (string) $param), true) ? null : "$label contiene un valor no permitido.";
            case 'nit':
                return preg_match('/^\d{4}-\d{6}-\d{3}-\d$/', $str) || preg_match('/^\d{8}-\d$/', $str)
                    ? null : "$label debe tener el formato 0614-010190-101-1 (o DUI homologado 00000000-0).";
            case 'nrc':
                return preg_match('/^\d{1,7}-\d$/', $str) ? null : "$label debe tener el formato 123456-7.";
            case 'dui':
                return preg_match('/^\d{8}-\d$/', $str) ? null : "$label debe tener el formato 00000000-0.";
            case 'telefono':
                return preg_match('/^(\+503 ?)?[267]\d{3}-?\d{4}$/', $str) ? null : "$label debe ser un teléfono válido de El Salvador (ej. 2222-3333).";
            case 'codigo_cuenta':
                return preg_match('/^[1-5](\.\d{1,3})*$/', $str) ? null : "$label debe tener el formato 1, 1.1, 1.1.01.";
            case 'password':
                return (mb_strlen($str) >= 8 && preg_match('/[A-Za-z]/', $str) && preg_match('/\d/', $str))
                    ? null : "$label debe tener al menos 8 caracteres e incluir letras y números.";
            default:
                throw new InvalidArgumentException("Regla de validación desconocida: $name");
        }
    }
}
