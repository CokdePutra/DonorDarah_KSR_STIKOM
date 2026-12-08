{{-- @include('partials.qr', ['payload' => '...', 'filename' => 'qr.png', 'caption' => '...']) --}}
<div x-data="qrBox(@js($payload), @js($filename ?? 'qr-code.png'), @js($caption ?? ''))" class="flex flex-col items-center">
    <div class="rounded-2xl border-4 border-brand-600 bg-white p-3 shadow-sm">
        <div x-ref="qr" class="h-[240px] w-[240px]"></div>
    </div>
    <button type="button" @click="download()" class="btn btn-light btn-sm mt-4">⬇️ Download QR (PNG)</button>
</div>
@once
    @push('scripts')
        <script src="{{ asset('vendor/qrcode.min.js') }}"></script>
        <script>
            function qrBox(text, filename, caption) {
                return {
                    init() {
                        new QRCode(this.$refs.qr, { text, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M });
                    },
                    download() {
                        const src = this.$refs.qr.querySelector('canvas');
                        const pad = 30, capH = caption ? 40 : 0;
                        const c = document.createElement('canvas');
                        c.width = src.width + pad * 2; c.height = src.height + pad * 2 + capH;
                        const ctx = c.getContext('2d');
                        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        ctx.drawImage(src, pad, pad);
                        if (caption) { ctx.fillStyle = '#111'; ctx.font = 'bold 16px sans-serif'; ctx.textAlign = 'center'; ctx.fillText(caption, c.width / 2, src.height + pad + 26); }
                        const a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = filename; a.click();
                    }
                }
            }
        </script>
    @endpush
@endonce
