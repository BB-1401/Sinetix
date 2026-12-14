<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('films', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('synopsis');
            $table->unsignedInteger('duration_minutes');
            $table->string('genre');
            $table->string('age_rating', 10)->default('R13+'); // SU | R13+ | D17+ | D21+
            $table->string('language', 80)->default('Bahasa Indonesia');
            $table->string('subtitle', 80)->nullable();
            $table->string('trailer_url')->nullable();
            $table->string('poster_path')->nullable();
            $table->decimal('rating_score', 3, 1)->default(8.5);
            $table->string('status', 20)->default('NOW_SHOWING'); // COMING_SOON | NOW_SHOWING | ARCHIVED
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('studios', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('studio_type', 20); // REGULAR | PREMIERE | IMAX
            $table->unsignedInteger('layout_version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE studios ADD CONSTRAINT studios_type_chk CHECK (studio_type IN ('REGULAR','PREMIERE','IMAX'))");
        }

        Schema::create('studio_layouts', function (Blueprint $table) {
            $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
            $table->unsignedInteger('layout_version');
            $table->string('template', 20);
            $table->json('layout_json');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['studio_id', 'layout_version']);
        });

        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
            $table->unsignedInteger('layout_version');
            $table->string('row_label', 4);
            $table->unsignedInteger('seat_number');
            $table->string('label', 10);
            $table->unsignedInteger('grid_row');
            $table->unsignedInteger('grid_col');
            $table->string('seat_shape', 20); // SQUARE | RECLINER | STADIUM
            $table->string('seat_zone', 20)->default('STANDARD'); // STANDARD | RECLINER | PRIME
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['studio_id', 'layout_version', 'row_label', 'seat_number'], 'seats_label_unique');
            $table->unique(['studio_id', 'layout_version', 'grid_row', 'grid_col'], 'seats_grid_unique');
        });

        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('studio_type', 20); // REGULAR | PREMIERE | IMAX
            $table->string('day_category', 25); // WEEKDAY | FRIDAY | WEEKEND_HOLIDAY
            $table->unsignedInteger('price');
            $table->timestamps();

            $table->unique(['studio_type', 'day_category']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->string('value');
            $table->string('label');
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('showtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained('films');
            $table->foreignId('studio_id')->constrained('studios');
            $table->unsignedInteger('layout_version');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedInteger('base_price');
            $table->string('status', 20)->default('ACTIVE'); // ACTIVE | CANCELLED | FINISHED
            $table->timestamps();

            $table->index(['studio_id', 'starts_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('seats');
        Schema::dropIfExists('studio_layouts');
        Schema::dropIfExists('studios');
        Schema::dropIfExists('films');
    }
};
