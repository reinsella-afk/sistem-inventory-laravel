<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('abbreviation', 20)->unique();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('warehouse', 100);
            $table->string('rack', 60);
            $table->string('location_name', 120);
            $table->unsignedInteger('capacity')->default(0);
            $table->timestamps();

            $table->unique(['warehouse', 'rack', 'location_name'], 'locations_unique_slot');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30)->index();
            $table->string('auditable_type', 80)->index();
            $table->unsignedBigInteger('auditable_id')->nullable()->index();
            $table->string('description', 255);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('name')->constrained('categories')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->after('category_id')->constrained('units')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->after('min_stock')->constrained('locations')->nullOnDelete();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['category', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('category', 80)->default('Umum')->after('name');
            $table->string('unit', 30)->default('pcs')->after('category');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropConstrainedForeignId('unit_id');
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('units');
        Schema::dropIfExists('categories');
    }
};
