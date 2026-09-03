<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        | RESTAURANT
        */

       $restaurant = Restaurant::create([
            'name' => "The Amdal's Pizza",
            'description' => "The Amdal's Pizza restaurant menu",
            'phone' => '0311 5556665',
            'address' => 'Ramtalai Chowk, Gujrat',
            'is_active' => true,
        ]);

        
        $categories = [];

        $createCategory = function (
            string $name,
            int $sortOrder = 0
        ) use ($restaurant, &$categories) {
            $category = MenuCategory::create([
                'restaurant_id' => $restaurant->id,
                'name' => $name,
                'description' => null,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]);

            $categories[$name] = $category;

            return $category;
        };

        $createItem = function (
            string $category,
            string $name,
            ?float $price = 0,
            ?string $description = null
        ) use ($restaurant, &$categories) {

            return MenuItem::create([
                'restaurant_id' => $restaurant->id,
                'category_id' => $categories[$category]->id,
                'name' => $name,
                'description' => $description,
                'price' => $price ?? 0,
                'image' => null,
                'is_available' => true,
            ]);
        };

        $addVariant = function (
            MenuItem $item,
            string $name,
            float $price
        ) {
            MenuItemVariant::create([
                'menu_item_id' => $item->id,
                'name' => $name,
                'price' => $price,
                'is_available' => true,
            ]);
        };

        /*
        | CATEGORIES
        */

        $createCategory('Pizza Bases', 1);
        $createCategory('Ultimates Pizza', 2);
        $createCategory('Legends Pizza', 3);
        $createCategory('Cheesy Mughlai Pizza', 4);
        $createCategory('Crown Crust Pizza', 5);
        $createCategory('Go Extra', 6);
        $createCategory('Add A Dip Sauce', 7);
        $createCategory('Midnight Deals', 8);
        $createCategory('Pasta', 9);
        $createCategory('Sandwich', 10);
        $createCategory('Platter', 11);
        $createCategory('Sides', 12);
        $createCategory('Burgers', 13);
        $createCategory('Value Deals', 14);
        $createCategory('24 Hours Deal', 15);
        $createCategory('Desserts & Drinks', 16);

        /*
        | PIZZA BASES
        */

        $panPizza = $createItem(
            'Pizza Bases',
            'Pan Pizza',
            0,
            'Included with pizza. No extra charge.'
        );

        $thinCrust = $createItem(
            'Pizza Bases',
            'Thin Crust',
            0,
            'Add-on cost on top of pizza price.'
        );

        $addVariant($thinCrust, 'Medium', 110);
        $addVariant($thinCrust, 'Large', 220);
        $addVariant($thinCrust, 'X-Large', 330);

        $stuffedCrust = $createItem(
            'Pizza Bases',
            'Stuffed Crust',
            0,
            'Choose Kabab or Cheese. Add-on cost on top of pizza price.'
        );

        $addVariant($stuffedCrust, 'Medium - Kabab', 300);
        $addVariant($stuffedCrust, 'Medium - Cheese', 300);
        $addVariant($stuffedCrust, 'Large - Kabab', 400);
        $addVariant($stuffedCrust, 'Large - Cheese', 400);
        $addVariant($stuffedCrust, 'X-Large - Kabab', 500);
        $addVariant($stuffedCrust, 'X-Large - Cheese', 500);

        /*
        | ULTIMATES PIZZA
        */

        $ultimatesFlavours = [
            'Malai Boti',
            'Peri Peri Pizza (Homemade Flavour)',
            'Afghani Tikka',
            'Fajita Sicilian',
            'Behari Kabab (Topselling Flavour)',
            'The Crust Special (Signature Flavour)',
            'Chicken Supreme',
            'Chilli Chicken',
        ];

        foreach ($ultimatesFlavours as $flavour) {
            $item = $createItem(
                'Ultimates Pizza',
                $flavour,
                0,
                'Ultimates Pizza - Sizes: Small 6", Medium 9", Large 12", X-Large 15".'
            );

            $addVariant($item, 'Small 6"', 650);
            $addVariant($item, 'Medium 9"', 1400);
            $addVariant($item, 'Large 12"', 2050);
            $addVariant($item, 'X-Large 15"', 2950);
        }

        /*
        | LEGENDS PIZZA
        */

        $legendsFlavours = [
            'Chicken Tikka',
            'Chicken Fajita',
            'Creamy Melt (Most Loved Flavour)',
            'Cheese Lover',
            'Very Veggie',
            'Classic Pepperoni',
            'Chicken Arabian',
            'The Corn Lover',
        ];

        foreach ($legendsFlavours as $flavour) {
            $item = $createItem(
                'Legends Pizza',
                $flavour,
                0,
                'Legends Pizza - Sizes: Small 6", Medium 9", Large 12", X-Large 15".'
            );

            $addVariant($item, 'Small 6"', 600);
            $addVariant($item, 'Medium 9"', 1250);
            $addVariant($item, 'Large 12"', 1750);
            $addVariant($item, 'X-Large 15"', 2700);
        }

        /*
        | CHEESY MUGHLAI PIZZA
        */

        $cheesyMughlai = $createItem(
            'Cheesy Mughlai Pizza',
            'Cheesy Mughlai Pizza',
            0
        );

        $addVariant($cheesyMughlai, 'Medium 9"', 1600);
        $addVariant($cheesyMughlai, 'Large 12"', 2400);
        $addVariant($cheesyMughlai, 'Party 15"', 3200);

        /*
        | CROWN CRUST PIZZA
        */

        $crownCrust = $createItem(
            'Crown Crust Pizza',
            'Crown Crust Pizza',
            0
        );

        $addVariant($crownCrust, 'Medium 9"', 1600);
        $addVariant($crownCrust, 'Large 12"', 2400);
        $addVariant($crownCrust, 'Party 15"', 3200);

        /*
        | GO EXTRA
        */

        $cheeseTopping = $createItem(
            'Go Extra',
            'Cheese Topping',
            0,
            'Additional cheese topping.'
        );

        $addVariant($cheeseTopping, 'Small', 150);
        $addVariant($cheeseTopping, 'Medium', 200);
        $addVariant($cheeseTopping, 'Large', 350);
        $addVariant($cheeseTopping, 'X-Large', 400);

        $chickenTopping = $createItem(
            'Go Extra',
            'Chicken Topping',
            0,
            'Additional chicken topping.'
        );

        $addVariant($chickenTopping, 'Small', 100);
        $addVariant($chickenTopping, 'Medium', 150);
        $addVariant($chickenTopping, 'Large', 250);
        $addVariant($chickenTopping, 'X-Large', 300);

        /*
        | DIP SAUCES
        */

        $createItem('Add A Dip Sauce', 'Garlic Mayo Dip Sauce', 100);
        $createItem('Add A Dip Sauce', 'Peri Peri Sauce', 100);
        $createItem('Add A Dip Sauce', 'The Crust Special Sauce', 100);

        /*
        | MIDNIGHT DEALS
        */

        $legendsDeal = $createItem(
            'Midnight Deals',
            'Legends Pizza Deal',
            0,
            'Available from 10:00 PM till closing.'
        );

        $addVariant($legendsDeal, '2 Small', 1050);
        $addVariant($legendsDeal, '2 Regular', 2200);
        $addVariant($legendsDeal, '2 Large', 3000);
        $addVariant($legendsDeal, '2 Extra Large', 4700);

        $ultimatesDeal = $createItem(
            'Midnight Deals',
            'Ultimates Deal',
            0,
            'Any flavour. Available from 10:00 PM till closing.'
        );

        $addVariant($ultimatesDeal, '2 Small', 1150);
        $addVariant($ultimatesDeal, '2 Regular', 2400);
        $addVariant($ultimatesDeal, '2 Large', 3400);
        $addVariant($ultimatesDeal, '2 Extra Large', 5200);

        /*
        | PASTA
        */

        $createItem('Pasta', 'The Crust Special Pasta', 850);
        $createItem('Pasta', 'Fettuccine Pasta', 800);

        /*
        | SANDWICH
        */

        $createItem(
            'Sandwich',
            'The Crust Special Sandwich',
            950,
            'Afghani chicken cubes, ring seekh kabab, iceberg lettuce, special sauce. Served with fries.'
        );

        $createItem(
            'Sandwich',
            'Mexican Sandwich',
            950,
            'Chicken tikka chunks with jalapenos, iceberg lettuce, mayo dip sauce. Served with fries.'
        );

        /*
        | PLATTER
        */

        $createItem(
            'Platter',
            'Crust Special Platter',
            1050,
            '3pcs Spin Rolls, 6pcs Wings, Regular Fries, Mayo Dip.'
        );

        $createItem(
            'Platter',
            'Classic Platter',
            1150,
            '3pcs Spin Rolls, 12 Chicken Poppers, Regular Fries, Mayo Dip.'
        );

        /*
        | SIDES
        */

        $chickenCheeseSticks = $createItem(
            'Sides',
            'Chicken Cheese Sticks',
            0
        );

        $addVariant($chickenCheeseSticks, 'Small', 650);
        $addVariant($chickenCheeseSticks, 'Regular', 1150);

        $wings = $createItem(
            'Sides',
            'Oven Baked Wings',
            0
        );

        $addVariant($wings, '6pcs', 400);
        $addVariant($wings, '12pcs', 750);

        $spinRolls = $createItem(
            'Sides',
            'Spin Rolls',
            0
        );

        $addVariant($spinRolls, '3pcs', 400);
        $addVariant($spinRolls, '6pcs', 750);

        $crispyStrips = $createItem(
            'Sides',
            'Crispy Chicken Strips',
            0,
            'Served with garlic dip sauce.'
        );

        $addVariant($crispyStrips, '4pcs', 500);
        $addVariant($crispyStrips, '8pcs', 950);

        $loadedFries = $createItem(
            'Sides',
            'Loaded Fries',
            0
        );

        $addVariant($loadedFries, 'Regular', 650);
        $addVariant($loadedFries, 'With Cheese', 750);

        $nuggets = $createItem(
            'Sides',
            'Chicken Nuggets',
            0
        );

        $addVariant($nuggets, '5pcs', 300);
        $addVariant($nuggets, '10pcs', 500);

        $createItem('Sides', 'Chicken Poppers', 650, '12pcs');

        $fries = $createItem(
            'Sides',
            'French Fries',
            0
        );

        $addVariant($fries, 'Regular', 250);
        $addVariant($fries, 'Large', 400);

        /*
        | BURGERS
        */

        $createItem('Burgers', 'Chicken Burger', 350);
        $createItem('Burgers', 'Mighty Thunder Burger', 650);
        $createItem('Burgers', 'Crust Crispy Burger', 450);

        /*
        | VALUE DEALS
        */

        $createItem(
            'Value Deals',
            'Deal 1',
            700,
            'Crust Crispy Burger + Regular Fries + 345ml Drink.'
        );

        $createItem(
            'Value Deals',
            'Deal 2',
            900,
            '2 Crust Crispy Burger + 500ml Drink.'
        );

        $createItem(
            'Value Deals',
            'Deal 3',
            850,
            '1 Mighty Burger + Regular Fries + 345ml Drink.'
        );

        /*
        | 24 HOURS DEAL
        */

        $createItem(
            '24 Hours Deal',
            'Deal 1',
            2350,
            '1 Regular Pizza + 1 Trio Platter + 1 Litre Drink.'
        );

        $createItem(
            '24 Hours Deal',
            'Deal 2',
            3550,
            '1 Large Pizza + 1 Regular Pizza + 1 Trio Platter + 1 Crust Special Pasta + 1.5 Litre Drink.'
        );

        $createItem(
            '24 Hours Deal',
            'Deal 3',
            3850,
            '1 Large Pizza + 1 Regular Pizza + 12pcs Wings + 1.5 Litre Drink.'
        );

        $createItem(
            '24 Hours Deal',
            'Deal 4',
            3950,
            '1 Large Pizza + 1 Regular Pizza + 12pcs Chicken Poppers + 1.5 Litre Drink.'
        );

        $createItem(
            '24 Hours Deal',
            'Deal 5',
            4250,
            '1 X-Large Pizza + 6pcs Spin Rolls + Large Fries + 1 Brownie + 1.5 Litre Drink.'
        );

        /*
        | DESSERTS & DRINKS
        */

        $createItem('Desserts & Drinks', 'Chocolate Brownie', 350);
        $createItem('Desserts & Drinks', '2 Scoop Ice Cream', 250);
        $createItem('Desserts & Drinks', 'Tin Pack', 120, 'Soft drink.');
        $createItem('Desserts & Drinks', '500ML Drink', 120);
        $createItem('Desserts & Drinks', '1 Litre Drink', 170);
        $createItem('Desserts & Drinks', '1.5 Litre Drink', 220);

        $mineralWater = $createItem(
            'Desserts & Drinks',
            'Mineral Water',
            0
        );

        $addVariant($mineralWater, 'Small', 60);
        $addVariant($mineralWater, 'Large', 120);


        $this->command->info("The Amdal's Pizza menu seeded successfully!");
    }
}