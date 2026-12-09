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
        Schema::create('contrapartidas', function (Blueprint $table) {
            $table->id();
            $table->string('descripcion', 50)->comment('Nombre de la contrapartida');
            $table->string('cuenta_contable', 20)->comment('Cuenta contable asociada (crédito)');
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->decimal('porcentaje', 5, 2)->default(0)->comment('Porcentaje aplicable');
            $table->boolean('estado')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contrapartidas');
    }
};
