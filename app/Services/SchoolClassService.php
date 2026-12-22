<?php

namespace App\Services;
use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

        public function list()
    {
        return SchoolClass::with('teacher')->withCount('students')->orderBy('name')->get();
    }

    public function teachers()
    {
        return User::where('role', 'teacher')->orderBy('name')->get();
    }

    public function create(array $data): SchoolClass
    {
        return SchoolClass::create($data);
    }


}
