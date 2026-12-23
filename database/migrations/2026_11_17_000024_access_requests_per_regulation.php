<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «Мэдээллийн аюулгүй байдлын хандах эрхийн журам» (Хавсралт 1 маягт)-ын дагуу:
 * эрхийн түвшин (2.2.1), хүсэлтийн төрөл, систем эзэмшигч (3.3.3), маягтын нэмэлт талбар,
 * гүйцэтгэл (6) ба МАБ-ын дараах хяналт (7).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 2.2.1 Эрхийн түвшин: Админ, Давуу эрхэд нэмэлт мэдээлэл (3-р хэсэг) шаардана, улирал тутам хянана
        Schema::table('access_types', fn (Blueprint $t) => $t->boolean('privileged')->default(false)->after('description'));
        $levels = ['Унших' => 'Хязгаарлагдмал', 'Унших, засах' => 'Ерөнхий', 'Админ (бүрэн эрх)' => 'Админ'];
        foreach ($levels as $old => $new) {
            DB::table('access_types')->where('name', $old)->update(['name' => $new]);
        }
        foreach (['Ерөнхий', 'Хязгаарлагдмал', 'Админ', 'Давуу'] as $name) {
            if (! DB::table('access_types')->where('name', $name)->exists()) {
                DB::table('access_types')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        DB::table('access_types')->whereIn('name', ['Админ', 'Давуу'])->update(['privileged' => true]);

        // Хүсэлтийн төрөл: Шинэ / Өөрчлөх / Түдгэлзүүлэх / Сэргээх / Цуцлах; action-оор гүйцэтгэлийн үйлдэл тодорхойлогдоно
        Schema::table('access_request_types', fn (Blueprint $t) => $t->string('action', 10)->nullable()->after('description'));
        $kinds = [
            'new' => ['Шинэ хэрэглэгч үүсгэх', 'Шинэ'],
            'change' => ['Хандах эрх өөрчлөх', 'Өөрчлөх'],
            'suspend' => [null, 'Түдгэлзүүлэх'],
            'restore' => [null, 'Сэргээх'],
            'revoke' => ['Хандах эрх цуцлах', 'Цуцлах'],
        ];
        foreach ($kinds as $action => [$old, $new]) {
            if ($old && DB::table('access_request_types')->where('name', $old)->exists()) {
                DB::table('access_request_types')->where('name', $old)->update(['name' => $new, 'action' => $action]);
            } elseif (! DB::table('access_request_types')->where('name', $new)->exists()) {
                DB::table('access_request_types')->insert(['name' => $new, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // 3.3.3 Систем бүрийн эзэмшигч
        Schema::table('repair_categories', fn (Blueprint $t) => $t->foreignId('owner_id')->nullable()->after('co_assignee_id')->constrained('users')->nullOnDelete());

        Schema::table('access_requests', function (Blueprint $t) {
            // Маягтын толгой, 1, 2-р хэсэг
            $t->string('priority', 10)->default('normal')->after('request_type_id');
            $t->string('phone', 50)->nullable()->after('priority');
            $t->foreignId('owner_id')->nullable()->after('repair_category_id')->constrained('users')->nullOnDelete();
            $t->string('term', 20)->default('permanent')->after('access_type_id');
            $t->string('device')->nullable()->after('ends_on');
            $t->string('network', 10)->nullable()->after('device');
            $t->string('network_other')->nullable()->after('network');
            $t->text('scope')->nullable()->after('network_other');
            // 3. Админ / давуу эрхийн нэмэлт мэдээлэл
            $t->string('admin_target')->nullable()->after('reason');
            $t->text('admin_actions')->nullable()->after('admin_target');
            $t->string('admin_monitor')->nullable()->after('admin_actions');
            $t->string('admin_period')->nullable()->after('admin_monitor');
            // 4. Хүсэлт гаргагчийн баталгаа
            $t->timestamp('confirmed_at')->nullable()->after('admin_period');
            // 6. Гүйцэтгэл
            $t->string('exec_action', 10)->nullable()->after('instructions');
            $t->string('exec_result', 10)->nullable()->after('exec_action');
            $t->text('exec_rights')->nullable()->after('exec_result');
            $t->dateTime('executed_at')->nullable()->after('exec_rights');
            $t->foreignId('executed_by')->nullable()->after('executed_at')->constrained('users')->nullOnDelete();
            $t->text('exec_note')->nullable()->after('executed_by');
            // 7. МАБ-ын дараах хяналт (яаралтай эрх)
            $t->boolean('post_used')->nullable();
            $t->dateTime('post_from')->nullable();
            $t->dateTime('post_to')->nullable();
            $t->string('post_result', 10)->nullable();
            $t->timestamp('post_reviewed_at')->nullable();
            $t->foreignId('post_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Эрх ашиглах хугацааг огноо, цагаар
        Schema::table('access_requests', function (Blueprint $t) {
            $t->dateTime('starts_on')->change();
            $t->dateTime('ends_on')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $t) {
            $t->date('starts_on')->change();
            $t->date('ends_on')->nullable()->change();
            $t->dropConstrainedForeignId('owner_id');
            $t->dropConstrainedForeignId('executed_by');
            $t->dropConstrainedForeignId('post_reviewed_by');
            $t->dropColumn([
                'priority', 'phone', 'term', 'device', 'network', 'network_other', 'scope',
                'admin_target', 'admin_actions', 'admin_monitor', 'admin_period', 'confirmed_at',
                'exec_action', 'exec_result', 'exec_rights', 'executed_at', 'exec_note',
                'post_used', 'post_from', 'post_to', 'post_result', 'post_reviewed_at',
            ]);
        });
        Schema::table('repair_categories', fn (Blueprint $t) => $t->dropConstrainedForeignId('owner_id'));
        Schema::table('access_request_types', fn (Blueprint $t) => $t->dropColumn('action'));
        Schema::table('access_types', fn (Blueprint $t) => $t->dropColumn('privileged'));
    }
};
