<?php

namespace App\Services;

use App\Models\FareClass;
use App\Models\FareOverride;
use App\Models\FareRate;
use App\Models\WaterRoute;
use Illuminate\Support\Collection;

/**
 * সরকার নির্ধারিত ভাড়ার হিসাব।
 *
 * ডেক ভাড়া = প্রথম {threshold} কি.মি. × rate_first + অবশিষ্ট × rate_after, সর্বনিম্ন min_fare।
 * উচ্চ শ্রেণি = ডেক ভাড়া × শ্রেণির গুণিতক (fare_classes.multiplier)।
 * সব হার অ্যাডমিন ড্যাশবোর্ডের "কেন্দ্রীয় ভাড়ার হার" থেকে আসে — প্রজ্ঞাপন বদলালে শুধু সেখানে পরিবর্তন করুন।
 */
class FareCalculator
{
    protected ?Collection $classes = null;

    public function rate(): ?FareRate
    {
        return FareRate::active();
    }

    public function classes(): Collection
    {
        return $this->classes ??= FareClass::query()->ordered()->get();
    }

    protected function roundFare(float $value, ?FareRate $rate = null): int
    {
        return match (($rate ?? $this->rate())?->rounding) {
            'ceil' => (int) ceil($value - 1e-9),
            'floor' => (int) floor($value + 1e-9),
            default => (int) floor($value + 0.5 + 1e-9),
        };
    }

    /** ডেক (৩য় শ্রেণি) ভাড়া, দূরত্ব কিলোমিটারে। */
    public function deckForKm(float $km, ?FareRate $rate = null): int
    {
        $rate ??= $this->rate();
        if (! $rate) {
            return 0;
        }
        $km = abs($km);
        $t = $rate->threshold_km;
        $raw = $km <= $t
            ? $km * $rate->launch_rate_first
            : $t * $rate->launch_rate_first + ($km - $t) * $rate->launch_rate_after;

        return max((int) round($rate->launch_min_fare), $this->roundFare($raw, $rate));
    }

    /**
     * @return array<string, array{class: FareClass, fare: int}>
     */
    public function classFares(int $deck): array
    {
        $out = [];
        foreach ($this->classes() as $class) {
            $out[$class->code] = ['class' => $class, 'fare' => $this->roundFare($deck * $class->multiplier)];
        }

        return $out;
    }

    /** প্রতিবন্ধী ব্যক্তি ও সহযোগীর ডেক ভাড়া (রেয়াতের পর)। */
    public function disabledDeck(int $deck): int
    {
        $pct = $this->rate()?->disabled_discount_percent ?? 50;

        return $this->roundFare($deck * (100 - $pct) / 100);
    }

    /**
     * একটি রুটের দুই ঘাটের মধ্যে ভাড়া।
     *
     * @return array{km: float, deck: int, override: ?FareOverride, classes: array}|null
     */
    public function between(WaterRoute $route, int $fromGhatId, int $toGhatId): ?array
    {
        $stops = $route->relationLoaded('stops') ? $route->stops : $route->stops()->get();
        $a = $stops->firstWhere('ghat_id', $fromGhatId);
        $b = $stops->firstWhere('ghat_id', $toGhatId);
        if (! $a || ! $b || $a->is($b)) {
            return null;
        }
        $km = round(abs($b->km_from_origin - $a->km_from_origin), 2);

        $rateId = $this->rate()?->id;
        $override = FareOverride::query()
            ->where('water_route_id', $route->id)
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('from_ghat_id', $fromGhatId)->where('to_ghat_id', $toGhatId))
                ->orWhere(fn ($q) => $q->where('from_ghat_id', $toGhatId)->where('to_ghat_id', $fromGhatId)))
            ->where(fn ($q) => $q->whereNull('fare_rate_id')->orWhere('fare_rate_id', $rateId))
            ->latest('id')
            ->first();

        // Where the government has not fixed a fare (coastal routes), only an entered exceptional
        // fare is shown, as an estimate; the central rate is not applied.
        $pending = (bool) $route->fare_pending;
        if ($pending && ! $override) {
            return ['km' => $km, 'deck' => null, 'override' => null, 'pending' => true, 'classes' => []];
        }

        $deck = $override?->deck_fare ?? $this->deckForKm($km);

        return [
            'km' => $km,
            'deck' => $deck,
            'override' => $override,
            'pending' => $pending,
            'classes' => $this->classFares($deck),
        ];
    }

    /** স্পিডবোটের প্রস্তাবিত ভাড়া (দূরত্ব জানা থাকলে)। */
    public function speedboatForKm(float $km, string $waterway = 'calm'): int
    {
        $r = $this->rate();
        if (! $r) {
            return 0;
        }
        $step = $r->speed_step_km ?: 10;
        if ($waterway === 'rough') {
            $raw = min($km, $step) * $r->speed_rough_first + max(0, $km - $step) * $r->speed_rough_rest;
        } else {
            $raw = min($km, $step) * $r->speed_calm_first
                + max(0, min($km, 2 * $step) - $step) * $r->speed_calm_second
                + max(0, $km - 2 * $step) * $r->speed_calm_rest;
        }

        return $this->roundFare($raw);
    }

    /** Data for the Alpine.js fare calculator on public/admin pages. */
    public function clientConfig(): array
    {
        $r = $this->rate();

        return [
            'threshold' => $r?->threshold_km ?? 100,
            'first' => $r?->launch_rate_first ?? 0,
            'after' => $r?->launch_rate_after ?? 0,
            'min' => $r?->launch_min_fare ?? 0,
            'rounding' => $r?->rounding ?? 'round',
            'classes' => $this->classes()->map(fn ($c) => [
                'code' => $c->code, 'group' => $c->group_bn, 'name' => $c->name_bn,
                'mult' => $c->multiplier, 'unit' => $c->unit_label, 'ac' => $c->is_ac,
            ])->values(),
        ];
    }
}
