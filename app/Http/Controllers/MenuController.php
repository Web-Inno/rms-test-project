<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->routeIs('admin.menus')) {
            $resource = 'menus';
            $title = 'Menu';
            $columns = ['image_url' => 'Image', 'name' => 'Name', 'category' => 'Category', 'price' => 'Price', 'stock_quantity' => 'Stock', 'is_available' => 'Available'];
            $fields = $this->formFields();
            $search = trim((string) $request->query('q', ''));
            $filterCategory = (string) $request->query('category', '');
            $filterAvailability = (string) $request->query('availability', '');
            $filterStock = (string) $request->query('stock', '');

            $records = Menu::query()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }))
                ->when($filterCategory !== '', fn ($query) => $query->where('category', $filterCategory))
                ->when($filterAvailability === 'available', fn ($query) => $query->where('is_available', true))
                ->when($filterAvailability === 'hidden', fn ($query) => $query->where('is_available', false))
                ->when($filterStock === 'out', fn ($query) => $query->whereNotNull('stock_quantity')->where('stock_quantity', '<=', 0))
                ->when($filterStock === 'low', fn ($query) => $query->whereNotNull('stock_quantity')->whereBetween('stock_quantity', [1, 5]))
                ->when($filterStock === 'in_stock', fn ($query) => $query->where(fn ($q) => $q->whereNull('stock_quantity')->orWhere('stock_quantity', '>', 0)))
                ->when($filterStock === 'unlimited', fn ($query) => $query->whereNull('stock_quantity'))
                ->latest()
                ->paginate(15)
                ->withQueryString();

            $categoryOptions = Category::query()->orderBy('name')->pluck('name', 'name')->all();
            $filters = [
                'category' => [
                    'label' => 'All Categories',
                    'value' => $filterCategory,
                    'options' => $categoryOptions,
                ],
                'availability' => [
                    'label' => 'All Availability',
                    'value' => $filterAvailability,
                    'options' => ['available' => 'Available', 'hidden' => 'Hidden'],
                ],
                'stock' => [
                    'label' => 'All Stock',
                    'value' => $filterStock,
                    'options' => ['in_stock' => 'In Stock', 'low' => 'Low Stock (1-5)', 'out' => 'Out of Stock', 'unlimited' => 'Unlimited'],
                ],
            ];

            return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search', 'filters'));
        }

        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:255'],
            'sort' => ['sometimes', 'in:newest,oldest,price_asc,price_desc,name_asc'],
        ]);
        $category = $validated['category'] ?? 'all';
        $sort = $validated['sort'] ?? 'newest';

        $menus = Menu::query()
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('created_at')->orderBy('id'))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price')->orderByDesc('created_at'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price')->orderByDesc('created_at'))
            ->when($sort === 'name_asc', fn ($query) => $query->orderBy('name'))
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->pluck('name');
        if ($categories->isEmpty()) {
            $categories = Menu::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category');
        }

        return view('pages.index', compact('menus', 'categories', 'category', 'sort'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return $this->resourceForm(null);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);
        $data['is_available'] = $request->boolean('is_available');
        $this->ensureCategoryExists($data['category'] ?? null);
        if ($request->hasFile('image')) {
            $storedPath = $request->file('image')->store('menu-images', 'public');
            \App\Support\PublicStorageMirror::sync($storedPath);
            $data['image_url'] = 'storage/'.$storedPath;
        }
        unset($data['image']);
        $menu = Menu::create($data);

        return redirect()->route('admin.menus')->with('success', 'Menu item created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Menu $menu): View
    {
        $relatedMenus = Menu::query()
            ->where('id', '!=', $menu->id)
            ->where('is_available', true)
            ->when(
                filled($menu->category),
                fn ($query) => $query->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$menu->category])
            )
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        return view('pages.show', compact('menu', 'relatedMenus'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        return $this->resourceForm(Menu::findOrFail($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $menu = Menu::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);
        $data['is_available'] = $request->boolean('is_available');
        if (array_key_exists('category', $data)) {
            $this->ensureCategoryExists($data['category']);
        }
        if ($request->hasFile('image')) {
            $this->deleteStoredImage($menu->image_url);
            $storedPath = $request->file('image')->store('menu-images', 'public');
            \App\Support\PublicStorageMirror::sync($storedPath);
            $data['image_url'] = 'storage/'.$storedPath;
        }
        unset($data['image']);
        $menu->update($data);

        return redirect()->route('admin.menus')->with('success', 'Menu item updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $menu = Menu::findOrFail($id);
        $this->deleteStoredImage($menu->image_url);
        $menu->delete();

        return redirect()->route('admin.menus')->with('success', 'Menu item deleted successfully.');
    }

    private function resourceForm(?Menu $record): View
    {
        $resource = 'menus';
        $title = 'Menu';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'price' => ['label' => 'Price (MMK)', 'type' => 'number', 'required' => true, 'step' => '1', 'min' => '0'],
            'category' => [
                'label' => 'Category',
                'type' => 'searchable_select',
                'nullable' => true,
                'placeholder' => 'Select a category...',
                'options' => Category::query()->orderBy('name')->pluck('name', 'name')->all(),
            ],
            'image' => ['label' => 'Menu image', 'type' => 'file', 'accept' => 'image/*'],
            'stock_quantity' => ['label' => 'In-Stock Qty (blank = unlimited)', 'type' => 'number', 'min' => '0', 'step' => '1'],
            'is_available' => ['label' => 'Available', 'type' => 'checkbox'],
        ];
    }

    private function ensureCategoryExists(?string $categoryName): void
    {
        $clean = trim((string) $categoryName);
        if ($clean === '') {
            return;
        }
        Category::firstOrCreate(
            ['name' => $clean],
            ['slug' => Str::slug($clean) ?: Str::lower(preg_replace('/\s+/', '-', $clean))]
        );
    }

    private function deleteStoredImage(?string $imageUrl): void
    {
        if ($imageUrl && str_starts_with($imageUrl, 'storage/menu-images/')) {
            $relative = substr($imageUrl, strlen('storage/'));
            Storage::disk('public')->delete($relative);
            \App\Support\PublicStorageMirror::delete($relative);
        }
    }
}
