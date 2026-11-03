<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Камерын байрлал (барилгын гадна/дотор) ба давхар; камерын дугаараар config/cameras.php-оос бөглөнө
        Schema::table('camera_requests', function (Blueprint $table) {
            $table->string('placement', 10)->nullable()->after('department');
            $table->string('floor', 50)->nullable()->after('placement');
        });
    }

    public function down(): void
    {
        Schema::table('camera_requests', function (Blueprint $table) {
            $table->dropColumn(['placement', 'floor']);
        });
    }
};
