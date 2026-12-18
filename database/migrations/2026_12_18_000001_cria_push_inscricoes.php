<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notificações no celular (Web Push): cada aparelho em que a pessoa ativou as
 * notificações. O navegador entrega o endereço (endpoint) e as chaves para cifrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500)->unique();
            $table->string('chave_p256dh', 255);
            $table->string('chave_auth', 255);
            $table->string('aparelho', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_inscricoes');
    }
};
