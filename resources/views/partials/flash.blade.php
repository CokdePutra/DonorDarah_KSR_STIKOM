@if (session('success'))
    <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)" class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        <span>✅</span><div class="flex-1">{{ session('success') }}</div>
        <button @click="show=false" class="text-green-700">&times;</button>
    </div>
@endif
@if (session('info'))
    <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">ℹ️ {{ session('info') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <div class="font-semibold mb-1">Terjadi kesalahan:</div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
@if (session('import_errors'))
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <div class="font-semibold mb-1">Baris yang tidak cocok ({{ count(session('import_errors')) }}):</div>
        <div class="max-h-32 overflow-y-auto">{{ implode(', ', session('import_errors')) }}</div>
    </div>
@endif
