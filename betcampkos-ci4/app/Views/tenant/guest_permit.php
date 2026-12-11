<?php
$pageTitle    = 'Izin Tamu Menginap';
$headerTitle  = 'Izin Tamu Menginap';
$headerKicker = strtoupper($room['room_number'] ?? 'TATA TERTIB KOS');
$headerSub    = $room ? ($room['room_number'] . ' · Maks. 3 Malam Beruntun') : 'Tata Tertib Betcamp Kost';
$backUrl      = $backUrl ?? '/penghuni/lainnya';
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="bg-[#FDF8E8] border border-amber-200/80 rounded-2xl p-4 flex items-start gap-3 text-xs text-[#0B2149]">
    <i data-lucide="info" class="w-5 h-5 text-amber-700 shrink-0 mt-0.5"></i>
    <div>
      <p class="font-bold">Ketentuan Tamu Menginap</p>
      <p class="text-slate-700 mt-0.5">
        Pengajuan izin tamu berlaku maksimal <strong>3 malam beruntun</strong> dan wajib disetujui pengelola sebelum tamu menginap.
      </p>
    </div>
  </div>

  <form action="/penghuni/izin-tamu" method="post" enctype="multipart/form-data"
        class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
    <?= csrf_field() ?>
    <h2 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
      <i data-lucide="user-plus" class="w-4 h-4 text-[#0B2149]"></i>
      <span>Ajukan Izin Tamu Menginap</span>
    </h2>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Nama Lengkap Tamu *</label>
      <input type="text" name="guest_name" value="<?= esc(old('guest_name')) ?>" required placeholder="contoh: Siti Aisyah"
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Hubungan dengan Penghuni *</label>
      <input type="text" name="relationship" value="<?= esc(old('relationship')) ?>" required placeholder="contoh: Orang Tua / Kakak / Sepupu"
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
    </div>

    <div class="grid grid-cols-2 gap-2.5">
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Tanggal Masuk *</label>
        <input type="date" name="check_in_date" value="<?= esc(old('check_in_date') ?: date('Y-m-d')) ?>" required
               class="w-full h-11 px-3 rounded-xl bg-slate-100 text-xs font-semibold text-[#0B2149] outline-none" />
      </div>
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Tanggal Keluar *</label>
        <input type="date" name="check_out_date" value="<?= esc(old('check_out_date') ?: date('Y-m-d', strtotime('+1 day'))) ?>" required
               class="w-full h-11 px-3 rounded-xl bg-slate-100 text-xs font-semibold text-[#0B2149] outline-none" />
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Keperluan Kunjungan *</label>
      <textarea name="purpose" rows="2" required placeholder="contoh: Menghadiri acara wisuda keluarga"
                class="w-full p-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none"><?= esc(old('purpose')) ?></textarea>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Foto KTP / Identitas Tamu (Opsional)</label>
      <input type="file" name="id_photo" accept="image/jpeg,image/png,image/webp"
             class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0B2149] file:text-white file:font-bold" />
    </div>

    <button type="submit" class="w-full h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-sm transition cursor-pointer">
      Ajukan Izin Tamu
    </button>
  </form>

  <div class="space-y-3">
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Riwayat Pengajuan Tamu</h3>
    <?php if (empty($permits)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-6 text-center text-xs text-slate-500 shadow-sm">
        Belum ada pengajuan izin tamu.
      </div>
    <?php else: ?>
      <?php foreach ($permits as $pm): ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-2 shadow-sm">
          <div class="flex items-start justify-between gap-2">
            <div>
              <h4 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($pm['guest_name']) ?></h4>
              <p class="text-[11px] text-slate-500"><?= esc($pm['relationship']) ?> · <?= (int) $pm['nights_count'] ?> malam</p>
            </div>
            <?php if ($pm['status'] === 'approved'): ?>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">Disetujui</span>
            <?php elseif ($pm['status'] === 'rejected'): ?>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200/80">Ditolak</span>
            <?php elseif ($pm['status'] === 'cancelled'): ?>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-slate-100 text-slate-500 border-slate-200">Dibatalkan</span>
            <?php else: ?>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">Menunggu</span>
            <?php endif; ?>
          </div>

          <p class="text-xs font-semibold text-[#0B2149]"><?= esc(tgl_id($pm['check_in_date'])) ?> — <?= esc(tgl_id($pm['check_out_date'])) ?></p>
          <p class="text-xs text-slate-500"><?= esc($pm['purpose']) ?></p>

          <?php if ($pm['status'] === 'pending'): ?>
            <form action="/penghuni/izin-tamu/<?= (int) $pm['id'] ?>/batal" method="post" class="pt-1">
              <?= csrf_field() ?>
              <button type="submit" class="px-3.5 py-1.5 rounded-full border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-50 cursor-pointer">
                Batalkan Pengajuan
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>
