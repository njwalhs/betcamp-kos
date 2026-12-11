<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <form action="/pengelola/pengumuman" method="post" class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
    <?= csrf_field() ?>
    <h2 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
      <i data-lucide="megaphone" class="w-4 h-4 text-amber-600"></i>
      <span>Buat Pengumuman Baru</span>
    </h2>

    <div class="grid grid-cols-2 gap-2.5">
      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori</label>
        <select name="category" class="w-full h-10 px-3 rounded-xl bg-slate-100 text-xs font-bold text-[#0B2149] outline-none">
          <option value="Info Kos">Info Kos</option>
          <option value="Penting">Penting</option>
          <option value="Keamanan">Keamanan</option>
          <option value="Lingkungan">Lingkungan</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Cakupan Area</label>
        <input type="text" name="affected_scope" value="Seluruh Kamar" placeholder="Cth: Lantai 2"
               class="w-full h-10 px-3 rounded-xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
      </div>
    </div>

    <input type="text" name="title" required placeholder="Judul pengumuman..."
           class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs font-semibold text-[#0B2149] outline-none" />

    <textarea name="body" rows="3" required placeholder="Isi pengumuman lengkap untuk seluruh penghuni..."
              class="w-full p-3.5 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none"></textarea>

    <input type="text" name="estimated_duration" placeholder="Estimasi durasi (opsional, mis. 2 jam)"
           class="w-full h-10 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />

    <button type="submit" class="w-full py-3 rounded-2xl bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-xs flex items-center justify-center gap-2 cursor-pointer transition">
      <i data-lucide="send" class="w-3.5 h-3.5 text-[#F6C344]"></i>
      <span>Publikasikan Pengumuman</span>
    </button>
  </form>

  <div class="space-y-3">
    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-1">
      Pengumuman Aktif (<?= count($announcements) ?>)
    </p>
    <?php if (empty($announcements)): ?>
      <div class="bg-white rounded-3xl p-6 border border-slate-200/80 text-center text-xs text-slate-500">
        Belum ada pengumuman aktif saat ini.
      </div>
    <?php else: ?>
      <?php foreach ($announcements as $ann): ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-2 shadow-sm">
          <div class="flex items-start justify-between gap-2">
            <div>
              <span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                <?= esc($ann['category']) ?>
              </span>
              <h3 class="text-sm font-bold text-[#0B2149] mt-1"><?= esc($ann['title']) ?></h3>
            </div>
            <form action="/pengelola/pengumuman/<?= (int) $ann['id'] ?>/hapus" method="post">
              <?= csrf_field() ?>
              <button type="submit" class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer shrink-0" title="Hapus">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </form>
          </div>
          <p class="text-xs text-slate-600 leading-relaxed"><?= esc($ann['body']) ?></p>
          <p class="text-[10px] text-slate-400">
            <?= esc($ann['author_name'] ?? 'Pengelola') ?> · <?= esc(tgl_id($ann['published_date'] ?? '')) ?>
            <?= ! empty($ann['affected_scope']) ? ' · ' . esc($ann['affected_scope']) : '' ?>
          </p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>
