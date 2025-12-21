<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ManagerInspectorController extends Controller
{
    public function index()
    {
        // Safety check
        if (!Auth::user()->isManager()) {
            abort(403);
        }

        $inspectors = User::where('role', 'inspector')->get();

        return view('inspectors.index', compact('inspectors'));
    }

    public function show(User $inspector)
    {
        if (!Auth::user()->isManager()) {
            abort(403);
        }

        // Make sure manager cannot open admin/manager
        if ($inspector->role !== 'inspector') {
            abort(404);
        }

        return view('inspectors.show', compact('inspector'));
    }
}
