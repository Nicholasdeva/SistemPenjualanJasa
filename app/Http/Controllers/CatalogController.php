<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use App\Models\ServicePackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{/*  */
    // menampilkan grid jasa yang tayang
    public function index(Request $request)
    {
        $categories = Category::orderBy('name')->get();

        $q        = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $sort     = in_array($request->query('sort'), ['latest', 'price_asc', 'price_desc'], true) ? $request->query('sort') : 'latest';

        // ILIKE di PostgreSQL (tidak peka huruf besar/kecil); LIKE untuk SQLite saat testing.
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $services = Service::query()
            ->visibleInCatalog()
            ->with(['seller:id,name', 'category:id,name', 'packages' => fn ($q) => $q->orderBy('price')])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->addSelect(['min_price' => ServicePackage::selectRaw('min(price)')->whereColumn('service_id', 'services.id')])
            ->when($q !== '', fn ($query) => $query->where('title', $like, '%' . $q . '%'))
            ->when($category !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $category)))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('min_price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('min_price'))
            ->when($sort === 'latest', fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return view('public.catalog', compact('categories', 'services'));
    }

    public function show(Service $service)
    {
        // Jasa draft atau milik penjual yang belum terverifikasi tidak bisa dibuka publik
        abort_unless(Service::visibleInCatalog()->whereKey($service->id)->exists(), 404);

        $service->load([
            'seller.sellerProfile',
            'category',
            'packages' => fn ($q) => $q->orderBy('price'),
            'reviews'  => fn ($q) => $q->with('order.buyer:id,name')->latest(),
        ]);

        $sellerStats = [
            'services' => Service::visibleInCatalog()->where('seller_id', $service->seller_id)->count(),
            'joined'   => $service->seller->created_at,
        ];

        return view('public.service-detail', compact('service', 'sellerStats'));
    }
}
