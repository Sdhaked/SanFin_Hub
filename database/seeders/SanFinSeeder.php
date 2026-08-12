<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Entity;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SanFinSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => config('sanfin.admin.email')],
            [
                'name' => config('sanfin.admin.name'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $entityDefinitions = [
            'personal' => [
                'name' => 'Personal',
                'type' => 'personal',
                'invoice_prefix' => 'PER',
            ],
            'san-drives' => [
                'name' => 'San Drives',
                'type' => 'business',
                'invoice_prefix' => 'SD',
            ],
            'san-cakes' => [
                'name' => 'San Cakes',
                'type' => 'business',
                'invoice_prefix' => 'SC',
            ],
            'san-trains' => [
                'name' => 'San Trains',
                'type' => 'business',
                'invoice_prefix' => 'ST',
            ],
        ];

        $entities = collect();

        foreach ($entityDefinitions as $slug => $definition) {
            $entity = Entity::query()->updateOrCreate(
                ['slug' => $slug],
                [...$definition, 'is_active' => true],
            );

            $admin->entities()->syncWithoutDetaching([
                $entity->id => ['role' => 'owner'],
            ]);

            $entities->put($slug, $entity);
        }

        $incomeAccounts = collect();

        foreach ($entities as $slug => $entity) {
            $incomeAccounts->put($slug, Account::query()->updateOrCreate(
                ['entity_id' => $entity->id, 'code' => 'INCOME'],
                [
                    'name' => $entity->name.' Income',
                    'type' => 'income',
                    'category' => 'Sales',
                    'description' => 'Default income account for '.$entity->name.'.',
                    'is_system' => true,
                    'is_active' => true,
                ],
            ));

        }

        $expenseHeads = [
            'Vehicle',
            'Telephone / Broadband',
            'Ring Security',
            'Marketing',
            'Accountant',
            'Electricity',
            'Grammarly Software',
            'Domestic Bin',
            'Check Test Class',
            'Postal Charge',
            'Fuel',
            'Insurance Renewal',
            'Insurance',
            'Motor Tax',
            'Stationery',
            'Prevention of Aggression Course',
            'Teaching Manual',
            'Car Wash',
            'Car Service',
            'Logbook',
            'Tyres',
            'Wiper Blade',
            'TV Purchase',
            'Safety Kit',
            'NCT',
            'Parking Charge',
            'Mobile Gadget',
            'Dual Control',
            'Heating Service',
            'E-Flow',
            'Rent',
            'Utilities',
            'Training Materials',
            'Maintenance',
        ];

        foreach ($expenseHeads as $expenseName) {
            Account::query()->updateOrCreate(
                [
                    'entity_id' => null,
                    'code' => 'EXP_'.Str::upper(Str::snake($expenseName)),
                ],
                [
                    'name' => $expenseName,
                    'type' => 'expense',
                    'category' => 'Operating Expense',
                    'description' => 'Shared expense head available to all entities.',
                    'is_system' => true,
                    'is_active' => true,
                ],
            );
        }

        Service::query()->updateOrCreate(
            ['entity_id' => $entities['san-drives']->id, 'name' => 'Driving Lessons'],
            [
                'income_account_id' => $incomeAccounts['san-drives']->id,
                'code' => 'DRIVING-LESSON',
                'default_rate' => 50,
                'description' => 'Professional driving lesson.',
                'is_active' => true,
            ],
        );

        Service::query()->updateOrCreate(
            ['entity_id' => $entities['san-trains']->id, 'name' => 'Fire Safety Training'],
            [
                'income_account_id' => $incomeAccounts['san-trains']->id,
                'code' => 'FIRE-SAFETY',
                'default_rate' => 250,
                'description' => 'Fire safety training programme.',
                'is_active' => true,
            ],
        );

        $cakeProducts = [
            [
                'name' => 'Choco Truffle Cake',
                'sku' => 'CAKE-CHOCO-TRUFFLE',
                'category' => 'Cakes',
                'unit_price' => 45,
                'cost_price' => 22,
                'stock_quantity' => 10,
                'reorder_level' => 3,
                'description' => 'Chocolate truffle celebration cake.',
            ],
            [
                'name' => 'Vanilla Celebration Cake',
                'sku' => 'CAKE-VANILLA',
                'category' => 'Cakes',
                'unit_price' => 38,
                'cost_price' => 18,
                'stock_quantity' => 10,
                'reorder_level' => 3,
                'description' => 'Classic vanilla celebration cake.',
            ],
        ];

        foreach ($cakeProducts as $product) {
            Product::query()->updateOrCreate(
                ['sku' => $product['sku']],
                [
                    ...$product,
                    'entity_id' => $entities['san-cakes']->id,
                    'income_account_id' => $incomeAccounts['san-cakes']->id,
                    'unit' => 'item',
                    'track_inventory' => true,
                    'is_active' => true,
                ],
            );
        }
    }
}
