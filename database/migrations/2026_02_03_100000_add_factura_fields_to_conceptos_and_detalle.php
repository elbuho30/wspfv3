<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conceptos', function (Blueprint $table) {
            $table->foreignId('factura_id')->nullable()->after('cliente_id')->constrained('facturas')->nullOnDelete();
        });

        Schema::table('detalle_factura', function (Blueprint $table) {
            $table->string('cuenta_contable', 20)->nullable()->after('iva');
            $table->foreignId('concepto_id')->nullable()->after('cuenta_contable')->constrained('conceptos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conceptos', function (Blueprint $table) {
            $table->dropForeign(['factura_id']);
            $table->dropColumn('factura_id');
        });

        Schema::table('detalle_factura', function (Blueprint $table) {
            $table->dropForeign(['concepto_id']);
            $table->dropColumn(['cuenta_contable', 'concepto_id']);
        });
    }
};

