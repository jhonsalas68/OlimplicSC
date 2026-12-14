<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Pagos — Olympic SC</title>
<style>
    @page { margin: 22px 22px 36px 22px; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5px; color: #191c1e; line-height: 1.35; }

    .banner {
        background: #0F2C59;
        color: #ffffff;
        padding: 14px 18px;
        border-bottom: 3px solid #DC2626;
        margin-bottom: 12px;
    }
    .banner-table { width: 100%; border-collapse: collapse; }
    .banner-table td { vertical-align: middle; }
    .brand-kicker { font-size: 7.5px; letter-spacing: 2px; text-transform: uppercase; color: #93c5fd; font-weight: bold; }
    .brand-title { font-size: 15px; font-weight: bold; color: #ffffff; margin-top: 2px; }
    .brand-sub { font-size: 8px; color: #cbd5e1; margin-top: 3px; }
    .meta-right { text-align: right; font-size: 8px; color: #e2e8f0; }

    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 14px -8px; }
    .kpi-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-top: 2.5px solid #0F2C59;
        padding: 7px 10px;
        width: 25%;
    }
    .kpi-card.green { border-top-color: #10B981; }
    .kpi-card.blue { border-top-color: #2563EB; }
    .kpi-card.red { border-top-color: #DC2626; }
    .kpi-label { font-size: 7px; text-transform: uppercase; letter-spacing: 0.7px; color: #64748b; font-weight: bold; }
    .kpi-value { font-size: 13px; font-weight: bold; color: #0F2C59; margin-top: 2px; }

    table.data { width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0; }
    table.data thead tr { background: #0F2C59; color: #ffffff; }
    table.data thead th {
        padding: 6px 5px;
        text-align: left;
        font-size: 7px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    table.data tbody tr:nth-child(even) { background: #f8fafc; }
    table.data tbody tr:nth-child(odd) { background: #ffffff; }
    table.data tbody td {
        padding: 5.5px 5px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 7.8px;
        vertical-align: middle;
    }
    .right { text-align: right; }
    .center { text-align: center; }
    .amount { font-weight: bold; color: #0F2C59; }
    .badge { display: inline-block; padding: 1.5px 6px; border-radius: 8px; font-size: 6.8px; font-weight: bold; }
    .badge-ef { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
    .badge-qr { background: #EFF6FF; color: #1E40AF; border: 1px solid #BFDBFE; }
    .badge-tj { background: #F5F3FF; color: #5B21B6; border: 1px solid #DDD6FE; }
    .total-row { background: #0F2C59 !important; color: #ffffff; font-weight: bold; }
    .total-row td { color: #ffffff; padding: 7px 6px; font-size: 8.5px; border: none; }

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
    $totalGeneral = (float) $pagos->sum('monto');
    $totalEfectivo = (float) $pagos->where('metodo_pago', 'efectivo')->sum('monto');
    $totalQr = (float) $pagos->where('metodo_pago', 'qr')->sum('monto');
    $totalRegistros = $pagos->count();
@endphp

<div class="banner">
    <table class="banner-table">
        <tr>
            <td>
                <div class="brand-kicker">CLUB DEPORTIVO OLYMPIC SC</div>
                <div class="brand-title">Reporte Financiero de Pagos</div>
                <div class="brand-sub">{{ $filtros ?? 'Todos los registros' }}</div>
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
            <div class="kpi-label">Total Cobrado</div>
            <div class="kpi-value">Bs. {{ number_format($totalGeneral, 2) }}</div>
        </td>
        <td class="kpi-card green">
            <div class="kpi-label">Efectivo</div>
            <div class="kpi-value">Bs. {{ number_format($totalEfectivo, 2) }}</div>
        </td>
        <td class="kpi-card blue">
            <div class="kpi-label">Pagos QR</div>
            <div class="kpi-value">Bs. {{ number_format($totalQr, 2) }}</div>
        </td>
        <td class="kpi-card red">
            <div class="kpi-label">Transacciones</div>
            <div class="kpi-value">{{ $totalRegistros }}</div>
        </td>
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width: 3%;">#</th>
            <th style="width: 18%;">Atleta</th>
            <th style="width: 9%;">C.I.</th>
            <th style="width: 10%;">Concepto</th>
            <th style="width: 18%;">Descripción</th>
            <th style="width: 8%;">Mes</th>
            <th style="width: 10%;" class="right">Monto (Bs.)</th>
            <th style="width: 8%;" class="center">Método</th>
            <th style="width: 9%;">Cobrador</th>
            <th style="width: 7%;">Fecha</th>
        </tr>
    </thead>
    <tbody>
        @forelse($pagos as $i => $p)
            @php
                $badgeCls = match($p->metodo_pago) {
                    'efectivo' => 'badge-ef',
                    'qr' => 'badge-qr',
                    default => 'badge-tj',
                };
            @endphp
            <tr>
                <td style="color:#64748b;">{{ $i + 1 }}</td>
                <td style="font-weight:bold; color:#0F2C59;">{{ trim(($p->athlete->nombre ?? '—') . ' ' . ($p->athlete->apellido_paterno ?? '')) }}</td>
                <td>{{ $p->athlete->ci ?? '—' }}</td>
                <td>{{ $p->concepto === 'mensualidad' ? 'Mensualidad' : 'Artículo' }}</td>
                <td>{{ $p->descripcion ?? '—' }}</td>
                <td>{{ $p->mes_correspondiente ?? '—' }}</td>
                <td class="right amount">{{ number_format($p->monto, 2) }}</td>
                <td class="center"><span class="badge {{ $badgeCls }}">{{ strtoupper($p->metodo_pago ?? '—') }}</span></td>
                <td>{{ $p->cobrador->name ?? '—' }}</td>
                <td>{{ $p->created_at->format('d/m/Y') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="center" style="padding:18px; color:#94a3b8;">No se encontraron pagos para los filtros seleccionados.</td>
            </tr>
        @endforelse
        <tr class="total-row">
            <td colspan="6" class="right" style="padding-right: 10px;">TOTAL GENERAL COBRADO:</td>
            <td class="right">Bs. {{ number_format($totalGeneral, 2) }}</td>
            <td colspan="3"></td>
        </tr>
    </tbody>
</table>

<div class="footer">
    OLYMPIC SC · Jugamos con Propósito · Santa Cruz, Bolivia · Documento financiero de control interno
</div>
</body>
</html>
