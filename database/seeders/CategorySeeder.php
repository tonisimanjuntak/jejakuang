<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed default system-wide income and expense categories (user_id = null).
     */
    public function run(): void
    {
        $defaults = [
            // Income categories
            ['name' => 'Gaji', 'type' => Category::TYPE_INCOME, 'icon' => 'briefcase'],
            ['name' => 'Bonus & Tunjangan', 'type' => Category::TYPE_INCOME, 'icon' => 'gift'],
            ['name' => 'Usaha / Freelance', 'type' => Category::TYPE_INCOME, 'icon' => 'laptop'],
            ['name' => 'Investasi', 'type' => Category::TYPE_INCOME, 'icon' => 'trending-up'],
            ['name' => 'Pemasukan Lainnya', 'type' => Category::TYPE_INCOME, 'icon' => 'plus-circle'],

            // Expense categories
            ['name' => 'Makan & Minum', 'type' => Category::TYPE_EXPENSE, 'icon' => 'utensils'],
            ['name' => 'Transportasi', 'type' => Category::TYPE_EXPENSE, 'icon' => 'car'],
            ['name' => 'Tagihan & Utilitas', 'type' => Category::TYPE_EXPENSE, 'icon' => 'receipt'],
            ['name' => 'Belanja Harian', 'type' => Category::TYPE_EXPENSE, 'icon' => 'shopping-bag'],
            ['name' => 'Kesehatan', 'type' => Category::TYPE_EXPENSE, 'icon' => 'heart'],
            ['name' => 'Hiburan', 'type' => Category::TYPE_EXPENSE, 'icon' => 'film'],
            ['name' => 'Pendidikan', 'type' => Category::TYPE_EXPENSE, 'icon' => 'book'],
            ['name' => 'Pengeluaran Lainnya', 'type' => Category::TYPE_EXPENSE, 'icon' => 'tag'],
        ];

        foreach ($defaults as $category) {
            Category::firstOrCreate(
                [
                    'user_id' => null,
                    'name' => $category['name'],
                    'type' => $category['type'],
                ],
                [
                    'icon' => $category['icon'],
                ]
            );
        }
    }
}
