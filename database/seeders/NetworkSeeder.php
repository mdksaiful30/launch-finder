<?php

namespace Database\Seeders;

use App\Models\CompanyFare;
use App\Models\FareClass;
use App\Models\FareOverride;
use App\Models\FareRate;
use App\Models\Ghat;
use App\Models\Operator;
use App\Models\RiverPort;
use App\Models\Schedule;
use App\Models\SpeedboatRoute;
use App\Models\Vessel;
use App\Models\WaterRoute;
use App\Services\FareCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the network from database/seeders/data/launch_finder.json:
 * 90 government launch routes (BIWTA তালিকা-১ ও ২), 44 speedboat routes,
 * launches, schedules, contacts and observed company fares.
 */
class NetworkSeeder extends Seeder
{
    protected array $ghats = [];

    protected function ghat(string $name): int
    {
        return $this->ghats[$name] ??= Ghat::firstOrCreate(['name_bn' => trim($name)])->id;
    }

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/launch_finder.json')), true);
        $calc = app(FareCalculator::class);
        $rate = FareRate::active();

        DB::transaction(function () use ($data, $calc, $rate) {
            // river ports (major ones) and the Dhaka terminal
            foreach (['ঢাকা' => 'ঢাকা (সদরঘাট)', 'নারায়ণগঞ্জ' => 'নারায়ণগঞ্জ', 'চাঁদপুর' => 'চাঁদপুর', 'বরিশাল' => 'বরিশাল', 'পটুয়াখালী' => 'পটুয়াখালী', 'ভোলা' => 'ভোলা'] as $ghat => $port) {
                $p = RiverPort::firstOrCreate(['name_bn' => $port . ' নদী বন্দর'], ['district' => $ghat === 'ঢাকা' ? 'ঢাকা' : $ghat]);
                Ghat::where('id', $this->ghat($ghat))->update(['river_port_id' => $p->id, 'district' => $ghat]);
            }
            Ghat::where('id', $this->ghat('ঢাকা'))->update(['aliases' => 'সদরঘাট, Sadarghat, Dhaka', 'name_en' => 'Dhaka (Sadarghat)']);

            // launch routes + stops
            foreach ($data['routes'] as $r) {
                $route = WaterRoute::updateOrCreate(['code' => $r['code']], [
                    'name_bn' => $r['name_bn'],
                    'category' => $r['category'],
                    'source_list' => 'বিআইডব্লিউটিএ ঘাটভিত্তিক যাত্রীভাড়ার '.$r['source_list'],
                    'is_active' => true,
                ]);
                $route->stops()->delete();
                foreach ($r['stops'] as $seq => $s) {
                    $route->stops()->create([
                        'ghat_id' => $this->ghat($s['ghat']),
                        'seq' => $seq,
                        'km_from_origin' => $s['km'],
                        'printed_deck_fare' => $s['printed'],
                    ]);
                    // keep the government's printed fare where it differs from the formula
                    if ($seq > 0 && $s['printed'] !== null && $calc->deckForKm((float) $s['km'], $rate) !== (int) $s['printed']) {
                        FareOverride::updateOrCreate([
                            'water_route_id' => $route->id,
                            'from_ghat_id' => $this->ghat($r['stops'][0]['ghat']),
                            'to_ghat_id' => $this->ghat($s['ghat']),
                        ], [
                            'deck_fare' => $s['printed'],
                            'fare_rate_id' => $rate?->id,
                            'reason' => 'সরকারি তালিকায় মুদ্রিত ভাড়া (সূত্রে '.bn($calc->deckForKm((float) $s['km'], $rate)).' টাকা) — যাচাই প্রয়োজন',
                        ]);
                    }
                }
                $route->syncEnds();
            }

            // speedboats
            $ports = [];
            foreach ($data['speedboats'] as $s) {
                $ports[$s['river_port']] ??= RiverPort::firstOrCreate(['name_bn' => $s['river_port'].' নদী বন্দর'])->id;
                SpeedboatRoute::updateOrCreate(['code' => $s['code']], [
                    'river_port_id' => $ports[$s['river_port']],
                    'name_bn' => $s['name_bn'],
                    'from_ghat_id' => $this->ghat($s['from_ghat']),
                    'to_ghat_id' => $this->ghat($s['to_ghat']),
                    'waterway' => $s['waterway'],
                    'official_fare' => $s['fare'],
                    'is_active' => true,
                ]);
            }

            // operators, vessels, contacts
            $operators = [];
            foreach ($data['operators'] as $name) {
                $operators[$name] = Operator::firstOrCreate(['name_bn' => $name])->id;
            }
            $vessels = [];
            foreach ($data['vessels'] as $v) {
                $vessel = Vessel::firstOrCreate(['name_bn' => $v['name_bn']], [
                    'operator_id' => $v['operator'] ? ($operators[$v['operator']] ?? null) : null,
                    'vessel_type' => str_contains($v['name_bn'], 'গ্রীন লাইন') ? 'waterbus' : 'launch',
                    'description' => $v['note'],
                    'source' => $v['source'],
                    'is_active' => true,
                ]);
                $vessels[$v['name_bn']] = $vessel->id;
                foreach ($v['contacts'] as $i => $c) {
                    $vessel->contacts()->firstOrCreate(['phone' => $c['phone']], [
                        'label' => $c['label'] ?: 'কেবিন বুকিং/যোগাযোগ',
                        'is_primary' => $i === 0,
                    ]);
                }
            }

            // schedules
            $routes = WaterRoute::pluck('id', 'code');
            foreach ($data['schedules'] as $s) {
                $schedule = Schedule::create([
                    'water_route_id' => $routes[$s['route_code']],
                    'from_ghat_id' => $this->ghat($s['from_ghat']),
                    'to_ghat_id' => $this->ghat($s['to_ghat']),
                    'departure_time' => $s['time'],
                    'time_label' => $s['label'],
                    'frequency' => $s['frequency'],
                    'remarks' => $s['remarks'],
                    'source' => $s['source'],
                    'is_verified' => $s['source'] === 'ঢাকা-চাঁদপুর মূল ছক',
                    'is_active' => true,
                ]);
                $sync = [];
                foreach ($s['vessels'] as $i => $name) {
                    $id = $vessels[$name] ?? Vessel::firstOrCreate(['name_bn' => $name], ['vessel_type' => 'launch'])->id;
                    $sync[$id] = ['sort' => $i];
                }
                $schedule->vessels()->sync($sync);
            }

            // company (operator-collected) fares
            $classes = FareClass::pluck('id', 'code');
            foreach ($data['company_fares'] as $c) {
                CompanyFare::create([
                    'water_route_id' => $routes[$c['route_code']],
                    'from_ghat_id' => $this->ghat($c['from_ghat']),
                    'to_ghat_id' => $this->ghat($c['to_ghat']),
                    'fare_class_id' => $c['class_code'] ? ($classes[$c['class_code']] ?? null) : null,
                    'label' => $c['label'],
                    'amount' => $c['amount'],
                    'source' => $c['source'],
                    'notes' => $c['note'],
                    'collected_on' => '2026-12-19',
                    'is_published' => true,
                ]);
            }
        });
    }
}
