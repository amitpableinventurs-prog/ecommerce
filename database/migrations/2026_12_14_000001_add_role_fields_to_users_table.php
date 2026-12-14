<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('vendor')->after('password'); // admin | vendor
            $table->string('phone')->nullable()->after('role');
            $table->string('company_name')->nullable()->after('phone');
            $table->string('slug')->nullable()->unique()->after('company_name');
            $table->text('address')->nullable()->after('slug');
            $table->string('logo')->nullable()->after('address');
            $table->boolean('is_active')->default(true)->after('logo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['role', 'phone', 'company_name', 'slug', 'address', 'logo', 'is_active']);
        });
    }
};
