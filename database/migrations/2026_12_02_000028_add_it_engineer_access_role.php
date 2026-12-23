<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Хөрөнгийн бүртгэлийг МТТ-ийн Системийн админ, Мэдээлэл технологи хариуцсан инженер хөтөлнө
    public function up(): void
    {
        DB::table('positions')->where('name', 'Мэдээлэл технологи хариуцсан инженер')->whereNull('access_role')->update(['access_role' => 'it']);
    }

    public function down(): void
    {
        DB::table('positions')->where('access_role', 'it')->update(['access_role' => null]);
    }
};
