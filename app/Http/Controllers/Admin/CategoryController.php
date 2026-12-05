<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:120',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'meta_keywords' => 'nullable|string|max:500',
        ]);

        $imagePath = $request->image;
        if ($request->hasFile('image_file')) {
            $imagePath = $request->file('image_file')->store('categories', 'public');
        }

        $baseSlug = Str::slug($request->filled('slug') ? $request->slug : $request->name);
        $slug = $baseSlug;
        $count = Category::where('slug', 'like', "{$baseSlug}%")->count();
        if ($count > 0 && Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-".($count + 1);
        }

        Category::create([
            'name' => $request->name,
            'slug' => $slug,
            'image' => $imagePath,
            'description' => $request->description,
            'is_featured' => $request->boolean('is_featured', true),
            'sort_order' => (int) $request->sort_order,
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'meta_keywords' => $request->input('meta_keywords'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:120',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'meta_keywords' => 'nullable|string|max:500',
        ]);

        $imagePath = $category->image;
        if ($request->hasFile('image_file')) {
            $imagePath = $request->file('image_file')->store('categories', 'public');
        } elseif ($request->filled('image')) {
            $imagePath = $request->image;
        }

        $slug = $category->slug;
        if ($request->filled('slug')) {
            $candidateSlug = Str::slug($request->slug);
            if ($candidateSlug !== '' && $candidateSlug !== $category->slug) {
                if (Category::where('slug', $candidateSlug)->where('id', '!=', $category->id)->exists()) {
                    $candidateSlug .= '-'.$category->id;
                }
                $slug = $candidateSlug;
            }
        }

        $category->update([
            'name' => $request->name,
            'slug' => $slug,
            'image' => $imagePath,
            'description' => $request->description,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => (int) $request->sort_order,
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'meta_keywords' => $request->input('meta_keywords'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }
}
