<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $role = (string) $request->query('role', '');

        if (! in_array($role, ['manager', 'director'], true)) {
            abort(422, 'The role must be either manager or director.');
        }

        $employees = User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return EmployeeResource::collection($employees);
    }
}
