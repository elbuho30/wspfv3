<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Formulario de subida --}}
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        {{-- Indicador de procesamiento PDF --}}
        @if($isProcessing)
            <div class="flex items-center justify-center p-8">
                <div class="flex flex-col items-center gap-4">
                    <x-filament::loading-indicator class="h-12 w-12 text-primary-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400 animate-pulse">
                        Procesando PDF...
                    </span>
                </div>
            </div>
        @endif

        {{-- Indicador de procesamiento IA --}}
        @if($isProcessingAI)
            <x-filament::section>
                <div class="flex items-center justify-center py-12">
                    <div class="flex flex-col items-center gap-4">
                        <div class="relative">
                            <x-filament::loading-indicator class="h-16 w-16 text-warning-500" />
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="text-2xl">🤖</span>
                            </div>
                        </div>
                        <div class="text-center">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Extrayendo datos con GPT-4
                            </h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400 animate-pulse mt-2">
                                Analizando la factura con inteligencia artificial...
                            </p>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- Resultado del PDF --}}
        @if($pdfContent && !$isProcessing && !$isProcessingAI)
            {{-- Resultados de la IA --}}
            @if($productosIA)
                <div class="space-y-6">
                    {{-- Header con nombre del archivo y botón guardar --}}
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 rounded-xl bg-gradient-to-r from-success-50 to-primary-50 dark:from-success-900/20 dark:to-primary-900/20 border border-success-200 dark:border-success-800">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-success-100 dark:bg-success-900/30">
                                @if($facturaGuardada)
                                    <x-heroicon-o-check-badge class="w-6 h-6 text-success-600 dark:text-success-400" />
                                @else
                                    <x-heroicon-o-check-circle class="w-6 h-6 text-success-600 dark:text-success-400" />
                                @endif
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                                    @if($facturaGuardada)
                                        ✅ Factura Guardada
                                    @else
                                        Factura Procesada
                                    @endif
                                </h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $fileName }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            @if($facturaGuardada)
                                <x-filament::badge color="success" size="lg">
                                    ✅ Guardada #{{ $facturaId }}
                                </x-filament::badge>
                                <x-filament::button
                                    wire:click="nuevaFactura"
                                    color="gray"
                                    icon="heroicon-o-plus"
                                >
                                    Nueva Factura
                                </x-filament::button>
                            @else
                                <x-filament::badge color="warning" size="lg">
                                    ✨ Extraído con IA
                                    
                                </x-filament::badge>
                                <x-filament::button
                                    wire:click="guardarFactura"
                                    wire:loading.attr="disabled"
                                    wire:target="guardarFactura"
                                    color="success"
                                    icon="heroicon-o-arrow-down-tray"
                                    size="lg"
                                >
                                    <span wire:loading.remove wire:target="guardarFactura">
                                        💾 Guardar Factura
                                    </span>
                                    <span wire:loading wire:target="guardarFactura">
                                        Guardando...
                                    </span>
                                </x-filament::button>
                            @endif
                        </div>
                    </div>

                    {{-- Grid de 2 columnas para Emisor y Cliente --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {{-- DATOS DEL EMISOR --}}
                        @if(isset($productosIA['factura']['emisor']))
                            <x-filament::section
                                icon="heroicon-o-building-office-2"
                                icon-color="primary"
                            >
                                <x-slot name="heading">
                                    <div class="flex items-center gap-2">
                                        <span>🏢 Datos del Emisor</span>
                                        <x-filament::badge color="primary" size="sm">Quien Factura</x-filament::badge>
                                    </div>
                                </x-slot>

                                <div class="space-y-4">
                                    @if(isset($productosIA['factura']['emisor']['nombre']))
                                        <div>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Razón Social</span>
                                            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $productosIA['factura']['emisor']['nombre'] }}</p>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-4">
                                        @if(isset($productosIA['factura']['emisor']['nit']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">NIT</span>
                                                <p class="text-base font-semibold text-primary-600 dark:text-primary-400">{{ $productosIA['factura']['emisor']['nit'] }}</p>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['emisor']['regimen']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Régimen</span>
                                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $productosIA['factura']['emisor']['regimen'] }}</p>
                                            </div>
                                        @endif
                                    </div>

                                    @if(isset($productosIA['factura']['emisor']['direccion']))
                                        <div>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Dirección</span>
                                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $productosIA['factura']['emisor']['direccion'] }}</p>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-4">
                                        @if(isset($productosIA['factura']['emisor']['telefono']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Teléfono</span>
                                                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $productosIA['factura']['emisor']['telefono'] }}</p>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['emisor']['email']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Email</span>
                                                <p class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ $productosIA['factura']['emisor']['email'] }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </x-filament::section>
                        @endif

                        {{-- DATOS DEL CLIENTE --}}
                        @if(isset($productosIA['factura']['cliente']))
                            <x-filament::section
                                icon="heroicon-o-user"
                                icon-color="info"
                            >
                                <x-slot name="heading">
                                    <div class="flex items-center gap-2">
                                        <span>👤 Datos del Cliente</span>
                                        <x-filament::badge color="info" size="sm">Adquirente</x-filament::badge>
                                    </div>
                                </x-slot>

                                <div class="space-y-4">
                                    @if(isset($productosIA['factura']['cliente']['nombre']))
                                        <div>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Nombre / Razón Social</span>
                                            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $productosIA['factura']['cliente']['nombre'] }}</p>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-4">
                                        @if(isset($productosIA['factura']['cliente']['documento']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">
                                                    {{ $productosIA['factura']['cliente']['tipo_documento'] ?? 'Documento' }}
                                                </span>
                                                <p class="text-base font-semibold text-info-600 dark:text-info-400">{{ $productosIA['factura']['cliente']['documento'] }}</p>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['cliente']['tipo_documento']))
                                            <div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Tipo</span>
                                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $productosIA['factura']['cliente']['tipo_documento'] }}</p>
                                            </div>
                                        @endif
                                    </div>

                                    @if(isset($productosIA['factura']['cliente']['direccion']))
                                        <div>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Dirección</span>
                                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $productosIA['factura']['cliente']['direccion'] }}</p>
                                        </div>
                                    @endif
                                </div>
                            </x-filament::section>
                        @endif
                    </div>

                    {{-- DATOS DE LA FACTURA --}}
                    <x-filament::section
                        icon="heroicon-o-document-text"
                        icon-color="warning"
                    >
                        <x-slot name="heading">
                            <div class="flex items-center gap-2">
                                <span>📄 Datos de la Factura</span>
                                @if(isset($productosIA['factura']['numero']))
                                    <x-filament::badge color="warning" size="lg">
                                        {{ $productosIA['factura']['numero'] }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </x-slot>

                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                            @if(isset($productosIA['factura']['numero']))
                                <div class="p-3 rounded-lg bg-warning-50 dark:bg-warning-900/20 border border-warning-200 dark:border-warning-800">
                                    <span class="text-xs text-warning-600 dark:text-warning-400 uppercase font-medium tracking-wide">Número</span>
                                    <p class="text-xl font-bold text-warning-700 dark:text-warning-300">{{ $productosIA['factura']['numero'] }}</p>
                                </div>
                            @endif
                            @if(isset($productosIA['factura']['fecha_emision']))
                                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Fecha Emisión</span>
                                    <p class="text-base font-semibold text-gray-900 dark:text-white">{{ $productosIA['factura']['fecha_emision'] }}</p>
                                </div>
                            @endif
                            @if(isset($productosIA['factura']['fecha_vencimiento']))
                                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Fecha Vencimiento</span>
                                    <p class="text-base font-semibold text-gray-900 dark:text-white">{{ $productosIA['factura']['fecha_vencimiento'] }}</p>
                                </div>
                            @endif
                            @if(isset($productosIA['factura']['forma_pago']))
                                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Forma de Pago</span>
                                    <p class="text-base font-semibold text-gray-900 dark:text-white">{{ $productosIA['factura']['forma_pago'] }}</p>
                                </div>
                            @endif
                            @if(isset($productosIA['factura']['moneda']))
                                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium tracking-wide">Moneda</span>
                                    <p class="text-base font-semibold text-gray-900 dark:text-white">{{ $productosIA['factura']['moneda'] }}</p>
                                </div>
                            @endif
                        </div>
                    </x-filament::section>

                    {{-- PRODUCTOS --}}
                    @if(isset($productosIA['productos']) && count($productosIA['productos']) > 0)
                        <x-filament::section
                            icon="heroicon-o-shopping-cart"
                            icon-color="success"
                        >
                            <x-slot name="heading">
                                <div class="flex items-center gap-2">
                                    <span>📦 Productos</span>
                                    <x-filament::badge color="success" size="sm">
                                        {{ count($productosIA['productos']) }} item(s)
                                    </x-filament::badge>
                                </div>
                            </x-slot>

                            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="bg-gray-100 dark:bg-gray-800">
                                            <th class="px-3 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 w-16">#</th>
                                            <th class="px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-300 w-24">Código</th>
                                            <th class="px-3 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Descripción</th>
                                            <th class="px-3 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 w-16">U.M</th>
                                            <th class="px-3 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 w-16">Cant.</th>
                                            <th class="px-3 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Precio U.</th>
                                            <th class="px-6 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 border-l border-gray-300 dark:border-gray-600 min-w-[360px]" colspan="4">
                                                <div class="text-xs">IMPUESTOS</div>
                                                <div class="flex justify-between text-xs mt-1 px-2">
                                                    <span class="w-16 text-center">NOM.</span>
                                                    <span class="w-16 text-center">%/VAL</span>
                                                    <span class="w-20 text-center">MONTO</span>
                                                    <span class="w-20 text-center">INC</span>
                                                </div>
                                            </th>
                                            <th class="px-3 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 border-l border-gray-300 dark:border-gray-600">Dcto.</th>
                                            <th class="px-3 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach($productosIA['productos'] as $index => $producto)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                                <td class="px-3 py-3 text-center">
                                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-bold">
                                                        {{ $index + 1 }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-3 text-left font-mono text-xs text-gray-600 dark:text-gray-400">
                                                    {{ $producto['codigo'] ?? '-' }}
                                                </td>
                                                <td class="px-3 py-3 text-gray-700 dark:text-gray-300 font-medium">
                                                    {{ $producto['producto'] ?? '-' }}
                                                </td>
                                                <td class="px-3 py-3 text-center text-xs text-gray-600 dark:text-gray-400">
                                                    {{ $producto['unidad_medida'] ?? '-' }}
                                                </td>
                                                <td class="px-3 py-3 text-center">
                                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-success-100 dark:bg-success-900/30 text-success-700 dark:text-success-300 font-bold">
                                                        {{ $producto['cantidad'] ?? '-' }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-3 text-right font-mono text-gray-700 dark:text-gray-300">
                                                    ${{ number_format($producto['precio_unitario'] ?? 0, 2, ',', '.') }}
                                                </td>
                                                {{-- IMPUESTOS --}}
                                                <td class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 border-l border-gray-200 dark:border-gray-700 min-w-[360px]" colspan="4">
                                                    @php
                                                        $impuestosProducto = $producto['impuestos'] ?? [];
                                                        $ivaImpuesto = collect($impuestosProducto)->firstWhere('nombre', 'IVA');
                                                        $incImpuesto = collect($impuestosProducto)->firstWhere('nombre', 'INC');
                                                        // Si no hay array de impuestos, usar campos legacy
                                                        if (empty($impuestosProducto) && isset($producto['iva'])) {
                                                            $ivaImpuesto = ['nombre' => 'IVA', 'porcentaje' => 19, 'monto' => $producto['iva']];
                                                        }
                                                    @endphp
                                                    <div class="flex justify-between items-center text-xs px-2">
                                                        {{-- NOM --}}
                                                        <span class="font-semibold text-gray-700 dark:text-gray-300 w-16 text-center">
                                                            {{ $ivaImpuesto['nombre'] ?? '-' }}
                                                        </span>
                                                        {{-- %/VAL --}}
                                                        <span class="font-semibold text-gray-700 dark:text-gray-300 w-16 text-center">
                                                            @if(isset($ivaImpuesto['porcentaje']))
                                                                {{ $ivaImpuesto['porcentaje'] }}%
                                                            @else
                                                                -
                                                            @endif
                                                        </span>
                                                        {{-- MONTO --}}
                                                        <span class="font-semibold text-gray-700 dark:text-gray-300 font-mono w-20 text-center">
                                                            @if(isset($ivaImpuesto['monto']))
                                                                ${{ number_format($ivaImpuesto['monto'], 2, ',', '.') }}
                                                            @else
                                                                -
                                                            @endif
                                                        </span>
                                                        {{-- INC --}}
                                                        <span class="font-semibold text-gray-700 dark:text-gray-300 font-mono w-20 text-center">
                                                            @if(isset($incImpuesto['monto']))
                                                                ${{ number_format($incImpuesto['monto'], 2, ',', '.') }}
                                                            @elseif(isset($producto['inc']))
                                                                ${{ number_format($producto['inc'], 2, ',', '.') }}
                                                            @else
                                                                -
                                                            @endif
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-3 text-right font-mono text-red-600 dark:text-red-400 border-l border-gray-200 dark:border-gray-700">
                                                    @if(($producto['descuento'] ?? 0) > 0)
                                                        -${{ number_format($producto['descuento'], 2, ',', '.') }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-3 text-right font-mono font-bold text-gray-900 dark:text-white">
                                                    ${{ number_format($producto['subtotal'] ?? 0, 2, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-filament::section>
                    @endif

                    {{-- TOTALES --}}
                    @if(isset($productosIA['factura']['totales']))
                        <x-filament::section
                            icon="heroicon-o-calculator"
                            icon-color="success"
                        >
                            <x-slot name="heading">
                                <div class="flex items-center gap-2">
                                    <span>💰 Totales</span>
                                </div>
                            </x-slot>

                            <div class="flex justify-end">
                                <div class="w-full md:w-2/3 lg:w-1/2">
                                    <div class="space-y-3 p-6 bg-gradient-to-br from-success-50 to-success-100 dark:from-success-900/20 dark:to-success-800/20 rounded-xl border-2 border-success-200 dark:border-success-800">
                                        @if(isset($productosIA['factura']['totales']['subtotal']))
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">Subtotal:</span>
                                                <span class="font-mono text-lg font-semibold text-gray-900 dark:text-white">${{ number_format($productosIA['factura']['totales']['subtotal'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['totales']['descuento']) && $productosIA['factura']['totales']['descuento'] > 0)
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">Descuento:</span>
                                                <span class="font-mono text-lg font-semibold text-red-600 dark:text-red-400">-${{ number_format($productosIA['factura']['totales']['descuento'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['totales']['base_gravable']))
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">Base Gravable:</span>
                                                <span class="font-mono text-lg font-semibold text-gray-900 dark:text-white">${{ number_format($productosIA['factura']['totales']['base_gravable'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['totales']['iva']))
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">IVA (19%):</span>
                                                <span class="font-mono text-lg font-semibold text-gray-900 dark:text-white">${{ number_format($productosIA['factura']['totales']['iva'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['totales']['otros_impuestos']) && $productosIA['factura']['totales']['otros_impuestos'] > 0)
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">Otros Impuestos:</span>
                                                <span class="font-mono text-lg font-semibold text-gray-900 dark:text-white">${{ number_format($productosIA['factura']['totales']['otros_impuestos'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if(isset($productosIA['factura']['totales']['propina']) && $productosIA['factura']['totales']['propina'] > 0)
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-600 dark:text-gray-400 font-medium">🎁 Servicio Voluntario:</span>
                                                <span class="font-mono text-lg font-semibold text-purple-600 dark:text-purple-400">${{ number_format($productosIA['factura']['totales']['propina'], 2, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        <div class="flex justify-between items-center pt-4 mt-4 border-t-2 border-success-300 dark:border-success-700">
                                            <span class="text-xl font-bold text-success-700 dark:text-success-300">TOTAL A PAGAR:</span>
                                            <span class="text-2xl font-mono font-bold text-success-700 dark:text-success-300">${{ number_format($productosIA['factura']['totales']['total'] ?? 0, 2, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-filament::section>
                    @endif

                    {{-- INFORMACIÓN DEL QR / CUFE --}}
                    @if(isset($productosIA['qr_data']) && !empty(array_filter($productosIA['qr_data'])))
                        <x-filament::section
                            icon="heroicon-o-qr-code"
                            icon-color="gray"
                            collapsible
                        >
                            <x-slot name="heading">
                                <div class="flex items-center gap-2">
                                    <span>📱 Datos del Código QR / CUFE</span>
                                    <x-filament::badge color="gray" size="sm">DIAN</x-filament::badge>
                                </div>
                            </x-slot>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @php
                                    $qrLabels = [
                                        'NumFac' => ['label' => 'Número Factura', 'icon' => '📄', 'important' => true],
                                        'FecFac' => ['label' => 'Fecha Factura', 'icon' => '📅', 'important' => false],
                                        'HorFac' => ['label' => 'Hora Factura', 'icon' => '🕐', 'important' => false],
                                        'NitFac' => ['label' => 'NIT Facturador', 'icon' => '🏢', 'important' => true],
                                        'DocAdq' => ['label' => 'Doc. Adquirente', 'icon' => '👤', 'important' => true],
                                        'ValFac' => ['label' => 'Valor Base', 'icon' => '💰', 'important' => false],
                                        'ValIva' => ['label' => 'Valor IVA', 'icon' => '📊', 'important' => false],
                                        'ValOtroIm' => ['label' => 'Otros Impuestos', 'icon' => '📋', 'important' => false],
                                        'ValTolFac' => ['label' => 'Valor Total', 'icon' => '💵', 'important' => true],
                                        'CUFE' => ['label' => 'CUFE', 'icon' => '🔐', 'important' => true],
                                        'url_validacion' => ['label' => 'URL Validación', 'icon' => '🔗', 'important' => false],
                                    ];
                                @endphp

                                @foreach($productosIA['qr_data'] as $key => $value)
                                    @if(!empty($value) && isset($qrLabels[$key]))
                                        @php
                                            $info = $qrLabels[$key];
                                            $isMonetary = in_array($key, ['ValFac', 'ValIva', 'ValOtroIm', 'ValTolFac']);
                                            $isCufe = $key === 'CUFE';
                                            $isUrl = $key === 'url_validacion';
                                        @endphp
                                        <div class="p-3 rounded-lg border 
                                            @if($info['important']) 
                                                border-primary-300 dark:border-primary-700 bg-primary-50 dark:bg-primary-900/20
                                            @else
                                                border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800
                                            @endif
                                            @if($isCufe) col-span-full @endif
                                        ">
                                            <div class="flex items-center gap-2">
                                                <span>{{ $info['icon'] }}</span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 uppercase font-medium">{{ $info['label'] }}</span>
                                            </div>
                                            <p class="mt-1 break-all 
                                                @if($info['important']) 
                                                    text-base font-bold text-primary-700 dark:text-primary-300
                                                @else
                                                    text-sm font-medium text-gray-900 dark:text-white
                                                @endif
                                                @if($isCufe) font-mono text-xs @endif
                                            ">
                                                @if($isMonetary && is_numeric($value))
                                                    ${{ number_format((float)$value, 2, ',', '.') }}
                                                @elseif($isUrl)
                                                    <a href="{{ $value }}" target="_blank" class="text-primary-600 hover:underline">
                                                        {{ Str::limit($value, 60) }}
                                                    </a>
                                                @else
                                                    {{ $value }}
                                                @endif
                                            </p>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            {{-- Botón de validación DIAN --}}
                            @if(isset($productosIA['qr_data']['url_validacion']) && !empty($productosIA['qr_data']['url_validacion']))
                                <div class="mt-4 flex gap-2">
                                    <a href="{{ $productosIA['qr_data']['url_validacion'] }}" 
                                       target="_blank" 
                                       class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors">
                                        <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                                        Validar Factura en la DIAN
                                    </a>
                                </div>
                            @elseif(isset($productosIA['qr_data']['CUFE']) && !empty($productosIA['qr_data']['CUFE']))
                                <div class="mt-4 flex gap-2">
                                    <a href="https://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey={{ $productosIA['qr_data']['CUFE'] }}" 
                                       target="_blank" 
                                       class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors">
                                        <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                                        Validar Factura en la DIAN
                                    </a>
                                </div>
                            @endif
                        </x-filament::section>
                    @endif

                    {{-- JSON Crudo (colapsable) --}}
                    <x-filament::section
                        icon="heroicon-o-code-bracket"
                        icon-color="gray"
                        collapsible
                        collapsed
                    >
                        <x-slot name="heading">
                            Respuesta JSON de OpenAI (Debug)
                        </x-slot>
                        <div class="p-4 rounded-lg overflow-x-auto">
                            <pre class="text-xs text-green-400 font-mono">{{ json_encode($productosIA, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </x-filament::section>
                </div>
            @elseif($aiError)
                {{-- Mostrar error de IA --}}
                <x-filament::section
                    icon="heroicon-o-exclamation-triangle"
                    icon-color="danger"
                >
                    <x-slot name="heading">
                        Error al procesar con IA
                    </x-slot>
                    <div class="p-4 bg-danger-50 dark:bg-danger-900/20 rounded-lg border border-danger-200 dark:border-danger-800">
                        <p class="text-sm text-danger-700 dark:text-danger-300">
                            <strong>Error:</strong> {{ $aiError }}
                        </p>
                    </div>
                    <div class="mt-4">
                        <x-filament::button
                            wire:click="extraerProductosConIA"
                            wire:loading.attr="disabled"
                            wire:target="extraerProductosConIA"
                            color="warning"
                            icon="heroicon-o-arrow-path"
                        >
                            <span wire:loading.remove wire:target="extraerProductosConIA">
                                Reintentar
                            </span>
                            <span wire:loading wire:target="extraerProductosConIA">
                                Procesando...
                            </span>
                        </x-filament::button>
                    </div>
                </x-filament::section>
            @endif
        @else
            {{-- Estado vacío --}}
            @if(!$isProcessing && !$isProcessingAI)
                <x-filament::section>
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <div class="p-4 rounded-full bg-gray-100 dark:bg-gray-800 mb-4">
                            <x-heroicon-o-document-arrow-up class="w-12 h-12 text-gray-400 dark:text-gray-500" />
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                            No hay PDF cargado
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm">
                            Sube un archivo PDF de factura electrónica. La IA extraerá automáticamente 
                            todos los datos de la factura. Máximo 10MB.
                        </p>
                    </div>
                </x-filament::section>
            @endif
        @endif
    </div>

    {{-- Script para copiar al portapapeles --}}
    @push('scripts')
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('copy-to-clipboard', (event) => {
                    if (navigator.clipboard && event.content) {
                        navigator.clipboard.writeText(event.content).then(() => {
                            console.log('Texto copiado al portapapeles');
                        }).catch(err => {
                            console.error('Error al copiar:', err);
                        });
                    }
                });
            });
        </script>
    @endpush
</x-filament-panels::page>
