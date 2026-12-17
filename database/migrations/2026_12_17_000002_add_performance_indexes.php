<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns the storefront and panel filter, join and sort on. SQLite does not
 * index foreign keys by itself; MySQL already does, so an index is only added where none exists.
 */
return new class extends Migration
{
    private const INDEXES = [
        'products' => [['category_id'], ['vendor_id'], ['is_active', 'created_at'], ['sku']],
        'categories' => [['parent_id']],
        'enquiries' => [['vendor_id', 'status'], ['product_id'], ['created_at']],
        'contact_messages' => [['read_at'], ['created_at']],
        'users' => [['role']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                if (! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($columns));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                $name = $table.'_'.implode('_', $columns).'_index';
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }
};
