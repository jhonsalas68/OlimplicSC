<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre de Caja {{ $cierre['fecha'] }} — Olympic SC</title>
    <style>
        @page { margin: 24px 26px 38px 26px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #191c1e; line-height: 1.35; }

        .banner {
            background: #0F2C59;
            color: #ffffff;
            padding: 15px 18px;
            border-bottom: 3px solid #DC2626;
            margin-bottom: 16px;
        }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { vertical-align: middle; }
        .kicker { font-size: 8px; letter-spacing: 2px; text-transform: uppercase; color: #93c5fd; font-weight: bold; }
        .title { font-size: 17px; font-weight: bold; color: #ffffff; margin-top: 2px; }
        .sub { font-size: 9px; color: #cbd5e1; margin-top: 3px; }
        .meta { text-align: right; font-size: 8.5px; color: #e2e8f0; }

        .summary { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px -8px; }
        .summary td {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #0F2C59;
            padding: 9px 10px;
            width: 25%;
        }
        .summary td.green { border-top-color: #10B981; }
        .summary td.blue { border-top-color: #2563EB; }
        .summary td.red { border-top-color: #DC2626; }
        .summary .label { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; font-weight: bold; }
        .summary .val { font-size: 14px; font-weight: bold; color: #0F2C59; margin-top: 3px; }

        h2 {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0F2C59;
            margin: 16px 0 6px;
            border-left: 3px solid #DC2626;
            padding-left: 7px;
        }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; border: 1px solid #e2e8f0; }
        table.grid th {
            background: #0F2C59;
            color: #ffffff;
            text-align: left;
            padding: 7px 8px;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        table.grid td { border-bottom: 1px solid #e2e8f0; padding: 6.5px 8px; font-size: 9px; }
        table.grid tbody tr:nth-child(even) { background: #f8fafc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .signatures { width: 100%; margin-top: 40px; }
        .signatures td { width: 50%; text-align: center; padding-top: 30px; font-size: 9px; color: #475569; }
        .line { border-top: 1px solid #0F2C59; width: 68%; margin: 0 auto 5px; }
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
    <div class="banner">
        <table class="banner-table">
            <tr>
                <td>
                    <div class="kicker">CLUB DEPORTIVO OLYMPIC SC</div>
                    <div class="title">Cierre de Caja Diario</div>
                    <div class="sub">Fecha contable: {{ ucfirst($cierre['fecha_label']) }}</div>
                </td>
                <td class="meta">
                    <div><strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}</div>
                    <div>Santa Cruz, Bolivia</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">Total Recaudado</div><div class="val">Bs. {{ number_format($cierre['total_general'], 2) }}</div></td>
            <td class="green"><div class="label">Efectivo en Caja</div><div class="val">Bs. {{ number_format($cierre['total_efectivo'], 2) }}</div></td>
            <td class="blue"><div class="label">Pagos QR</div><div class="val">Bs. {{ number_format($cierre['total_qr'], 2) }}</div></td>
            <td class="red"><div class="label">Recibos / Ítems</div><div class="val">{{ $cierre['transacciones'] }} / {{ $cierre['total_items'] }}</div></td>
        </tr>
    </table>

    <h2>Rendición por Cobrador</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Cobrador</th>
                <th class="center">Ítems</th>
                <th class="right">Efectivo</th>
                <th class="right">QR</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cierre['por_cobrador'] as $row)
                <tr>
                    <td style="font-weight:bold; color:#0F2C59;">{{ $row['nombre'] }}</td>
                    <td class="center">{{ $row['items'] }}</td>
                    <td class="right">Bs. {{ number_format($row['efectivo'], 2) }}</td>
                    <td class="right">Bs. {{ number_format($row['qr'], 2) }}</td>
                    <td class="right" style="font-weight:bold; color:#0F2C59;">Bs. {{ number_format($row['total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center" style="color:#94a3b8; padding:14px;">Sin movimientos en esta fecha.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Detalle de Cobros del Día</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Hora</th>
                <th>Atleta</th>
                <th>Concepto</th>
                <th>Método</th>
                <th>Cobrador</th>
                <th class="right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cierre['pagos'] as $p)
                <tr>
                    <td>{{ $p->created_at->format('H:i') }}</td>
                    <td style="font-weight:bold; color:#0F2C59;">{{ trim(($p->athlete->nombre ?? 'N/A') . ' ' . ($p->athlete->apellido_paterno ?? '')) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $p->concepto)) }}</td>
                    <td>{{ strtoupper($p->metodo_pago) }}</td>
                    <td>{{ $p->cobrador->name ?? 'Sistema' }}</td>
                    <td class="right" style="font-weight:bold;">Bs. {{ number_format($p->monto, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center" style="color:#94a3b8; padding:14px;">Sin cobros registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td><div class="line"></div>Entregado por (Cobrador)</td>
            <td><div class="line"></div>Recibido por (Administración)</td>
        </tr>
    </table>

    <div class="footer">
        OLYMPIC SC · Jugamos con Propósito · Santa Cruz, Bolivia · Cierre de Caja Oficial
    </div>
</body>
</html>
