<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(
            User::where('role', 'customer')->orderBy('id', 'desc')->get()
        );
    }

    public function search(Request $request)
    {
        $keyword = trim($request->query('keyword', ''));

        $results = User::where('role', 'customer')
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'ILIKE', "%{$keyword}%")
                  ->orWhere('email', 'ILIKE', "%{$keyword}%")
                  ->orWhere('phone', 'ILIKE', "%{$keyword}%");
            })
            ->orderBy('name')
            ->get();

        if ($results->isEmpty()) {
            return response()->json([
                'message' => "No customer found for \"{$keyword}\".",
                'data' => [],
            ], 404);
        }

        return response()->json([
            'message' => $results->count() . ' result(s) found.',
            'data' => $results,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'shipping_address' => 'nullable|string|max:500',
        ]);

        $data['role'] = 'customer';

        return response()->json(User::create($data), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $customer) 
    {    
        abort_if($customer->role !== 'customer', 404, 'Customer not found.');    
        return response()->json($customer); 
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $customer)
    {
        abort_if($customer->role !== 'customer', 404, 'Customer not found.');

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($customer->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'shipping_address' => 'nullable|string|max:500',
        ]);

        // keep the old password when the password field is left blank
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $customer->update($data);

        return response()->json($customer->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $customer)
    {
        abort_if($customer->role !== 'customer', 404, 'Customer not found.');

        $name = $customer->name;
        $customer->delete();

        return response()->json(['message' => "Customer \"{$name}\" deleted."]);
    
    }
}
