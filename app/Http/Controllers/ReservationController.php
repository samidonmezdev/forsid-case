<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservationService) {}

    public function store(ReservationRequest $request): JsonResponse
    {
        try {
            $reservation = $this->reservationService->reserve(
                Auth::id(),
                $request->input('items')
            );

            return (new ReservationResource($reservation))
                ->response()
                ->setStatusCode(201);
        } catch (ProductNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function release(Reservation $reservation): JsonResponse
    {
        if ($reservation->user_id !== Auth::id()) {
            abort(403, 'Bu işlem için yetkiniz yok.');
        }

        $updated = $this->reservationService->release($reservation);

        return (new ReservationResource($updated))->response();
    }
}
