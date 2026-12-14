<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Atletas — Olympic SC</title>
<style>
    @page { margin: 22px 24px 36px 24px; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #191c1e; line-height: 1.35; }

    .banner {
        background: #0F2C59;
        color: #ffffff;
        padding: 14px 18px;
        border-bottom: 3px solid #DC2626;
        margin-bottom: 14px;
    }
    .banner-table { width: 100%; border-collapse: collapse; }
    .banner-table td { vertical-align: middle; }
    .brand-kicker { font-size: 8px; letter-spacing: 2px; text-transform: uppercase; color: #93c5fd; font-weight: bold; }
    .brand-title { font-size: 16px; font-weight: bold; color: #ffffff; margin-top: 2px; }
    .brand-sub { font-size: 8.5px; color: #cbd5e1; margin-top: 2px; }
    .meta-right { text-align: right; font-size: 8px; color: #e2e8f0; }
    .meta-right strong { color: #ffffff; }

    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 14px -8px; }
    .kpi-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-top: 2.5px solid #0F2C59;
        padding: 8px 10px;
        width: 25%;
    }
    .kpi-card.green { border-top-color: #10B981; }
    .kpi-card.red { border-top-color: #DC2626; }
    .kpi-card.blue { border-top-color: #2563EB; }
    .kpi-label { font-size: 7px; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; font-weight: bold; }
    .kpi-value { font-size: 14px; font-weight: bold; color: #0F2C59; margin-top: 2px; }

    table.data { width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0; }
    table.data thead tr { background: #0F2C59; color: #ffffff; }
    table.data thead th {
        padding: 7px 6px;
        text-align: left;
        font-size: 7.5px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    table.data tbody tr:nth-child(even) { background: #f8fafc; }
    table.data tbody tr:nth-child(odd) { background: #ffffff; }
    table.data tbody td {
        padding: 6px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 8px;
        color: #1e293b;
        vertical-align: middle;
    }
    .name-cell { font-weight: bold; color: #0F2C59; }
    .badge { display: inline-block; padding: 2px 7px; border-radius: 10px; font-size: 7px; font-weight: bold; }
    .badge-si { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
    .badge-no { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
    .badge-cat { background: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; }

    .footer {
        position: fixed;
        bottom: -22px;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 7.5px;
        color: #94a3b8;
        border-top: 1px solid #e2e8f0;
        padding-top: 6px;
    }
</style>
</head>
<body>
@php
    $totalAtletas = $atletas->count();
    $habilitados = $atletas->where('habilitado_booleano', true)->count();
    $inhabilitados = $totalAtletas - $habilitados;
    $conSeguro = $atletas->where('tiene_seguro', true)->count();
@endphp

<div class="banner">
    <table class="banner-table">
        <tr>
            <td>
                <div class="brand-kicker">CLUB DEPORTIVO OLYMPIC SC</div>
                <div class="brand-title">Directorio Oficial de Atletas</div>
                <div class="brand-sub">Jugamos con Propósito · Santa Cruz, Bolivia</div>
            </td>
            <td class="meta-right">
                <div><strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}</div>
                <div>club.olympic.sc@gmail.com</div>
                <div>+591 69039107</div>
            </td>
        </tr>
    </table>
</div>

<table class="kpi-table">
    <tr>
        <td class="kpi-card">
            <div class="kpi-label">Total Atletas</div>
            <div class="kpi-value">{{ $totalAtletas }}</div>
        </td>
        <td class="kpi-card green">
            <div class="kpi-label">Habilitados</div>
            <div class="kpi-value">{{ $habilitados }}</div>
        </td>
        <td class="kpi-card red">
            <div class="kpi-label">Inhabilitados</div>
            <div class="kpi-value">{{ $inhabilitados }}</div>
        </td>
        <td class="kpi-card blue">
            <div class="kpi-label">Con Seguro Médico</div>
            <div class="kpi-value">{{ $conSeguro }}</div>
        </td>
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width: 4%;">#</th>
            <th style="width: 24%;">Nombre Completo</th>
            <th style="width: 11%;">C.I.</th>
            <th style="width: 13%;">Categoría</th>
            <th style="width: 11%;">Fecha Nac.</th>
            <th style="width: 10%;">Género</th>
            <th style="width: 15%;">Contacto</th>
            <th style="width: 12%; text-align:center;">Estado</th>
        </tr>
    </thead>
    <tbody>
        @forelse($atletas as $i => $a)
        <tr>
            <td style="color:#64748b;">{{ $i + 1 }}</td>
            <td class="name-cell">{{ trim("{$a->nombre} {$a->apellido_paterno} {$a->apellido_materno}") }}</td>
            <td>{{ $a->ci ?? '—' }}</td>
            <td><span class="badge badge-cat">{{ $a->category->nombre ?? 'Sin Cat.' }}</span></td>
            <td>{{ $a->fecha_nacimiento ? $a->fecha_nacimiento->format('d/m/Y') : '—' }}</td>
            <td>{{ $a->genero ?? '—' }}</td>
            <td>{{ $a->contacto_telefono ?? $a->telefono_padre ?? '—' }}</td>
            <td style="text-align:center;">
                <span class="badge {{ $a->habilitado_booleano ? 'badge-si' : 'badge-no' }}">
                    {{ $a->habilitado_booleano ? 'HABILITADO' : 'INHABILITADO' }}
                </span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align:center; padding: 18px; color: #94a3b8;">No se encontraron atletas para los filtros seleccionados.</td>
        </tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    OLYMPIC SC · Jugamos con Propósito · Santa Cruz, Bolivia · Documento oficial de uso interno
</div>
</body>
</html>
