<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_water_route', function (Blueprint $t) {
            $t->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $t->foreignId('water_route_id')->constrained()->cascadeOnDelete();
            $t->primary(['vessel_id', 'water_route_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_water_route');
    }
};
