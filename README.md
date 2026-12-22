# School Management System

A Laravel 13 practice project. Teachers and students are all rows in the `users` table, and a `role` column tells them apart. Each class has one teacher, and each student is in one class.

| Table | Columns | Links |
| --- | --- | --- |
| `users` | name, email, password, role, school_class_id | a student belongs to one class |
| `school_classes` | name, teacher_id | a class belongs to one teacher |

## Run this project after cloning

Needs PHP 8.3 or newer and Composer.

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

If `migrate` asks to create the SQLite database, answer yes. Then open http://localhost:8000/classes.

The database starts empty. Create a teacher in tinker (step 5) before you add a class.

---

# How I built it

## 1. Create the project

```
composer create-project laravel/laravel school-management
cd school-management
php artisan serve
```

This also creates `.env`, the SQLite database and the `users` table. Run every `php artisan` command inside the project folder.

## 2. Generate the files

```
php artisan make:model SchoolClass -m
php artisan make:migration add_role_and_school_class_id_to_users_table --table=users
php artisan make:controller SchoolClassController --resource
php artisan make:request SchoolClassRequest
php artisan make:class Services/SchoolClassService
php artisan make:view classes.index
php artisan make:view classes.create
```

The model is `SchoolClass` because `class` is a reserved word in PHP.

## 3. Migrations

`database/migrations/..._create_school_classes_table.php`, inside `up()`:

```php
Schema::create('school_classes', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
    $table->timestamps();
});
```

`database/migrations/..._add_role_and_school_class_id_to_users_table.php`:

```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('role')->default('student');
        $table->foreignId('school_class_id')->nullable()->constrained()->restrictOnDelete();
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropConstrainedForeignId('school_class_id');
        $table->dropColumn('role');
    });
}
```

```
php artisan migrate
```

- `Schema::create` makes a new table. `Schema::table` changes an existing one.
- `migrate` runs only new files. `migrate:fresh` deletes all data and rebuilds every table.

## 4. Models

`app/Models/SchoolClass.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    protected $fillable = ['name', 'teacher_id'];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students()
    {
        return $this->hasMany(User::class);
    }
}
```

`app/Models/User.php`, the line above the class:

```php
#[Fillable(['name', 'email', 'password', 'role', 'school_class_id'])]
```

and inside the class:

```php
public function schoolClass()
{
    return $this->belongsTo(SchoolClass::class);
}

public function taughtClasses()
{
    return $this->hasMany(SchoolClass::class, 'teacher_id');
}
```

The table that holds the foreign key uses `belongsTo`. The other side uses `hasMany`.

## 5. Test the models in tinker

```
composer dump-autoload
php artisan tinker
```

```php
$t = User::create(['name' => 'Mr Sharma', 'email' => 'sharma@school.test', 'password' => 'password', 'role' => 'teacher']);
$c = App\Models\SchoolClass::create(['name' => 'Class 10', 'teacher_id' => $t->id]);
$c->teacher->name;
```

The last line prints `Mr Sharma`. Type `exit` to leave.

## 6. Route

`routes/web.php`:

```php
use App\Http\Controllers\SchoolClassController;
use Illuminate\Support\Facades\Route;

Route::resource('classes', SchoolClassController::class);
```

One line makes all seven CRUD routes. See them with `php artisan route:list`.

## 7. Form Request (validation)

`app/Http/Requests/SchoolClassRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('school_classes')->ignore($this->route('class'))],
            'teacher_id' => ['required', Rule::exists('users', 'id')->where('role', 'teacher')],
        ];
    }
}
```

## 8. Service (logic)

`app/Services/SchoolClassService.php`:

```php
<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassService
{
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
```

`with('teacher')` loads all teachers in one query and avoids the N+1 problem.

## 9. Controller

`app/Http/Controllers/SchoolClassController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolClassRequest;
use App\Services\SchoolClassService;

class SchoolClassController extends Controller
{
    public function __construct(private SchoolClassService $service) {}

    public function index()
    {
        return view('classes.index', ['classes' => $this->service->list()]);
    }

    public function create()
    {
        return view('classes.create', ['teachers' => $this->service->teachers()]);
    }

    public function store(SchoolClassRequest $request)
    {
        $this->service->create($request->validated());

        return redirect()->route('classes.index')->with('success', 'Class created.');
    }
}
```

## 10. Views

`resources/views/classes/index.blade.php`:

```blade
<h1>Classes</h1>

@if (session('success'))
    <p>{{ session('success') }}</p>
@endif

<a href="{{ route('classes.create') }}">New class</a>

<table>
    <tr><th>Name</th><th>Teacher</th><th>Students</th></tr>
    @forelse ($classes as $class)
        <tr>
            <td>{{ $class->name }}</td>
            <td>{{ $class->teacher->name }}</td>
            <td>{{ $class->students_count }}</td>
        </tr>
    @empty
        <tr><td>No classes yet.</td></tr>
    @endforelse
</table>
```

`resources/views/classes/create.blade.php`:

```blade
<h1>New class</h1>

<form method="POST" action="{{ route('classes.store') }}">
    @csrf

    <label>Name <input name="name" value="{{ old('name') }}"></label>
    @error('name') <p>{{ $message }}</p> @enderror

    <label>Teacher
        <select name="teacher_id">
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ $teacher->name }}</option>
            @endforeach
        </select>
    </label>
    @error('teacher_id') <p>{{ $message }}</p> @enderror

    <button>Save</button>
</form>
```

---

# Next step: edit and delete

Reference code for the methods still to add.

Add to `SchoolClassService`:

```php
    public function update(SchoolClass $class, array $data): void
    {
        $class->update($data);
    }

    public function delete(SchoolClass $class): void
    {
        $class->delete();
    }
```

Add to `SchoolClassController`, with `use App\Models\SchoolClass;` at the top:

```php
    public function edit(SchoolClass $class)
    {
        return view('classes.edit', ['class' => $class, 'teachers' => $this->service->teachers()]);
    }

    public function update(SchoolClassRequest $request, SchoolClass $class)
    {
        $this->service->update($class, $request->validated());

        return redirect()->route('classes.index')->with('success', 'Class updated.');
    }

    public function destroy(SchoolClass $class)
    {
        if ($class->students()->exists()) {
            return redirect()->route('classes.index')->with('error', 'Move the students out of this class first.');
        }

        $this->service->delete($class);

        return redirect()->route('classes.index')->with('success', 'Class deleted.');
    }
```

Run `php artisan make:view classes.edit`, then `resources/views/classes/edit.blade.php`:

```blade
<h1>Edit class</h1>

<form method="POST" action="{{ route('classes.update', $class) }}">
    @csrf
    @method('PUT')

    <label>Name <input name="name" value="{{ old('name', $class->name) }}"></label>
    @error('name') <p>{{ $message }}</p> @enderror

    <label>Teacher
        <select name="teacher_id">
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected(old('teacher_id', $class->teacher_id) == $teacher->id)>{{ $teacher->name }}</option>
            @endforeach
        </select>
    </label>
    @error('teacher_id') <p>{{ $message }}</p> @enderror

    <button>Save</button>
</form>
```

New version of `resources/views/classes/index.blade.php`, with Edit and Delete:

```blade
<h1>Classes</h1>

@if (session('success'))
    <p>{{ session('success') }}</p>
@endif

@if (session('error'))
    <p>{{ session('error') }}</p>
@endif

<a href="{{ route('classes.create') }}">New class</a>

<table>
    <tr><th>Name</th><th>Teacher</th><th>Students</th><th></th></tr>
    @forelse ($classes as $class)
        <tr>
            <td>{{ $class->name }}</td>
            <td>{{ $class->teacher->name }}</td>
            <td>{{ $class->students_count }}</td>
            <td>
                <a href="{{ route('classes.edit', $class) }}">Edit</a>
                <form method="POST" action="{{ route('classes.destroy', $class) }}">
                    @csrf
                    @method('DELETE')
                    <button>Delete</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td>No classes yet.</td></tr>
    @endforelse
</table>
```

---

# Steps for any new CRUD (example: books)

1. `php artisan make:model Book -mcr`, then `make:request BookRequest`, `make:class Services/BookService` and `make:view` for `books.index`, `books.create` and `books.edit`
2. Migration: add the columns, then `php artisan migrate`
3. Model: `$fillable` and relationships
4. Route: `Route::resource('books', BookController::class);`
5. Request: `authorize()` returns `true`, then the rules
6. Service: list, create, update, delete
7. Controller: call the service, return a view or a redirect
8. Views: list, create form, edit form

# Errors I hit and how I fixed them

| Error | Fix |
| --- | --- |
| `Could not open input file: artisan` | `cd` into the project folder first |
| `Class "CreateSchoolClassesTable" not found` | The migration must start with `return new class extends Migration`, and be saved |
| `role` was not saved | Add it to the fillable list in the model |
| `Class "SchoolClass" not found` in tinker | `composer dump-autoload`, or write `App\Models\SchoolClass` |
| `Undefined type 'App\Http\Requests\Rule'` | `use Illuminate\Validation\Rule;` |
| `Method Request::validated does not exist` | Type-hint `SchoolClassRequest` in the controller, not `Request` |
| 403 This action is unauthorized | `authorize()` in the Form Request must return `true` |
| Blank page | The view or the controller method is still empty |
| 419 Page Expired | Add `@csrf` inside the form |
