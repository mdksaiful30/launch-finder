<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Removes the mkshippingline.com booking note from databases that were already seeded.
return new class extends Migration
{
    private const NOTE = 'অনলাইন বুকিং: mkshippingline.com';

    public function up(): void
    {
        DB::table('schedules')->where('remarks', self::NOTE)->update(['remarks' => null]);
        DB::table('vessels')->where('description', self::NOTE)->update(['description' => null]);
    }

    public function down(): void
    {
        // Intentionally empty: the removed note is not restored.
    }
};
