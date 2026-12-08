<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReservationController extends Controller
{
    /**
     * List the reservations of the authenticated customer.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $reservations = $request->user()
            ->reservations()
            ->with('product')
            ->latest('id')
            ->paginate(15);

        return ReservationResource::collection($reservations);
    }

    /**
     * Reserve stock of a product.
     */
    public function store(ReservationRequest $request, ReservationService $reservations): JsonResponse
    {
        $reservation = $reservations->reserve(
            $request->user(),
            $request->integer('product_id'),
            $request->integer('quantity'),
            $request->date('expires_at'),
        );

        return response()->json([
            'data' => ReservationResource::make($reservation),
        ], 201);
    }
}
