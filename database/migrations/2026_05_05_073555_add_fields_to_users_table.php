<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['citizen', 'company', 'admin'])->default('citizen')->after('email');
            $table->string('phone')->unique()->nullable()->after('role');
            $table->string('avatar')->nullable()->after('phone');
            $table->string('city')->nullable()->after('avatar');
            $table->string('district')->nullable()->after('city');
            $table->integer('points')->default(0)->after('district');
            $table->tinyInteger('level')->default(1)->after('points');
            $table->enum('status', ['active', 'inactive', 'banned'])->default('active')->after('level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'avatar', 'city', 'district', 'points', 'level', 'status']);
        });
    }
};