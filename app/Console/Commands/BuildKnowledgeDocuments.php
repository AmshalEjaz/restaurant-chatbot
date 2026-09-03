<?php

namespace App\Console\Commands;

use App\Models\KnowledgeDocument;
use App\Models\Restaurant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('rag:build')]
#[Description('Build RAG knowledge documents from restaurant menu data')]
class BuildKnowledgeDocuments extends Command
{
    public function handle(): int
    {
        $restaurant = Restaurant::with([
            'categories.menuItems.variants',
        ])->first();

        if (!$restaurant) {
            $this->error('No restaurant found.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($restaurant) {

            KnowledgeDocument::where('restaurant_id', $restaurant->id)
                ->where('source_type', 'menu')
                ->delete();

            foreach ($restaurant->categories as $category) {

                foreach ($category->menuItems as $item) {

                    $content = [];

                    $content[] = "Restaurant: {$restaurant->name}";
                    $content[] = "Category: {$category->name}";
                    $content[] = "Item: {$item->name}";

                    if ($item->description) {
                        $content[] = "Description: {$item->description}";
                    }

                    if ((float) $item->price > 0) {
                        $content[] = "Price: Rs. {$item->price}";
                    }

                    if ($item->variants->isNotEmpty()) {

                        $content[] = "Available options and prices:";

                        foreach ($item->variants as $variant) {

                            $availability = $variant->is_available
                                ? 'Available'
                                : 'Unavailable';

                            $content[] =
                                "- {$variant->name}: Rs. {$variant->price} ({$availability})";
                        }
                    }

                    KnowledgeDocument::create([
                        'restaurant_id' => $restaurant->id,
                        'title' => "{$category->name} - {$item->name}",
                        'content' => implode("\n", $content),
                        'source_type' => 'menu',
                        'source_id' => $item->id,
                        'metadata' => [
                            'category_id' => $category->id,
                            'menu_item_id' => $item->id,
                        ],
                    ]);
                }
            }
        });

        $count = KnowledgeDocument::where('restaurant_id', $restaurant->id)
            ->where('source_type', 'menu')
            ->count();

        $this->info("RAG knowledge documents created: {$count}");

        return self::SUCCESS;
    }
}