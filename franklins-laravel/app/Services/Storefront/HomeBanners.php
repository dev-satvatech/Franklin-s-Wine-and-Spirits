<?php

namespace App\Services\Storefront;

use App\Models\HomeBanner;
use App\Services\Media\MediaManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The banners of the home page's slider. */
class HomeBanners
{
    public function __construct(private readonly MediaManager $media) {}

    /**
     * What the home page shows: enabled banners in the saved order. Read on every visit, so a change shows at once.
     *
     * @return list<array{image: string, phone: ?string, url: ?string, alt: string}>
     */
    public function slides(): array
    {
        return HomeBanner::query()->active()->inOrder()->with('media')->get()
            ->map(fn (HomeBanner $banner) => [
                'image' => $banner->imageUrl(),
                'phone' => $banner->imageUrl(HomeBanner::PHONE_IMAGE),
                'url' => $banner->link(),
                'alt' => $banner->home_banner_alt,
            ])
            ->filter(fn (array $slide) => $slide['image'] !== null)
            ->values()->all();
    }

    /** All of them, for the Admin Panel. @return Collection<int, HomeBanner> */
    public function managed(): Collection
    {
        return HomeBanner::query()->inOrder()->with('media')->get();
    }

    /**
     * A new banner goes to the end of the slider.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, UploadedFile|null>  $images  by collection; each replaces the one there was
     */
    public function save(HomeBanner $banner, array $fields, array $images, bool $removePhoneImage = false): void
    {
        DB::transaction(function () use ($banner, $fields, $images, $removePhoneImage) {
            $images = array_filter($images);
            $banner->fill($fields);
            if (! $banner->exists) {
                $banner->home_banner_sort_order = HomeBanner::query()->max('home_banner_sort_order') + 1;
            }
            $removePhoneImage = $removePhoneImage && ! isset($images[HomeBanner::PHONE_IMAGE]);
            foreach (array_keys($images + ($removePhoneImage ? [HomeBanner::PHONE_IMAGE => null] : [])) as $collection) {
                $banner->{HomeBanner::DEFAULTS[$collection]} = null;
            }
            $banner->save();

            foreach ($images as $collection => $image) {
                $this->media->add($banner, $collection, $image, $banner->home_banner_alt);
            }
            if ($removePhoneImage) {
                $this->media->clear($banner, HomeBanner::PHONE_IMAGE);
            }
        });
    }

    public function setActive(HomeBanner $banner, bool $active): void
    {
        $banner->home_banner_is_active = $active;
        $banner->save();
    }

    /**
     * @param  list<int>  $ids  every banner, in the new order
     *
     * @throws ValidationException when a banner was added or deleted after the page was opened
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $banners = HomeBanner::query()->lockForUpdate()->get()->keyBy('home_banner_id');
            if (count($ids) !== $banners->count() || $banners->except($ids)->isNotEmpty()) {
                throw ValidationException::withMessages(['order' => 'The list of banners has changed. Refresh the page and try again.']);
            }
            foreach ($ids as $i => $id) {
                $banners[$id]->home_banner_sort_order = $i + 1;
                $banners[$id]->save();
            }
        });
    }

    /** The media library deletes the uploaded files with it. Images that came with the website stay in public/. */
    public function delete(HomeBanner $banner): void
    {
        $banner->delete();
    }
}
