<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReviewController extends Controller
{
    public function eligibility(Request $request, Product $product): JsonResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof Customer, 403);

        $reviewed = Review::query()->whereBelongsTo($product)->whereBelongsTo($customer)->exists();

        return response()->json([
            'already_reviewed' => $reviewed,
            'can_review' => ! $reviewed && $customer->hasPaidAndShippedOrderFor($product),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Product $product): AnonymousResourceCollection
    {
        return ReviewResource::collection(Review::query()->whereBelongsTo($product)
            ->with('customer:id,name')->latest('id')->paginate(10));
    }

    public function store(StoreReviewRequest $request, Product $product): ReviewResource
    {
        $imagePath = $request->file('image')?->store('review-images', 'public');
        abort_if($imagePath === false, 500, 'Could not store the review image.');

        try {
            $review = Review::create([
                ...$request->safe()->only(['rating', 'description']),
                'product_id' => $product->id,
                'customer_id' => $request->user()->id,
                'image_path' => $imagePath,
            ]);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                abort(409, 'You have already reviewed this product.');
            }

            throw $exception;
        }

        return new ReviewResource($review->setRelation('customer', $request->user()));
    }
}
