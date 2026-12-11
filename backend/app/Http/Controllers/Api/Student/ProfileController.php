<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentPortalAccess;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use StudentPortalAccess;

    public function show(Request $request)
    {
        return response()->json(['data' => $this->authorizeStudent($request)]);
    }
}
