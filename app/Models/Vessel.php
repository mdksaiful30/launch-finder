<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Vessel extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected $attributes = ['status' => 'active'];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(VesselImage::class)->orderBy('sort')->orderBy('id');
    }

    public function fareClasses(): BelongsToMany
    {
        return $this->belongsToMany(FareClass::class);
    }

    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class)->withPivot('sort');
    }

    /** Routes the admin ticked for this launch (they need no schedule). */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(WaterRoute::class);
    }

    /** Launches of a route: ticked on the route page, or having a trip on it. */
    public function scopeOnRoute(Builder $query, int $routeId, bool $public = false): void
    {
        $query->where(fn ($w) => $w
            ->whereHas('routes', fn ($r) => $r->where('water_routes.id', $routeId))
            ->orWhereHas('schedules', fn ($s) => $s->where('water_route_id', $routeId)
                ->when($public, fn ($t) => $t->where('is_active', true))));
    }

    /** @return Collection<int, int> number of launches on each route, keyed by route id */
    public static function countsByRoute(bool $public = false): Collection
    {
        $trips = DB::table('schedules')
            ->join('schedule_vessel', 'schedule_vessel.schedule_id', '=', 'schedules.id')
            ->when($public, fn ($q) => $q->where('schedules.is_active', true))
            ->select('water_route_id', 'vessel_id');
        $pairs = DB::table('vessel_water_route')->select('water_route_id', 'vessel_id')->union($trips);

        return DB::query()->fromSub($pairs, 'p')
            ->join('vessels', 'vessels.id', '=', 'p.vessel_id')
            ->when($public, fn ($q) => $q->where('vessels.is_active', true))
            ->groupBy('water_route_id')
            ->selectRaw('water_route_id, count(*) as total')
            ->pluck('total', 'water_route_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function companyFares(): HasMany
    {
        return $this->hasMany(CompanyFare::class);
    }

    /** Default booking counter, named after the departure ghat (ঢাকা when the launch sails from there). */
    public function counterName(): ?string
    {
        $ghats = $this->schedules()->with('fromGhat')->orderBy('departure_time')->orderBy('schedules.id')
            ->get()->pluck('fromGhat.name_bn')->filter();
        $ghat = $ghats->contains('ঢাকা') ? 'ঢাকা' : $ghats->first();

        return $ghat ? $ghat.' কাউন্টার' : null;
    }

    /** Replaces the old generic contact label with each launch's counter name (blank without a schedule). */
    public static function applyCounterNames(): void
    {
        static::query()->whereHas('contacts', fn ($q) => $q->where('label', 'কেবিন বুকিং/যোগাযোগ'))->get()
            ->each(fn (self $v) => $v->contacts()->where('label', 'কেবিন বুকিং/যোগাযোগ')->update(['label' => $v->counterName()]));
    }

    public function getCoverUrlAttribute(): ?string
    {
        $path = $this->cover_image ?: $this->images->first()?->path;

        return $path ? asset($path) : null;
    }

    /** @return array{label: string, badge: string} */
    public function getStatusInfoAttribute(): array
    {
        return config('launch.vessel_statuses.'.$this->status, config('launch.vessel_statuses.unverified'));
    }

    public function getTypeLabelAttribute(): string
    {
        return config('launch.vessel_types.'.$this->vessel_type, $this->vessel_type);
    }
}
