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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->after('email'); // 'admin' or 'student'
            $table->string('matric_no')->nullable()->unique()->after('role');
            $table->string('campus_faculty')->nullable()->after('matric_no');
            $table->string('phone_no')->nullable()->after('campus_faculty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'matric_no',
                'campus_faculty',
                'phone_no',
            ]);
        });
    }
};