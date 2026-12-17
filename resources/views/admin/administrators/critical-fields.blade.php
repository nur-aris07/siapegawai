<label class="admin-v1-field">Alasan (minimal 12 karakter)<textarea name="reason" required minlength="12" maxlength="500" rows="3">{{ old('reason') }}</textarea></label>
<label class="admin-v1-field">Password Anda saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
<label class="check-line"><input type="checkbox" name="confirmed" value="1" required><span>Saya mengonfirmasi tindakan ini dan pencatatan audit.</span></label>
