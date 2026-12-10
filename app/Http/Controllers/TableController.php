<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $resource = 'tables';
        $title = 'Table';
        $columns = ['name' => 'Name', 'capacity' => 'Capacity', 'status' => 'Status', 'qr_code_path' => 'QR code'];
        $fields = $this->formFields();
        $records = Table::withCount('orders')->latest()->paginate(15);

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return $this->resourceForm(null);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'integer', 'min:1', 'unique:tables,name'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:available,occupied,reserved'],
        ], [
            'name.integer' => 'Table number must be a whole number (e.g. 1, 2, 3).',
            'name.min' => 'Table number must be at least 1.',
        ]);
        $data['name'] = (string) (int) $data['name'];
        $table = Table::create($data);

        $this->generateQrForTable($table);

        if ($request->routeIs('admin.tables.store')) {
            return redirect()->route('admin.tables')->with('success', 'Table created successfully.');
        }

        return response()->json($table->refresh(), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Table $table)
    {
        return response()->json($table->load('orders'));
    }

    public function qr(Table $table)
    {
        abort_unless($table->qr_code_path && Storage::disk('public')->exists($table->qr_code_path), 404);

        return Storage::disk('public')->download(
            $table->qr_code_path,
            "table-{$table->name}-qr.png",
            ['Content-Type' => 'image/png'],
        );
    }

    public function generateQr(int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $this->generateQrForTable($table);

        return redirect()->route('admin.tables')->with('success', "QR code generated for Table {$table->name}.");
    }

    public function printQr(int $id): View
    {
        $table = Table::findOrFail($id);
        if (! $table->qr_code_path || ! Storage::disk('public')->exists($table->qr_code_path)) {
            $this->generateQrForTable($table);
            $table->refresh();
        }

        return view('admin.tables.print-qr', compact('table'));
    }

    private function generateQrForTable(Table $table): void
    {
        $qrCode = new QrCode(
            data: $table->menu_url,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 460,
            margin: 12,
        );
        $png = (new PngWriter)->write($qrCode)->getString();
        $png = $this->decorateQrPng($png, (string) $table->name);
        $path = "qr-codes/table-{$table->public_token}.png";
        Storage::disk('public')->put($path, $png);
        \App\Support\PublicStorageMirror::sync($path);

        $table->forceFill([
            'qr_code_path' => $path,
            'qr_code_url' => route('tables.qr', $table->public_token),
            'updated_at' => now(),
        ])->save();
    }

    private function decorateQrPng(string $qrPng, string $tableNumber): string
    {
        if (! extension_loaded('gd')) {
            return $qrPng;
        }

        $qrImg = @imagecreatefromstring($qrPng);
        if (! $qrImg) {
            return $qrPng;
        }

        $qrW = imagesx($qrImg);
        $qrH = imagesy($qrImg);

        $pad = 22;
        $innerPad = 14;
        $innerSize = $qrW + ($innerPad * 2);
        $footerH = 124;

        $canvasW = $innerSize + ($pad * 2);
        $canvasH = $pad + $innerSize + $footerH;

        $canvas = imagecreatetruecolor($canvasW, $canvasH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $orange = imagecolorallocate($canvas, 249, 115, 22);
        $orangeDark = imagecolorallocate($canvas, 234, 88, 12);

        // White outer background + rounded orange frame card
        imagefill($canvas, 0, 0, $white);
        $this->drawRoundedRect($canvas, 0, 0, $canvasW - 1, $canvasH - 1, 34, $orange);

        // Inner white rounded card for the QR code
        $this->drawRoundedRect(
            $canvas,
            $pad,
            $pad,
            $pad + $innerSize - 1,
            $pad + $innerSize - 1,
            24,
            $white,
        );

        // Copy QR code centered inside the white card
        $qrX = $pad + $innerPad;
        $qrY = $pad + $innerPad;
        imagecopy($canvas, $qrImg, $qrX, $qrY, 0, 0, $qrW, $qrH);
        imagedestroy($qrImg);

        // Center white badge + RestoMenu orange fork & knife logo
        $cx = (int) ($qrX + ($qrW / 2));
        $cy = (int) ($qrY + ($qrH / 2));
        $this->drawRoundedRect($canvas, $cx - 48, $cy - 48, $cx + 48, $cy + 48, 20, $white);
        $this->drawRoundedRect($canvas, $cx - 38, $cy - 38, $cx + 38, $cy + 38, 16, $orange);
        $this->drawUtensilsIcon($canvas, $cx, $cy, $white, 4, 1.0);

        // Bottom orange banner: white utensils icon + "Table {number}"
        $bannerCy = $pad + $innerSize + (int) ($footerH / 2);

        $label = 'Table ' . $tableNumber;
        $font = 5;
        $textW = imagefontwidth($font) * strlen($label);
        $textH = imagefontheight($font);

        $txtImg = imagecreatetruecolor($textW, $textH);
        $txtBg = imagecolorallocate($txtImg, 249, 115, 22);
        $txtWhite = imagecolorallocate($txtImg, 255, 255, 255);
        imagefill($txtImg, 0, 0, $txtBg);
        imagestring($txtImg, $font, 0, 0, $label, $txtWhite);

        $scale = 2.8;
        $scaledW = (int) round($textW * $scale);
        $scaledH = (int) round($textH * $scale);
        $iconSize = 48;
        $gap = 18;
        $groupW = $iconSize + $gap + $scaledW;
        $startX = (int) (($canvasW - $groupW) / 2);

        // White-bordered badge with utensils icon on the left of the table label
        $iconCx = $startX + (int) ($iconSize / 2);
        $this->drawRoundedRect(
            $canvas,
            $startX,
            $bannerCy - (int) ($iconSize / 2),
            $startX + $iconSize,
            $bannerCy + (int) ($iconSize / 2),
            12,
            $orangeDark,
        );
        $this->drawUtensilsIcon($canvas, $iconCx, $bannerCy, $white, 3, 0.72);

        // "Table {number}" text
        $textX = $startX + $iconSize + $gap;
        $textY = $bannerCy - (int) ($scaledH / 2);
        imagecopyresampled($canvas, $txtImg, $textX, $textY, 0, 0, $scaledW, $scaledH, $textW, $textH);
        imagedestroy($txtImg);

        ob_start();
        imagepng($canvas);
        $result = (string) ob_get_clean();
        imagedestroy($canvas);

        return $result !== '' ? $result : $qrPng;
    }

    private function drawUtensilsIcon($img, int $cx, int $cy, int $color, int $thickness, float $scale): void
    {
        imagesetthickness($img, $thickness);
        $s = fn (int $v): int => (int) round($v * $scale);

        // Fork (left)
        imageline($img, $cx - $s(16), $cy - $s(18), $cx - $s(16), $cy - $s(2), $color);
        imageline($img, $cx - $s(7), $cy - $s(18), $cx - $s(7), $cy - $s(2), $color);
        imageline($img, $cx - $s(11), $cy - $s(18), $cx - $s(11), $cy + $s(20), $color);
        imageline($img, $cx - $s(16), $cy - $s(2), $cx - $s(7), $cy - $s(2), $color);

        // Knife (right)
        imageline($img, $cx + $s(11), $cy - $s(18), $cx + $s(11), $cy + $s(20), $color);
        imagefilledarc($img, $cx + $s(11), $cy - $s(6), $s(14), $s(24), 270, 90, $color, IMG_ARC_PIE);
        imagesetthickness($img, 1);
    }

    private function drawRoundedRect($img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        return $this->resourceForm(Table::findOrFail($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'integer', 'min:1', 'unique:tables,name,'.$table->id],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:available,occupied,reserved'],
        ], [
            'name.integer' => 'Table number must be a whole number (e.g. 1, 2, 3).',
            'name.min' => 'Table number must be at least 1.',
        ]);
        if (isset($data['name'])) {
            $data['name'] = (string) (int) $data['name'];
        }
        $nameChanged = isset($data['name']) && $data['name'] !== (string) $table->name;
        $table->update($data);

        if ($nameChanged) {
            $this->generateQrForTable($table->refresh());
        }

        return redirect()->route('admin.tables')->with('success', 'Table updated successfully.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:available,occupied,reserved'],
        ]);
        $table->update(['status' => $data['status']]);

        return redirect()->route('admin.tables')->with('success', "Table {$table->name} is now {$data['status']}.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        if ($table->qr_code_path) {
            Storage::disk('public')->delete($table->qr_code_path);
            \App\Support\PublicStorageMirror::delete($table->qr_code_path);
        }

        $table->delete();

        return redirect()->route('admin.tables')->with('success', 'Table deleted successfully.');
    }

    private function resourceForm(?Table $record): View
    {
        $resource = 'tables';
        $title = 'Table';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'name' => ['label' => 'Table Number', 'type' => 'number', 'required' => true, 'min' => '1', 'step' => '1'],
            'capacity' => ['label' => 'Capacity', 'type' => 'number', 'required' => true, 'min' => '1'],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['available' => 'Available', 'occupied' => 'Occupied', 'reserved' => 'Reserved']],
        ];
    }
}
