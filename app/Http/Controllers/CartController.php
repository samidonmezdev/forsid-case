<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Http\Requests\CartQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function quote(CartQuoteRequest $request): JsonResponse
    {
        try {
            $quote = $this->cartService->quote(
                $request->input('items')
            );

            return (new QuoteResource($quote))->response();
        } catch (ProductNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
