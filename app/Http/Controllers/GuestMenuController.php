<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Table;

class GuestMenuController extends Controller
{
    public function show(Table $table)
    {
        abort_unless($table->status === 'available' || $table->status === 'occupied', 404);

        return view('guest.menu', [
            'table' => $table,
            'hasActiveSession' => $table->activeSession()->exists(),
            'menus' => Menu::where('is_available', true)->orderByDesc('created_at')->orderByDesc('id')->get(),
        ]);
    }
}
