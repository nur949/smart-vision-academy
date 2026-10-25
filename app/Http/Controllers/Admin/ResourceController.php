<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Sanitizer;
use App\Support\Spreadsheet;
use App\Support\Uploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One controller for every resource declared in config/admin.php:
 * list (search, filters, date range, export), create, edit, delete, toggles.
 * Each resource declares the permission it needs and an optional staff scope.
 */
class ResourceController extends Controller
{
    protected function resource(string $key): array
    {
        $res = config("admin.resources.$key");
        abort_unless($res, 404);
        abort_unless(request()->user()->hasPermission($res['perm'] ?? null), 403, 'Your role does not have access to this section.');
        return $res + ['key' => $key];
    }

    protected function query(array $res)
    {
        $model = new $res['model'];
        $query = $model->newQuery();
        if (method_exists($model, 'scopeForStaff')) {
            $query->forStaff(request()->user());
        }
        if ($w = $res['where'] ?? null) {
            $query->where($w[0], $w[1]);
        }
        return $query;
    }

    public function index(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        $query = $this->query($res);

        foreach ($res['columns'] as $col) {
            if (($col['type'] ?? null) === 'relation') {
                $query->with(Str::before($col['relation'], '.'));
            }
            if (($col['type'] ?? null) === 'count') {
                $query->withCount($col['relation']);
            }
        }
        if ($with = $res['with'] ?? null) {
            $query->with($with);
        }

        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($w) use ($res, $q) {
                foreach ($res['search'] ?? [] as $field) {
                    if (str_contains($field, '.')) {
                        [$rel, $col] = explode('.', $field, 2);
                        $w->orWhereHas($rel, fn ($r) => $r->where($col, 'like', "%{$q}%"));
                    } else {
                        $w->orWhere($field, 'like', "%{$q}%");
                    }
                }
            });
        }

        $filters = [];
        foreach ($res['filters'] ?? [] as $column => $f) {
            $options = $f['options'] ?? null;
            if (! $options && ! empty($f['model'])) {
                $options = $f['model']::query()->when($f['scope'] ?? null, fn ($q, $s) => $q->where($s[0], $s[1]))
                    ->orderBy($f['order_by'] ?? 'id')->get()->mapWithKeys(fn ($m) => [$m->id => $m->{$f['display'] ?? 'name'}])->all();
            }
            $filters[$column] = ['label' => $f['label'], 'options' => $options ?: [], 'chips' => $f['chips'] ?? false];
            if ($request->filled("f_$column")) {
                $query->where($column, $request->get("f_$column"));
            }
        }

        $dateCol = $res['date_filter'] ?? 'created_at';
        if ($request->filled('from')) {
            $query->where($dateCol, '>=', $request->date('from')->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where($dateCol, '<=', $request->date('to')->endOfDay());
        }

        [$orderCol, $orderDir] = $res['order'] ?? ['id', 'desc'];
        $query->orderBy($orderCol, $orderDir)->orderByDesc('id');

        if ($format = $request->get('export')) {
            abort_unless($res['export'] ?? false, 404);
            ActivityLog::record('export', null, 'Exported '.$res['title']);
            return $this->export($res, $query, $format === 'xlsx' ? 'xlsx' : 'csv');
        }

        $items = $query->paginate($res['per_page'] ?? 25)->withQueryString();

        return view('admin.resource.index', compact('res', 'items', 'filters'));
    }

    public function create(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        abort_if(($res['can_create'] ?? true) === false, 404);
        $item = new $res['model'];
        foreach ($res['fields'] as $name => $field) {
            if (array_key_exists('default', $field)) {
                $item->{$name} = $field['default'];
            }
            if ($request->filled($name)) {
                $item->{$name} = $request->get($name);
            }
        }
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function store(Request $request, string $resource)
    {
        $res = $this->resource($resource);
        abort_if(($res['can_create'] ?? true) === false, 404);
        $item = new $res['model'];
        $this->save($request, $res, $item);
        ActivityLog::record('create', $item, 'Created '.strtolower($res['singular']).': '.$this->labelOf($res, $item));
        return redirect()->route('admin.resource.edit', [$resource, $item->id])->with('success', $res['singular'].' created.');
    }

    public function edit(string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->query($res)->findOrFail($id);
        return view('admin.resource.form', compact('res', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $item = $this->query($res)->findOrFail($id);
        $this->save($request, $res, $item);
        $changed = array_keys(Arr::except($item->getChanges(), ['updated_at']));
        ActivityLog::record('update', $item, 'Updated '.strtolower($res['singular']).': '.$this->labelOf($res, $item), $changed ? ['fields' => $changed] : []);
        return back()->with('success', $res['singular'].' saved.');
    }

    public function destroy(string $resource, int $id)
    {
        $res = $this->resource($resource);
        abort_if(($res['can_delete'] ?? true) === false, 403);
        $item = $this->query($res)->findOrFail($id);
        if (($p = $res['protect_delete'] ?? null) && $item->{$p}) {
            return back()->with('error', 'This is a system record. Deactivate it instead of deleting.');
        }
        foreach ($res['fields'] as $name => $field) {
            if (in_array($field['type'], ['image', 'file', 'video'], true)) {
                Uploader::delete($item->{$name});
            }
        }
        ActivityLog::record('delete', $item, 'Deleted '.strtolower($res['singular']).': '.$this->labelOf($res, $item));
        $item->delete();
        Cache::forget('site_settings');
        return redirect()->route('admin.resource.index', $resource)->with('success', $res['singular'].' deleted.');
    }

    public function toggle(Request $request, string $resource, int $id)
    {
        $res = $this->resource($resource);
        $field = (string) $request->get('field', 'is_active');
        abort_unless(($res['fields'][$field]['type'] ?? null) === 'toggle', 422);
        $item = $this->query($res)->findOrFail($id);
        $item->{$field} = ! $item->{$field};
        $item->save();
        ActivityLog::record('toggle', $item, ucfirst(str_replace('_', ' ', $field)).' set to '.($item->{$field} ? 'on' : 'off').' for '.$this->labelOf($res, $item));
        return response()->json(['value' => (bool) $item->{$field}]);
    }

    protected function labelOf(array $res, Model $item): string
    {
        $first = array_key_first($res['columns']);
        foreach ([$res['label'] ?? null, 'title', 'name', 'code', $first] as $attr) {
            if ($attr && $item->{$attr}) {
                return Str::limit((string) $item->{$attr}, 80);
            }
        }
        return '#'.$item->id;
    }

    protected function save(Request $request, array $res, Model $item): void
    {
        $rules = [];
        foreach ($res['fields'] as $name => $field) {
            $rule = $field['rules'] ?? 'nullable';
            switch ($field['type']) {
                case 'image':
                    $rules[$name] = (str_contains($rule, 'required') && ! $item->exists ? 'required' : 'nullable').'|image|mimes:jpg,jpeg,png,gif,webp|max:8192';
                    continue 2;
                case 'video':
                    $rules[$name] = 'nullable|file|mimes:'.implode(',', Uploader::VIDEO_EXT).'|max:102400';
                    continue 2;
                case 'file':
                    $rules[$name] = 'nullable|file|mimes:'.($field['mimes'] ?? implode(',', array_merge(Uploader::DOC_EXT, Uploader::IMAGE_EXT))).'|max:'.($field['max_kb'] ?? 51200);
                    continue 2;
                case 'toggle':
                case 'list':
                case 'keyvalue':
                case 'info':
                case 'virtual':
                    continue 2;
                case 'multiselect':
                    // An unknown id would fail the pivot insert after sync() already detached the old rows.
                    $rules[$name] = 'nullable|array';
                    $rules[$name.'.*'] = 'integer|exists:'.(new $field['model'])->getTable().',id';
                    continue 2;
                case 'slug':
                    $rules[$name] = 'nullable|max:200|regex:/^[a-z0-9\-]*$/';
                    continue 2;
                case 'code_upper':
                    $request->merge([$name => strtoupper(trim((string) $request->input($name)))]);
                    $rule .= '|unique:'.$item->getTable().','.$name.($item->exists ? ','.$item->id : '');
                    break;
                case 'unique':
                    $rule .= '|unique:'.$item->getTable().','.$name.($item->exists ? ','.$item->id : '');
                    break;
                case 'select':
                    $rule .= '|in:'.implode(',', array_map('strval', array_keys($field['options'])));
                    break;
                case 'belongs':
                    $rule .= '|integer';
                    break;
                case 'date':
                case 'datetime':
                    $rule .= '|date';
                    break;
                case 'money':
                case 'decimal':
                    $rule .= '|numeric|min:0';
                    break;
                case 'number':
                    $rule .= '|integer';
                    break;
            }
            $rules[$name] = $rule;
        }
        if (method_exists($res['model'], 'adminRules')) {
            $rules += $res['model']::adminRules($request);
        }
        $request->validate($rules);

        $syncs = [];
        foreach ($res['fields'] as $name => $field) {
            if (($lock = $field['lock'] ?? null) && $item->exists && $item->{$lock}) {
                continue;
            }
            if (! empty($field['lock_existing']) && $item->exists) {
                continue;
            }
            switch ($field['type']) {
                case 'info':
                case 'virtual':
                    break;
                case 'multiselect':
                    $syncs[$field['relation'] ?? $name] = array_filter(array_map('intval', (array) $request->input($name, [])));
                    break;
                case 'toggle':
                    $item->{$name} = $request->boolean($name);
                    break;
                case 'image':
                case 'file':
                case 'video':
                    if ($request->hasFile($name)) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = Uploader::store($request->file($name), $res['key'], ! empty($field['private']));
                    } elseif ($request->boolean("remove_$name")) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = null;
                    }
                    break;
                case 'list':
                    $lines = preg_split('/\r\n|\r|\n/', (string) $request->input($name));
                    $item->{$name} = array_values(array_filter(array_map(fn ($l) => clean_dashes(trim($l)), $lines), 'strlen'));
                    break;
                case 'keyvalue':
                    $keys = (array) $request->input("{$name}_keys", []);
                    $vals = (array) $request->input("{$name}_values", []);
                    $pairs = [];
                    foreach ($keys as $i => $k) {
                        if (trim((string) $k) !== '') {
                            $pairs[] = ['label' => clean_dashes(trim($k)), 'value' => clean_dashes(trim((string) ($vals[$i] ?? '')))];
                        }
                    }
                    $item->{$name} = $pairs;
                    break;
                case 'slug':
                    $slug = Str::slug($request->input($name) ?: $request->input($field['source']));
                    if ($slug === '') {
                        // Bangla titles produce an empty slug; fall back to a short random one.
                        $slug = $item->{$name} ?: Str::lower(Str::random(8));
                    }
                    $item->{$name} = $this->uniqueSlug($item, $name, $slug);
                    break;
                case 'belongs':
                    $val = $request->input($name) ?: null;
                    if (! empty($field['self']) && $item->exists && (int) $val === $item->id) {
                        $val = null;
                    }
                    $item->{$name} = $val;
                    break;
                case 'number':
                    $item->{$name} = $request->input($name) === null || $request->input($name) === '' ? ($field['default'] ?? null) : (int) $request->input($name);
                    break;
                case 'money':
                case 'decimal':
                    $item->{$name} = $request->filled($name) ? round((float) $request->input($name), 2) : ($field['default'] ?? null);
                    break;
                case 'code_upper':
                    $item->{$name} = strtoupper(trim((string) $request->input($name))) ?: null;
                    break;
                case 'richtext':
                    $item->{$name} = $request->filled($name) ? Sanitizer::html(clean_dashes($request->input($name))) : null;
                    break;
                case 'url':
                    $url = trim((string) $request->input($name));
                    $item->{$name} = preg_match('#^https?://#i', $url) ? $url : (str_starts_with($url, '/') ? $url : null);
                    break;
                case 'date':
                case 'datetime':
                    $item->{$name} = $request->filled($name) ? $request->input($name) : null;
                    break;
                case 'textarea':
                case 'text':
                case 'unique':
                    $item->{$name} = $request->filled($name) ? clean_dashes(trim((string) $request->input($name))) : null;
                    break;
                default:
                    $item->{$name} = $request->filled($name) ? $request->input($name) : ($field['default'] ?? null);
            }
        }

        if (! $item->exists && in_array('created_by', $item->getConnection()->getSchemaBuilder()->getColumnListing($item->getTable()), true)) {
            $item->created_by = $request->user()->id;
        }

        $item->save();

        foreach ($syncs as $relation => $ids) {
            $item->{$relation}()->sync($ids);
        }

        if (method_exists($item, 'afterAdminSave')) {
            $item->afterAdminSave($request);
        }
        Cache::forget('site_settings');
    }

    protected function uniqueSlug(Model $item, string $column, string $slug): string
    {
        $base = $slug;
        $i = 2;
        while ($item->newQuery()->where($column, $slug)->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    protected function export(array $res, $query, string $format)
    {
        $cols = $res['export_columns'] ?? collect($res['columns'])->mapWithKeys(fn ($c, $k) => [($c['type'] ?? '') === 'relation' ? $c['relation'].'.'.$c['attribute'] : $k => $c['label'] ?? $k])->all();
        $rows = (function () use ($query, $cols) {
            foreach ($query->cursor() as $row) {
                $out = [];
                foreach (array_keys($cols) as $path) {
                    $val = data_get($row, $path);
                    if ($val instanceof \DateTimeInterface) {
                        $val = dhaka_time($val);
                    } elseif (is_bool($val)) {
                        $val = $val ? 'Yes' : 'No';
                    } elseif (is_array($val)) {
                        $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                    }
                    $out[] = $val;
                }
                yield $out;
            }
        })();
        return Spreadsheet::download($res['key'].'-'.now()->format('Y-m-d'), array_values($cols), $rows, $format);
    }
}
