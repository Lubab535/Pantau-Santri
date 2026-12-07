@props(['active' => false])

<div class="grid gap-4 sm:grid-cols-2">
    <x-form.input name="nis" label="NIS" maxlength="20" required />
    <x-form.input name="name" label="Nama lengkap" maxlength="100" required />
    <x-form.select name="gender" label="Jenis kelamin" required>
        <option value="">Pilih jenis kelamin</option>
        <option value="L">Laki-laki</option>
        <option value="P">Perempuan</option>
    </x-form.select>
    <x-form.input name="birth_date" label="Tanggal lahir" type="date" />
    <x-form.input name="room" label="Kamar" maxlength="50" />
    <x-form.select name="pic_id" label="Penanggung jawab">
        <option value="">Belum ditentukan</option>
    </x-form.select>
    <x-form.select name="status_category_id" label="Status keberadaan" required>
        <option value="">Pilih status</option>
    </x-form.select>
    <x-form.select name="tunggakan_category_id" label="Status tunggakan" required>
        <option value="">Pilih status tunggakan</option>
    </x-form.select>
    <x-form.select name="performa_category_id" label="Performa belajar">
        <option value="">Belum ada nilai</option>
    </x-form.select>
    <x-form.input name="parent_phone" label="Nomor telepon wali" maxlength="20" />
    <x-form.input name="father_name" label="Nama ayah" maxlength="255" />
    <x-form.input name="mother_name" label="Nama ibu" maxlength="255" />
</div>
<x-form.textarea name="address" label="Alamat" rows="3" />
<label class="flex items-center gap-2 text-sm text-slate-700">
    <input type="checkbox" name="is_active" @checked($active) class="size-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-700">
    Santri aktif
</label>
