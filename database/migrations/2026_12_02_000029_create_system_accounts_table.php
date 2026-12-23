<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// МАБ · Хэрэглэгчийн бүртгэл: мэдээллийн систем бүрийн хэрэглэгчийн данс. Нууц үг хадгалахгүй.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_category_id')->constrained('repair_categories')->cascadeOnDelete(); // систем
            $table->string('organization')->nullable();   // Байгууллага
            $table->string('department')->nullable();     // Алба, нэгж
            $table->string('username');                   // Хэрэглэгчийн нэр
            $table->string('role')->nullable();           // Эрхийн зохицуулалт
            $table->string('full_name')->nullable();      // Нэр
            $table->string('email')->nullable();          // Имэйл
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['repair_category_id', 'username']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_accounts');
    }
};
