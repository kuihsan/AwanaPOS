<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MenuCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function menu(MenuCatalog $catalog): JsonResponse
    {
        return response()->json($catalog->items());
    }

    public function index(): JsonResponse
    {
        return response()->json(Order::orderBy('id')->get()->map(fn (Order $order) => $order->details));
    }

    public function store(Request $request, MenuCatalog $catalog): JsonResponse
    {
        $data = $request->validate([
            'requestId' => ['required', 'uuid'],
            'orderType' => ['required', Rule::in(['Dine-In', 'Takeaway', 'Delivery'])],
            'customerName' => ['nullable', 'string', 'max:255'],
            'customerPhone' => ['nullable', 'string', 'max:100'],
            'discountPercent' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'fee' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'paid' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.code' => ['required', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.price' => ['nullable', 'numeric', 'min:0.01', 'max:1000000', 'decimal:0,2'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->save($data, $catalog);
    }

    public function save(array $data, MenuCatalog $catalog): JsonResponse
    {
        $requestHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $existing = Order::where('request_id', $data['requestId'])->first();
        if ($existing) {
            if ($existing->request_hash !== $requestHash) {
                return response()->json(['message' => 'This order was already submitted with different details. Check order history before starting a new order.'], 409);
            }

            return response()->json($existing->details);
        }

        $menu = collect($catalog->items())->keyBy('code');
        $subtotalCents = 0;
        $items = [];

        foreach ($data['items'] as $index => $line) {
            $item = $menu->get($line['code']);
            if (! $item) {
                throw ValidationException::withMessages(["items.{$index}.code" => 'This menu item is unavailable.']);
            }
            if ($item['pricingType'] !== 'Fixed' && ! isset($line['price'])) {
                throw ValidationException::withMessages(["items.{$index}.price" => 'An agreed price is required for this item.']);
            }
            $priceCents = (int) round(($item['pricingType'] === 'Fixed' ? $item['price'] : $line['price']) * 100);
            $subtotalCents += $priceCents * (int) $line['quantity'];
            $items[] = [
                'code' => $item['code'],
                'name' => $item['name'],
                'category' => $item['category'],
                'pricingType' => $item['pricingType'],
                'price' => $priceCents / 100,
                'quantity' => (int) $line['quantity'],
                'notes' => $line['notes'] ?? '',
            ];
        }

        $discountCents = (int) round($subtotalCents * (float) $data['discountPercent'] / 100);
        $feeCents = (int) round((float) $data['fee'] * 100);
        $paidCents = (int) round((float) $data['paid'] * 100);
        $totalCents = $subtotalCents - $discountCents + $feeCents;

        $details = DB::transaction(function () use ($data, $items, $subtotalCents, $discountCents, $feeCents, $paidCents, $totalCents, $requestHash) {
            $order = Order::create(['request_id' => $data['requestId'], 'request_hash' => $requestHash, 'details' => []]);
            $details = [
                'orderNo' => 'ORD-'.$order->created_at->format('Ymd').'-'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT),
                'createdAt' => $order->created_at->toISOString(),
                'orderType' => $data['orderType'],
                'customerName' => $data['customerName'] ?? '',
                'customerPhone' => $data['customerPhone'] ?? '',
                ...isset($data['tableNumber']) ? ['tableNumber' => $data['tableNumber']] : [],
                'items' => $items,
                'subtotal' => $subtotalCents / 100,
                'discountPercent' => (float) $data['discountPercent'],
                'discount' => $discountCents / 100,
                'fee' => $feeCents / 100,
                'total' => $totalCents / 100,
                'paid' => $paidCents / 100,
                'balance' => max(0, $totalCents - $paidCents) / 100,
                'change' => max(0, $paidCents - $totalCents) / 100,
                'paymentStatus' => $paidCents >= $totalCents ? 'Paid' : ($paidCents > 0 ? 'Partially paid' : 'Unpaid'),
            ];
            $order->update(['details' => $details]);

            return $details;
        });

        return response()->json($details, 201);
    }
}
