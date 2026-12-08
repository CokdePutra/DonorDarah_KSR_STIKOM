{{-- Modal konfirmasi global. Pakai: <form data-confirm="Pesan..."> --}}
<div x-data="confirmModal()" x-cloak x-show="open" @keydown.escape.window="open=false"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4">
    <div @click.outside="open=false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-2xl">⚠️</div>
        <h3 class="text-lg font-bold text-gray-900">Konfirmasi</h3>
        <p class="mt-1 text-sm text-gray-600" x-text="message"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn btn-light" @click="open=false">Batal</button>
            <button type="button" class="btn btn-primary" @click="proceed()">Ya, lanjutkan</button>
        </div>
    </div>
</div>
<script>
    function confirmModal() {
        return {
            open: false, message: '', form: null,
            init() {
                document.addEventListener('submit', (e) => {
                    const f = e.target;
                    if (f.dataset.confirm && !f.dataset.confirmed) {
                        e.preventDefault();
                        this.form = f; this.message = f.dataset.confirm; this.open = true;
                    }
                }, true);
            },
            proceed() { this.form.dataset.confirmed = '1'; this.open = false; this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit(); }
        }
    }
</script>
