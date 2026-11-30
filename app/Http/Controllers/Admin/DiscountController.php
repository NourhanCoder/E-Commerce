<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\Discount;
use App\Http\Requests\Admin\DiscountRequest;
use App\Http\Controllers\Controller;

class DiscountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $discounts = Discount::with('product')->orderBy('id', 'DESC')->paginate(10);

        return view('admin.discounts.index', compact('discounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $products = Product::all();

        return view('admin.discounts.create', compact('products'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DiscountRequest $request)
    {
       Discount::create($request->validated());

      return redirect()->route('admin.discounts.index')->with('success', 'Discount added successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Discount $discount)
    {
        return view('admin.discounts.show', compact('discount'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Discount $discount)
    {
        $products = Product::all();

        return view('admin.discounts.edit', compact('discount', 'products'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DiscountRequest $request, Discount $discount)
    {
      $discount->update($request->validated());

      return redirect()->route('admin.discounts.index')->with('success', 'Discount updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Discount $discount)
    {
        $discount->delete();

       return redirect()->route('admin.discounts.index')->with('success', 'Discount deleted successfully!');
    }
}
