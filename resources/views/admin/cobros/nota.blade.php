@php
    $primerPayment = $payments->first();
    $idGrupo = $primerPayment->payment_group_id ?? $primerPayment->external_id;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota de Venta #{{ str_pad($primerPayment->id, 5, "0", STR_PAD_LEFT) }}</title>
    <style>
        /* ===== BASE ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
            display: block !important; /* Force block layout to avoid sidebars */
            width: 100%;
        }

        /* ===== BARRA DE ACCIONES (solo pantalla) ===== */
        .action-bar {
            background: #0b2d69;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .action-bar-title { color: white; font-size: 14px; font-weight: 700; }
        .action-btns { display: flex; gap: 12px; }
        .btn-back {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print {
            background: #c61c2c;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-whatsapp {
            background: #25d366;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        /* ===== CONTENEDOR PANTALLA ===== */
        .screen-wrapper {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
            background: #f1f5f9;
        }

        /* ===== CARD DE NOTA (pantalla) ===== */
        .nota-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
            overflow: hidden;
        }

        /* ===== HEADER DE LA NOTA ===== */
        .nota-header {
            background: #0b2d69;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .nota-header-left { display: flex; align-items: center; gap: 10px; }
        
        .nota-logo-box { 
            height: 40px; 
            width: 100px; 
            background-color: white; 
            border-radius: 6px; 
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .nota-logo-box img { width: 100%; height: auto; }
        
        .nota-club-name { color: white; font-size: 16px; font-weight: 800; line-height: 1.1; }
        .nota-club-sub { color: #93c5fd; font-size: 9px; margin-top: 1px; }
        .nota-header-right { text-align: right; flex-shrink: 0; }
        .nota-num-label { color: white; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
        .nota-num { color: white; font-size: 18px; font-weight: 900; line-height: 1; margin: 2px 0; }
        .nota-fecha { color: white; font-size: 9px; margin-bottom: 4px; opacity: 0.85; }
        .badge-pagado {
            display: inline-block;
            background: #22c55e;
            color: white;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        /* ===== CUERPO ===== */
        .nota-body { padding: 15px 20px; }

        .section { margin-bottom: 12px; }
        .section-title {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #94a3b8;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; }
        .info-item label { font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 2px; }
        .info-item span { font-size: 12px; font-weight: 700; color: #1e293b; }



        /* Concepto box - ROJO */
        .concepto-box {
            background: #c61c2c;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: white;
        }
        .concepto-tipo-label { font-size: 8px; color: rgba(255,255,255,0.8); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }
        .concepto-tipo { font-size: 16px; font-weight: 900; margin-top: 2px; }
        .concepto-desc { font-size: 10px; color: rgba(255,255,255,0.9); margin-top: 3px; }
        .concepto-mes { font-size: 9px; color: rgba(255,255,255,0.7); margin-top: 2px; }
        .monto-label { font-size: 8px; color: rgba(255,255,255,0.8); text-align: right; font-weight: 600; }
        .monto-valor { font-size: 24px; font-weight: 900; text-align: right; line-height: 1; }

        /* Metodo de pago */
        .metodo-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 12px;
        }
        .metodo-row-label { font-size: 10px; color: #64748b; font-weight: 700; }
        .metodo-badge {
            font-size: 11px;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 20px;
            background: #dcfce7;
            color: #15803d;
        }

        /* Cobrador */
        .cobrador-row {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
        .cobrador-avatar {
            width: 30px; height: 30px;
            border-radius: 50%;
            background: #0b2d69;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 800; font-size: 12px;
        }
        .cobrador-info label { font-size: 8px; color: #94a3b8; text-transform: uppercase; font-weight: 700; }
        .cobrador-info span { font-size: 12px; font-weight: 700; color: #1e293b; }



        /* Footer */
        .nota-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 12px;
            text-align: center;
        }
        .nota-footer p { font-size: 9px; color: #64748b; line-height: 1.4; }
        .nota-footer .highlight { color: #c61c2c; font-weight: 800; }

        /* ===== PRINT (COLOR LANDSCAPE LETTER) ===== */
        @if(isset($esPublico) && $esPublico)
        @media print {
            @page { size: 5.5in 8.5in portrait; margin: 0; }
            html, body { width: 5.5in; height: 8.5in; min-height: auto; margin: 0; padding: 0; }
            body { background: white; color: #1e293b; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .action-bar { display: none !important; }
            .screen-wrapper { display: flex; justify-content: center; align-items: flex-start; padding: 0; margin: 0; background: white; width: 100%; }
            .nota-card {
                box-shadow: none;
                border: none;
                border-radius: 0;
                width: 5.5in;
                max-width: 5.5in;
                margin: 0;
                padding: 0;
                min-height: 8.5in;
                page-break-inside: avoid;
                background: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .btn-print, .btn-whatsapp, .btn-back { display: none !important; }
            
            /* Header */
            .nota-header { background: #0b2d69 !important; border-bottom: 1px solid #88a6d6; padding: 15px 18px; }
            .nota-club-name, .nota-num, .nota-num-label, .nota-fecha, .nota-club-sub { color: white !important; }
            .nota-fecha { opacity: 0.85 !important; }
            .badge-pagado { border: none !important; color: white !important; background: #22c55e !important; }
            
            /* Concepto */
            .concepto-box { 
                background: #c61c2c !important; 
                color: white !important; 
                border: 1px solid #fca5a5 !important; 
                padding: 15px 20px;
            }
            .concepto-tipo-label, .concepto-desc, .concepto-mes, .monto-label { color: rgba(255,255,255,0.9) !important; }
            
            /* Otros elementos */
            .metodo-row, .cobrador-row, .nota-footer { background: #f8fafc !important; border: 1px solid #e2e8f0 !important; }
            .metodo-badge { background: #dcfce7 !important; border: 1px solid #bbf7d0 !important; color: #15803d !important; }
            .cobrador-avatar { border: 1px solid #cbd5e1; background: #0b2d69 !important; color: white !important; }
            .section-title { border-bottom: 1px solid #e2e8f0; color: #94a3b8 !important; }
            .athlete-photo-box, .nota-logo-box { border: 1px solid #cbd5e1; filter: none !important; background: white !important; }
        }
        @else
        @media print {
            @page { size: 11in 8.5in landscape; margin: 0; }
            html, body { width: 11in; height: 8.5in; min-height: auto; margin: 0; padding: 0; }
            body { background: white; color: #1e293b; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .action-bar { display: none !important; }
            .screen-wrapper { display: flex; justify-content: flex-end; align-items: flex-start; padding: 0; margin: 0; background: white; width: 100%; }
            .nota-card {
                box-shadow: none;
                border: 1px solid #cbd5e1;
                border-radius: 0;
                width: 5.5in;
                max-width: 5.5in;
                margin: 0;
                padding: 0;
                min-height: 8.5in;
                page-break-inside: avoid;
                background: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .btn-print, .btn-whatsapp, .btn-back { display: none !important; }
            
            /* Header */
            .nota-header { background: #0b2d69 !important; border-bottom: 1px solid #88a6d6; padding: 15px 18px; }
            .nota-club-name, .nota-num, .nota-num-label, .nota-fecha, .nota-club-sub { color: white !important; }
            .nota-fecha { opacity: 0.85 !important; }
            .badge-pagado { border: none !important; color: white !important; background: #22c55e !important; }
            
            /* Concepto */
            .concepto-box { 
                background: #c61c2c !important; 
                color: white !important; 
                border: 1px solid #fca5a5 !important; 
                padding: 15px 20px;
            }
            .concepto-tipo-label, .concepto-desc, .concepto-mes, .monto-label { color: rgba(255,255,255,0.9) !important; }
            
            /* Otros elementos */
            .metodo-row, .cobrador-row, .nota-footer { background: #f8fafc !important; border: 1px solid #e2e8f0 !important; }
            .metodo-badge { background: #dcfce7 !important; border: 1px solid #bbf7d0 !important; color: #15803d !important; }
            .cobrador-avatar { border: 1px solid #cbd5e1; background: #0b2d69 !important; color: white !important; }
            .section-title { border-bottom: 1px solid #e2e8f0; color: #94a3b8 !important; }
            .athlete-photo-box, .nota-logo-box { border: 1px solid #cbd5e1; filter: none !important; background: white !important; }
        }
        @endif

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            /* General Wrapper */
            .screen-wrapper { padding: 15px 10px; }
            
            /* Action bar: botones más accesibles y proporcionales para móvil */
            .action-bar { flex-direction: column; align-items: stretch; gap: 12px; padding: 12px 15px; }
            .action-bar-title { text-align: center; font-size: 15px; }
            .action-btns { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; width: 100%; }
            .btn-back, .btn-print { justify-content: center; padding: 10px; font-size: 13px; width: 100%; }
            .btn-whatsapp { grid-column: span 2; justify-content: center; padding: 12px; font-size: 14px; width: 100%; }

            /* Ajustes en Header para movil */
            .nota-header { padding: 15px; flex-direction: row; justify-content: space-between; align-items: flex-start; gap: 8px; }
            .nota-header-right { text-align: right; }
            .nota-logo-box { width: 80px; height: 32px; }
            .nota-club-name { font-size: 14px; }
            .nota-num { font-size: 15px; }
            
            /* Cuerpo y Grid */
            .nota-body { padding: 15px; }
            .info-grid { grid-template-columns: 1fr; gap: 10px; }
            
            /* Concepto Box */
            .concepto-box { flex-direction: column; align-items: flex-start; gap: 10px; padding: 15px; }
            .concepto-box-right { 
                width: 100%; 
                display: flex; 
                justify-content: space-between; 
                align-items: center; 
                border-top: 1px solid rgba(255,255,255,0.2); 
                padding-top: 10px; 
            }
            .monto-label { text-align: left; margin-bottom: 0; }
            .monto-valor { font-size: 22px; text-align: right; margin-top: 0; }
            
            /* Filas inferiores */
            .metodo-row, .cobrador-row { padding: 12px 15px; }
        }
    </style>
</head>
<body>

{{-- BARRA DE ACCIONES --}}
@if(!isset($esPublico) || !$esPublico)
<div class="action-bar">
    <div class="action-bar-title">
        Nota de Venta <span>#{{ str_pad($primerPayment->id, 5, "0", STR_PAD_LEFT) }}</span>
    </div>
    <div class="action-btns">
        <a href="{{ route('payments.index') }}" class="btn-back" data-turbo="false">
            ← Volver
        </a>
        <button onclick="window.print()" class="btn-print">
            🖨 Imprimir
        </button>
        <a href="{{ route('cobros.download_pdf', $idGrupo) }}" class="btn-back" data-turbo="false" style="background:#1e3a8a; border-color:#3b82f6;">
            📄 PDF
        </a>
        @if($primerPayment->whatsapp_number)
            @php
                $atletaNombre = trim($primerPayment->athlete->nombre . ' ' . $primerPayment->athlete->apellido_paterno);
                $detalles = [];
                $totalTransaccion = 0;
                foreach($payments as $pago) {
                    $conceptoLabel = $pago->concepto === 'mensualidad' ? "Mensualidad (" . $pago->mes_correspondiente . ")" : 'Artículo Deportivo';
                    if($pago->descripcion) {
                        $conceptoLabel .= " - " . $pago->descripcion;
                    }
                    $detalles[] = "• {$conceptoLabel}: Bs. " . number_format($pago->monto, 2);
                    $totalTransaccion += $pago->monto;
                }
                
                $publicUrl = route('cobros.download_pdf', $idGrupo);
                $mensaje = "Hola {$atletaNombre}, esta es su nota de venta de OlimpicSC.\n\n" .
                           "*Detalles de su pago:*\n" . implode("\n", $detalles) . "\n\n" .
                           "*Total Pagado:* Bs. " . number_format($totalTransaccion, 2) . "\n" .
                           "*Fecha:* " . $primerPayment->created_at->format('d/m/Y') . "\n\n" .
                           "*Descargar PDF:* {$publicUrl}\n\n" .
                           "¡Gracias por su pago!";
                $cleanWa = preg_replace('/\D+/', '', (string) $primerPayment->whatsapp_number);
                $waUrl = "https://wa.me/591" . $cleanWa . "?text=" . urlencode($mensaje);
            @endphp
            <a href="{{ $waUrl }}" target="_blank" class="btn-whatsapp">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.246 2.248 3.484 5.237 3.483 8.417-.003 6.557-5.338 11.892-11.893 11.892-1.997-.001-3.951-.5-5.688-1.448l-6.308 1.652zm6.799-3.814c1.543.917 3.31 1.398 5.103 1.399h.005c5.454 0 9.893-4.438 9.895-9.892.001-2.641-1.027-5.127-2.896-6.996s-4.355-2.896-6.998-2.897c-5.453 0-9.891 4.439-9.894 9.894-.001 1.756.459 3.468 1.329 4.972l-.875 3.195 3.268-.857zm11.361-4.947c-.273-.137-1.62-.8-1.87-.891-.249-.09-.431-.137-.613.137-.182.273-.706.891-.865 1.072-.158.182-.317.204-.59.068-.273-.137-1.15-.424-2.19-1.353-.809-.721-1.355-1.612-1.513-1.886-.158-.273-.017-.422.12-.558.122-.122.273-.318.409-.477.136-.159.182-.273.272-.455.09-.181.046-.341-.023-.477-.068-.137-.613-1.477-.841-2.022-.222-.533-.448-.46-.613-.468h-.523c-.182 0-.477.067-.727.341-.25.272-.954.932-.954 2.271 0 1.34.977 2.636 1.114 2.818.136.182 1.921 2.934 4.653 4.111.649.279 1.157.446 1.552.571.652.207 1.245.178 1.713.108.522-.078 1.62-.662 1.848-1.27.227-.609.227-1.133.159-1.272-.068-.138-.25-.227-.523-.364z"/>
                </svg>
                WhatsApp
            </a>
        @endif
    </div>
</div>
@endif

{{-- CONTENIDO --}}
<div class="screen-wrapper">
    <div class="nota-card">

        {{-- HEADER --}}
        <div class="nota-header">
            <div class="nota-header-left">
                <div>
                    <div class="nota-club-name">Club Olympic SC</div>
                    <div class="nota-club-sub">Santa Cruz, Bolivia</div>
                </div>
            </div>
            <div class="nota-header-right">
                <div class="nota-num-label">Nota de Venta</div>
                <div class="nota-num">#{{ str_pad($primerPayment->id, 5, "0", STR_PAD_LEFT) }}</div>
                <div class="nota-fecha">{{ $primerPayment->created_at->format('d/m/Y H:i') }}</div>
                <div><span class="badge-pagado">PAGADO</span></div>
            </div>
        </div>

        {{-- CUERPO --}}
        <div class="nota-body">

            {{-- Atleta --}}
            <div class="section">
                <div class="section-title">Datos del Atleta</div>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Nombre Completo</label>
                        <span>{{ trim($primerPayment->athlete->nombre . ' ' . $primerPayment->athlete->apellido_paterno . ' ' . $primerPayment->athlete->apellido_materno) }}</span>
                    </div>
                    <div class="info-item">
                        <label>Cedula de Identidad</label>
                        <span>{{ $primerPayment->athlete->ci }}</span>
                    </div>
                    <div class="info-item" style="grid-column: span 2;">
                        <label>Categoria</label>
                        <span>{{ $primerPayment->athlete->category->nombre ?? '—' }}</span>
                    </div>
                </div>
            </div>

            {{-- Detalle de Ítems (Tabla) --}}
            <div class="section" style="margin-top: 15px;">
                <div class="section-title">Detalle de Cobro</div>
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 12px; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #e2e8f0; color: #64748b; font-weight: 700;">
                            <th style="padding: 8px 4px;">Concepto</th>
                            <th style="padding: 8px 4px;">Descripción / Periodo</th>
                            <th style="padding: 8px 4px; text-align: right;">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pago)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 10px 4px; font-weight: 700; color: #1e293b;">
                                    {{ $pago->concepto === 'mensualidad' ? 'Mensualidad' : 'Artículo Deportivo' }}
                                </td>
                                <td style="padding: 10px 4px; color: #475569;">
                                    {{ $pago->descripcion ?? '—' }}
                                    @if($pago->concepto === 'mensualidad' && $pago->mes_correspondiente)
                                        @php
                                            $mes = $pago->mes_correspondiente;
                                            try {
                                                $parsed = \Carbon\Carbon::createFromFormat('Y-m', substr($mes, 0, 7));
                                                $mesLabel = $parsed->translatedFormat('F Y');
                                            } catch(\Exception $e) {
                                                $mesLabel = $mes;
                                            }
                                        @endphp
                                        <span style="font-size: 11px; color: #64748b; display: block; margin-top: 2px;">Periodo: {{ $mesLabel }}</span>
                                    @endif
                                </td>
                                <td style="padding: 10px 4px; font-weight: 700; color: #1e293b; text-align: right;">
                                    Bs. {{ number_format($pago->monto, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 15px; background: #c61c2c; color: white; padding: 12px 20px; border-radius: 8px; margin-top: 10px;">
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Total Recibido:</span>
                    <span style="font-size: 20px; font-weight: 900;">Bs. {{ number_format($payments->sum('monto'), 2) }}</span>
                </div>
            </div>

            {{-- Metodo de pago --}}
            @php
                $metodoLabel = ['efectivo' => 'Efectivo', 'qr' => 'QR', 'tarjeta' => 'Tarjeta'][$primerPayment->metodo_pago] ?? $primerPayment->metodo_pago;
                $metodoClass = ['efectivo' => 'metodo-efectivo', 'qr' => 'metodo-qr', 'tarjeta' => 'metodo-tarjeta'][$primerPayment->metodo_pago] ?? '';
            @endphp
            <div class="metodo-row" style="margin-top: 15px;">
                <span class="metodo-row-label">Metodo de Pago</span>
                <span class="metodo-badge {{ $metodoClass }}">{{ $metodoLabel }}</span>
            </div>

            {{-- Cobrador --}}
            @php
                $cobradorNombre = trim(
                    ($primerPayment->cobrador?->name ?? '') . ' ' . 
                    ($primerPayment->cobrador?->apellido_paterno ?? '') . ' ' . 
                    ($primerPayment->cobrador?->apellido_materno ?? '')
                );
                if(!$cobradorNombre) $cobradorNombre = 'Sistema';
            @endphp
            <div class="cobrador-row">
                <div class="cobrador-info">
                    <label>Cobrado por</label>
                    <span>{{ $cobradorNombre }}</span>
                </div>
            </div>

        </div>

        {{-- FOOTER --}}
        <div class="nota-footer">
            <p>
                <span class="highlight">Club Olympic SC</span> &middot;
                club.olympic.sc@gmail.com &middot; +591 69039107
            </p>
            <p>Calle Ignacio Salvatierra, Cuarto Anillo y Radial 27, Santa Cruz, Bolivia</p>
            <p style="margin-top:4px; font-size:9px;">Este documento es valido como comprobante de pago.</p>
        </div>

    </div>
</div>

</body>
</html>
