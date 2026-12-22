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