<?php

namespace App\Http\Controllers\Backend;

use App\Contracts\OwnsImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Media\UploadImageRequest;
use App\Models\Media;
use App\Services\Media\ImageOwners;
use App\Services\Media\ImageSlot;
use App\Services\Media\MediaManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The image cards of every page of the Admin Panel (<x-backend.image-slot>). admin-media.js sends the forms in the background
 * and gets the card back; without JavaScript they are normal forms with a redirect.
 */
class MediaController extends Controller
{
    public function __construct(private readonly MediaManager $media) {}

    public function store(UploadImageRequest $request, string $owner, int $id, string $slot): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $files = $request->file('images');
        foreach ($files as $file) {
            $this->media->add($model, $slot, $file);
        }

        return $this->done($request, $model, $place, count($files) > 1 ? count($files).' images added' : ($place->multiple ? 'Image added' : $place->label.' saved'));
    }

    public function replace(UploadImageRequest $request, string $owner, int $id, string $slot, int $media): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $this->media->replace($model, $this->image($model, $slot, $media), $request->file('images')[0]);

        return $this->done($request, $model, $place, 'Image replaced');
    }

    public function describe(Request $request, string $owner, int $id, string $slot, int $media): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $alt = $request->validate(['alt' => ['nullable', 'string', 'max:255']])['alt'] ?? null;
        $this->media->describe($this->image($model, $slot, $media), $alt);

        return $this->done($request, $model, $place, 'Image text saved');
    }

    public function reorder(Request $request, string $owner, int $id, string $slot): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $order = $request->validate(['order' => ['required', 'array', 'list', 'max:200'], 'order.*' => ['integer', 'distinct']])['order'];
        $this->media->reorder($model, $slot, array_map(intval(...), $order));

        return $this->done($request, $model, $place, 'Order saved');
    }

    public function destroy(Request $request, string $owner, int $id, string $slot, int $media): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $this->media->remove($model, $this->image($model, $slot, $media));

        return $this->done($request, $model, $place, 'Image deleted');
    }

    /** Takes away the image that came with the website. */
    public function clear(Request $request, string $owner, int $id, string $slot): JsonResponse|RedirectResponse
    {
        [$model, $place] = $this->find($owner, $id, $slot);
        $this->media->clear($model, $slot);

        return $this->done($request, $model, $place, 'Image deleted');
    }

    /** @return array{OwnsImages&Model, ImageSlot} */
    private function find(string $owner, int $id, string $slot): array
    {
        Gate::authorize(ImageOwners::permission($owner));

        return [ImageOwners::find($owner, $id), ImageOwners::slot($owner, $slot)];
    }

    /** Only an image of this very place: any other is a 404. */
    private function image(OwnsImages&Model $model, string $slot, int $id): Media
    {
        return $model->media()->where('collection_name', $slot)->findOrFail($id);
    }

    private function done(Request $request, OwnsImages&Model $model, ImageSlot $slot, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view('components.backend.image-slot', ['owner' => $model->refresh(), 'name' => $slot->name])->render()])
            : redirect()->back(fallback: route('admin.dashboard'))->with('status', $message);
    }
}
