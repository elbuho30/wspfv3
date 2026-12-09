<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Formulario de selección de cliente --}}
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        {{-- Tabla de facturas del cliente --}}
        @if($cliente_id && count($datosFacturas) > 0)
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-document-text class="w-5 h-5" />
                        Facturas de {{ $this->getClienteNombre() }}
                    </div>
                </x-slot>
                <x-slot name="description">
                    Selecciona las facturas para calcular el cruce contable
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-100 dark:bg-gray-800">
                                <th class="p-3 text-left font-semibold">Seleccionar</th>
                                <th class="p-3 text-left font-semibold">N° Factura</th>
                                <th class="p-3 text-left font-semibold">Fecha</th>
                                <th class="p-3 text-left font-semibold">Proveedor</th>
                                <th class="p-3 text-right font-semibold">Subtotal</th>
                                <th class="p-3 text-right font-semibold">IVA</th>
                                <th class="p-3 text-right font-semibold">INC</th>
                                <th class="p-3 text-right font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($datosFacturas as $factura)
                                <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors {{ in_array($factura['id'], $facturasSeleccionadas) ? 'bg-primary-50 dark:bg-primary-900/20' : '' }}">
                                    <td class="p-3">
                                        <input 
                                            type="checkbox" 
                                            wire:click="toggleFactura({{ $factura['id'] }})"
                                            {{ in_array($factura['id'], $facturasSeleccionadas) ? 'checked' : '' }}
                                            class="w-5 h-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer"
                                        />
                                    </td>
                                    <td class="p-3 font-mono font-bold text-primary-600 dark:text-primary-400">
                                        {{ $factura['numero'] }}
                                    </td>
                                    <td class="p-3">{{ $factura['fecha'] }}</td>
                                    <td class="p-3">{{ Str::limit($factura['proveedor'], 30) }}</td>
                                    <td class="p-3 text-right font-mono">${{ number_format($factura['valor_base'], 2, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono text-warning-600 dark:text-warning-400">${{ number_format($factura['valor_iva'], 2, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono text-info-600 dark:text-info-400">${{ number_format($factura['otros_impuestos'], 2, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono font-bold text-success-600 dark:text-success-400">${{ number_format($factura['valor_total'], 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @elseif($cliente_id && count($datosFacturas) === 0)
            <x-filament::section>
                <div class="text-center py-8 text-gray-500">
                    <x-heroicon-o-document class="w-12 h-12 mx-auto mb-3 opacity-50" />
                    <p>Este cliente no tiene facturas registradas</p>
                </div>
            </x-filament::section>
        @endif

        {{-- Resumen del Cruce Contable --}}
        @if(!empty($resumenCruce))
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Conceptos con cuentas contables --}}
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-tag class="w-5 h-5 text-success-500" />
                            Conceptos (Productos)
                        </div>
                    </x-slot>

                    <div class="space-y-3">
                        @foreach($resumenCruce['conceptos'] as $concepto)
                            <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-sm">{{ Str::limit($concepto['producto'], 50) }}</p>
                                        @if($concepto['es_servicio_voluntario'] ?? false)
                                            <span class="px-2 py-0.5 text-xs font-medium bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 rounded-full">
                                                Serv. Voluntario
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        Cuenta: 
                                        <span class="font-mono {{ $concepto['cuenta_contable'] === 'Sin configurar' ? 'text-danger-500' : 'text-success-600 dark:text-success-400' }}">
                                            {{ $concepto['cuenta_contable'] }}
                                        </span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono font-bold">${{ number_format($concepto['subtotal'], 2, ',', '.') }}</p>
                                    <p class="text-xs text-gray-500">IVA: ${{ number_format($concepto['iva'], 2, ',', '.') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>

                {{-- Impuestos y Total --}}
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-receipt-percent class="w-5 h-5 text-warning-500" />
                            Impuestos y Cruce
                        </div>
                    </x-slot>

                    <div class="space-y-4">
                        {{-- IVA --}}
                        <div class="flex justify-between items-center p-4 bg-warning-50 dark:bg-warning-900/20 rounded-lg border border-warning-200 dark:border-warning-800">
                            <div class="flex-1">
                                <p class="font-bold text-warning-700 dark:text-warning-300">IVA</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-sm text-gray-500">Cuenta:</span>
                                    @if($resumenCruce['impuestos']['iva']['cuenta_configurada'])
                                        <span class="font-mono font-medium text-success-600 dark:text-success-400">
                                            {{ $resumenCruce['impuestos']['iva']['cuenta_configurada'] }}
                                        </span>
                                    @else
                                        <input 
                                            type="text" 
                                            wire:model.live.debounce.500ms="cuentaIvaManual"
                                            wire:change="actualizarCuentaIva($event.target.value)"
                                            placeholder="Ingrese cuenta"
                                            class="w-28 px-2 py-1 text-sm font-mono border border-warning-300 dark:border-warning-600 rounded bg-white dark:bg-gray-900 focus:ring-2 focus:ring-warning-500 {{ empty($cuentaIvaManual) ? 'border-red-400' : 'border-success-400' }}"
                                        />
                                        @if(empty($cuentaIvaManual))
                                            <span class="text-xs text-red-500">Sin configurar</span>
                                        @endif
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-sm text-gray-500">Concepto:</span>
                                    <span class="px-2 py-0.5 text-xs font-medium bg-warning-100 dark:bg-warning-900/40 text-warning-700 dark:text-warning-300 rounded">
                                        CTA IVA
                                    </span>
                                </div>
                            </div>
                            <p class="font-mono font-bold text-lg text-warning-700 dark:text-warning-300">
                                ${{ number_format($resumenCruce['impuestos']['iva']['valor'], 2, ',', '.') }}
                            </p>
                        </div>

                        {{-- INC --}}
                        <div class="flex justify-between items-center p-4 bg-info-50 dark:bg-info-900/20 rounded-lg border border-info-200 dark:border-info-800">
                            <div class="flex-1">
                                <p class="font-bold text-info-700 dark:text-info-300">INC</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-sm text-gray-500">Cuenta:</span>
                                    @if($resumenCruce['impuestos']['inc']['cuenta_configurada'])
                                        <span class="font-mono font-medium text-success-600 dark:text-success-400">
                                            {{ $resumenCruce['impuestos']['inc']['cuenta_configurada'] }}
                                        </span>
                                    @else
                                        <input 
                                            type="text" 
                                            wire:model.live.debounce.500ms="cuentaIncManual"
                                            wire:change="actualizarCuentaInc($event.target.value)"
                                            placeholder="Ingrese cuenta"
                                            class="w-28 px-2 py-1 text-sm font-mono border border-info-300 dark:border-info-600 rounded bg-white dark:bg-gray-900 focus:ring-2 focus:ring-info-500 {{ empty($cuentaIncManual) ? 'border-red-400' : 'border-success-400' }}"
                                        />
                                        @if(empty($cuentaIncManual))
                                            <span class="text-xs text-red-500">Sin configurar</span>
                                        @endif
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-sm text-gray-500">Concepto:</span>
                                    <span class="px-2 py-0.5 text-xs font-medium bg-info-100 dark:bg-info-900/40 text-info-700 dark:text-info-300 rounded">
                                        CTA INC
                                    </span>
                                </div>
                            </div>
                            <p class="font-mono font-bold text-lg text-info-700 dark:text-info-300">
                                ${{ number_format($resumenCruce['impuestos']['inc']['valor'], 2, ',', '.') }}
                            </p>
                        </div>

                        {{-- PROPINA / Servicio Voluntario --}}
                        @php
                            $prop = $resumenCruce['impuestos']['propina'] ?? [];
                            $valorProp = (float) ($prop['valor'] ?? 0);
                            $mostrarBloquePropina = $valorProp > 0.009 || ($prop['mostrar_entrada_manual'] ?? false);
                        @endphp
                        @if($mostrarBloquePropina)
                            <div class="flex flex-col gap-3 p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-800">
                                <div class="flex justify-between items-center">
                                    <div class="flex-1">
                                        <p class="font-bold text-purple-700 dark:text-purple-300">PROPINA / SERV. VOLUNTARIO</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-sm text-gray-500">Cuenta:</span>
                                            @if($prop['cuenta_configurada'] ?? null)
                                                <span class="font-mono font-medium text-success-600 dark:text-success-400">
                                                    {{ $prop['cuenta_configurada'] }}
                                                </span>
                                            @else
                                                <input 
                                                    type="text" 
                                                    wire:model.live.debounce.500ms="cuentaPropinaManual"
                                                    wire:change="actualizarCuentaPropina($event.target.value)"
                                                    placeholder="Ingrese cuenta"
                                                    class="w-28 px-2 py-1 text-sm font-mono border border-purple-300 dark:border-purple-600 rounded bg-white dark:bg-gray-900 focus:ring-2 focus:ring-purple-500 {{ empty($cuentaPropinaManual) ? 'border-red-400' : 'border-success-400' }}"
                                                />
                                                @if(empty($cuentaPropinaManual))
                                                    <span class="text-xs text-red-500">Sin configurar</span>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-sm text-gray-500">Concepto:</span>
                                            <span class="px-2 py-0.5 text-xs font-medium bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 rounded">
                                                PROPINA
                                            </span>
                                        </div>
                                    </div>
                                    <p class="font-mono font-bold text-lg text-purple-700 dark:text-purple-300">
                                        ${{ number_format($valorProp, 2, ',', '.') }}
                                    </p>
                                </div>
                                @if($prop['mostrar_entrada_manual'] ?? false)
                                    <div class="pt-2 border-t border-purple-200 dark:border-purple-700">
                                        <p class="text-xs text-purple-800 dark:text-purple-200 mb-2">
                                            La factura indica servicio voluntario o propina pero no hay monto en líneas ni en totales. Ingresa el valor si aplica.
                                        </p>
                                        <div class="flex items-center gap-2 justify-end">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">Valor propina</span>
                                            <input 
                                                type="text"
                                                inputmode="decimal"
                                                wire:model.live.debounce.300ms="valorPropinaManual"
                                                x-on:input="$event.target.value = $event.target.value.replace(/[^0-9.,]/g, '')"
                                                placeholder="Ej: 5000,00"
                                                class="w-36 px-2 py-1.5 text-right font-mono text-sm border border-purple-300 dark:border-purple-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-purple-500"
                                            />
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Cuenta Cruce / Total Débitos --}}
                        <div class="flex justify-between items-center p-4 bg-primary-100 dark:bg-primary-900/30 rounded-lg border-2 border-primary-300 dark:border-primary-700">
                            <div>
                                <p class="font-bold text-primary-700 dark:text-primary-300 text-lg">TOTAL DÉBITOS</p>
                                <p class="text-sm text-gray-500">Total a contabilizar</p>
                            </div>
                            <p class="font-mono font-bold text-2xl text-primary-700 dark:text-primary-300">
                                ${{ number_format($resumenCruce['cuenta_cruce'], 2, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </x-filament::section>
            </div>

            {{-- Sección de Contrapartidas (Créditos) --}}
            @if(count($contrapartidas) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-scale class="w-5 h-5 text-success-500" />
                            Contrapartidas (Créditos)
                        </div>
                    </x-slot>
                    <x-slot name="description">
                        Selecciona las cuentas crédito e ingresa los valores para el cruce
                    </x-slot>

                    <div class="space-y-4">
                        {{-- Tabla de contrapartidas con checkboxes --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-gray-100 dark:bg-gray-800">
                                        <th class="p-3 text-left font-semibold w-16">Seleccionar</th>
                                        <th class="p-3 text-left font-semibold">Descripción</th>
                                        <th class="p-3 text-left font-semibold">Cuenta Contable</th>
                                        <th class="p-3 text-right font-semibold w-44">Valor Crédito</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($contrapartidas as $contrapartida)
                                        @php
                                            $isSelected = in_array($contrapartida['id'], $contrapartidasSeleccionadas);
                                        @endphp
                                        <tr class="border-b border-k-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors {{ $isSelected ? 'bg-success-50 dark:bg-success-900/20' : '' }}">
                                            <td class="p-3">
                                                <input 
                                                    type="checkbox" 
                                                    wire:click="toggleContrapartida({{ $contrapartida['id'] }})"
                                                    {{ $isSelected ? 'checked' : '' }}
                                                    class="w-5 h-5 rounded border-gray-300 text-success-600 focus:ring-success-500 cursor-pointer"
                                                />
                                            </td>
                                            <td class="p-3 font-medium">
                                                {{ $contrapartida['descripcion'] }}
                                            </td>
                                            <td class="p-3">
                                                <span class="font-mono text-success-600 dark:text-success-400 bg-success-100 dark:bg-success-900/30 px-2 py-1 rounded">
                                                    {{ $contrapartida['cuenta_contable'] }}
                                                </span>
                                            </td>
                                            <td class="p-3">
                                                @if($isSelected)
                                                    <input 
                                                        type="text" 
                                                        inputmode="decimal"
                                                        wire:model.live.debounce.300ms="valoresContrapartidas.{{ $contrapartida['id'] }}"
                                                        x-data
                                                        x-on:input="$event.target.value = $event.target.value.replace(/[^0-9.,]/g, '')"
                                                        class="w-full px-3 py-2 text-right font-mono text-sm border border-success-300 dark:border-success-600 rounded-lg bg-white dark:bg-gray-900 focus:ring-2 focus:ring-success-500"
                                                        placeholder="Ej: 275224,02"
                                                    />
                                                @else
                                                    <span class="text-gray-400 text-right block font-mono">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Resumen del Balance --}}
                        <div class="mt-6 space-y-3">
                            {{-- Total Créditos --}}
                            <div class="flex justify-between items-center p-4 bg-success-50 dark:bg-success-900/20 rounded-lg border border-success-200 dark:border-success-800">
                                <div>
                                    <p class="font-bold text-success-700 dark:text-success-300">TOTAL CRÉDITOS</p>
                                    <p class="text-sm text-gray-500">Suma de contrapartidas</p>
                                </div>
                                <p class="font-mono font-bold text-xl text-success-700 dark:text-success-300">
                                    ${{ number_format($totalCreditos, 2, ',', '.') }}
                                </p>
                            </div>

                            {{-- Balance Final --}}
                            @php
                                $estadoBalance = $this->getEstadoBalance();
                            @endphp
                            <div class="flex justify-between items-center p-4 rounded-lg border-2 
                                @if($estadoBalance === 'cuadrado') 
                                    bg-green-100 dark:bg-green-900/30 border-green-400 dark:border-green-600
                                @elseif($estadoBalance === 'falta_credito')
                                    bg-red-100 dark:bg-red-900/30 border-red-400 dark:border-red-600
                                @else
                                    bg-orange-100 dark:bg-orange-900/30 border-orange-400 dark:border-orange-600
                                @endif
                            ">
                                <div>
                                    <p class="font-bold text-lg
                                        @if($estadoBalance === 'cuadrado') text-green-700 dark:text-green-300
                                        @elseif($estadoBalance === 'falta_credito') text-red-700 dark:text-red-300
                                        @else text-orange-700 dark:text-orange-300
                                        @endif
                                    ">
                                        @if($estadoBalance === 'cuadrado')
                                            ✓ CRUCE CUADRADO
                                        @elseif($estadoBalance === 'falta_credito')
                                            ⚠ FALTA CRÉDITO
                                        @else
                                            ⚠ EXCESO DE CRÉDITO
                                        @endif
                                    </p>
                                    <p class="text-sm text-gray-500">Débitos - Créditos = Balance</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono font-bold text-2xl
                                        @if($estadoBalance === 'cuadrado') text-green-700 dark:text-green-300
                                        @elseif($estadoBalance === 'falta_credito') text-red-700 dark:text-red-300
                                        @else text-orange-700 dark:text-orange-300
                                        @endif
                                    ">
                                        ${{ number_format(abs($balance), 2, ',', '.') }}
                                    </p>
                                    @if($estadoBalance === 'cuadrado')
                                        <p class="text-xs text-green-600 dark:text-green-400">¡El cruce está correcto!</p>
                                    @elseif($estadoBalance === 'falta_credito')
                                        <p class="text-xs text-red-600 dark:text-red-400">Faltan ${{ number_format($balance, 2, ',', '.') }} en créditos</p>
                                    @else
                                        <p class="text-xs text-orange-600 dark:text-orange-400">Sobran ${{ number_format(abs($balance), 2, ',', '.') }} en créditos</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Botón Exportar Excel --}}
                            @if($estadoBalance === 'cuadrado')
                                <div class="flex justify-center mt-4">
                                    <x-filament::button
                                        wire:click="exportarExcel"
                                        icon="heroicon-o-arrow-down-tray"
                                        color="success"
                                        size="lg"
                                    >
                                        📊 Exportar a Excel
                                    </x-filament::button>
                                </div>
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            @elseif($cliente_id)
                <x-filament::section>
                    <div class="text-center py-6 text-gray-500">
                        <x-heroicon-o-scale class="w-12 h-12 mx-auto mb-3 opacity-50" />
                        <p class="font-medium">No hay contrapartidas configuradas para este cliente</p>
                        <p class="text-sm mt-1">Configura las contrapartidas en el menú "Configuración Contable → Contrapartidas"</p>
                    </div>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>


