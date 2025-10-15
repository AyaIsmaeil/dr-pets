<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['nurse', 'physio']);
            $table->unsignedBigInteger('certificate_file_id');
            $table->decimal('service_cost', 10, 2);
            $table->string('bank_account');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_providers');
    }
};
