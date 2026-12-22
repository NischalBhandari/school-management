<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Http\Requests\SchoolClassRequest;
use App\Services\SchoolClassService;

class SchoolClassController extends Controller
{

    public function __construct(private SchoolClassService $service)
    {
        $this->service = $service;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('classes.index', ['classes' => $this->service->list()]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
         return view('classes.create', ['teachers' => $this->service->teachers()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SchoolClassRequest $request)
    {
        $this->service->create($request->validated());
        return redirect()->route('classes.index')->with('success', 'Class created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
