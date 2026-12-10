<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Kelola Tips &amp; Trik | Admin CalonASN</title>
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')
        <main id="page-content">
            @include('partials.dashboard-header')
            <section class="container-fluid p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h1 class="h2 fw-bold mb-1">Kelola Tips &amp; Trik</h1>
                        <p class="text-muted mb-0">Kelola konten microlearning CAT, akses gratis/premium, dan status publikasi.</p>
                    </div>
                    <a href="{{ route('admin.tips.create') }}" class="btn btn-primary">
                        <i class="fe fe-plus me-1"></i> Tambah Trik
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="btn-group btn-group-sm mb-3">
                    @foreach (['all' => 'Semua', 'published' => 'Published', 'draft' => 'Draft', 'in_review' => 'In Review', 'archived' => 'Archived'] as $key => $label)
                        <a href="{{ route('admin.tips.index', ['status' => $key]) }}"
                           class="btn {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Urutan</th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Akses</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tips as $tip)
                                    <tr>
                                        <td>{{ $tip->sort_order }}</td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $tip->title }}</div>
                                            <small class="text-muted">{{ $tip->slug }}</small>
                                        </td>
                                        <td>{{ $tip->category }}</td>
                                        <td>
                                            <span class="badge {{ $tip->access_level === 'free' ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-dark' }}">
                                                {{ strtoupper($tip->access_level) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $tip->status === 'published' ? 'bg-success' : 'bg-secondary' }}">
                                                {{ strtoupper($tip->status) }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form action="{{ route('admin.tips.toggle-publish', $tip) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    {{ $tip->status === 'published' ? 'Unpublish' : 'Publish' }}
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.tips.edit', $tip) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                            <form action="{{ route('admin.tips.destroy', $tip) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus trik ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada data Tips &amp; Trik.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
    @include('partials.scripts')
</body>
</html>
