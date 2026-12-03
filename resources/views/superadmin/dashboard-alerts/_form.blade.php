@php
    $startAtValue = old('start_at');
    if ($startAtValue === null) {
        $startAtValue = $alert->start_at instanceof \Illuminate\Support\Carbon
            ? $alert->start_at->format('Y-m-d\TH:i')
            : $alert->start_at;
    }

    $endAtValue = old('end_at');
    if ($endAtValue === null) {
        $endAtValue = $alert->end_at instanceof \Illuminate\Support\Carbon
            ? $alert->end_at->format('Y-m-d\TH:i')
            : $alert->end_at;
    }
@endphp

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <h5><i class="icon fas fa-ban"></i> Error!</h5>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label for="judul">Judul <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul"
                value="{{ old('judul', $alert->judul) }}" maxlength="150" required>
            @error('judul')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="pesan">Isi Pesan <span class="text-danger">*</span></label>
            <textarea class="form-control @error('pesan') is-invalid @enderror" id="pesan" name="pesan" rows="5" required>{{ old('pesan', $alert->pesan) }}</textarea>
            @error('pesan')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="tipe">Tipe <span class="text-danger">*</span></label>
            <select class="form-control @error('tipe') is-invalid @enderror" id="tipe" name="tipe" required>
                @foreach (['info' => 'Info', 'warning' => 'Warning', 'maintenance' => 'Maintenance'] as $value => $label)
                    <option value="{{ $value }}" {{ old('tipe', $alert->tipe) === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('tipe')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="start_at">Mulai Tampil <span class="text-danger">*</span></label>
            <input type="datetime-local" class="form-control @error('start_at') is-invalid @enderror" id="start_at"
                name="start_at" value="{{ $startAtValue }}"
                required>
            @error('start_at')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="end_at">Selesai Tampil <span class="text-danger">*</span></label>
            <input type="datetime-local" class="form-control @error('end_at') is-invalid @enderror" id="end_at"
                name="end_at" value="{{ $endAtValue }}"
                required>
            @error('end_at')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group mb-0">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                    {{ old('is_active', $alert->is_active) ? 'checked' : '' }}>
                <label class="custom-control-label" for="is_active">Alert aktif</label>
            </div>
        </div>
    </div>
</div>
