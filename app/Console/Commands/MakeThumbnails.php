<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Support\Thumbnail;
use Illuminate\Console\Command;

/** Creates the small card/list images (see App\Support\Thumbnail) for every product and category image. */
class MakeThumbnails extends Command
{
    protected $signature = 'images:thumbnails {--force : Recreate thumbnails that already exist}';

    protected $description = 'Create thumbnails for product and category images';

    public function handle(): int
    {
        ini_set('memory_limit', '512M');

        $paths = collect();
        Product::query()->select(['id', 'image', 'gallery'])->chunkById(500, function ($products) use ($paths) {
            foreach ($products as $p) {
                $paths->push($p->image, ...($p->gallery ?? []));
            }
        });
        $paths = $paths->merge(Category::pluck('image'))->filter()->unique()->values();

        $made = 0;
        $bar = $this->output->createProgressBar($paths->count());
        foreach ($paths as $path) {
            $made += (int) Thumbnail::make($path, (bool) $this->option('force'));
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info("{$made} of {$paths->count()} images have a thumbnail (SVG illustrations are used as they are).");

        return self::SUCCESS;
    }
}
