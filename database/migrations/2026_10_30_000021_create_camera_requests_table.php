<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // МАБ · Хяналтын камерын бичлэг шүүх хүсэлт
        Schema::create('camera_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            // 1–2. Хүсэлт гаргасан нэгж, ажилтан, огноо (нэгжийг илгээх үеийнхээр хадгална)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('department')->nullable();
            // 3. Байршил, камерын дугаар
            $table->string('location');
            $table->string('camera_no')->nullable();
            // 4. Бичлэгийн огноо, цагийн интервал
            $table->dateTime('footage_from');
            $table->dateTime('footage_to');
            // 5. Үндэслэл, зорилго
            $table->text('purpose');
            // 6. Хүсэж буй мэдээлэл
            $table->boolean('wants_copy')->default(false);
            $table->boolean('wants_review')->default(false);
            $table->string('status', 20)->index();
            // 7–8. Шийдвэр, зөвшөөрөл олгосон албан тушаалтан
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            // 9–10. Бичлэг шүүсэн ажилтан, гүйцэтгэлийн тэмдэглэл, огноо
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('executed_on')->nullable();
            $table->text('execution_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_requests');
    }
};
