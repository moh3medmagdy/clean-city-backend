<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            
            // رقم البلاغ (تمييز كل report)
            $table->string('report_code')->unique();
            
            // رقم اليوزر اللي عمل البلاغ
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // خط العرض والطول (تحديد المكان)
            $table->decimal('lat', 10, 8);
            $table->decimal('lng', 11, 8);
            
            // عنوان نصي للمكان
            $table->string('address');
            
            // وصف المشكلة
            $table->text('description')->nullable();
            
            // نوع المخلفات (plastic, metal…)
            $table->enum('category', ['plastic', 'metal', 'organic', 'paper', 'glass', 'electronics', 'construction', 'hazardous', 'other']);
            
            // درجة الخطورة (low / medium / high)
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            
            // حالة البلاغ (default: pending)
            $table->enum('status', ['pending', 'assigned', 'in_progress', 'resolved', 'rejected'])->default('pending');
            
            // وقت إنشاء البلاغ
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};