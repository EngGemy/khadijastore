<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')->where('slug', 'superfood')->update(['name' => 'ماكا']);
        DB::table('categories')->where('slug', 'stones')->update(['name' => 'حجر جهنم']);
    }

    public function down(): void
    {
        DB::table('categories')->where('slug', 'superfood')->update(['name' => 'سوبر فود']);
        DB::table('categories')->where('slug', 'stones')->update(['name' => 'أحجار']);
    }
};
