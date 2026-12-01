<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tr06_payment_links')) {
            Schema::create('tr06_payment_links', function (Blueprint $table) {
                $table->id('tr06_payment_link_id');
                $table->string('tr06_token', 80)->unique();
                $table->integer('m07_customer_id')->nullable();
                $table->json('tr06_sample_ids');
                $table->string('tr06_payer_email', 191);
                $table->decimal('tr06_amount', 12, 2);
                $table->string('tr06_status', 30)->default('ACTIVE');
                $table->unsignedBigInteger('tr06_payment_id')->nullable();
                $table->unsignedBigInteger('tr06_created_by')->nullable();
                $table->timestamp('tr06_expires_at');
                $table->timestamp('tr06_sent_at')->nullable();
                $table->timestamp('tr06_paid_at')->nullable();
                $table->timestamps();

                $table->index('tr06_status');
                $table->index('m07_customer_id');
                $table->index('tr06_expires_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tr06_payment_links');
    }
};
