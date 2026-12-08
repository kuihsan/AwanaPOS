<?php

namespace App\Http\Controllers;

use App\Models\TableRegistration;
use App\Services\MenuCatalog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TableController extends Controller
{
    private function checkTable(int $table): void
    {
        abort_unless($table >= 1 && $table <= 20, 404);
    }

    public function qrCodes(): View
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(300), new SvgImageBackEnd));
        $baseUrl = rtrim(config('app.url'), '/');
        $codes = [];
        foreach (range(1, 20) as $table) {
            $url = $baseUrl.route('table.show', ['table' => $table], false);
            $codes[] = ['table' => $table, 'url' => $url, 'image' => base64_encode($writer->writeString($url))];
        }

        return view('table-qr', compact('codes', 'baseUrl'));
    }

    public function show(Request $request, int $table, MenuCatalog $catalog): View
    {
        $this->checkTable($table);
        $registration = $request->boolean('register') ? null : $this->registration($request, $table);
        $menu = $registration ? array_values(array_filter($catalog->items(), fn ($item) => $item['pricingType'] === 'Fixed')) : [];

        return view('table-order', [
            'table' => $table,
            'registration' => $registration,
            'menu' => $menu,
            'requestId' => (string) Str::uuid(),
        ]);
    }

    public function register(Request $request, int $table): RedirectResponse
    {
        $this->checkTable($table);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() .-]+$/', 'regex:/[0-9]/'],
        ]);
        $registration = TableRegistration::create([
            'table_number' => $table,
            'name' => $data['name'],
            'phone' => $data['phone'],
        ]);
        $request->session()->regenerate();
        $request->session()->put('table_registration', $registration->id);

        return redirect()->route('table.show', ['table' => $table]);
    }

    public function order(Request $request, int $table, MenuCatalog $catalog, OrderController $orders): JsonResponse
    {
        $this->checkTable($table);
        $registration = $this->registration($request, $table);
        abort_unless($registration, 403, 'Please register at this table before ordering.');
        $data = $request->validate([
            'requestId' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.code' => ['required', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $menu = collect($catalog->items())->keyBy('code');
        foreach ($data['items'] as $index => $line) {
            $item = $menu->get($line['code']);
            if (! $item || $item['pricingType'] !== 'Fixed') {
                throw ValidationException::withMessages(["items.{$index}.code" => 'This item cannot be ordered here. Please ask staff.']);
            }
        }
        $result = $orders->save([
            'requestId' => $data['requestId'],
            'orderType' => 'Dine-In',
            'tableNumber' => $table,
            'customerName' => $registration->name,
            'customerPhone' => $registration->phone,
            'discountPercent' => 0,
            'fee' => 0,
            'paid' => 0,
            'items' => array_map(fn ($line) => [
                'code' => $line['code'],
                'quantity' => $line['quantity'],
                'notes' => $line['notes'] ?? '',
            ], $data['items']),
        ], $catalog);

        if ($result->isSuccessful()) {
            $result->setData(array_merge($result->getData(true), ['nextRequestId' => (string) Str::uuid()]));
        }

        return $result;
    }

    private function registration(Request $request, int $table): ?TableRegistration
    {
        return TableRegistration::whereKey($request->session()->get('table_registration'))
            ->where('table_number', $table)->first();
    }
}
