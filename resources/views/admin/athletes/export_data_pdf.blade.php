<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte General de Atletas — Olympic SC</title>
    <style>
        @page { margin: 18px 20px 32px 20px; size: landscape; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.5px; color: #191c1e; line-height: 1.25; }

        .banner {
            background: #0F2C59;
            color: #ffffff;
            padding: 12px 16px;
            border-bottom: 3px solid #DC2626;
            margin-bottom: 12px;
        }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { vertical-align: middle; }
        .kicker { font-size: 7px; letter-spacing: 2px; text-transform: uppercase; color: #93c5fd; font-weight: bold; }
        .title { font-size: 14px; font-weight: bold; color: #ffffff; margin-top: 2px; }
        .meta { text-align: right; font-size: 7.5px; color: #e2e8f0; }

        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; border: 1px solid #e2e8f0; }
        table.data th {
            background: #0F2C59;
            color: #ffffff;
            padding: 5.5px 3px;
            text-align: left;
            text-transform: uppercase;
            font-size: 6.5px;
            letter-spacing: 0.4px;
            border-right: 1px solid #1e3f73;
        }
        table.data td {
            padding: 4.5px 3px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #f1f5f9;
            word-wrap: break-word;
            vertical-align: top;
        }
        table.data tbody tr:nth-child(even) { background: #f8fafc; }
        .name { font-weight: bold; color: #0F2C59; }
        .badge { display: inline-block; padding: 1px 4px; border-radius: 6px; font-size: 6.5px; font-weight: bold; }
        .yes { background: #ECFDF5; color: #065F46; }
        .no { background: #FEF2F2; color: #991B1B; }
        .footer {
            position: fixed;
            bottom: -18px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="banner">
        <table class="banner-table">
            <tr>
                <td>
                    <div class="kicker">CLUB DEPORTIVO OLYMPIC SC</div>
                    <div class="title">Reporte Completo de Ficha de Atletas</div>
                </td>
                <td class="meta">
                    <div><strong>Total registros:</strong> {{ $athletes->count() }}</div>
                    <div><strong>Generado:</strong> {{ now()->format('d/m/Y H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 8%;">Nombres</th>
                <th style="width: 9%;">Apellidos</th>
                <th style="width: 5.5%;">C.I.</th>
                <th style="width: 6.5%;">Categoría</th>
                <th style="width: 5%;">Nac.</th>
                <th style="width: 3.5%;">Gén.</th>
                <th style="width: 7%;">Alergias</th>
                <th style="width: 3.5%;">Seg.</th>
                <th style="width: 7.5%;">Aseguradora</th>
                <th style="width: 7%;">Tutor</th>
                <th style="width: 5%;">Rel.</th>
                <th style="width: 6.5%;">Tel. Tutor</th>
                <th style="width: 7.5%;">Cont. Emer.</th>
                <th style="width: 5.5%;">Rel.</th>
                <th style="width: 6.5%;">Tel. Emer.</th>
                <th style="width: 3.5%;">Hab.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($athletes as $athlete)
            <tr>
                <td class="name">{{ $athlete->nombre }}</td>
                <td>{{ trim("{$athlete->apellido_paterno} {$athlete->apellido_materno}") }}</td>
                <td>{{ $athlete->ci }}</td>
                <td>{{ $athlete->category->nombre ?? 'N/A' }}</td>
                <td>{{ $athlete->fecha_nacimiento?->format('d/m/y') ?? '—' }}</td>
                <td>{{ $athlete->genero ? substr($athlete->genero, 0, 1) : '-' }}</td>
                <td>{{ $athlete->alergias ?? '—' }}</td>
                <td><span class="badge {{ $athlete->tiene_seguro ? 'yes' : 'no' }}">{{ $athlete->tiene_seguro ? 'SÍ' : 'NO' }}</span></td>
                <td>{{ $athlete->seguro_compania ?? '—' }}@if($athlete->seguro_contacto)<br><small style="color:#64748b;">{{ $athlete->seguro_contacto }}</small>@endif</td>
                <td>{{ $athlete->nombre_padre ?? '—' }}</td>
                <td>{{ $athlete->relacion_contacto ?? '—' }}</td>
                <td>{{ $athlete->telefono_padre ?? '—' }}</td>
                <td>{{ $athlete->contacto_nombre ?? '—' }}</td>
                <td>{{ $athlete->contacto_relacion ?? '—' }}</td>
                <td>{{ $athlete->contacto_telefono ?? '—' }}</td>
                <td><span class="badge {{ $athlete->habilitado_booleano ? 'yes' : 'no' }}">{{ $athlete->habilitado_booleano ? 'SÍ' : 'NO' }}</span></td>
            </tr>
            @empty
            <tr>
                <td colspan="16" style="text-align:center; padding: 14px; color: #94a3b8;">No se encontraron atletas para los filtros seleccionados.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        OLYMPIC SC &copy; {{ date('Y') }} · Jugamos con Propósito · Santa Cruz, Bolivia · Documento de Control Interno
    </div>
</body>
</html>
