@csrf

<div class="form-group">
    <label for="code">Kode</label>
    <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror"
        value="{{ old('code', $assignmentType->code ?? '') }}" required>
    @error('code')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label for="display_name">Nama Tampilan</label>
    <input type="text" name="display_name" id="display_name" class="form-control @error('display_name') is-invalid @enderror"
        value="{{ old('display_name', $assignmentType->display_name ?? '') }}" required>
    @error('display_name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label for="is_active">Status</label>
    <select name="is_active" id="is_active" class="form-control @error('is_active') is-invalid @enderror" required>
        <option value="1" @selected((string) old('is_active', (int) ($assignmentType->is_active ?? 1)) === '1')>Aktif</option>
        <option value="0" @selected((string) old('is_active', (int) ($assignmentType->is_active ?? 1)) === '0')>Tidak Aktif</option>
    </select>
    @error('is_active')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<button type="submit" class="btn btn-primary">
    <i class="fas fa-save"></i> Simpan
</button>
<a href="{{ route('superadmin.assignment-type.index') }}" class="btn btn-secondary">Kembali</a>
