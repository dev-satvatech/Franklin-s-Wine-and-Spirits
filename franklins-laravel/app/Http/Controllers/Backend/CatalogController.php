<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\CatalogListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * What the pages of products, departments, categories, tags, brands, coupons and reviews share. admin-catalog.js sends the filters and forms in the
 * background; without JavaScript they are normal forms.
 */
abstract class CatalogController extends Controller
{
    /**
     * Search, filters, order and pages are all in the query string. The page's scripts ask the same address for JSON: the list
     * to draw again, or with ?suggest=1 the search suggestions.
     *
     * @param  string  $table  the view with the list's table
     * @param  array<string, mixed>  $page  title and intro of the page
     */
    protected function list(Request $request, CatalogListing $listing, string $table, array $page): View|JsonResponse
    {
        $filters = CatalogFilters::fromQuery($request->query(), $listing);

        return match (true) {
            ! $request->wantsJson() => view('backend.catalog.index', $page + [
                'listing' => $listing, 'filters' => $filters, 'rows' => $listing->paginate($filters), 'table' => $table,
            ]),
            $request->boolean('suggest') => response()->json(['html' => view('backend.catalog.partials.suggestions', [
                'rows' => $listing->suggestions($filters),
                'search' => $filters->search,
                'all' => $request->fullUrlWithoutQuery(['suggest']),
            ])->render()]),
            default => response()->json(['list' => view($table, ['rows' => $listing->paginate($filters)])->render()]),
        };
    }

    /** The page of what was added, where its images can be uploaded. */
    protected function added(Request $request, string $message, string $url): JsonResponse|RedirectResponse
    {
        $request->session()->flash('status', $message);

        return $request->expectsJson() ? response()->json(['redirect' => $url], 201) : redirect()->to($url);
    }

    /** The list's own query string comes along in the address, so the answer holds the same list without the row. */
    protected function deleted(Request $request, string $message, CatalogListing $listing, string $table): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'list' => view($table, ['rows' => $listing->paginate(CatalogFilters::fromQuery($request->query(), $listing))])->render()])
            : redirect()->route($listing->route())->with('status', $message.'.');
    }

    /** @param  array<string, string>  $parts  the parts of the page to draw again: data-part => HTML */
    protected function saved(Request $request, string $message, array $parts, string $url): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'parts' => $parts])
            : redirect()->to($url)->with('status', $message);
    }
}
