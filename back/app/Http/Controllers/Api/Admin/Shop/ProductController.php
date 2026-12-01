<?php

namespace App\Http\Controllers\Api\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\Variant;
use App\Services\Shop\FileService;
use App\Services\Shop\ShopException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public static function adminOnly(Request $r): void
    {
        if (! $r->user()?->isAdmin()) throw new ShopException('forbidden', 403);
    }

    public function index(Request $r): JsonResponse
    {
        self::adminOnly($r);
        $list = Product::with('variants')->orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['data' => $list->map(fn ($p) => $this->view($p))]);
    }

    public function show(Request $r, Product $product): JsonResponse
    {
        self::adminOnly($r);
        return response()->json($this->view($product->load('variants')));
    }

    private function view(Product $p): array
    {
        // array_merge, а не «+»: иначе варианты без pdf_path из toArray() перекроют наши
        return array_merge($p->toArray(), [
            'variants' => $p->variants->map(fn ($v) => array_merge($v->makeVisible('pdf_path')->toArray(), ['has_pdf' => (bool) $v->pdf_path]))->values(),
        ]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'slug'                         => ['required', 'regex:/^[a-z0-9-]+$/', 'unique:shop_products,slug'.($id ? ",{$id}" : '')],
            'kind'                         => ['required', 'in:book,apparel,merch'],
            'title'                        => ['required', 'string', 'max:255'],
            'description'                  => ['nullable', 'string'],
            'translations'                 => ['nullable', 'array'],
            'images'                       => ['array', 'max:4'],
            'images.*'                     => ['string'],
            'in_stock'                     => ['boolean'],
            'is_visible'                   => ['boolean'],
            'ikpu'                         => ['nullable', 'string', 'max:32'],
            'package_code'                 => ['nullable', 'string', 'max:32'],
            'vat_percent'                  => ['integer', 'min:0', 'max:100'],
            'variants'                     => ['required', 'array', 'min:1'],
            'variants.*.id'                => ['nullable', 'integer'],
            'variants.*.format'            => ['required', 'in:print,digital,size,design,default'],
            'variants.*.language'          => ['nullable', 'in:ru,uz'],
            'variants.*.label'             => ['nullable', 'string', 'max:60'],
            'variants.*.label_translations' => ['nullable', 'array'],
            'variants.*.price'             => ['required', 'integer', 'min:0'],
            'variants.*.in_stock'          => ['boolean'],
            'variants.*.pdf_path'          => ['nullable', 'string'],
            'variants.*.image'             => ['nullable', 'string'],
        ];
    }

    private function save(Request $r, ?Product $product): Product
    {
        self::adminOnly($r);
        $v = Validator::make($r->all(), $this->rules($product?->id));
        if ($v->fails()) throw new ShopException('validation: '.$v->errors()->first(), 422);
        $d = $v->validated();
        $variants = $d['variants'];
        unset($d['variants']);
        $d['ikpu'] ??= '';
        $d['package_code'] ??= '';

        return DB::transaction(function () use ($d, $variants, $product) {
            if ($product) $product->update($d);
            else $product = Product::create($d + ['sort_order' => (Product::max('sort_order') ?? 0) + 1]);

            $keep = array_filter(array_column($variants, 'id'));
            // варианты, по которым уже были заказы, не удаляем — только снимаем с продажи
            foreach (Variant::where('product_id', $product->id)->whereNotIn('id', $keep)->get() as $old) {
                if (OrderItem::where('variant_id', $old->id)->exists()) $old->update(['in_stock' => false, 'sort_order' => 999]);
                else $old->delete();
            }
            foreach (array_values($variants) as $i => $vd) {
                $row = [
                    'format' => $vd['format'], 'language' => $vd['language'] ?? null, 'label' => $vd['label'] ?? '',
                    'label_translations' => $vd['label_translations'] ?? [], 'price' => $vd['price'], 'in_stock' => $vd['in_stock'] ?? true,
                    'pdf_path' => $vd['pdf_path'] ?? null, 'image' => $vd['image'] ?? null, 'sort_order' => $i,
                ];
                $existing = ! empty($vd['id']) ? Variant::where('id', $vd['id'])->where('product_id', $product->id)->first() : null;
                if ($existing) $existing->update($row);
                else $product->variants()->create($row);
            }
            return $product->fresh('variants');
        });
    }

    public function store(Request $r): JsonResponse
    {
        return response()->json($this->view($this->save($r, null)), 201);
    }

    public function update(Request $r, Product $product): JsonResponse
    {
        return response()->json($this->view($this->save($r, $product)));
    }

    public function destroy(Request $r, Product $product): JsonResponse
    {
        self::adminOnly($r);
        $used = OrderItem::whereIn('variant_id', $product->variants()->pluck('id'))->exists();
        if ($used) $product->update(['is_visible' => false]);
        else $product->delete();
        return response()->json(['hidden' => $used]);
    }

    public function reorder(Request $r): JsonResponse
    {
        self::adminOnly($r);
        foreach ((array) $r->input('ids', []) as $i => $id) Product::where('id', $id)->update(['sort_order' => $i + 1]);
        return response()->json(['ok' => true]);
    }

    public function uploadImage(Request $r): JsonResponse
    {
        self::adminOnly($r);
        if (Validator::make($r->all(), ['image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:30720']])->fails()) throw new ShopException('bad_file', 422);
        return response()->json(['url' => FileService::saveUploadedImage($r->file('image'))]);
    }

    public function uploadPdf(Request $r): JsonResponse
    {
        self::adminOnly($r);
        if (Validator::make($r->all(), ['pdf' => ['required', 'file', 'mimes:pdf', 'max:102400']])->fails()) throw new ShopException('bad_file', 422);
        try {
            return response()->json(['path' => FileService::savePdf($r->file('pdf')->getRealPath())]);
        } catch (ShopException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new ShopException('pdf_unsupported', 422);
        }
    }
}
