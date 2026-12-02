{{--
    Asesor IA — burbuja flotante en la zona de clientes (sin iframe, sin app aparte).
    Comparte lógica (asesor-ia-script), mensajes (asesor-ia-mensajes) y entrada
    (asesor-ia-composer) con la página /asesor. Se incluye bajo @auth('sitio').
--}}
<div x-data="asesorChat()" x-cloak>

    {{-- Panel del chat --}}
    <div x-show="abierto" x-transition.opacity
         class="fixed inset-x-3 bottom-3 z-[9992] mx-auto flex h-[82vh] max-h-[720px] flex-col overflow-hidden rounded-2xl bg-white shadow-[0_18px_60px_rgba(0,43,86,.42)] ring-1 ring-black/5
                sm:inset-x-auto sm:right-6 sm:bottom-6 sm:mx-0 sm:h-[680px] sm:w-[440px]"
         role="dialog" aria-label="Asesor IA de Rejovot">

        {{-- Encabezado --}}
        <div class="flex items-center gap-3 px-4 py-3 text-white" style="background: linear-gradient(135deg, #002B56 0%, #0A2249 100%);">
            <div class="relative shrink-0">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="2.7" r="1.35" fill="#002B56"/>
                        <rect x="11.25" y="3.7" width="1.5" height="2.3" rx=".75" fill="#002B56"/>
                        <rect x="3.5" y="5.9" width="17" height="11.8" rx="4.4" fill="#002B56"/>
                        <rect x="1.2" y="9.9" width="1.8" height="4.2" rx=".9" fill="#002B56"/>
                        <rect x="21" y="9.9" width="1.8" height="4.2" rx=".9" fill="#002B56"/>
                        <circle cx="9.3" cy="11.3" r="1.5" fill="#fff"/>
                        <circle cx="14.7" cy="11.3" r="1.5" fill="#fff"/>
                        <path d="M9.4 14.5a3.4 3.4 0 0 0 5.2 0" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-[#0A2249] bg-[#22c55e]"></span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[15px] font-bold leading-tight" x-text="modo === 'ia' ? 'Asesor Rejovot' : 'Vendedor de Rejovot'">Asesor Rejovot</p>
                <p class="text-[12px] leading-tight text-white/70" x-text="modo === 'ia' ? 'Asistente de repuestos · en línea' : 'Te atiende una persona del equipo'">Asistente de repuestos · en línea</p>
            </div>
            <a href="{{ route('asesor.pagina') }}" aria-label="Abrir en pantalla completa" title="Abrir en pantalla completa"
               class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/10 hover:text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9V5a1 1 0 0 1 1-1h4m6 0h4a1 1 0 0 1 1 1v4m0 6v4a1 1 0 0 1-1 1h-4m-6 0H5a1 1 0 0 1-1-1v-4"/></svg>
            </a>
            <button type="button" @click="abierto = false" aria-label="Cerrar" class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/10 hover:text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Mensajes --}}
        <div x-ref="cuerpo" class="flex-1 space-y-2.5 overflow-y-auto px-3 py-4"
             style="background-color:#EEF1F5; background-image: radial-gradient(rgba(0,43,86,.05) 1px, transparent 0); background-size: 18px 18px;">
            @include('partials.asesor-ia-mensajes')
        </div>

        {{-- Entrada --}}
        @include('partials.asesor-ia-composer')
    </div>

    {{-- Botón flotante (arriba del de WhatsApp) --}}
    <button type="button" x-show="!abierto" @click="abrir()"
            class="group fixed bottom-28 right-6 z-[9991] flex h-16 w-16 items-center justify-center rounded-full text-white shadow-[0_6px_18px_rgba(0,43,86,.45)] transition hover:scale-105"
            style="background: linear-gradient(135deg, #002B56 0%, #0A2249 100%);" aria-label="Abrir asesor IA" title="Consultá al asesor IA">
        <svg class="relative h-9 w-9" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="2.7" r="1.35" fill="currentColor"/>
            <rect x="11.25" y="3.7" width="1.5" height="2.3" rx=".75" fill="currentColor"/>
            <rect x="3.5" y="5.9" width="17" height="11.8" rx="4.4" fill="currentColor"/>
            <rect x="1.2" y="9.9" width="1.8" height="4.2" rx=".9" fill="currentColor"/>
            <rect x="21" y="9.9" width="1.8" height="4.2" rx=".9" fill="currentColor"/>
            <circle cx="9.3" cy="11.3" r="1.55" fill="#07203f"/>
            <circle cx="14.7" cy="11.3" r="1.55" fill="#07203f"/>
            <path d="M9.4 14.5a3.4 3.4 0 0 0 5.2 0" stroke="#07203f" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <span class="absolute right-0 top-0 flex h-3.5 w-3.5">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#E11A22] opacity-60"></span>
            <span class="relative inline-flex h-3.5 w-3.5 rounded-full border-2 border-white bg-[#E11A22]"></span>
        </span>
    </button>
</div>

@include('partials.asesor-ia-script')
