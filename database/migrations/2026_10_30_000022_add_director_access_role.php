<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Камерын бичлэг шүүх хүсэлтийг зөвхөн Гүйцэтгэх захирал зөвшөөрнө
    public function up(): void
    {
        DB::table('positions')->where('name', 'Гүйцэтгэх захирал')->whereNull('access_role')->update(['access_role' => 'director']);
    }

    public function down(): void
    {
        DB::table('positions')->where('access_role', 'director')->update(['access_role' => null]);
    }
};
