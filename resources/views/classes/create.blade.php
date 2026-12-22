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