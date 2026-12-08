<label>Nama pengguna pemilik
    <input name="owner" value="{{ old('owner', 'pemilik') }}" maxlength="50" required autocomplete="off">
</label>
<label>Kata sandi awal
    <input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
    <small>Minimal 12 karakter. Pemilik dapat menggantinya dari profil.</small>
</label>
