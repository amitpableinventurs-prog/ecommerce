<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the full Gift House Group catalog (apparels, corporate gifts, trophies)
 * as products of the "Gift House Group" vendor.
 *
 * Product data comes from the snapshot in database/seeders/data/gift-house-catalog.json
 * (--refresh rebuilds it from gifthousegroup.com). Product photos are downloaded,
 * resized and stored on the public disk under gifthouse/. Files already present
 * are skipped, so the command can be re-run to resume or update.
 */
class ImportGiftHouseCatalog extends Command
{
    protected $signature = 'gifthouse:import
        {--refresh : Download the latest catalog from gifthousegroup.com into the snapshot first}
        {--no-images : Import product data only}
        {--gallery=3 : Extra photos to keep per product besides the main one}
        {--concurrency=8 : Parallel image downloads}';

    protected $description = 'Import the Gift House Group catalog (products, categories, photos)';

    private const SOURCE = 'https://gifthousegroup.com';

    private const VENDOR_EMAIL = 'gifthouse@example.com';

    private const IMAGE_MAX = 900;

    public function handle(): int
    {
        ini_set('memory_limit', '1024M');
        $snapshot = database_path('seeders/data/gift-house-catalog.json');

        if ($this->option('refresh') || ! is_file($snapshot)) {
            $this->info('Downloading catalog from '.self::SOURCE.' …');
            file_put_contents($snapshot, json_encode($this->fetchCatalog(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $items = json_decode(file_get_contents($snapshot), true, flags: JSON_THROW_ON_ERROR);
        $this->info(count($items).' products in catalog.');

        $vendor = $this->vendor();
        $products = DB::transaction(fn () => $this->importProducts($vendor, $items));
        $this->info('Imported '.count($products).' products.');

        if (! $this->option('no-images')) {
            $this->importImages($items, $products);
        }

        $this->categoryImages();
        $this->call('images:thumbnails');
        $this->info('Done.');

        return self::SUCCESS;
    }

    /** Builds the snapshot: one compact record per product. */
    private function fetchCatalog(): array
    {
        $items = $this->http()->timeout(180)->acceptJson()->get(self::SOURCE.'/api/items')->throw()->json();
        $subNames = collect($this->http()->timeout(60)->acceptJson()->get(self::SOURCE.'/api/subcategories')->throw()->json())
            ->mapWithKeys(fn ($s) => [$s['id'] => trim(preg_replace('/\s+/', ' ', $s['name']))]);

        // A few items have no type; take it from other items in the same category.
        $typeByCategory = collect($items)->whereNotNull('type_name')->pluck('type_name', 'category_id');

        return collect($items)->map(fn ($i) => [
            'id' => $i['id'],
            'name' => $i['name'],
            'description' => $i['description'],
            'image_dir' => trim((string) $i['image_dir_path']),
            'type' => $i['type_name'] ?? $typeByCategory[$i['category_id']] ?? 'Corporate Gifts',
            'category' => trim(preg_replace('/\s+/', ' ', (string) $i['category_name'])),
            'subcategories' => collect($i['subcategory_ids'] ?? [])->map(fn ($id) => $subNames[$id] ?? null)
                ->filter(fn ($n) => $n && $n !== '_')->unique()->values()->all(),
            'brand' => $i['brand_name'],
            'price' => $i['price'],
            'offer_price' => $i['offer_price'],
            'size_pricing' => $i['size_based_pricing'],
            'colors' => array_values(array_filter($i['colors'] ?? [])),
            'moq' => $i['moq'],
            'created_at' => $i['created_at'],
        ])->sortByDesc('id')->values()->all();
    }

    private function vendor(): User
    {
        return User::updateOrCreate(['email' => self::VENDOR_EMAIL], [
            'company_name' => 'Gift House Group',
            'name' => 'Gift House Team',
            'phone' => '+91 98930 92931',
            'address' => '18 Dhenu Market, Near Regal Square, Indore (M.P.) 452003',
            'slug' => 'gift-house-group',
            'password' => 'password',
            'role' => User::ROLE_VENDOR,
            'is_active' => true,
        ]);
    }

    /** @return array<int, Product> products keyed by source id */
    private function importProducts(User $vendor, array $items): array
    {
        $skus = collect($items)->map(fn ($i) => 'GH-'.$i['id']);

        // Drop this vendor's products that are no longer in the catalog (frees their slugs).
        Product::where('vendor_id', $vendor->id)->whereNotIn('sku', $skus)->delete();

        $tops = [];
        $order = (int) Category::whereNull('parent_id')->whereNotIn('slug', ['apparels', 'corporate-gifts', 'trophies-awards'])->max('sort_order') + 1;
        foreach (['Apparels', 'Corporate Gifts', 'Trophies & Awards'] as $i => $name) {
            $tops[$name] = Category::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'parent_id' => null, 'sort_order' => $order + $i, 'is_active' => true,
                'description' => [
                    'Apparels' => 'Quality corporate apparel and branded merchandise: T-shirts, shirts, jackets, hoodies and more.',
                    'Corporate Gifts' => 'Corporate gifts for every occasion: bags, bottles, clocks, electronics, notebooks, pens, gift sets and more.',
                    'Trophies & Awards' => 'Acrylic, wooden and frame awards for corporate recognition, events and every achievement.',
                ][$name],
            ]);
        }

        $categories = [];
        foreach (collect($items)->groupBy('type') as $type => $group) {
            $names = $group->pluck('category')->unique()->sort()->values();
            foreach ($names as $sort => $name) {
                $categories[$type.'|'.$name] = $this->childCategory($tops[$type], $name, $sort);
            }
        }

        // Remove our own old subcategories that have no products left.
        Category::whereIn('parent_id', collect($tops)->pluck('id'))
            ->whereNotIn('id', collect($categories)->pluck('id'))
            ->whereDoesntHave('products')->whereDoesntHave('children')->delete();

        $usedSlugs = Product::where(fn ($q) => $q->where('vendor_id', '!=', $vendor->id)->orWhereNull('sku')->orWhereNotIn('sku', $skus))
            ->pluck('slug')->flip()->all();
        $featuredCategory = [];
        $products = [];

        foreach ($items as $item) {
            $category = $categories[$item['type'].'|'.$item['category']];
            [$name, $highlights] = $this->splitName($item['name']);

            $slug = Str::slug($name) ?: 'product';
            if (isset($usedSlugs[$slug])) {
                $slug .= '-'.$item['id'];
            }
            $usedSlugs[$slug] = true;

            $price = (float) $item['price'] ?: null;
            $offer = (float) $item['offer_price'] ?: null;
            $sale = $price && $offer && $offer < $price ? $offer : null;
            $outOfStock = collect($item['subcategories'])->contains(fn ($s) => Str::lower($s) === 'out of stock');

            $featured = ! isset($featuredCategory[$category->id]);
            $featuredCategory[$category->id] = true;

            $products[$item['id']] = Product::updateOrCreate(
                ['vendor_id' => $vendor->id, 'sku' => 'GH-'.$item['id']],
                [
                    'category_id' => $category->id,
                    'name' => Str::limit($name, 250, ''),
                    'slug' => $slug,
                    'short_description' => Str::limit($this->shortDescription($item, $category, $highlights), 495),
                    'description' => $this->description($item),
                    'price' => $price,
                    'sale_price' => $sale,
                    'stock' => $outOfStock ? 0 : 100,
                    'is_active' => true,
                    'is_featured' => $featured,
                ],
            );
        }

        return $products;
    }

    private function childCategory(Category $top, string $name, int $sort): Category
    {
        $slug = Str::slug($name);
        $existing = Category::where('slug', $slug)->first();
        if ($existing && $existing->parent_id !== $top->id) {
            $slug .= '-'.Str::slug($top->name);
        }

        return Category::updateOrCreate(['slug' => $slug], [
            'name' => $name, 'parent_id' => $top->id, 'sort_order' => $sort, 'is_active' => true,
        ]);
    }

    /** "H361 – Ribd : Bottle | Keeps hot | 750 ml" → ["H361 – Ribd: Bottle", ["Keeps hot", "750 ml"]] */
    private function splitName(string $raw): array
    {
        $parts = array_values(array_filter(array_map('trim', explode('|', $raw))));
        $name = $parts[0] ?? trim($raw);
        $name = preg_replace(['/\s+/', '/\(\s+/', '/\s+\)/', '/\s+:/', '/^TW\s*-\s*/'], [' ', '(', ')', ':', 'TW '], $name);
        if (preg_match('/\p{Lu}/u', $name) && ! preg_match('/\p{Ll}/u', $name)) {
            $name = Str::title(Str::lower($name));
        }

        return [$name, array_slice($parts, 1)];
    }

    private function shortDescription(array $item, Category $category, array $highlights): string
    {
        $bits = $highlights;
        foreach ($item['subcategories'] as $s) {
            if (! in_array(Str::lower($s), ['out of stock', Str::lower($category->name)], true)) {
                $bits[] = $s;
            }
        }
        if ($item['type'] === 'Trophies & Awards') {
            $bits[] = 'Trophy & award';
        }
        if ($item['brand'] && $item['brand'] !== '-') {
            $bits[] = 'Brand: '.$item['brand'];
        }

        return implode(' · ', array_unique($bits)) ?: $category->name.' from Gift House Group.';
    }

    private function description(array $item): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $item['description']));
        $text = preg_replace('/^[ \t]*[–\-•*][ \t]+/mu', '• ', $text);

        $extra = [];
        if ($sizes = $this->sizes($item['size_pricing'])) {
            $extra[] = "Sizes & prices:\n".implode("\n", array_map(fn ($s) => "• {$s[0]} – ₹".number_format($s[1]), $sizes));
        }
        if ($item['colors']) {
            $extra[] = 'Colours: '.implode(', ', $item['colors']);
        }
        if ($item['brand'] && $item['brand'] !== '-') {
            $extra[] = 'Brand: '.$item['brand'];
        }
        if ($item['moq']) {
            $extra[] = 'Minimum order quantity: '.$item['moq'];
        }
        $extra[] = "• Custom logo printing / branding available\n• Bulk and corporate orders welcome — send an enquiry for the best price\n• Printing & GST charges extra as applicable";

        return trim($text."\n\n".implode("\n\n", $extra));
    }

    /** 'small:2000:0:16.5":TW 2120 ( Size - 16.5 inch ),big:2120:0:19":…' → [['16.5 inch', 2000], …] */
    private function sizes(?string $raw): array
    {
        if (! $raw) {
            return [];
        }
        $out = [];
        foreach (preg_split('/,(?=\w+:\d)/', $raw) as $entry) {
            $f = explode(':', $entry, 5);
            if (count($f) >= 4 && is_numeric($f[1]) && (float) $f[1] > 0) {
                $size = trim(str_replace('"', ' inch', $f[3])) ?: ucfirst($f[0]);
                $out[] = [$size, (float) $f[1]];
            }
        }

        return $out;
    }

    private function importImages(array $items, array $products): void
    {
        $disk = Storage::disk('public');
        $extra = max(0, (int) $this->option('gallery'));
        $concurrency = max(1, (int) $this->option('concurrency'));

        // 1. Which photos does each product have? (skip products whose main photo is already stored)
        $todo = collect($items)->filter(fn ($i) => $i['image_dir'] !== '' && ! $disk->exists("gifthouse/{$i['id']}.jpg"))->values();
        $this->info("Listing photos for {$todo->count()} products …");
        $lists = [];
        $bar = $this->output->createProgressBar($todo->count());
        foreach ($todo->chunk($concurrency * 2) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => $chunk->map(
                fn ($i) => $pool->as((string) $i['id'])->withOptions(['verify' => $this->caBundle()])->timeout(60)->acceptJson()->get(self::SOURCE.'/api/images/'.rawurlencode($i['image_dir']))
            )->all());
            foreach ($responses as $id => $r) {
                $files = $r instanceof Response && $r->ok() && is_array($r->json()) ? $r->json() : [];
                $files = array_values(array_filter($files, fn ($f) => is_string($f)
                    && preg_match('/\.(jpe?g|png|webp)$/i', $f)
                    && ! preg_match('/catalog(ue)? image|cataloge image/i', $f)));
                usort($files, fn ($a, $b) => (basename($b) === '1.jpg') <=> (basename($a) === '1.jpg'));
                $lists[(int) $id] = array_slice($files, 0, 1 + $extra);
            }
            $bar->advance($chunk->count());
        }
        $bar->finish();
        $this->newLine();

        // 2. Download, resize and store.
        $jobs = [];
        foreach ($lists as $id => $files) {
            foreach ($files as $n => $file) {
                $jobs[] = [$id, $n === 0 ? "gifthouse/{$id}.jpg" : "gifthouse/{$id}-".($n + 1).'.jpg', $file];
            }
        }
        $this->info('Downloading '.count($jobs).' photos …');
        $bar = $this->output->createProgressBar(count($jobs));
        $failed = 0;
        foreach (array_chunk($jobs, $concurrency) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($j) => $pool->as($j[1])->withOptions(['verify' => $this->caBundle()])->timeout(120)->get(self::SOURCE.implode('/', array_map('rawurlencode', explode('/', $j[2])))),
                $chunk
            ));
            foreach ($chunk as [$id, $path]) {
                $r = $responses[$path] ?? null;
                $jpeg = $r instanceof Response && $r->ok() ? $this->resize($r->body()) : null;
                $jpeg ? $disk->put($path, $jpeg) : $failed++;
            }
            $bar->advance(count($chunk));
        }
        $bar->finish();
        $this->newLine();
        if ($failed) {
            $this->warn("{$failed} photos could not be downloaded; re-run the command to retry.");
        }

        // 3. Point every product at its stored photos.
        $this->info('Linking photos to products …');
        DB::transaction(function () use ($products, $disk, $extra) {
            foreach ($products as $id => $product) {
                $main = "gifthouse/{$id}.jpg";
                $gallery = array_values(array_filter(
                    array_map(fn ($n) => "gifthouse/{$id}-{$n}.jpg", $extra ? range(2, 1 + $extra) : []),
                    fn ($p) => $disk->exists($p)
                ));
                // Fall back to the generated illustration (gifthouse:placeholders) until a photo exists.
                $illustration = "gifthouse/{$id}.svg";
                $product->forceFill([
                    'image' => $disk->exists($main) ? $main : ($disk->exists($illustration) ? $illustration : null),
                    'gallery' => $gallery,
                ])->save();
            }
        });
    }

    private function http(): PendingRequest
    {
        return Http::withOptions(['verify' => $this->caBundle()]);
    }

    /**
     * CA bundle for HTTPS. Portable PHP builds (e.g. XAMPP Lite) often set curl.cainfo to a
     * drive-root path such as /apps/php/extras/ssl/…, which breaks when the folder is moved;
     * fall back to the same bundle next to the PHP binary.
     */
    private function caBundle(): string|bool
    {
        foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile'), dirname(PHP_BINARY).'/extras/ssl/curl-ca-bundle.crt'] as $file) {
            if ($file && is_file($file)) {
                return $file;
            }
        }

        return true;
    }

    /** Resize to at most IMAGE_MAX px on a white background and encode as JPEG. */
    private function resize(string $bytes): ?string
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::IMAGE_MAX / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 80);

        return ob_get_clean() ?: null;
    }

    /** Use a product photo as the image of each Gift House category. */
    private function categoryImages(): void
    {
        $tops = Category::whereIn('slug', ['apparels', 'corporate-gifts', 'trophies-awards'])->get();
        foreach ($tops as $top) {
            foreach ($top->children as $child) {
                $child->update(['image' => $this->firstPhoto([$child->id])]);
            }
            $top->update(['image' => $this->firstPhoto($top->descendantIds(), featured: true)]);
        }
    }

    private function firstPhoto(array $categoryIds, bool $featured = false): ?string
    {
        return Product::whereIn('category_id', $categoryIds)->whereNotNull('image')
            ->when($featured, fn ($q) => $q->orderByDesc('is_featured'))
            ->orderByDesc('id')->value('image');
    }
}
