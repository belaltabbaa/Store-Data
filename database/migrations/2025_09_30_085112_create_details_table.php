<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('details', function (Blueprint $table) {
            $table->id();
            $table->string('sender'); // الجهة المرسلة
            $table->enum('request_type', ['كشف اطلاع','حادث سير','حالة خطف','حالة سرقة','بيان مركبات']); // نوع العائدية
            $table->unsignedBigInteger('user_id'); // الموظف المرسل
            $table->string('plate_number')->nullable();
            $table->date('date')->default(DB::raw('CURRENT_DATE')); // تاريخ الانجاز/الإرسال
            $table->enum('status', ['تم التسليم','غير موجودة'])->default('غير موجودة'); // وضع العائدية
            $table->enum('category', ['مدنية','عسكرية','امنية','دبلوماسية'])->default('مدنية'); // نوع العائدية (المؤسسية)
            $table->text('notes')->nullable();
            $table->timestamps();

             $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            // فهارس للبحث والتقارير
            $table->index(['date']);
            $table->index(['user_id']);
            $table->index(['request_type']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('details');
    }
};