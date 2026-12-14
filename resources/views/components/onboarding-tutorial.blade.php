@props(['autoOpen' => false])

<div
    x-data='{
        open: {{ $autoOpen ? "true" : "false" }},
        step: 0,
        steps: [
            {
                badge: "Paso 1 de 6 · Bienvenida",
                title: "¡Bienvenido a tu centro de Finanzas Personales!",
                body: "Esta guía rápida te mostrará cómo organizar tus cuentas, controlar tus gastos mensuales y aprovechar las herramientas de ahorro en menos de 2 minutos.",
                tip: "Puedes volver a abrir este tutorial en cualquier momento desde el menú lateral o en Configuración.",
                ctaLabel: "Ir al Dashboard",
                ctaUrl: @json(route("dashboard"))
            },
            {
                badge: "Paso 2 de 6 · Cuentas",
                title: "Registra tus cuentas reales",
                body: "Crea tus cuentas de efectivo, bancos, billeteras digitales (Nequi, Daviplata) o tarjetas de crédito con su saldo inicial. Todo saldo se recalcula automáticamente al registrar movimientos.",
                tip: "Para tarjetas de crédito puedes registrar también el cupo total y los días de corte y pago.",
                ctaLabel: "Abrir Cuentas",
                ctaUrl: @json(route("accounts.index"))
            },
            {
                badge: "Paso 3 de 6 · Categorías",
                title: "Clasifica tus ingresos y gastos",
                body: "Ya cuentas con categorías iniciales listas para usar (Alimentación, Vivienda, Transporte, Salario, etc.) y puedes crear tus propias subcategorías con colores personalizados.",
                tip: "Las subcategorías se agrupan automáticamente dentro de su categoría padre al evaluar presupuestos.",
                ctaLabel: "Abrir Categorías",
                ctaUrl: @json(route("categories.index"))
            },
            {
                badge: "Paso 4 de 6 · Movimientos y CSV",
                title: "Registra ingresos, gastos y transferencias",
                body: "Usa Movimientos para registrar tu día a día. Las transferencias mueven dinero entre tus cuentas propias sin alterar tus totales de ingresos o gastos del mes. Además puedes adjuntar comprobantes privados y exportar o importar CSV.",
                tip: "Al editar o eliminar un movimiento, los saldos de las cuentas involucradas se ajustan de forma atómica.",
                ctaLabel: "Abrir Movimientos",
                ctaUrl: @json(route("transactions.index"))
            },
            {
                badge: "Paso 5 de 6 · Control y Ahorro",
                title: "Presupuestos, Recurrentes y Metas",
                body: "Fija límites mensuales en Presupuestos para recibir alertas al 80% o 100%, programa pagos fijos en Recurrentes (arriendo, suscripciones) y haz seguimiento a tus objetivos en Metas de ahorro.",
                tip: "Desde Metas puedes aportar transfiriendo saldo real directamente a tu cuenta de ahorros.",
                ctaLabel: "Abrir Presupuestos",
                ctaUrl: @json(route("budgets.index"))
            },
            {
                badge: "Paso 6 de 6 · Personalización",
                title: "Adapta la plataforma a tu estilo",
                body: "En Configuración puedes subir tu foto de perfil, elegir tema Claro/Oscuro, cambiar el color principal, activar el Modo Privacidad para difuminar tus saldos y elegir tu pantalla inicial.",
                tip: "¡Listo! Ya conoces toda la plataforma. Pulsa Finalizar para empezar.",
                ctaLabel: "Abrir Configuración",
                ctaUrl: @json(route("settings.edit"))
            }
        ],
        async finish() {
            this.open = false;
            try {
                await fetch(@json(route("settings.tutorial.complete")), {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector("meta[name=csrf-token]").content,
                        "Accept": "application/json"
                    }
                });
            } catch (e) {}
        }
    }'
    @open-onboarding-tutorial.window="step = 0; open = true"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Tutorial de inicio"
>
    <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs" @click="finish()"></div>

    <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        {{-- Barra de progreso --}}
        <div class="h-1.5 w-full bg-slate-100">
            <div
                class="h-full bg-teal-600 transition-all duration-300"
                :style="'width: ' + (((step + 1) / steps.length) * 100) + '%'"
            ></div>
        </div>

        <div class="p-6">
            <div class="flex items-center justify-between gap-2">
                <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700" x-text="steps[step].badge"></span>
                <button type="button" @click="finish()" class="text-xs font-medium text-slate-400 hover:text-slate-700">
                    Omitir tutorial
                </button>
            </div>

            <h2 class="mt-4 text-xl font-bold text-slate-900" x-text="steps[step].title"></h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600" x-text="steps[step].body"></p>

            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                <strong class="text-slate-900">Consejo:</strong>
                <span x-text="steps[step].tip"></span>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <a
                    :href="steps[step].ctaUrl"
                    @click="finish()"
                    class="text-xs font-semibold text-teal-700 hover:underline"
                    x-text="steps[step].ctaLabel + ' →'"
                ></a>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-show="step > 0"
                        @click="step--"
                        class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Anterior
                    </button>

                    <button
                        type="button"
                        x-show="step < steps.length - 1"
                        @click="step++"
                        class="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800"
                    >
                        Siguiente
                    </button>

                    <button
                        type="button"
                        x-show="step === steps.length - 1"
                        @click="finish()"
                        class="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800"
                    >
                        Finalizar tutorial
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
