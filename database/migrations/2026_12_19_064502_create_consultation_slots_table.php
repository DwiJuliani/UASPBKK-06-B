
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_slots', function (Blueprint $table) {
            $table->id();
            $table->string('lecturer_name');
            $table->date('consultation_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location');
            $table->integer('quota');
            $table->integer('remaining_quota');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_slots');
    }
};
