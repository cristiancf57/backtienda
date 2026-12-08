<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@tienda.test'],
            ['name' => 'Administrador', 'password' => 'password', 'role' => UserRole::Admin],
        );

        User::query()->updateOrCreate(
            ['email' => 'creadsys@gmail.com'],
            ['name' => 'Cristian', 'password' => 'CreadSys123', 'role' => UserRole::Admin],
        );

        User::query()->updateOrCreate(
            ['email' => 'cliente@tienda.test'],
            ['name' => 'Cliente Demo', 'password' => 'password', 'role' => UserRole::Client],
        );

        $catalog = [
            'Tecnología' => ['Laptops', 'Smartphones'],
            'Hogar' => ['Cocina', 'Muebles'],
            'Moda' => ['Calzado', 'Accesorios'],
        ];

        foreach ($catalog as $root => $children) {
            $parent = Category::query()->firstOrCreate(
                ['slug' => Str::slug($root)],
                ['name' => $root],
            );

            foreach ($children as $child) {
                Category::query()->firstOrCreate(
                    ['slug' => Str::slug("{$root} {$child}")],
                    ['name' => $child, 'parent_id' => $parent->id],
                );
            }
        }

        Category::query()
            ->whereNotNull('parent_id')
            ->get()
            ->each(fn (Category $category) => Product::factory()
                ->count(3)
                ->for($category)
                ->create());
    }
}
