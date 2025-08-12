<div class="container py-4">
  <h3 class="h5 mb-3">{{ $title }}</h3>

  {{-- Search & Tambah --}}
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form action="{{ route('admin.master.magang.index') }}" method="GET" class="row g-2">
      <div class="col-auto">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Cari nama/alamat/kab/provinsi/telepon..."
               value="{{ request('search', $search ?? '') }}">
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary btn-sm">Cari</button>
        @if(request()->filled('search'))
          <a href="{{ route('admin.master.magang.index') }}" class="btn btn-light btn-sm">Reset</a>
        @endif
      </div>
    </form>

    <div class="row-g2">
      <a href="{{ route('admin.master.magang.pdf', request()->query()) }}"
        class="btn btn-outline-danger btn-sm">
        <i class="bi bi-file-earmark-pdf"></i> Cetak PDF
      </a>

      <a href="{{ route('admin.master.magang.create') }}" class="btn btn-success btn-sm">
        + Tambah Tempat Magang
      </a>
      </div>
  </div>

  {{-- Flash message --}}
  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
  @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

  {{-- Tabel --}}
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle text-nowrap">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Nama Tempat</th>
          <th>Alamat</th>
          <th>Kab/Kota</th>
          <th>Provinsi</th>
          <th>Telepon</th>
          <th>Mulai</th>
          <th>Selesai</th>
          <th style="width:140px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($magang as $item)
          <tr>
            <td>{{ $magang->firstItem() + $loop->index }}</td>
            <td>{{ $item->nama }}</td>
            <td>{{ $item->alamat ?? '-' }}</td>
            <td>{{ $item->kab ?? '-' }}</td>
            <td>{{ $item->provinsi ?? '-' }}</td>
            <td>{{ $item->telepon ?? '-' }}</td>
            <td>{{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
            <td>{{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
            <td class="d-flex gap-1">
              <a href="{{ route('admin.master.magang.edit', $item->id) }}" class="btn btn-warning btn-sm">Edit</a>
              <form action="{{ route('admin.master.magang.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="text-center text-muted py-4">Tidak ada data</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Pagination --}}
  <div class="mt-3 d-flex justify-content-center">
    {{ $magang->appends(request()->query())->links('pagination::bootstrap-4') }}
  </div>
</div>
