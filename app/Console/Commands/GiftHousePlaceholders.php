<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Gives every Gift House product that has no downloaded photo a generated illustration
 * (gifthouse/{catalog id}.svg, the id in its GH-{id} SKU, which is where gifthouse:import
 * looks for it): artwork for its category plus the product code and name.
 * gifthouse:import replaces these with real photos once the photos can be downloaded.
 */
class GiftHousePlaceholders extends Command
{
    protected $signature = 'gifthouse:placeholders {--force : Regenerate illustrations that already exist}';

    protected $description = 'Generate illustrations for Gift House products that have no photo';

    /** Artwork kind => [background from, background to, main, dark, accent]. */
    private const PALETTES = [
        'bottle' => ['#e0f2fe', '#bae6fd', '#0284c7', '#075985', '#f8fafc'],
        'notebook' => ['#fef3c7', '#fde68a', '#b45309', '#78350f', '#fffbeb'],
        'torch' => ['#1e293b', '#334155', '#64748b', '#0f172a', '#fde68a'],
        'electronics' => ['#ede9fe', '#ddd6fe', '#4c1d95', '#1e1b4b', '#a78bfa'],
        'backpack' => ['#dcfce7', '#bbf7d0', '#15803d', '#14532d', '#86efac'],
        'tshirt' => ['#fee2e2', '#fecaca', '#dc2626', '#991b1b', '#fff1f2'],
        'hoodie' => ['#e2e8f0', '#cbd5e1', '#334155', '#1e293b', '#94a3b8'],
        'shirt' => ['#dbeafe', '#bfdbfe', '#2563eb', '#1e3a8a', '#eff6ff'],
        'trophy' => ['#fef9c3', '#fef08a', '#ca8a04', '#78350f', '#fde047'],
        'clock' => ['#f1f5f9', '#e2e8f0', '#0f172a', '#334155', '#e11d48'],
        'kettle' => ['#ffedd5', '#fed7aa', '#ea580c', '#9a3412', '#fff7ed'],
        'gift' => ['#fce7f3', '#fbcfe8', '#db2777', '#9d174d', '#facc15'],
    ];

    public function handle(): int
    {
        $vendor = User::where('email', 'gifthouse@example.com')->first();
        if (! $vendor) {
            $this->error('Gift House vendor not found; run gifthouse:import first.');

            return self::FAILURE;
        }

        $disk = Storage::disk('public');
        $query = Product::where('vendor_id', $vendor->id)->with('category.parent');
        $this->option('force')
            ? $query->where(fn ($q) => $q->whereNull('image')->orWhere('image', 'like', '%.svg'))
            : $query->whereNull('image');

        $count = 0;
        foreach ($query->get() as $product) {
            // Same name as the photo it stands in for, so gifthouse:import can find it.
            $id = preg_match('/^GH-(\d+)$/', (string) $product->sku, $m) ? $m[1] : "p{$product->id}";
            $path = "gifthouse/{$id}.svg";
            if ($this->option('force') || ! $disk->exists($path)) {
                $disk->put($path, $this->svg($product));
            }
            $product->forceFill(['image' => $path])->save();
            $count++;
        }

        $this->info("Illustrations set for {$count} products.");

        return self::SUCCESS;
    }

    private function kind(Product $product): string
    {
        $text = strtolower($product->category?->name.' '.$product->category?->parent?->name);
        $rules = [
            'bottle' => ['flask', 'sipper', 'mug', 'bottle', 'drinkware'],
            'notebook' => ['notebook', 'dairies', 'diar', 'notepad', 'stationery'],
            'torch' => ['lamp', 'torch'],
            'electronics' => ['electronic', 'mobile', 'gadget'],
            'backpack' => ['bag', 'travel'],
            'tshirt' => ['t-shirt', 'polo'],
            'hoodie' => ['jacket', 'sweatshirt', 'hoodie'],
            'shirt' => ['shirt', 'blazer', 'apparel'],
            'trophy' => ['award', 'troph'],
            'clock' => ['clock'],
            'kettle' => ['kitchen'],
        ];
        foreach ($rules as $kind => $words) {
            foreach ($words as $w) {
                if (str_contains($text, $w)) {
                    return $kind;
                }
            }
        }

        return 'gift';
    }

    private function svg(Product $product): string
    {
        $kind = $this->kind($product);
        [$bg1, $bg2, $main, $dark, $accent] = self::PALETTES[$kind];
        $art = $this->art($kind, $main, $dark, $accent);

        // "S50 – Jordan: Stylish Backpack …" => product code "S50" (the full name is shown beside the image)
        $code = preg_match('/^[A-Za-z]{1,3}(?:-[A-Za-z])?\s?-?\d{1,5}[A-Za-z]?(?=\s|$)/', trim($product->name), $m) ? $m[0] : '';

        $codeSvg = '';
        if ($code !== '') {
            $w = 56 + mb_strlen($code) * 24;
            $codeSvg = '<rect x="'.(564 - $w / 2).'" y="614" width="'.$w.'" height="64" rx="32" fill="'.$dark.'"/>'
                .'<text x="564" y="658" text-anchor="middle" font-size="36" font-weight="700" fill="#fff" letter-spacing="1.5">'
                .htmlspecialchars($code, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</text>';
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1128 800" width="1128" height="800" font-family="Segoe UI, Helvetica, Arial, sans-serif">
<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$bg1}"/><stop offset="1" stop-color="{$bg2}"/></linearGradient>
<radialGradient id="sh" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#0f172a" stop-opacity=".25"/><stop offset="1" stop-color="#0f172a" stop-opacity="0"/></radialGradient></defs>
<rect width="1128" height="800" fill="url(#bg)"/>
<circle cx="900" cy="130" r="190" fill="#fff" opacity=".18"/><circle cx="220" cy="690" r="230" fill="{$main}" opacity=".08"/>
<circle cx="300" cy="150" r="24" fill="#fff" opacity=".35"/><circle cx="880" cy="560" r="14" fill="{$main}" opacity=".3"/>
<ellipse cx="564" cy="572" rx="240" ry="26" fill="url(#sh)"/>
<g transform="translate(164 0) translate(400 340) scale(1.02) translate(-400 -365)">{$art}</g>
{$codeSvg}
</svg>
SVG;
    }

    /** Artwork drawn in an 800×800 box, roughly within y 160–570. */
    private function art(string $kind, string $m, string $d, string $a): string
    {
        return match ($kind) {
            'bottle' => "<rect x='352' y='160' width='96' height='56' rx='14' fill='{$d}'/><rect x='366' y='210' width='68' height='34' fill='{$d}' opacity='.8'/>"
                ."<rect x='315' y='238' width='170' height='332' rx='64' fill='{$m}'/><rect x='315' y='370' width='170' height='44' fill='{$d}' opacity='.35'/>"
                ."<rect x='342' y='268' width='22' height='270' rx='11' fill='{$a}' opacity='.35'/>",
            'notebook' => "<rect x='282' y='182' width='270' height='384' rx='22' fill='#fff'/><rect x='262' y='172' width='270' height='384' rx='22' fill='{$m}'/>"
                ."<rect x='262' y='172' width='44' height='384' rx='22' fill='{$d}'/><rect x='478' y='172' width='16' height='384' fill='{$d}' opacity='.7'/>"
                ."<rect x='330' y='250' width='130' height='64' rx='10' fill='{$a}' opacity='.9'/><rect x='346' y='270' width='98' height='8' rx='4' fill='{$d}' opacity='.5'/><rect x='346' y='290' width='66' height='8' rx='4' fill='{$d}' opacity='.35'/>",
            'torch' => "<path d='M322 210 L250 40 L550 40 L478 210 Z' fill='{$a}' opacity='.28'/><path d='M336 290 L464 290 L486 206 L314 206 Z' fill='{$m}'/>"
                ."<ellipse cx='400' cy='206' rx='86' ry='18' fill='{$a}'/><rect x='358' y='284' width='84' height='290' rx='22' fill='{$m}'/>"
                ."<rect x='358' y='440' width='84' height='110' rx='10' fill='{$d}' opacity='.6'/><circle cx='400' cy='370' r='15' fill='{$a}'/><rect x='372' y='300' width='12' height='240' rx='6' fill='#fff' opacity='.2'/>",
            'electronics' => "<rect x='220' y='250' width='190' height='310' rx='30' fill='{$d}'/><circle cx='270' cy='300' r='8' fill='{$a}'/><circle cx='298' cy='300' r='8' fill='{$a}'/><circle cx='326' cy='300' r='8' fill='{$a}' opacity='.4'/>"
                ."<rect x='420' y='180' width='180' height='370' rx='32' fill='{$d}'/><rect x='434' y='206' width='152' height='310' rx='16' fill='{$m}'/>"
                ."<rect x='452' y='230' width='116' height='70' rx='12' fill='{$a}' opacity='.5'/><rect x='452' y='318' width='56' height='56' rx='12' fill='{$a}' opacity='.35'/><rect x='512' y='318' width='56' height='56' rx='12' fill='{$a}' opacity='.35'/>"
                ."<path d='M315 560 Q315 630 420 610 Q510 590 510 552' fill='none' stroke='{$a}' stroke-width='10' stroke-linecap='round'/>",
            'backpack' => "<path d='M350 222 Q400 160 450 222' fill='none' stroke='{$d}' stroke-width='18' stroke-linecap='round'/>"
                ."<rect x='236' y='300' width='40' height='200' rx='20' fill='{$d}'/><rect x='524' y='300' width='40' height='200' rx='20' fill='{$d}'/>"
                ."<rect x='262' y='210' width='276' height='364' rx='76' fill='{$m}'/><path d='M262 300 Q262 210 352 210 L448 210 Q538 210 538 300 L538 340 Q400 300 262 340 Z' fill='{$d}' opacity='.55'/>"
                ."<rect x='308' y='408' width='184' height='130' rx='32' fill='{$d}' opacity='.45'/><rect x='332' y='428' width='136' height='8' rx='4' fill='{$a}'/><circle cx='400' cy='360' r='10' fill='{$a}'/>",
            'tshirt' => "<path d='M300 220 L236 244 L150 332 L214 404 L266 360 L266 570 L534 570 L534 360 L586 404 L650 332 L564 244 L500 220 Q400 290 300 220 Z' fill='{$m}'/>"
                ."<path d='M300 220 Q400 290 500 220 L484 214 Q400 268 316 214 Z' fill='{$d}'/><rect x='370' y='380' width='60' height='60' rx='12' fill='{$a}' opacity='.7'/>",
            'hoodie' => "<path d='M300 230 L236 254 L190 340 L158 548 L226 558 L266 392 L266 574 L534 574 L534 392 L574 558 L642 548 L610 340 L564 254 L500 230 Z' fill='{$m}'/>"
                ."<path d='M300 236 Q296 146 400 140 Q504 146 500 236 Q400 290 300 236 Z' fill='{$d}'/><path d='M332 232 Q400 270 468 232 Q462 180 400 176 Q338 180 332 232 Z' fill='#0f172a' opacity='.45'/>"
                ."<path d='M384 262 L380 340 M416 262 L420 340' stroke='{$a}' stroke-width='6' stroke-linecap='round'/><rect x='320' y='460' width='160' height='70' rx='18' fill='{$d}' opacity='.5'/>",
            'shirt' => "<path d='M300 220 L236 244 L150 332 L214 404 L266 360 L266 570 L534 570 L534 360 L586 404 L650 332 L564 244 L500 220 L400 250 Z' fill='{$m}'/>"
                ."<path d='M300 220 L400 250 L372 306 L330 236 Z M500 220 L400 250 L428 306 L470 236 Z' fill='{$a}'/><rect x='396' y='250' width='8' height='320' fill='{$d}' opacity='.4'/>"
                ."<circle cx='414' cy='330' r='6' fill='{$a}'/><circle cx='414' cy='400' r='6' fill='{$a}'/><circle cx='414' cy='470' r='6' fill='{$a}'/><rect x='444' y='320' width='56' height='50' rx='6' fill='{$d}' opacity='.35'/>",
            'trophy' => "<path d='M302 236 Q226 236 236 296 Q246 346 314 346' fill='none' stroke='{$m}' stroke-width='24'/><path d='M498 236 Q574 236 564 296 Q554 346 486 346' fill='none' stroke='{$m}' stroke-width='24'/>"
                ."<path d='M288 196 L512 196 L502 300 Q484 396 400 404 Q316 396 298 300 Z' fill='{$m}'/><rect x='330' y='216' width='22' height='130' rx='11' fill='{$a}' opacity='.6'/>"
                ."<rect x='380' y='400' width='40' height='66' fill='{$m}'/><rect x='322' y='460' width='156' height='40' rx='8' fill='{$m}'/>"
                ."<rect x='288' y='496' width='224' height='76' rx='10' fill='{$d}'/><rect x='352' y='518' width='96' height='32' rx='4' fill='{$a}'/>",
            'clock' => "<circle cx='400' cy='370' r='196' fill='{$m}'/><circle cx='400' cy='370' r='164' fill='#fff'/>".$this->clockTicks($d)
                ."<path d='M400 370 L400 262' stroke='{$m}' stroke-width='14' stroke-linecap='round'/><path d='M400 370 L478 410' stroke='{$m}' stroke-width='10' stroke-linecap='round'/>"
                ."<path d='M400 370 L330 470' stroke='{$a}' stroke-width='4' stroke-linecap='round'/><circle cx='400' cy='370' r='14' fill='{$a}'/>",
            'kettle' => "<path d='M330 254 Q400 160 470 254' fill='none' stroke='{$d}' stroke-width='20' stroke-linecap='round'/><path d='M300 380 L206 300 L198 316 L290 420 Z' fill='{$m}'/>"
                ."<path d='M266 570 L298 300 Q400 254 502 300 L534 570 Z' fill='{$m}'/><ellipse cx='400' cy='290' rx='96' ry='22' fill='{$d}'/><circle cx='400' cy='262' r='16' fill='{$d}'/>"
                ."<rect x='316' y='330' width='22' height='210' rx='11' fill='{$a}' opacity='.35'/><rect x='266' y='540' width='268' height='30' rx='8' fill='{$d}'/>",
            default => "<rect x='230' y='330' width='340' height='240' rx='14' fill='{$m}'/><rect x='210' y='280' width='380' height='76' rx='14' fill='{$d}'/>"
                ."<rect x='380' y='280' width='40' height='290' fill='{$a}'/><ellipse cx='352' cy='248' rx='58' ry='30' fill='{$a}' transform='rotate(-25 352 248)'/>"
                ."<ellipse cx='448' cy='248' rx='58' ry='30' fill='{$a}' transform='rotate(25 448 248)'/><circle cx='400' cy='270' r='22' fill='{$a}'/>",
        };
    }

    private function clockTicks(string $color): string
    {
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $t = deg2rad($i * 30);
            $len = $i % 3 === 0 ? 30 : 16;
            $out .= sprintf("<line x1='%.1f' y1='%.1f' x2='%.1f' y2='%.1f' stroke='%s' stroke-width='%d' stroke-linecap='round'/>",
                400 + 146 * sin($t), 370 - 146 * cos($t), 400 + (146 - $len) * sin($t), 370 - (146 - $len) * cos($t), $color, $i % 3 === 0 ? 8 : 4);
        }

        return $out;
    }
}
