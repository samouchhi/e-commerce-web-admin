<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kh_name' => $this->kh_name,
            'product_code' => $this->product_code,
            'description' => $this->description,
            // 'status' => $this->status,
            'is_active' => (bool) $this->is_active,
            'is_best_seller' => (bool) $this->is_best_seller,
            'category' => $this->whenLoaded(
                'category',
                fn (): ?array => $this->category ? [
                    'id' => $this->category->id,
                    'name' => $this->category->en_name,
                    'en_name' => $this->category->en_name,
                    'kh_name' => $this->category->kh_name,
                    'image_path' => $this->category->image_path,
                    'image_url' => $this->category->image_path
                        ? Storage::disk('public')->url($this->category->image_path)
                        : null,
                ] : null
            ),
            'unit' => $this->whenLoaded('unit', fn (): ?array => $this->unit ? [
                'id' => $this->unit->id,
                'name' => $this->unit->name,
            ] : null),
            'variants' => $this->whenLoaded(
                'variants',
                fn (): array => $this->variants
                    ->map(fn ($variant): array => [
                        'id' => $variant->id,
                        'name' => $variant->name,
                        'image_path' => $variant->image_path,
                        'image_url' => $variant->image_path ? Storage::disk('public')->url($variant->image_path) : null,
                        'price' => $variant->price,
                        'discounted_price' => number_format($this->discountedPriceFor($variant->price), 2, '.', ''),
                        // 'cost' => $variant->cost,
                        'stock_qty' => $variant->stock_qty,
                        'is_active' => (bool) $variant->is_active,
                    ])
                    ->all()
            ),
            'discounts' => $this->whenLoaded(
                'discounts',
                fn (): array => $this->discounts
                    ->map(fn ($discount): array => [
                        'id' => $discount->id,
                        'name' => $discount->name,
                        'description' => $discount->description,
                        'image_path' => $discount->image_path,
                        'image_url' => $discount->image_path
                            ? Storage::disk('public')->url($discount->image_path)
                            : null,
                        'value' => $discount->value,
                        'type' => $discount->type,
                        'start_date' => $discount->start_date,
                        'end_date' => $discount->end_date,
                        'is_active' => (bool) $discount->is_active,
                        'is_current' => $discount->isCurrentlyActive(),
                    ])
                    ->all()
            ),

            'images' => $this->whenLoaded('images', fn (): array => $this->galleryImages()),

        ];
    }

    private function galleryImages(): array
    {
        $images = $this->images;
        if ($images->isEmpty() && $this->resource->relationLoaded('variants')) {
            $images = $this->variants->whereNotNull('image_path')->unique('image_path')->values();
        }

        return $images->map(fn ($image): array => [
            'id' => $image->id,
            'image_path' => $image->image_path,
            'image_url' => Storage::disk('public')->url($image->image_path),
            'sort_order' => $image->sort_order ?? 0,
        ])->all();
    }

    private function discountedPriceFor(float|string $price): float
    {
        return $this->resource->relationLoaded('discounts')
            ? $this->resource->discountedPriceFor($price)
            : (float) $price;
    }
}
