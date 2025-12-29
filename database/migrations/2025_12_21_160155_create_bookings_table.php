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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users','id')->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained('apartments','id')->cascadeOnDelete();
            $table->enum('status',['PENDING','REJECTED','APPROVED','CANCELED','FINISHED','CANCEL_REQUESTED','EDIT_REQUESTED'])->default('PENDING');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('edit_start_date')->nullable();
            $table->date('edit_end_date')->nullable();
            $table->integer('total_cost');
            $table->integer('rate')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
