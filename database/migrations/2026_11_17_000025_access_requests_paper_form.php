<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «Мэдээллийн системд хандах эрхийн маягт» (Хавсралт 1, батлагдсан хэвлэмэл хувилбар)-ын дагуу:
 * хүсэлтийн 3 төрөл, хандах эрхийн 3 түвшин + «Бусад (тайлбар)».
 */
return new class extends Migration
{
    private const LEVELS = [
        'Ерөнхий' => 'Ерөнхий хэрэглэгч',
        'Админ' => 'Админ хэрэглэгч',
        'Хязгаарлагдмал' => 'Хязгаарлагдмал эрхтэй хэрэглэгч',
    ];

    private const KINDS = [
        'Шинэ' => 'Шинэ хэрэглэгч үүсгэх',
        'Өөрчлөх' => 'Хандах эрхийг өөрчлөх',
        'Цуцлах' => 'Хэрэглэгчийг, хандах эрхийг устгах',
    ];

    public function up(): void
    {
        // 2. Хандах эрхийн түвшин «Бусад (тайлбар)»
        Schema::table('access_requests', fn (Blueprint $t) => $t->string('access_other')->nullable()->after('access_type_id'));

        foreach (self::LEVELS as $old => $new) {
            DB::table('access_types')->where('name', $old)->update(['name' => $new]);
        }
        DB::table('access_types')->where('name', 'Давуу')->update(['is_active' => false]);

        foreach (self::KINDS as $old => $new) {
            DB::table('access_request_types')->where('name', $old)->update(['name' => $new]);
        }
        DB::table('access_request_types')->whereIn('action', ['suspend', 'restore'])->update(['is_active' => false]);
    }

    public function down(): void
    {
        foreach (self::KINDS as $old => $new) {
            DB::table('access_request_types')->where('name', $new)->update(['name' => $old]);
        }
        DB::table('access_request_types')->whereIn('action', ['suspend', 'restore'])->update(['is_active' => true]);
        foreach (self::LEVELS as $old => $new) {
            DB::table('access_types')->where('name', $new)->update(['name' => $old]);
        }
        DB::table('access_types')->where('name', 'Давуу')->update(['is_active' => true]);
        Schema::table('access_requests', fn (Blueprint $t) => $t->dropColumn('access_other'));
    }
};
