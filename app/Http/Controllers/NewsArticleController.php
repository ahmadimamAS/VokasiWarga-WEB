<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NewsArticleController extends Controller
{
    public function show(NewsArticle $newsArticle): Response
    {
        $isAdmin = request()->user()?->role === 'admin';
        abort_unless(
            $isAdmin || ($newsArticle->is_published && $newsArticle->published_at?->isPast()),
            404,
        );

        return Inertia::render('NewsDetail', [
            'article' => $newsArticle->load('author:id,name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateArticle($request);
        $published = (bool) $validated['is_published'];
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if ($image) {
            $validated['image_path'] = $this->storeImage($image);
        }

        NewsArticle::create([
            ...$validated,
            'author_id' => $request->user()->id,
            'slug' => $this->uniqueSlug($validated['title']),
            'published_at' => $published ? now() : null,
        ]);

        return back()->with('success', 'Berita berhasil disimpan.');
    }

    public function update(Request $request, NewsArticle $newsArticle): RedirectResponse
    {
        $validated = $this->validateArticle($request);
        $published = (bool) $validated['is_published'];
        $image = $validated['image'] ?? null;
        unset($validated['image']);
        $oldImagePath = $newsArticle->image_path;

        if ($image) {
            $validated['image_path'] = $this->storeImage($image);
        }

        $newsArticle->update([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['title'], $newsArticle->id),
            'published_at' => $published ? ($newsArticle->published_at ?? now()) : null,
        ]);

        if ($image && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return back()->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(NewsArticle $newsArticle): RedirectResponse
    {
        $imagePath = $newsArticle->image_path;
        $newsArticle->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('success', 'Berita berhasil dihapus.');
    }

    private function validateArticle(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'scope' => ['required', 'in:desa,luar'],
            'excerpt' => ['required', 'string', 'max:600'],
            'body' => ['required', 'string', 'max:20000'],
            'source_name' => ['required', 'string', 'max:160'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('news', 'public');

        if (! $path) {
            throw ValidationException::withMessages([
                'image' => 'Gambar berita gagal disimpan. Silakan coba kembali.',
            ]);
        }

        return $path;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'berita';
        $slug = $base;
        $suffix = 1;

        while (NewsArticle::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
