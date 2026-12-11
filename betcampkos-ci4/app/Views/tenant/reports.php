<?php
$pageTitle   = 'Laporan & Keluhan';
$headerTitle = 'Laporan & Keluhan';
$headerSub   = $room ? ($room['room_number'] . ' · Fasilitas, Kebisingan & Keluhan') : 'Keluhan Penghuni';
$defaultRoomLabel = $room['room_number'] ?? 'Kamar Penghuni';
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="space-y-4">
    <!-- Submit New Report Form -->
    <form action="/penghuni/lapor" method="post" enctype="multipart/form-data"
          class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
      <?= csrf_field() ?>
      <h2 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
        <i data-lucide="message-square-warning" class="w-4 h-4 text-[#F6C344]"></i>
        <span>Buat Laporan / Keluhan Baru</span>
      </h2>

      <!-- Lokasi: Dalam Kamar vs Area Bersama -->
      <div class="space-y-1.5">
        <label class="block text-xs font-bold text-[#0B2149]">Lokasi Kejadian *</label>
        <div class="grid grid-cols-2 gap-2">
          <label class="cursor-pointer">
            <input type="radio" name="location_type" value="room" checked onchange="bcUpdateReportForm()" class="peer sr-only" />
            <div class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-slate-200 bg-[#F3F5FB] peer-checked:border-[#0B2149] peer-checked:bg-[#EEF2FF] text-xs font-bold text-[#0B2149] transition">
              <i data-lucide="door-closed" class="w-3.5 h-3.5"></i>
              <span>Dalam Kamar</span>
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="location_type" value="shared" onchange="bcUpdateReportForm()" class="peer sr-only" />
            <div class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-slate-200 bg-[#F3F5FB] peer-checked:border-[#0B2149] peer-checked:bg-[#EEF2FF] text-xs font-bold text-[#0B2149] transition">
              <i data-lucide="users" class="w-3.5 h-3.5"></i>
              <span>Area Bersama</span>
            </div>
          </label>
        </div>
      </div>

      <!-- Jenis Laporan: Kerusakan vs Kebisingan vs Kebersihan/Lainnya -->
      <div class="space-y-1.5">
        <label class="block text-xs font-bold text-[#0B2149]">Jenis Laporan *</label>
        <div class="grid grid-cols-3 gap-2">
          <label class="cursor-pointer">
            <input type="radio" name="report_category" value="damage" checked onchange="bcUpdateReportForm()" class="peer sr-only" />
            <div class="p-2.5 rounded-2xl border-2 border-slate-200 bg-slate-50 peer-checked:border-[#0B2149] peer-checked:bg-[#FDF8E8] text-center transition">
              <p class="text-[11px] font-bold text-[#0B2149] leading-tight">Kerusakan Barang</p>
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="report_category" value="noise" onchange="bcUpdateReportForm()" class="peer sr-only" />
            <div class="p-2.5 rounded-2xl border-2 border-slate-200 bg-slate-50 peer-checked:border-[#0B2149] peer-checked:bg-[#FDF8E8] text-center transition">
              <p class="text-[11px] font-bold text-[#0B2149] leading-tight">Kebisingan / Gaduh</p>
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="report_category" value="other" onchange="bcUpdateReportForm()" class="peer sr-only" />
            <div class="p-2.5 rounded-2xl border-2 border-slate-200 bg-slate-50 peer-checked:border-[#0B2149] peer-checked:bg-[#FDF8E8] text-center transition">
              <p class="text-[11px] font-bold text-[#0B2149] leading-tight">Kebersihan / Lainnya</p>
            </div>
          </label>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Lokasi Spesifik *</label>
        <input id="rep_location_label" type="text" name="location_label"
               value="<?= esc(old('location_label') ?: $defaultRoomLabel) ?>"
               data-room-label="<?= esc($defaultRoomLabel) ?>"
               placeholder="contoh: <?= esc($defaultRoomLabel) ?> atau Koridor / Dapur Lantai 1"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
        <div id="rep_shared_chips" class="hidden flex-wrap gap-1.5 mt-2">
          <?php foreach (['Koridor / Lorong', 'Dapur Bersama', 'Area Parkir', 'Ruang Tamu', 'Kamar Mandi Luar'] as $areaChip): ?>
            <button type="button" onclick="document.getElementById('rep_location_label').value='<?= esc($areaChip) ?>';"
                    class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-[#EEF2FF] text-[11px] font-semibold text-[#0B2149] cursor-pointer transition">
              <?= esc($areaChip) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div>
        <label id="rep_title_label" class="block text-xs font-bold text-[#0B2149] mb-1.5">Judul Laporan *</label>
        <input id="rep_title_input" type="text" name="title" value="<?= esc(old('title')) ?>" required
               placeholder="contoh: AC meneteskan air / Keran bocor"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Deskripsi Detail *</label>
        <textarea id="rep_desc_input" name="description" rows="3" required
                  placeholder="Jelaskan kendala fasilitas agar teknisi mudah menangani..."
                  class="w-full p-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none"><?= esc(old('description')) ?></textarea>
      </div>

      <div>
        <label id="rep_photo_label" class="block text-xs font-bold text-[#0B2149] mb-1.5">Foto Pendukung (Opsional, maks. 3 foto)</label>
        <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0B2149] file:text-white file:font-bold" />
      </div>

      <button type="submit"
              class="w-full h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-sm transition shadow cursor-pointer">
        Kirim Laporan
      </button>
    </form>

    <script>
      function bcUpdateReportForm() {
        var locEl = document.querySelector('input[name="location_type"]:checked');
        var catEl = document.querySelector('input[name="report_category"]:checked');
        var locInput = document.getElementById('rep_location_label');
        var chips = document.getElementById('rep_shared_chips');
        var titleInput = document.getElementById('rep_title_input');
        var descInput = document.getElementById('rep_desc_input');

        var locType = locEl ? locEl.value : 'room';
        var cat = catEl ? catEl.value : 'damage';
        var roomDefault = locInput ? (locInput.getAttribute('data-room-label') || 'Kamar Penghuni') : 'Kamar Penghuni';

        if (locInput) {
          if (locType === 'shared') {
            if (chips) { chips.classList.remove('hidden'); chips.classList.add('flex'); }
            if (locInput.value === roomDefault || locInput.value.trim() === '') {
              locInput.value = 'Area Bersama Kos';
            }
            locInput.placeholder = 'contoh: Koridor Lantai 2 / Dapur Bersama / Parkiran';
          } else {
            if (chips) { chips.classList.add('hidden'); chips.classList.remove('flex'); }
            if (locInput.value === 'Area Bersama Kos' || locInput.value.trim() === '') {
              locInput.value = roomDefault;
            }
            locInput.placeholder = 'contoh: ' + roomDefault;
          }
        }

        if (titleInput && descInput) {
          if (cat === 'noise') {
            titleInput.placeholder = 'contoh: Suara musik/tv terlalu keras di jam istirahat';
            descInput.placeholder = 'Jelaskan sumber kebisingan, perkiraan jam kejadian, atau area yang terdampak agar pengelola dapat menegur dengan bijak...';
          } else if (cat === 'other') {
            titleInput.placeholder = 'contoh: Sampah dapur menumpuk / Parkir motor menghalangi jalan';
            descInput.placeholder = 'Jelaskan keluhan kebersihan, ketertiban, atau kendala lainnya agar segera ditindaklanjuti pengelola...';
          } else {
            titleInput.placeholder = 'contoh: AC meneteskan air / Keran bocor / Lampu mati';
            descInput.placeholder = 'Jelaskan detail kerusakan barang atau fasilitas agar teknisi mudah menangani...';
          }
        }
      }
      document.addEventListener('DOMContentLoaded', bcUpdateReportForm);
    </script>

    <!-- Report History & Status Tracker -->
    <div class="space-y-3">
      <h3 class="font-display font-bold text-sm text-[#0B2149]">Riwayat Laporan Saya</h3>
      <?php if (empty($reports)): ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 text-center text-xs text-slate-500 shadow-sm">
          Belum ada laporan atau keluhan yang dikirim.
        </div>
      <?php else: ?>
        <?php foreach ($reports as $rep):
            $photos = decode_json_list($rep['photos_json'] ?? '[]');
            $step   = $rep['status'] === 'resolved' ? 3 : ($rep['status'] === 'in_progress' ? 2 : 1);
        ?>
          <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-3 shadow-sm">
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="text-[11px] font-mono text-slate-400"><?= esc($rep['ticket_number']) ?> · <?= esc($rep['location_label']) ?></span>
                <h4 class="font-display font-bold text-sm text-[#0B2149] mt-0.5"><?= esc($rep['title']) ?></h4>
              </div>
              <?php if ($rep['status'] === 'resolved'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">Selesai</span>
              <?php elseif ($rep['status'] === 'in_progress'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">Diproses</span>
              <?php else: ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-slate-100 text-slate-700 border-slate-200">Menunggu</span>
              <?php endif; ?>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 rounded-2xl p-3"><?= esc($rep['description']) ?></p>

            <!-- 3-Stage Tracker -->
            <div class="grid grid-cols-3 gap-1.5 text-[10px] font-bold text-center">
              <div class="py-1.5 rounded-full <?= $step >= 1 ? 'bg-[#0B2149] text-white' : 'bg-slate-100 text-slate-400' ?>">1. Diterima</div>
              <div class="py-1.5 rounded-full <?= $step >= 2 ? 'bg-[#F6C344] text-[#0B2149]' : 'bg-slate-100 text-slate-400' ?>">2. Diproses</div>
              <div class="py-1.5 rounded-full <?= $step >= 3 ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-400' ?>">3. Selesai</div>
            </div>

            <?php if (! empty($rep['visit_schedule']) || ! empty($rep['admin_note'])): ?>
              <div class="rounded-2xl bg-[#FDF8E8] border border-amber-200/70 p-3 text-xs space-y-1">
                <?php if (! empty($rep['visit_schedule'])): ?>
                  <p class="font-bold text-[#0B2149]">Jadwal Teknisi: <?= esc($rep['visit_schedule']) ?></p>
                <?php endif; ?>
                <?php if (! empty($rep['admin_note'])): ?>
                  <p class="text-slate-600"><?= esc($rep['admin_note']) ?></p>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if (! empty($photos)): ?>
              <div class="flex gap-2 overflow-x-auto">
                <?php foreach ($photos as $p): ?>
                  <a href="/<?= esc($p) ?>" target="_blank" class="shrink-0">
                    <img src="/<?= esc($p) ?>" alt="Foto laporan" class="w-16 h-16 rounded-xl object-cover border border-slate-200" />
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
<?= $this->endSection() ?>
