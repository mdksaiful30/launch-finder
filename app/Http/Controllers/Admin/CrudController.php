<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resources;
use App\Http\Controllers\Controller;
use App\Models\FareRate;
use App\Models\Ghat;
use App\Models\RouteStop;
use App\Models\Schedule;
use App\Models\Vessel;
use App\Models\VesselImage;
use App\Models\WaterRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * One controller drives add / edit / delete for every resource in App\Admin\Resources.
 */
class CrudController extends Controller
{
    protected function resource(string $slug): array
    {
        $resource = Resources::get($slug);
        abort_if(! $resource, 404);

        return $resource;
    }

    /** Resources sharing one table (header / footer links) only reach their own rows. */
    protected function scoped(array $r): Builder
    {
        /** @var Model $model */
        $model = new $r['model'];
        $q = $model->newQuery();
        foreach ($r['scope'] ?? [] as $column => $value) {
            $q->where($column, $value);
        }

        return $q;
    }

    protected function query(array $r): Builder
    {
        $q = $this->scoped($r);
        if (! empty($r['with'])) {
            $q->with($r['with']);
        }
        if (! empty($r['withCount'])) {
            $q->withCount($r['withCount']);
        }

        return $q;
    }

    public function index(Request $request, string $slug): View
    {
        $r = $this->resource($slug);
        $q = $this->query($r);

        if ($term = trim((string) $request->query('q'))) {
            $q->where(function (Builder $w) use ($r, $term) {
                foreach ($r['search'] ?? [] as $col) {
                    if (str_contains($col, '.')) {
                        [$rel, $field] = explode('.', $col, 2);
                        $w->orWhereHas($rel, fn ($h) => $h->where($field, 'like', "%{$term}%"));
                    } else {
                        $w->orWhere($col, 'like', "%{$term}%");
                    }
                }
            });
        }

        if (($f = $r['filter'] ?? null) && filled($request->query('filter'))) {
            $q->where($f['name'], $request->query('filter'));
        }

        if (! empty($r['status_filter']) && array_key_exists($status = (string) $request->query('status'), $r['status_filter'])) {
            $q->where('status', $status);
        }

        // Launches by the route they sail: only routes that have a launch are offered.
        $routeOptions = [];
        if (! empty($r['route_filter'])) {
            if (filled($route = $request->query('route'))) {
                $q->onRoute((int) $route);
            }
            $counts = Vessel::countsByRoute();
            $routeOptions = WaterRoute::query()->whereKey($counts->keys())->orderBy('code')->get()
                ->mapWithKeys(fn ($m) => [$m->id => $m->label.' ('.bn($counts[$m->id]).')'])->all();
        }

        [$col, $dir] = $r['order'] ?? ['id', 'desc'];
        $q->orderBy($col, $dir)->orderByDesc('id');

        $filterOptions = [];
        if ($f) {
            $filterOptions = $f['options'] ?? ($f['model'])::query()->orderBy('code')->get()
                ->mapWithKeys(fn ($m) => [$m->getKey() => $m->{$f['display']}])->all();
        }

        return view('admin.crud.index', [
            'r' => $r,
            'items' => $q->paginate(25)->withQueryString(),
            'filterOptions' => $filterOptions,
            'routeOptions' => $routeOptions,
        ]);
    }

    public function create(string $slug): View
    {
        $r = $this->resource($slug);
        abort_if(($r['creatable'] ?? true) === false, 404);
        $item = new $r['model'];
        foreach (Resources::fields($r) as $field) {
            if (array_key_exists('default', $field)) {
                $item->{$field['name']} = $field['default'];
            }
        }

        return view('admin.crud.form', ['r' => $r, 'item' => $item] + $this->formData($r, $item));
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $r = $this->resource($slug);
        abort_if(($r['creatable'] ?? true) === false, 404);
        $item = new $r['model'];
        foreach ($r['scope'] ?? [] as $column => $value) {
            $item->{$column} = $value;
        }
        $this->save($request, $r, $item);

        return redirect()->route('admin.crud.edit', [$slug, $item->getKey()])
            ->with('status', $r['singular'].' যোগ করা হয়েছে।');
    }

    public function edit(string $slug, int $id): View
    {
        $r = $this->resource($slug);
        $item = $this->query($r)->findOrFail($id);

        return view('admin.crud.form', ['r' => $r, 'item' => $item] + $this->formData($r, $item));
    }

    public function update(Request $request, string $slug, int $id): RedirectResponse
    {
        $r = $this->resource($slug);
        $item = $this->scoped($r)->findOrFail($id);
        $this->save($request, $r, $item);

        return redirect()->route('admin.crud.edit', [$slug, $id])->with('status', 'পরিবর্তন সংরক্ষণ করা হয়েছে।');
    }

    public function destroy(Request $request, string $slug, int $id): RedirectResponse
    {
        $r = $this->resource($slug);
        abort_if(($r['deletable'] ?? true) === false, 403);
        $item = $this->scoped($r)->findOrFail($id);

        if ($slug === 'users' && $item->is($request->user())) {
            return back()->with('error', 'নিজের অ্যাকাউন্ট মুছে ফেলা যাবে না।');
        }

        foreach (Resources::fields($r) as $field) {
            if ($field['type'] === 'image') {
                $this->deleteFile($item->{$field['name']});
            }
        }
        if ($item instanceof Vessel) {
            $item->images->each(fn (VesselImage $img) => $this->deleteFile($img->path));
        }

        $item->delete();
        if ($item instanceof FareRate) {
            FareRate::flushActive();
        }

        return redirect()->route('admin.crud.index', $slug)->with('status', $r['singular'].' মুছে ফেলা হয়েছে।');
    }

    /** Make one fare rate the active one (central control). */
    public function activateFareRate(int $id): RedirectResponse
    {
        FareRate::findOrFail($id)->makeActive();

        return back()->with('status', 'ভাড়ার হার সক্রিয় করা হয়েছে — সব রুটের ভাড়া এখন এই হার অনুযায়ী হিসাব হবে।');
    }

    // ───────────────────────────────────────────────────────────────

    protected function formData(array $r, Model $item): array
    {
        $options = [];
        foreach (Resources::fields($r) as $field) {
            if (in_array($field['type'], ['belongsTo', 'belongsToMany'], true)) {
                $options[$field['name']] = $this->relationOptions($field);
            }
            if ($field['type'] === 'schedules') {
                $routes = WaterRoute::query()->with('stops.ghat')->orderBy('code')->get();
                $options['routes'] = $routes->map(fn ($route) => ['id' => $route->id, 'name' => $route->label])->values();
                $options['routeGhats'] = $routes->mapWithKeys(fn ($route) => [
                    $route->id => $route->stops->map(fn ($s) => ['id' => $s->ghat_id, 'name' => $s->ghat->name_bn])->values(),
                ]);
            }
            if ($field['type'] === 'routeVessels') {
                $options['routeVessels'] = Vessel::query()->orderBy('name_bn')->orderBy('id')->get();
                $options['routeTrips'] = $item->exists
                    ? $item->schedules()->with('vessels')->get()->flatMap->vessels->countBy('id')
                    : collect();
                $options['routeTicked'] = $item->exists ? $item->vessels()->pluck('vessels.id')->all() : [];
            }
            if ($field['type'] === 'stops') {
                $options['ghats'] = Ghat::query()->orderBy('name_bn')->get(['id', 'name_bn', 'district'])
                    ->map(fn ($g) => ['id' => $g->id, 'name' => $g->name_bn.($g->district ? " ({$g->district})" : '')])->values();
            }
        }

        $selected = [];
        foreach (Resources::fields($r) as $field) {
            if ($field['type'] === 'belongsToMany' && $item->exists) {
                $selected[$field['name']] = $item->{$field['name']}()->pluck($item->{$field['name']}()->getRelated()->getQualifiedKeyName())->all();
            }
        }

        $stops = [];
        if ($item instanceof WaterRoute && $item->exists) {
            $stops = $item->stops()->get()->map(fn (RouteStop $s) => [
                'ghat_id' => $s->ghat_id, 'km' => $s->km_from_origin, 'printed' => $s->printed_deck_fare,
            ])->values()->all();
        }

        return ['options' => $options, 'selected' => $selected, 'stops' => $stops];
    }

    protected function relationOptions(array $field): array
    {
        $model = $field['model'];
        $order = $field['order'] ?? ($field['display'] === 'label' ? 'name_bn' : $field['display']);
        $query = $model::query()->orderBy($order);

        return $query->get()->mapWithKeys(fn ($m) => [$m->getKey() => $m->{$field['display']}])->all();
    }

    protected function rules(array $r, Model $item): array
    {
        $rules = [];
        foreach (Resources::fields($r) as $field) {
            $rule = (! $item->exists && isset($field['rules_create'])) ? $field['rules_create'] : ($field['rules'] ?? null);
            if ($rule) {
                $rules[$field['name']] = str_replace('{id}', (string) ($item->getKey() ?? 'NULL'), $rule);
            }
            if ($field['type'] === 'belongsToMany') {
                $rules[$field['name']] = 'nullable|array';
                $rules[$field['name'].'.*'] = 'integer|exists:'.(new $field['model'])->getTable().',id';
            }
            if ($field['type'] === 'gallery') {
                $rules['gallery_new'] = 'nullable|array|max:20';
                $rules['gallery_new.*'] = 'image|max:5120';
                $rules['gallery_caption'] = 'nullable|array';
                $rules['gallery_caption.*'] = 'nullable|string|max:255';
                $rules['gallery_delete'] = 'nullable|array';
            }
            if ($field['type'] === 'contacts') {
                $rules['contacts_present'] = 'nullable';
                $rules['contacts'] = 'nullable|array|max:30';
                $rules['contacts.*.id'] = 'nullable|integer';
                $rules['contacts.*.phone'] = 'required|string|max:60';
                $rules['contacts.*.label'] = 'nullable|string|max:120';
                $rules['contacts.*.person'] = 'nullable|string|max:120';
                $rules['contacts.*.is_primary'] = 'nullable|boolean';
            }
            if ($field['type'] === 'schedules') {
                $rules['trips_present'] = 'nullable';
                $rules['trips'] = 'nullable|array|max:60';
                $rules['trips.*.id'] = 'nullable|integer';
                $rules['trips.*.water_route_id'] = 'required|integer|exists:water_routes,id';
                $rules['trips.*.from_ghat_id'] = 'required|integer|exists:ghats,id';
                $rules['trips.*.to_ghat_id'] = 'required|integer|exists:ghats,id';
                $rules['trips.*.departure_time'] = 'required|date_format:H:i';
                $rules['trips.*.arrival_time'] = 'nullable|date_format:H:i';
                $rules['trips.*.time_label'] = 'nullable|string|max:60';
                $rules['trips.*.frequency'] = ['required', Rule::in(array_keys(config('launch.frequencies')))];
                $rules['trips.*.days'] = 'nullable|string|max:100';
                $rules['trips.*.remarks'] = 'nullable|string|max:255';
                $rules['trips.*.is_active'] = 'nullable|boolean';
            }
            if ($field['type'] === 'routeVessels') {
                $rules['route_vessels_present'] = 'nullable';
                $rules['route_vessels'] = 'nullable|array';
                $rules['route_vessels.*'] = 'integer|exists:vessels,id';
            }
            if ($field['type'] === 'stops') {
                $rules['stops'] = 'required|array|min:2';
                $rules['stops.*.ghat_id'] = 'required|integer|exists:ghats,id|distinct';
                $rules['stops.*.km'] = 'required|numeric|min:0';
                $rules['stops.*.printed'] = 'nullable|integer|min:0';
            }
        }

        return $rules;
    }

    protected function save(Request $request, array $r, Model $item): void
    {
        $data = $request->validate($this->rules($r, $item), [], $this->attributeNames($r));

        if (isset($data['stops'])) {
            $kms = array_map(fn ($s) => (float) $s['km'], array_values($data['stops']));
            $sorted = $kms;
            sort($sorted);
            if ($kms !== $sorted || $kms[0] != 0.0) {
                back()->withInput()->withErrors(['stops' => 'প্রথম ঘাটের দূরত্ব ০ হবে এবং পরের ঘাটগুলোর দূরত্ব ক্রমানুসারে বাড়তে হবে।'])->throwResponse();
            }
        }

        foreach ($data['trips'] ?? [] as $trip) {
            $onRoute = RouteStop::query()->where('water_route_id', $trip['water_route_id'])
                ->whereIn('ghat_id', [$trip['from_ghat_id'], $trip['to_ghat_id']])->distinct()->count('ghat_id');
            if ($onRoute !== 2) {
                back()->withInput()->withErrors(['trips' => 'ছাড়ার ঘাট ও গন্তব্য ঘাট আলাদা হতে হবে এবং বাছাই করা রুটের ঘাট হতে হবে।'])->throwResponse();
            }
        }

        DB::transaction(function () use ($request, $r, $item, $data) {
            $fields = Resources::fields($r);
            $after = [];

            foreach ($fields as $field) {
                $name = $field['name'];
                switch ($field['type']) {
                    case 'checkbox':
                        $item->{$name} = $request->boolean($name);
                        break;
                    case 'password':
                        if (filled($data[$name] ?? null)) {
                            $item->{$name} = $data[$name];
                        }
                        break;
                    case 'image':
                        if ($request->boolean('remove_'.$name)) {
                            $this->deleteFile($item->{$name});
                            $item->{$name} = null;
                        }
                        if ($request->hasFile($name)) {
                            $this->deleteFile($item->{$name});
                            $item->{$name} = $this->storeUpload($request->file($name), $field['dir'] ?? $r['slug']);
                        }
                        break;
                    case 'belongsToMany':
                    case 'gallery':
                    case 'stops':
                    case 'contacts':
                    case 'schedules':
                    case 'routeVessels':
                        $after[] = $field;
                        break;
                    default:
                        if (array_key_exists($name, $data)) {
                            $item->{$name} = $data[$name] === '' ? null : $data[$name];
                        }
                }
            }

            if ($item instanceof FareRate && $item->is_active) {
                $item->save();
                $item->makeActive();
            } else {
                $item->save();
            }

            foreach ($after as $field) {
                $name = $field['name'];
                if ($field['type'] === 'belongsToMany') {
                    $ids = array_map('intval', $data[$name] ?? []);
                    $sync = [];
                    foreach (array_values($ids) as $i => $id) {
                        $sync[$id] = $name === 'vessels' ? ['sort' => $i] : [];
                    }
                    $item->{$name}()->sync($sync);
                }
                if ($field['type'] === 'gallery' && $item instanceof Vessel) {
                    $this->saveGallery($request, $item);
                }
                // The marker is only sent when the editor actually rendered, so a page
                // without JavaScript can never wipe the saved numbers.
                if ($field['type'] === 'contacts' && $item instanceof Vessel && $request->has('contacts_present')) {
                    $this->saveContacts($item, $data['contacts'] ?? []);
                }
                if ($field['type'] === 'schedules' && $item instanceof Vessel && $request->has('trips_present')) {
                    $this->saveTrips($item, $data['trips'] ?? []);
                }
                if ($field['type'] === 'routeVessels' && $item instanceof WaterRoute && $request->has('route_vessels_present')) {
                    // Launches with a trip here are locked in the form (not submitted), so keep them.
                    $onTrips = $item->schedules()->with('vessels')->get()->flatMap->vessels->pluck('id');
                    $item->vessels()->sync($onTrips->merge($data['route_vessels'] ?? [])->map(fn ($id) => (int) $id)->unique()->all());
                }
                if ($field['type'] === 'stops' && $item instanceof WaterRoute) {
                    $item->stops()->delete();
                    foreach (array_values($data['stops']) as $seq => $s) {
                        $item->stops()->create([
                            'ghat_id' => (int) $s['ghat_id'],
                            'seq' => $seq,
                            'km_from_origin' => (float) $s['km'],
                            'printed_deck_fare' => filled($s['printed'] ?? null) ? (int) $s['printed'] : null,
                        ]);
                    }
                    $item->syncEnds();
                }
            }
        });
    }

    /** Add, update and delete the phone numbers edited on the launch form. */
    protected function saveContacts(Vessel $vessel, array $rows): void
    {
        $existing = $vessel->contacts()->get()->keyBy('id');
        foreach ($rows as $row) {
            $contact = $existing->pull((int) ($row['id'] ?? 0)) ?? $vessel->contacts()->make();
            $contact->fill([
                'phone' => $row['phone'],
                'label' => $row['label'] ?? null,
                'person' => $row['person'] ?? null,
                'is_primary' => ! empty($row['is_primary']),
            ])->save();
        }
        $existing->each->delete();
    }

    /**
     * Save the trips edited on the launch form. A trip shared with other launches
     * (rotation) is copied before it is changed, so the other launches keep their time.
     */
    protected function saveTrips(Vessel $vessel, array $rows): void
    {
        $existing = $vessel->schedules()->withCount('vessels')->get()->keyBy('id');
        foreach ($rows as $row) {
            $trip = $existing->pull((int) ($row['id'] ?? 0));
            $values = [
                'water_route_id' => (int) $row['water_route_id'],
                'from_ghat_id' => (int) $row['from_ghat_id'],
                'to_ghat_id' => (int) $row['to_ghat_id'],
                'departure_time' => $row['departure_time'].':00',
                'arrival_time' => filled($row['arrival_time'] ?? null) ? $row['arrival_time'].':00' : null,
                'time_label' => $row['time_label'] ?? null,
                'frequency' => $row['frequency'],
                'days' => $row['days'] ?? null,
                'remarks' => $row['remarks'] ?? null,
                'is_active' => ! empty($row['is_active']),
            ];

            if (! $trip) {
                $vessel->schedules()->attach(Schedule::create($values)->id);

                continue;
            }

            // A new departure time makes the old display text wrong, so go back to the automatic one.
            if (substr((string) $trip->departure_time, 0, 5) !== $row['departure_time'] && $values['time_label'] === $trip->time_label) {
                $values['time_label'] = null;
            }

            $changed = collect($values)->contains(function ($value, $key) use ($trip) {
                $old = $trip->{$key};
                if (str_ends_with($key, '_time') && $old) {
                    $old = substr($old, 0, 5).':00';
                }

                return (string) $old !== (string) $value;
            });
            if (! $changed) {
                continue;
            }

            if ($trip->vessels_count > 1) {
                $copy = $trip->replicate(['vessels_count', 'pivot']);
                $copy->fill($values)->save();
                $vessel->schedules()->attach($copy->id, ['sort' => $trip->pivot->sort]);
                $vessel->schedules()->detach($trip->id);
            } else {
                Schedule::whereKey($trip->id)->first()->fill($values)->save();
            }
        }

        // Removed rows leave this launch; a trip no other launch sails is deleted.
        foreach ($existing as $trip) {
            $vessel->schedules()->detach($trip->id);
            if ($trip->vessels_count <= 1) {
                Schedule::whereKey($trip->id)->delete();
            }
        }
    }

    protected function saveGallery(Request $request, Vessel $vessel): void
    {
        foreach ((array) $request->input('gallery_delete', []) as $id) {
            $img = $vessel->images()->whereKey((int) $id)->first();
            if ($img) {
                $this->deleteFile($img->path);
                $img->delete();
            }
        }
        foreach ((array) $request->input('gallery_caption', []) as $id => $caption) {
            $vessel->images()->whereKey((int) $id)->update(['caption' => $caption]);
        }
        foreach ((array) $request->input('gallery_sort', []) as $id => $sort) {
            $vessel->images()->whereKey((int) $id)->update(['sort' => (int) $sort]);
        }
        $next = (int) $vessel->images()->max('sort') + 1;
        foreach ($request->file('gallery_new', []) as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $vessel->images()->create(['path' => $this->storeUpload($file, 'vessels'), 'sort' => $next++]);
            }
        }
    }

    /** Files go straight into public/uploads/{dir} — no storage:link needed. */
    protected function storeUpload(UploadedFile $file, string $dir): string
    {
        $rel = trim(config('launch.upload_dir', 'uploads'), '/').'/'.$dir;
        File::ensureDirectoryExists(public_path($rel));
        $name = now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.'.$file->getClientOriginalExtension();
        $file->move(public_path($rel), $name);

        return $rel.'/'.$name;
    }

    protected function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, trim(config('launch.upload_dir', 'uploads'), '/').'/') && File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }

    protected function attributeNames(array $r): array
    {
        $names = [];
        foreach (Resources::fields($r) as $field) {
            $names[$field['name']] = $field['label'];
        }

        return $names + ['stops.*.ghat_id' => 'ঘাট', 'stops.*.km' => 'দূরত্ব', 'gallery_new.*' => 'ছবি', 'contacts.*.phone' => 'যোগাযোগ নম্বর',
            'trips.*.water_route_id' => 'রুট', 'trips.*.from_ghat_id' => 'ছাড়ার ঘাট', 'trips.*.to_ghat_id' => 'গন্তব্য ঘাট',
            'trips.*.departure_time' => 'ছাড়ার সময়', 'trips.*.arrival_time' => 'পৌঁছানোর সময়', 'trips.*.frequency' => 'চলাচলের ধরন'];
    }
}
