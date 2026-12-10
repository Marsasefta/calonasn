<!doctype html>
<html lang="en">

<head>
    @include('partials.head')
</head>

<body>
    <!-- Wrapper -->
    <div id="db-wrapper">
        <!-- navbar vertical -->
        @include('partials.navbar-vertical')

        <!-- Page Content -->
        <div id="page-content">
            @include('partials.dashboard-header')

            <!-- Container fluid -->
            <div class="container-fluid p-4">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-12">
                        <div class="border-bottom pb-3 mb-3">
                            <div class="mb-2 mb-lg-0">
                                <h1 class="mb-0 h2 fw-bold">Tambahkan Sesi Tryout</h1>
                            </div>
                        </div>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="card mb-4">
                            <div class="card-body">
                                <h4 class="mb-3">Daftar Sesi Tryout</h4>

                                @if($tryouts->isEmpty())
                                    <p class="text-muted">Belum ada sesi tryout. Buat sesi terlebih dahulu.</p>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Jadwal</th>
                                                    <th>Durasi</th>
                                                    <th>Harga</th>
                                                    <th>Aktif</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tryouts as $tryout)
                                                    <tr>
                                                        <td>{{ $tryout->title }}</td>
                                                        <td>{{ $tryout->schedule_at ? date('d M Y H:i', strtotime($tryout->schedule_at)) : '-' }}</td>
                                                        <td>{{ $tryout->duration_minutes ? $tryout->duration_minutes . ' menit' : '-' }}</td>
                                                        <td>Rp {{ number_format($tryout->price ?? 0, 0, ',', '.') }}</td>
                                                        <td>{{ $tryout->is_active ? 'Ya' : 'Tidak' }}</td>
                                                        <td>{{ ucfirst($tryout->status) }}</td>
                                                        <td class="text-end">
                                                            <button type="button"
                                                                class="btn btn-sm btn-outline-primary btn-edit-tryout"
                                                                data-action="{{ route('admin.update-tryout', $tryout->id) }}"
                                                                data-title="{{ $tryout->title }}"
                                                                data-description="{{ $tryout->description }}"
                                                                data-schedule="{{ $tryout->schedule_at ? date('Y-m-d\TH:i', strtotime($tryout->schedule_at)) : '' }}"
                                                                data-duration="{{ $tryout->duration_minutes }}"
                                                                data-price="{{ (int) ($tryout->price ?? 0) }}"
                                                                data-active="{{ $tryout->is_active ? '1' : '0' }}"
                                                                data-status="{{ $tryout->status }}">
                                                                Edit
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Paket / Tryout -->
    <div class="modal fade" id="editTryoutModal" tabindex="-1" aria-labelledby="editTryoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="editTryoutForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="editTryoutModalLabel">Edit Paket / Tryout</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_title" class="form-label fw-semibold">Nama Paket / Tryout</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_price" class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" id="edit_price" class="form-control" min="0" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="edit_duration" class="form-label fw-semibold">Durasi (menit)</label>
                                <input type="number" name="duration_minutes" id="edit_duration" class="form-control" min="1">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_schedule" class="form-label fw-semibold">Jadwal</label>
                                <input type="datetime-local" name="schedule_at" id="edit_schedule" class="form-control">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="edit_is_active" class="form-label fw-semibold">Aktif</label>
                                <select name="is_active" id="edit_is_active" class="form-select" required>
                                    <option value="1">Ya</option>
                                    <option value="0">Tidak</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_status" class="form-label fw-semibold">Status</label>
                                <select name="status" id="edit_status" class="form-select" required>
                                    <option value="active">Active</option>
                                    <option value="draft">Draft</option>
                                    <option value="archived">Archived</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-0">
                            <label for="edit_description" class="form-label fw-semibold">Deskripsi</label>
                            <textarea name="description" id="edit_description" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('partials.scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('editTryoutModal');
            const formEl = document.getElementById('editTryoutForm');
            if (!modalEl || !formEl || typeof bootstrap === 'undefined') return;

            const modal = new bootstrap.Modal(modalEl);
            document.querySelectorAll('.btn-edit-tryout').forEach((btn) => {
                btn.addEventListener('click', function () {
                    formEl.action = this.dataset.action || '';
                    document.getElementById('edit_title').value = this.dataset.title || '';
                    document.getElementById('edit_price').value = this.dataset.price || '0';
                    document.getElementById('edit_duration').value = this.dataset.duration || '';
                    document.getElementById('edit_schedule').value = this.dataset.schedule || '';
                    document.getElementById('edit_is_active').value = this.dataset.active || '1';
                    document.getElementById('edit_status').value = this.dataset.status || 'active';
                    document.getElementById('edit_description').value = this.dataset.description || '';
                    modal.show();
                });
            });
        });
    </script>
</body>

</html>