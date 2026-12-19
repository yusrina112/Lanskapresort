<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('ownership_mode', 30)->default('buy')->after('scheme');
            $table->boolean('agreement_accepted')->default(false)->after('ownership_mode');
            $table->timestamp('agreement_accepted_at')->nullable()->after('agreement_accepted');
            $table->string('signature_type', 20)->nullable()->after('agreement_accepted_at'); // draw | upload
            $table->longText('signature_data')->nullable()->after('signature_type'); // data URL canvas atau path file
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'ownership_mode',
                'agreement_accepted',
                'agreement_accepted_at',
                'signature_type',
                'signature_data',
            ]);
        });
    }
};