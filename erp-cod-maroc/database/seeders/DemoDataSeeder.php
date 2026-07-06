<?php

namespace Database\Seeders;

use App\Models\LandingPage;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Optional demo data for local testing. Run with:
     * php artisan db:seed --class=DemoDataSeeder
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'confirmation@erp.local'],
            ['name' => 'Agent Confirmation', 'password' => Hash::make('Agent12345!'), 'role' => 'confirmation', 'is_active' => true]
        );

        User::firstOrCreate(
            ['email' => 'livraison@erp.local'],
            ['name' => 'Agent Livraison', 'password' => Hash::make('Agent12345!'), 'role' => 'delivery', 'is_active' => true]
        );

        User::firstOrCreate(
            ['email' => 'comptable@erp.local'],
            ['name' => 'Comptable', 'password' => Hash::make('Agent12345!'), 'role' => 'accountant', 'is_active' => true]
        );

        $product = Product::firstOrCreate(
            ['slug' => 'produit-demo'],
            [
                'name' => 'Produit Démo',
                'description' => "Ceci est un produit de démonstration pour tester l'ERP.",
                'price' => 299,
                'promo_price' => 199,
                'cost_price' => 80,
                'stock' => 50,
                'status' => 'active',
            ]
        );

        LandingPage::firstOrCreate(
            ['slug' => 'produit-demo'],
            [
                'product_id' => $product->id,
                'title' => 'Produit Démo — Offre spéciale',
                'subtitle' => 'Livraison rapide partout au Maroc, paiement à la livraison',
                'description' => 'Découvrez notre produit démo, conçu pour vous offrir une expérience premium.',
                'advantages' => ['Livraison sous 48h', 'Paiement à la livraison', 'Satisfait ou remboursé'],
                'testimonials' => [
                    ['name' => 'Fatima Z.', 'text' => 'Produit excellent, livraison rapide !', 'rating' => 5],
                    ['name' => 'Youssef A.', 'text' => 'Très satisfait de mon achat.', 'rating' => 4],
                ],
                'whatsapp_number' => '212600000000',
                'status' => 'active',
            ]
        );
    }
}
