<?php

namespace App\Imports;

use App\Models\Athlete;
use App\Models\Category;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Carbon;

class AthleteImport implements OnEachRow, WithHeadingRow
{
    public function onRow(Row $row)
    {
        // Convertimos todo a minúsculas para que sea fácil de buscar
        $data = array_change_key_case($row->toArray(), CASE_LOWER);
        
        // Buscamos la categoría de forma exacta (insensible a mayúsculas, sin wildcards LIKE)
        $catName = trim((string) ($data['categoria'] ?? $data['categoría'] ?? $data['category'] ?? ''));
        $category = $catName !== '' ? Category::whereRaw('LOWER(nombre) = ?', [mb_strtolower($catName)])->first() : null;

        // Buscamos la fecha de nacimiento
        $fechaRaw = $data['fecha_de_nacimiento'] ?? $data['fecha_nacimiento'] ?? $data['nacimiento'] ?? null;
        try {
            if ($fechaRaw) {
                $fecha = is_numeric($fechaRaw)
                    ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($fechaRaw)
                    : Carbon::createFromFormat('d/m/Y', trim((string) $fechaRaw));
            } else {
                $fecha = null;
            }
        } catch (\Exception $e) {
            $fecha = null;
        }

        // Validación estricta de CI (solo alfanumérico y guiones, sin '/' ni '..')
        $ciRaw = trim((string) ($data['ci'] ?? $data['c_i'] ?? $data['cedula'] ?? $data['ci_atleta'] ?? ''));
        if ($ciRaw === '' || !preg_match('/^[A-Za-z0-9-]{1,20}$/', $ciRaw)) {
            return;
        }
        $ci = $ciRaw;

        $str = fn($val, int $max = 255) => ($val !== null && trim((string) $val) !== '')
            ? mb_substr(trim((string) $val), 0, $max)
            : null;

        $nombres = $str($data['nombres'] ?? $data['nombre'] ?? null, 255);
        $generoRaw = $str($data['genero'] ?? $data['género'] ?? null, 20);
        $genero = in_array($generoRaw, ['Masculino', 'Femenino'], true) ? $generoRaw : null;

        $payload = [
            'nombre'                  => $nombres,
            'apellido_paterno'        => $str($data['apellido_paterno'] ?? $data['paterno'] ?? null, 255),
            'apellido_materno'        => $str($data['apellido_materno'] ?? $data['materno'] ?? null, 255),
            'category_id'             => $category->id ?? null,
            'fecha_nacimiento'        => $fecha,
            'genero'                  => $genero,
            'alergias'                => $str($data['alergias'] ?? null, 1000),
            'seguro_compania'         => $str($data['aseguradora'] ?? $data['seguro_compania'] ?? null, 255),
            'seguro_contacto'         => $str($data['telefono_seguro'] ?? $data['teléfono_seguro'] ?? null, 255),
            'relacion_contacto'       => $str($data['tutor_relacion'] ?? $data['tutor_relación'] ?? null, 50),
            'nombre_padre'            => $str($data['tutor_nombres'] ?? $data['padretutor_nombre'] ?? null, 255),
            'apellido_paterno_padre'  => $str($data['tutor_ape_paterno'] ?? $data['padretutor_ape_paterno'] ?? null, 255),
            'apellido_materno_padre'  => $str($data['tutor_ape_materno'] ?? $data['padretutor_ape_materno'] ?? null, 255),
            'telefono_padre'          => $str($data['tutor_telefono'] ?? $data['teléfono_tutor'] ?? null, 20),
            'contacto_nombre'         => $str($data['contacto_emergencia'] ?? $data['contacto_nombre'] ?? null, 255),
            'contacto_telefono'       => $str($data['contacto_telefono'] ?? $data['teléfono_contacto'] ?? null, 20),
            'contacto_relacion'       => $str($data['contacto_relacion'] ?? null, 50),
        ];

        if (array_key_exists('habilitado', $data) && trim((string) $data['habilitado']) !== '') {
            $payload['habilitado_booleano'] = in_array(strtoupper(trim((string) $data['habilitado'])), ['SÍ', 'SI', '1', 'YES'], true);
        }
        if (array_key_exists('tiene_seguro', $data) && trim((string) $data['tiene_seguro']) !== '') {
            $payload['tiene_seguro'] = in_array(strtoupper(trim((string) $data['tiene_seguro'])), ['SÍ', 'SI', '1', 'YES'], true);
        }

        $existing = Athlete::where('ci', $ci)->first();
        if ($existing) {
            // Solo actualizar campos efectivamente provistos en la hoja (sin borrar datos existentes con null/false)
            $nonNullUpdates = array_filter($payload, fn($v) => $v !== null);
            if (!empty($nonNullUpdates)) {
                $existing->update($nonNullUpdates);
            }
        } else {
            $payload['ci'] = $ci;
            $payload['nombre'] = $payload['nombre'] ?? '';
            $payload['genero'] = $payload['genero'] ?? 'Masculino';
            $payload['habilitado_booleano'] = $payload['habilitado_booleano'] ?? false;
            $payload['tiene_seguro'] = $payload['tiene_seguro'] ?? false;
            Athlete::create($payload);
        }
    }
}
