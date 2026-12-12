<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')
                ->constrained('opds')
                ->restrictOnDelete();
            $table->string('kode_tiket', 50)->unique();
            $table->string('judul');
            $table->text('uraian');
            $table->string('status', 20)->default('Baru');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};