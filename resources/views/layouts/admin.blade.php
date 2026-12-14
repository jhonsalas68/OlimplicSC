<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 premium-bg">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'OlimpicSC') }} - Panel Administrativo</title>

    <!-- Fonts: Olympic SC Executive Typography (Plus Jakarta Sans + Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Global App Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Pre-initialization to avoid flicker -->
    <script>
        (function() {
            const isOpen = localStorage.getItem('sidebar-open') === 'true';
            document.documentElement.classList.toggle('sidebar-is-open', isOpen);
        })();
    </script>

    {{-- Turbo Fast Navigation & Prefetching (sin view-transition bloqueante ni no-preview) --}}
    <meta name="turbo-prefetch" content="true">
    <meta name="turbo-refresh-scroll" content="preserve">
    
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #F7F9FB;
            color: #191C1E;
            -webkit-tap-highlight-color: transparent;
        }
        [x-cloak] { display: none !important; }

        /* Olympic SC Executive Design System (Stitch) */
        main h1, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            letter-spacing: -0.02em;
        }
        .tabular-kpi {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.025em;
        }
        .olympic-surface {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 44, 89, 0.04), 0 1px 2px rgba(15, 44, 89, 0.02);
        }
        .olympic-input {
            height: 40px;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .olympic-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .tactile-card {
            position: relative;
            overflow: hidden;
            transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 240ms cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 200ms ease;
            will-change: transform;
            -webkit-tap-highlight-color: transparent;
        }
        .tactile-card::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0;
            background: radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(37, 99, 235, 0.09), transparent 65%);
            transition: opacity 220ms ease;
            z-index: 1;
        }
        .tactile-card:hover {
            transform: translateY(-4px) scale(1.01);
            border-color: #cbd5e1;
            box-shadow: 0 16px 32px -12px rgba(15, 44, 89, 0.14), 0 4px 12px -4px rgba(15, 44, 89, 0.06);
        }
        .tactile-card:hover::before {
            opacity: 1;
        }
        .tactile-card:active {
            transform: translateY(1px) scale(0.975);
            box-shadow: 0 4px 10px -4px rgba(15, 44, 89, 0.16);
            transition-duration: 90ms;
        }
        .tactile-card > * {
            position: relative;
            z-index: 2;
        }
        .tactile-ripple {
            position: absolute;
            border-radius: 9999px;
            pointer-events: none;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.20) 0%, rgba(37, 99, 235, 0.08) 42%, transparent 72%);
            filter: blur(4px);
            opacity: 0;
            transform: scale(0.15);
            animation: tactileRipple 420ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
            z-index: 1;
        }
        @keyframes tactileRipple {
            0% {
                transform: scale(0.15);
                opacity: 0.75;
            }
            55% {
                opacity: 0.35;
            }
            100% {
                transform: scale(2.4);
                opacity: 0;
            }
        }
        .tactile-btn {
            transition: transform 160ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 160ms ease, background-color 160ms ease, border-color 160ms ease;
            -webkit-tap-highlight-color: transparent;
        }
        .tactile-btn:hover {
            transform: translateY(-1px);
        }
        .tactile-btn:active {
            transform: translateY(1px) scale(0.96);
        }
        @media (prefers-reduced-motion: reduce) {
            .tactile-card, .tactile-btn {
                transition: none !important;
                animation: none !important;
                transform: none !important;
            }
            .tactile-ripple {
                display: none !important;
            }
        }

        /* Fix for mobile height issues */
        .min-h-screen-safe {
            min-height: 100vh;
            min-height: 100dvh;
        }

        .no-transition, .no-transition * {
            transition: none !important;
        }

        .glass-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px) saturate(180%);
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 44, 89, 0.04);
        }
        
        .sidebar-gradient {
            background: linear-gradient(180deg, #0F2C59 0%, #091d3d 100%);
        }
        
        .premium-bg {
            background: #F7F9FB;
        }

        /* Turbo Progress Bar */
        .turbo-progress-bar {
            height: 3px;
            background: linear-gradient(90deg, #0F2C59, #2563EB, #DC2626);
            box-shadow: 0 0 10px rgba(15, 44, 89, 0.4);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            body { overflow-y: auto !important; height: auto !important; }
            .flex-h-full-mobile { height: auto !important; min-height: 100dvh; }
        }
    </style>
</head>
<body class="h-full bg-slate-50 no-transition overflow-x-hidden" 
      x-data="{ sidebarOpen: localStorage.getItem('sidebar-open') === 'true' }" 
      x-init="
        $watch('sidebarOpen', val => localStorage.setItem('sidebar-open', val));
        setTimeout(() => $el.classList.remove('no-transition'), 100);
      ">
    
    <div class="flex h-full min-h-screen-safe w-full bg-slate-50 overflow-hidden flex-h-full-mobile">
        <!-- Sidebar -->
        @include('layouts.partials.sidebar')

        <!-- Main Content Wrapper -->
        <div class="flex flex-col flex-1 min-w-0 h-full transition-all duration-300 relative"
             :class="sidebarOpen ? 'md:pl-64 w-full' : 'md:pl-16 w-full'">
            
            <!-- Navbar (Sticky) -->
            <div class="sticky top-0 z-30">
                @include('layouts.partials.navbar')
            </div>

            <!-- Content Area (Scrollable) -->
            <main class="flex-1 relative overflow-y-auto focus:outline-none p-4 sm:p-8">
                <div class="max-w-7xl mx-auto">
                    {{-- Alert Messages (dismissible) --}}
                    @if(session('success'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5500)" x-transition.opacity.duration.300ms
                             class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-2xl text-emerald-700 text-sm font-bold flex items-center justify-between gap-3 shadow-sm">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ session('success') }}</span>
                            </div>
                            <button type="button" @click="show = false" aria-label="Cerrar" class="text-emerald-500 hover:text-emerald-700 p-1 rounded-lg">✕</button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.200ms
                             class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-2xl text-rose-700 text-sm font-bold flex items-center justify-between gap-3 shadow-sm">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ session('error') }}</span>
                            </div>
                            <button type="button" @click="show = false" aria-label="Cerrar" class="text-rose-400 hover:text-rose-700 p-1 rounded-lg">✕</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.200ms
                             class="mb-6 p-5 bg-amber-50 border border-amber-100 rounded-2xl text-amber-700 text-sm font-medium shadow-sm">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span class="font-bold uppercase tracking-tight">Errores detectados:</span>
                                </div>
                                <button type="button" @click="show = false" aria-label="Cerrar" class="text-amber-500 hover:text-amber-800 p-1 rounded-lg">✕</button>
                            </div>
                            <ul class="list-disc list-inside ml-8 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
    <script>
    (function() {
        if (window.__unsavedChangesInitialized) return;
        window.__unsavedChangesInitialized = true;

        let isSubmitting = false;

        function hasUnsavedChanges() {
            if (isSubmitting) return false;
            const dirtyForm = document.querySelector('form[data-dirty="true"]');
            return !!dirtyForm;
        }

        function markDirty(target) {
            if (!target || !target.form) return;
            const form = target.form;

            if (form.method && form.method.toUpperCase() === 'GET') return;
            if (form.hasAttribute('data-no-warn') || target.hasAttribute('data-no-warn')) return;
            if (target.name === '_token' || target.name === '_method' || target.type === 'submit' || target.type === 'button') return;

            form.dataset.dirty = "true";
        }

        document.addEventListener('input', (e) => markDirty(e.target), true);
        document.addEventListener('change', (e) => markDirty(e.target), true);

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (e.defaultPrevented) return;

            form.dataset.dirty = "false";
            isSubmitting = true;

            // Protección global anti doble clic en formularios POST/PUT/DELETE
            const method = (form.method || 'GET').toUpperCase();
            if (method !== 'GET' && !form.hasAttribute('data-allow-multi-submit')) {
                if (form.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = 'true';
                const submitBtn = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.dataset.wasDisabled = 'false';
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-60', 'cursor-wait');
                }
            }
        });

        function resetSubmittingState() {
            isSubmitting = false;
            document.querySelectorAll('form[data-dirty="true"]').forEach(f => f.dataset.dirty = "false");
            document.querySelectorAll('form[data-submitting="true"]').forEach(f => {
                f.dataset.submitting = 'false';
                f.querySelectorAll('[data-was-disabled="false"]').forEach(btn => {
                    btn.disabled = false;
                    btn.classList.remove('opacity-60', 'cursor-wait');
                });
            });
        }

        document.addEventListener('turbo:load', resetSubmittingState);
        window.addEventListener('pageshow', resetSubmittingState);

        window.addEventListener('beforeunload', (e) => {
            if (hasUnsavedChanges()) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        });

        document.addEventListener('turbo:before-visit', (e) => {
            if (hasUnsavedChanges()) {
                const confirmed = window.confirm('Tienes cambios sin guardar en el formulario. ¿Estás seguro de que deseas salir sin guardar?');
                if (!confirmed) {
                    e.preventDefault();
                }
            }
        });

        window.markFormDirty = function(formOrElement) {
            const form = formOrElement?.form || formOrElement;
            if (form && form.tagName === 'FORM') {
                form.dataset.dirty = "true";
            }
        };
        window.clearFormDirty = function(formOrElement) {
            const form = formOrElement?.form || formOrElement;
            if (form && form.tagName === 'FORM') {
                form.dataset.dirty = "false";
            }
        };

        // Global Olympic SC Tactile Card Glow & Ripple
        function initGlobalTactileCards() {
            document.querySelectorAll('.tactile-card').forEach(card => {
                if (card.dataset.tactileReady === '1') return;
                card.dataset.tactileReady = '1';

                card.addEventListener('pointermove', (e) => {
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                    card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
                });

                card.addEventListener('pointerdown', (e) => {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    card.querySelectorAll('.tactile-ripple').forEach(el => el.remove());
                    const rect = card.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height) * 0.42;
                    const ripple = document.createElement('span');
                    ripple.className = 'tactile-ripple';
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
                    ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
                    card.appendChild(ripple);
                    const cleanup = () => ripple.remove();
                    ripple.addEventListener('animationend', cleanup, { once: true });
                    setTimeout(cleanup, 460);
                });
            });
        }

        function clearAllRipples() {
            document.querySelectorAll('.tactile-ripple').forEach(el => el.remove());
        }

        initGlobalTactileCards();
        document.addEventListener('turbo:load', () => {
            clearAllRipples();
            initGlobalTactileCards();
        });
        document.addEventListener('turbo:before-cache', clearAllRipples);

        // Auto-MAYÚSCULAS en inputs de texto y textareas (excluyendo contraseñas, correos, usuarios y campos con data-no-uppercase)
        const excludedUppercaseNames = new Set([
            'email', 'username', 'password', 'password_confirmation', 'current_password', '_token', '_method'
        ]);
        document.addEventListener('input', (e) => {
            const el = e.target;
            if (!el) return;
            const isTextInput = el.tagName === 'INPUT' && (!el.type || el.type === 'text' || el.type === 'search');
            const isTextarea = el.tagName === 'TEXTAREA';
            if (!isTextInput && !isTextarea) return;
            if (el.hasAttribute('data-no-uppercase') || el.readOnly || el.disabled) return;
            if (el.name && excludedUppercaseNames.has(el.name.toLowerCase())) return;

            const upper = el.value.toLocaleUpperCase('es-ES');
            if (el.value !== upper) {
                const start = el.selectionStart;
                const end = el.selectionEnd;
                el.value = upper;
                if (typeof start === 'number' && typeof end === 'number') {
                    try { el.setSelectionRange(start, end); } catch (_) {}
                }
            }
        }, true);
    })();
    </script>
    @stack('scripts')
</body>
</html>


