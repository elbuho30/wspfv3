<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique()->comment('Número de factura (NumFac del QR)');
            $table->date('fecha_emision')->nullable()->comment('Fecha de emisión (FecFac del QR)');
            $table->time('hora_emision')->nullable()->comment('Hora de emisión (HorFac del QR)');
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('valor_base', 15, 2)->default(0)->comment('Valor sin IVA (ValFac del QR)');
            $table->decimal('valor_iva', 15, 2)->default(0)->comment('Valor IVA (ValIva del QR)');
            $table->decimal('otros_impuestos', 15, 2)->default(0)->comment('Otros impuestos (ValOtroIm del QR)');
            $table->decimal('valor_total', 15, 2)->default(0)->comment('Valor total (ValTolFac del QR)');
            $table->string('cufe', 150)->nullable()->unique()->comment('Código Único de Factura Electrónica');
            $table->text('url_validacion')->nullable()->comment('URL de validación DIAN');
            $table->string('nit_facturador', 20)->comment('NIT del facturador (NitFac del QR)');
            $table->string('doc_adquirente', 20)->nullable()->comment('Documento del adquirente (DocAdq del QR)');
            $table->string('forma_pago')->nullable();
            $table->string('moneda', 10)->default('COP');
            $table->json('productos')->nullable()->comment('JSON con los productos de la factura');
            $table->json('datos_completos')->nullable()->comment('JSON con todos los datos extraídos');
            $table->string('archivo_pdf')->nullable()->comment('Ruta del archivo PDF original');
            
            // Relaciones
            $table->foreignId('proveedor_id')->nullable()->constrained('provedores')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            
            $table->boolean('estado')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
