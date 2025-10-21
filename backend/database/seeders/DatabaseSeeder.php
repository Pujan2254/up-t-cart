<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles & Permissions
        $this->seedRolesAndPermissions();

        // SuperAdmin User
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@up-t.example.com',
            'merchant_id' => null,
            'status' => 'active',
        ]);
        $superAdmin->assignRole('SuperAdmin');

        // Merchants
        $merchants = Merchant::factory(5)->create();

        foreach ($merchants as $merchant) {
            // TenantAdmin User
            $admin = User::factory()->create([
                'merchant_id' => $merchant->id,
                'email' => "admin@{$merchant->slug}.example.com",
                'status' => 'active',
            ]);
            $admin->assignRole('TenantAdmin');

            // Location
            $location = Location::create([
                'merchant_id' => $merchant->id,
                'name' => '本社倉庫',
                'address' => [
                    'postal_code' => '100-0001',
                    'prefecture' => '東京都',
                    'city' => '千代田区',
                    'address1' => '丸の内1-1-1',
                ],
                'is_default' => true,
            ]);

            // Categories
            $categories = Category::factory(3)->create([
                'merchant_id' => $merchant->id,
            ]);

            // Tags
            $tags = Tag::firstOrCreate(['name' => '令和の虎認定', 'slug' => 'tiger-certified']);

            // Products
            $products = Product::factory(10)->create([
                'merchant_id' => $merchant->id,
            ]);

            foreach ($products as $product) {
                // Attach categories & tags
                $product->categories()->attach($categories->random(2));
                $product->tags()->attach($tags);

                // Variants
                $variants = Variant::factory(3)->create([
                    'product_id' => $product->id,
                ]);

                foreach ($variants as $variant) {
                    // Inventory
                    InventoryItem::create([
                        'variant_id' => $variant->id,
                        'location_id' => $location->id,
                        'quantity' => fake()->numberBetween(50, 500),
                        'reserved_quantity' => fake()->numberBetween(0, 10),
                        'threshold_alert' => 10,
                        'allow_backorder' => fake()->boolean(30),
                    ]);
                }
            }

            // Coupons
            Coupon::factory(3)->create([
                'merchant_id' => $merchant->id,
            ]);
        }
    }

    protected function seedRolesAndPermissions(): void
    {
        $roles = [
            'SuperAdmin' => [
                'manage_all_tenants',
                'view_all_orders',
                'manage_system_settings',
            ],
            'TenantAdmin' => [
                'manage_products',
                'manage_orders',
                'manage_inventory',
                'view_reports',
            ],
            'Editor' => [
                'manage_products',
                'view_orders',
            ],
            'Viewer' => [
                'view_products',
                'view_orders',
            ],
        ];

        foreach ($roles as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            foreach ($permissions as $permissionName) {
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
                $role->givePermissionTo($permission);
            }
        }
    }
}
