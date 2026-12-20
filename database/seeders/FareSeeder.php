<?php

namespace Database\Seeders;

use App\Models\FareClass;
use App\Models\FareRate;
use Illuminate\Database\Seeder;

class FareSeeder extends Seeder
{
    public function run(): void
    {
        $rate = FareRate::updateOrCreate(
            ['memo_no' => '১৮.০০.০০০০.০০০.০১৯.৯৯.০০১৯.২৬.৩৩৪'],
            [
                'title' => 'যাত্রীভাড়া পুনঃনির্ধারণ (জ্বালানি তেলের মূল্যবৃদ্ধি) — ২৪ সেপ্টেম্বর ২০২৬',
                'issued_on' => '2026-09-24',
                'effective_from' => '2026-09-24',
                'threshold_km' => 100,
                'launch_rate_first' => 3.17,
                'launch_rate_after' => 2.71,
                'launch_min_fare' => 35,
                'speed_step_km' => 10,
                'speed_calm_first' => 16.35,
                'speed_calm_second' => 11.77,
                'speed_calm_rest' => 9.42,
                'speed_rough_first' => 18.53,
                'speed_rough_rest' => 16.35,
                'rounding' => 'round',
                'disabled_discount_percent' => 50,
                'notes' => 'নৌপরিবহন মন্ত্রণালয়, টিএ শাখা। লঞ্চ: স্মারক ...৩৩৪; স্পিডবোট: স্মারক ১৮.০০.০০০০.০০০.০১৯.৯৯.০০১৯.২৬.৩৩৩। ঘাটভিত্তিক দূরত্ব: বিআইডব্লিউটিএ তালিকা-১ (৩০-০৯-২০২৬) ও তালিকা-২ (২৮-১০-২০২৬)।',
            ],
        );
        $rate->makeActive();

        $data = json_decode(file_get_contents(database_path('seeders/data/launch_finder.json')), true);
        foreach ($data['fare_classes'] as $i => $c) {
            FareClass::updateOrCreate(['code' => $c['code']], [
                'group_bn' => $c['group_bn'],
                'name_bn' => $c['name_bn'],
                'description' => $c['description'],
                'multiplier' => $c['multiplier'],
                'unit' => $c['unit'],
                'is_ac' => $c['is_ac'],
                'sort' => $i + 1,
                'is_active' => true,
            ]);
        }
    }
}
