<?php

use App\Models\Vessel;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Vessel::applyCounterNames();
    }

    public function down(): void
    {
        // Intentionally empty: the old generic label is not restored.
    }
};
