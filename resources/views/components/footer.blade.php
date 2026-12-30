@props([
    'brand' => 'Aurelia Cove',
])

<footer class="px-5 sm:px-8 py-4 bg-[#0B0B0F] border-t border-white/[0.07] text-xs text-[#6E6E7E] flex flex-col sm:flex-row items-center justify-between gap-2 shrink-0">
    <p>&copy; {{ date('Y') }} {{ $brand }} Backoffice</p>
    <p class="text-[11px] text-[#5D5D6C]">Obsidian Dark Workspace</p>
</footer>
