@extends('layouts.app')

@section('title', 'AI Travel Assistant — Susun Itinerary Otomatis | Triply')

@section('content')
    <livewire:ai-trip-assistant
        :selected-trip="$selectedTrip"
        :restored-draft="$restoredDraft"
        :initial-destinasi="(string) request('destinasi', '')"
    />
@endsection

@push('scripts')
<script>
    let currentAiData = window.__triplyAiPlan || null;
    let copyToastTimer = null;

    function formatRupiah(number) {
        return 'Rp ' + Number(number || 0).toLocaleString('id-ID');
    }

    function showCopyToast(message) {
        const toast = document.getElementById('copyToast');
        const msgEl = document.getElementById('copyToastMsg');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('flex');

        if (copyToastTimer) {
            clearTimeout(copyToastTimer);
        }
        copyToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3000);
    }

    async function copyTextToClipboard(text, btn, toastMsg) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                textArea.setAttribute('readonly', '');
                textArea.style.position = 'fixed';
                textArea.style.left = '-9999px';
                textArea.style.top = '0';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                textArea.setSelectionRange(0, 99999);
                document.execCommand('copy');
                document.body.removeChild(textArea);
            }

            if (btn) {
                const originalNodes = Array.from(btn.childNodes).map(n => n.cloneNode(true));
                btn.textContent = '✅ Tersalin!';
                setTimeout(() => {
                    btn.replaceChildren(...originalNodes);
                }, 2000);
            }
            showCopyToast(toastMsg || 'Teks berhasil disalin ke clipboard!');
        } catch (err) {
            console.error('Copy failed:', err);
            showCopyToast('Gagal menyalin otomatis. Silakan salin manual.');
        }
    }

    document.addEventListener('livewire:init', () => {
        Livewire.on('ai-plan-updated', ({ plan }) => {
            currentAiData = plan;
            window.__triplyAiPlan = plan;
            const resultSection = document.getElementById('aiResult');
            if (resultSection) {
                setTimeout(() => resultSection.scrollIntoView({ behavior: 'smooth' }), 100);
            }
        });
    });

    document.addEventListener('click', (e) => {
        const copyTipsBtn = e.target.closest('#copyTipsBtn');
        if (copyTipsBtn && currentAiData && currentAiData.tips) {
            const text = `💡 Tips Perjalanan AI Triply (${currentAiData.destinasi}):\n` +
                currentAiData.tips.map((t, i) => `${i + 1}. ${t}`).join('\n');
            copyTextToClipboard(text, copyTipsBtn, 'Tips perjalanan AI berhasil disalin ke clipboard!');
            return;
        }

        const copyFullPlanBtn = e.target.closest('#copyFullPlanBtn');
        if (copyFullPlanBtn && currentAiData) {
            const d = currentAiData;
            const lines = [
                '✨ RENCANA PERJALANAN TRIPLY AI',
                `Destinasi: ${d.destinasi}`,
                `Durasi: ${d.durasi_hari} Hari (${d.jumlah_orang} Orang)`,
                `Gaya Liburan: ${d.tipe_liburan}`,
                `Saran Total Anggaran: ${formatRupiah(d.rekomendasi_total_anggaran)}`,
                '',
                `Ringkasan: ${d.ringkasan_ai}`,
                '',
                '🗓️ JADWAL HARIAN:'
            ];

            (d.days || []).forEach(day => {
                lines.push(`\n--- ${day.judul} ---`);
                (day.activities || []).forEach(act => {
                    lines.push(`• [${act.waktu}] ${act.kegiatan} (${act.lokasi}) - ${formatRupiah(act.estimasi_biaya)}`);
                });
            });

            lines.push('\n💡 TIPS PERJALANAN:');
            (d.tips || []).forEach((tip, i) => lines.push(`${i + 1}. ${tip}`));

            copyTextToClipboard(lines.join('\n'), copyFullPlanBtn, 'Seluruh itinerary & tips AI berhasil disalin!');
        }
    });
</script>
@endpush
