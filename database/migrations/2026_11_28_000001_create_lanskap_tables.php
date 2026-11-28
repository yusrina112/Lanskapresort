<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siteplans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('image_path')->nullable();
            $t->unsignedSmallInteger('width')->default(1000);   // ukuran kanvas = koordinat unit (piksel)
            $t->unsignedSmallInteger('height')->default(700);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Tipe vila: Kayu Senja, Nara Cabin, Dome Geodesic
        Schema::create('villa_types', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('subtitle')->nullable();          // PRIVATE POOL VILLA
            $t->text('description')->nullable();
            $t->unsignedBigInteger('base_price')->default(0);   // harga dasar (Rp)
            $t->json('specs')->nullable();               // [["Luas area","5 × 10 m / 50 m²"], ...]
            $t->string('cover_path')->nullable();        // visualisasi tipe vila
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // Unit = satu petak di siteplan
        Schema::create('villas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('siteplan_id')->constrained()->cascadeOnDelete();
            $t->foreignId('villa_type_id')->nullable()->constrained()->nullOnDelete();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('status', 20)->default('available');   // available | hidden | sold
            $t->string('shape_type', 20)->default('rect');    // rect | polygon
            $t->json('shape')->nullable();                    // {x,y,w,h} atau {points:[[x,y],...]}
            $t->string('view')->nullable();                   // Mountain View, Lake View, ...
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('facilities', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('description')->nullable();
            $t->string('kind', 20)->default('facility');      // facility | view
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // Pemesanan unit
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('villa_id')->constrained()->restrictOnDelete();
            $t->string('scheme', 20);                          // cash | 3_months | 6_months
            $t->unsignedBigInteger('base_price');
            $t->unsignedTinyInteger('markup_percent')->default(0);
            $t->unsignedBigInteger('total_price');             // harga setelah penyesuaian skema
            $t->string('buyer_name');
            $t->string('buyer_phone', 20);
            $t->text('buyer_notes')->nullable();
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('paid_amount')->default(0);
            $t->timestamp('hold_expires_at')->nullable();      // unit ditahan sampai booking fee dibayar
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('paid_off_at')->nullable();
            $t->timestamp('ppjb_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->unsignedBigInteger('refund_amount')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('status');
            $t->index('hold_expires_at');
        });

        // Jadwal tagihan: Booking fee -> DP / Pelunasan -> Tahap 1..n
        Schema::create('installments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('sequence');
            $t->string('kind', 20);                            // fee | dp | stage | settlement
            $t->string('label');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('paid_amount')->default(0);
            $t->date('due_date');
            $t->string('status', 20)->default('unpaid');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->unique(['booking_id', 'sequence']);
            $t->index(['status', 'due_date']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('installment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('order_id', 60)->unique();
            $t->string('method', 20)->default('gateway');      // gateway | cash | transfer
            $t->string('gateway', 20)->nullable();
            $t->string('gateway_ref')->nullable();
            $t->unsignedBigInteger('amount');
            $t->string('status', 20)->default('pending');
            $t->string('snap_token')->nullable();
            $t->text('payment_url')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->json('raw_payload')->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['status', 'paid_at']);
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            $t->date('spent_at');
            $t->string('description');
            $t->unsignedBigInteger('amount');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('spent_at');
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 100);
            $t->nullableMorphs('subject');
            $t->json('properties')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'settings', 'expenses', 'expense_categories', 'payments', 'installments', 'bookings', 'facilities', 'villas', 'villa_types', 'siteplans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
