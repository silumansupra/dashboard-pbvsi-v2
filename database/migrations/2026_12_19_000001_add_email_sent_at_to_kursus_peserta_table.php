<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kursus_peserta', 'email_sent_at')) {
            Schema::table('kursus_peserta', function (Blueprint $table) {
                $table->timestamp('email_sent_at')->nullable()->after('wa_sent_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kursus_peserta', 'email_sent_at')) {
            Schema::table('kursus_peserta', function (Blueprint $table) {
                $table->dropColumn('email_sent_at');
            });
        }
    }
};
