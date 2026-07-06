<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function index(): View
    {
        $landingPages = LandingPage::with('product')->latest()->paginate(15);

        return view('landing-pages.index', compact('landingPages'));
    }

    public function create(): View
    {
        $products = Product::where('status', 'active')->orderBy('name')->get();

        return view('landing-pages.form', ['landingPage' => new LandingPage, 'products' => $products]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data = $this->handleArrays($request, $data);

        LandingPage::create($data);

        return redirect()->route('landing-pages.index')->with('success', 'Landing page créée avec succès.');
    }

    public function edit(LandingPage $landingPage): View
    {
        $products = Product::where('status', 'active')->orderBy('name')->get();

        return view('landing-pages.form', compact('landingPage', 'products'));
    }

    public function update(Request $request, LandingPage $landingPage): RedirectResponse
    {
        $data = $this->validated($request);

        if ($landingPage->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug($data['title'], $landingPage->id);
        }

        $data = $this->handleArrays($request, $data, $landingPage);

        $landingPage->update($data);

        return redirect()->route('landing-pages.index')->with('success', 'Landing page mise à jour avec succès.');
    }

    public function destroy(LandingPage $landingPage): RedirectResponse
    {
        $landingPage->delete();

        return redirect()->route('landing-pages.index')->with('success', 'Landing page supprimée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
            'advantages_text' => ['nullable', 'string'],
            'testimonials_text' => ['nullable', 'string'],
            'images.*' => ['nullable', 'image', 'max:4096'],
        ]);
    }

    private function handleArrays(Request $request, array $data, ?LandingPage $landingPage = null): array
    {
        $data['advantages'] = collect(explode("\n", $data['advantages_text'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
        unset($data['advantages_text']);

        $data['testimonials'] = collect(explode("\n", $data['testimonials_text'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->map(function ($line) {
                $parts = array_map('trim', explode('|', $line));

                return [
                    'name' => $parts[0] ?? '',
                    'text' => $parts[1] ?? '',
                    'rating' => (int) ($parts[2] ?? 5),
                ];
            })
            ->values()
            ->all();
        unset($data['testimonials_text']);

        $images = $landingPage->images ?? [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $images[] = $file->store('landing-pages', 'public');
            }
        }
        $data['images'] = $images;

        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while (LandingPage::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
