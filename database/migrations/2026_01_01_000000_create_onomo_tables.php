<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| One migration for the whole application (replaces Laravel's default users, cache and jobs
| migrations, which are removed in the setup steps).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 20)->default('staff')->index(); // administrator | manager | staff
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A single row: the manager's phone number and an optional privacy text.
        Schema::create('restaurant_settings', function (Blueprint $table) {
            $table->id();
            $table->string('manager_phone', 30)->nullable();
            $table->text('privacy_notice')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            // Feedback is kept if a table is removed later.
            $table->foreignId('restaurant_table_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->index();
            $table->string('category', 30)->nullable();
            $table->text('comments')->nullable();
            $table->unsignedTinyInteger('food_quality');
            $table->unsignedTinyInteger('staff_friendliness');
            $table->unsignedTinyInteger('staff_responsiveness');
            $table->unsignedTinyInteger('waiting_time');
            $table->unsignedTinyInteger('cleanliness');
            $table->unsignedTinyInteger('overall_satisfaction');
            $table->json('followups')->nullable();
            $table->string('guest_name', 100)->nullable();
            $table->string('guest_contact', 120)->nullable();
            $table->string('locale', 5);
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('new')->index(); // new | reviewed | resolved
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('assistance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('restaurant_table_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('received')->index(); // received | in_progress | done
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['assistance_requests', 'feedback_submissions', 'restaurant_settings', 'restaurant_tables', 'sessions', 'password_reset_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
