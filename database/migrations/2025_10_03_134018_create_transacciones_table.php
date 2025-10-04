<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_emisor_id')->constrained('usuarios')->onDelete('cascade');
            $table->foreignId('usuario_receptor_id')->constrained('usuarios')->onDelete('cascade');
            $table->decimal('monto', 15, 2);
            $table->timestamps();
        });

        if (!app()->environment('testing')) {
            DB::statement('ALTER TABLE transacciones ADD CONSTRAINT monto_positivo CHECK (monto > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transacciones');
    }
};
