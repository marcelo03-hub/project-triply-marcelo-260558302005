@push('scripts')
<script>
    let currentAiData = null;

    document.querySelectorAll('.ai-quick-dest').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('aiDestinasi').value = btn.dataset.quickDest || '';
        });
    });

    const closeAiErrorBtn = document.getElementById('closeAiErrorBtn');
    if (closeAiErrorBtn) {
        closeAiErrorBtn.addEventListener('click', () => {
            document.getElementById('aiErrorBanner').classList.add('hidden');
        });
    }

    document.getElementById('aiTripForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = document.getElementById('generateBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        const loading = document.getElementById('aiLoading');
        const result = document.getElementById('aiResult');
        const errorBanner = document.getElementById('aiErrorBanner');
        const errorMessage = document.getElementById('aiErrorMessage');

        errorBanner.classList.add('hidden');
        submitBtn.disabled = true;
        btnText.textContent = 'AI Sedang Menyusun...';
        btnIcon.textContent = '⏳';
        loading.classList.remove('hidden');
        result.classList.add('hidden');

        try {
            const formData = new FormData(form);
            const response = await fetch("{{ route('ai.generate') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json',
                },
                body: formData
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                errorMessage.textContent = data.message || 'Gagal menyusun itinerary. Pastikan data form sudah lengkap dan benar.';
                errorBanner.classList.remove('hidden');
                errorBanner.scrollIntoView({ behavior: 'smooth' });
                return;
            }

            currentAiData = data.data;
            renderAiResult(data.data, true);
        } catch (err) {
            console.error(err);
            errorMessage.textContent = 'Terjadi kesalahan sistem saat menghubungi layanan AI. Silakan coba sesaat lagi.';
            errorBanner.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            btnText.textContent = 'Generate Itinerary Otomatis Sekarang';
            btnIcon.textContent = '✨';
            loading.classList.add('hidden');
        }
    });

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function createSafeActivityCard(act) {
        const card = document.createElement('div');
        card.className = 'p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs';

        const left = document.createElement('div');
        left.className = 'flex-1 min-w-0';

        const topRow = document.createElement('div');
        topRow.className = 'flex flex-wrap items-center gap-2 mb-1';

        const timeBadge = document.createElement('span');
        timeBadge.className = 'font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px]';
        timeBadge.textContent = '⏰ ' + (act.waktu || '09:00');

        const titleSpan = document.createElement('span');
        titleSpan.className = 'font-bold text-slate-800 text-sm break-words';
        titleSpan.textContent = act.kegiatan || '';

        topRow.appendChild(timeBadge);
        topRow.appendChild(titleSpan);
        left.appendChild(topRow);

        const locP = document.createElement('p');
        locP.className = 'text-slate-500 flex items-center gap-1 mt-0.5 break-words';
        const locPin = document.createElement('span');
        locPin.textContent = '📍';
        const locText = document.createElement('span');
        locText.textContent = act.lokasi || '';
        locP.appendChild(locPin);
        locP.appendChild(locText);
        left.appendChild(locP);

        if (act.catatan) {
            const noteP = document.createElement('p');
            noteP.className = 'text-slate-400 italic mt-1 break-words';
            noteP.textContent = '💬 ' + act.catatan;
            left.appendChild(noteP);
        }

        const right = document.createElement('div');
        right.className = 'shrink-0 text-left sm:text-right';

        const costBadge = document.createElement('span');
        costBadge.className = 'inline-block px-3 py-1 rounded-xl bg-white border border-slate-200 font-extrabold text-emerald-700';
        costBadge.textContent = formatRupiah(act.estimasi_biaya || 0);
        right.appendChild(costBadge);

        card.appendChild(left);
        card.appendChild(right);

        return card;
    }

    function renderAiResult(data, shouldScroll = true) {
        currentAiData = data;

        document.getElementById('resTitle').textContent = `${data.durasi_hari} Hari di ${data.destinasi}`;
        document.getElementById('resTipeBadge').textContent = data.tipe_liburan;
        document.getElementById('resSummary').textContent = data.ringkasan_ai;
        document.getElementById('resDurationParty').textContent = `${data.durasi_hari} Hari • ${data.jumlah_orang} Orang`;
        document.getElementById('resTotalKegiatan').textContent = formatRupiah(data.estimasi_total_kegiatan);
        document.getElementById('resTotalAnggaran').textContent = formatRupiah(data.rekomendasi_total_anggaran);
        document.getElementById('resDaysCount').textContent = `${data.durasi_hari} Hari Rencana`;

        // Direct create trip link with prefill parameters
        const customTripLink = document.getElementById('customTripLink');
        customTripLink.href = `{{ route('trips.create') }}?destinasi=${encodeURIComponent(data.destinasi)}&anggaran=${encodeURIComponent(data.rekomendasi_total_anggaran)}`;

        // Populate save / draft form inputs safely via .value
        const saveTripName = document.getElementById('saveTripName');
        if (saveTripName) {
            saveTripName.value = data.nama_perjalanan || `Liburan ke ${data.destinasi} (${data.tipe_liburan})`;
            document.getElementById('saveTripDestinasi').value = data.destinasi;
            document.getElementById('saveTripTanggalMulai').value = data.tanggal_mulai;
            document.getElementById('saveTripTanggalSelesai').value = data.tanggal_selesai;
            document.getElementById('saveTripAnggaran').value = data.rekomendasi_total_anggaran;
            document.getElementById('saveTripCatatan').value = data.catatan || (`${data.ringkasan_ai}\n\nTips:\n- ` + (data.tips || []).join('\n- '));
            document.getElementById('saveTripItinerariesJson').value = JSON.stringify(data.days || []);

            const paxEl = document.getElementById('saveTripJumlahOrang');
            if (paxEl) paxEl.value = data.jumlah_orang || 1;
            const tipeKeyEl = document.getElementById('saveTripTipeKey');
            if (tipeKeyEl) tipeKeyEl.value = data.tipe_key || 'santai';
            const labelEl = document.getElementById('saveTripTipeLabel');
            if (labelEl) labelEl.value = data.tipe_liburan || '';
            const sumEl = document.getElementById('saveTripRingkasan');
            if (sumEl) sumEl.value = data.ringkasan_ai || '';
            const tipsEl = document.getElementById('saveTripTipsJson');
            if (tipsEl) tipsEl.value = JSON.stringify(data.tips || []);
        }

        // Matched Destination Card
        const matchedContainer = document.getElementById('resMatchedDestContainer');
        if (data.matched_destination) {
            document.getElementById('resMatchedDestTitle').textContent = data.matched_destination.nama;
            document.getElementById('resMatchedDestLocation').textContent = `📍 ${data.matched_destination.lokasi} • ⭐ ${data.matched_destination.rating}`;
            const matchedImg = document.getElementById('resMatchedDestImg');
            matchedImg.src = data.matched_destination.image_url;
            matchedImg.alt = data.matched_destination.nama;
            document.getElementById('resMatchedDestLink').href = `/destinasi/${encodeURIComponent(data.matched_destination.slug)}`;
            matchedContainer.classList.remove('hidden');
        } else {
            matchedContainer.classList.add('hidden');
        }

        // Days container (safe DOM construction with textContent)
        const daysContainer = document.getElementById('resDaysContainer');
        daysContainer.replaceChildren();

        (data.days || []).forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between pb-3 border-b border-slate-100 mb-4';

            const headerInner = document.createElement('div');
            headerInner.className = 'flex items-center gap-2';

            const dayBadge = document.createElement('span');
            dayBadge.className = 'w-8 h-8 rounded-xl bg-emerald-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0';
            dayBadge.textContent = 'H' + day.hari_ke;

            const titleWrap = document.createElement('div');
            const dayTitle = document.createElement('h4');
            dayTitle.className = 'font-extrabold text-slate-900 text-sm sm:text-base';
            dayTitle.textContent = day.judul || ('Hari ke-' + day.hari_ke);

            const dayCost = document.createElement('span');
            dayCost.className = 'text-xs text-slate-400 font-semibold';
            dayCost.textContent = 'Total Biaya Hari Ini: ' + formatRupiah(day.total_estimasi || 0);

            titleWrap.appendChild(dayTitle);
            titleWrap.appendChild(dayCost);
            headerInner.appendChild(dayBadge);
            headerInner.appendChild(titleWrap);
            header.appendChild(headerInner);

            const actList = document.createElement('div');
            actList.className = 'space-y-2.5';

            (day.activities || []).forEach(act => {
                actList.appendChild(createSafeActivityCard(act));
            });

            dayCard.appendChild(header);
            dayCard.appendChild(actList);
            daysContainer.appendChild(dayCard);
        });

        // Tips List (safe DOM construction)
        const tipsList = document.getElementById('resTipsList');
        tipsList.replaceChildren();
        (data.tips || []).forEach(tip => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2';

            const icon = document.createElement('span');
            icon.className = 'text-amber-500 font-bold shrink-0';
            icon.textContent = '✔';

            const tipText = document.createElement('span');
            tipText.textContent = tip;

            li.appendChild(icon);
            li.appendChild(tipText);
            tipsList.appendChild(li);
        });

        // Show result & scroll into view smoothly
        const resultSection = document.getElementById('aiResult');
        resultSection.classList.remove('hidden');
        if (shouldScroll) {
            resultSection.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Save AI Trip form handler
    const saveAiTripForm = document.getElementById('saveAiTripForm');
    if (saveAiTripForm) {
        saveAiTripForm.addEventListener('submit', function() {
            const saveBtn = document.getElementById('saveAiTripBtn');
            const saveBtnText = document.getElementById('saveAiTripBtnText');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Memproses...';
            }
        });
    }

    let copyToastTimer = null;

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

    const copyTipsBtn = document.getElementById('copyTipsBtn');
    if (copyTipsBtn) {
        copyTipsBtn.addEventListener('click', () => {
            if (!currentAiData || !currentAiData.tips) return;
            const text = `💡 Tips Perjalanan AI Triply (${currentAiData.destinasi}):\n` +
                currentAiData.tips.map((t, i) => `${i + 1}. ${t}`).join('\n');
            copyTextToClipboard(text, copyTipsBtn, 'Tips perjalanan AI berhasil disalin ke clipboard!');
        });
    }

    const copyFullPlanBtn = document.getElementById('copyFullPlanBtn');
    if (copyFullPlanBtn) {
        copyFullPlanBtn.addEventListener('click', () => {
            if (!currentAiData) return;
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
        });
    }

    @if (!empty($restoredDraft))
        document.addEventListener('DOMContentLoaded', function() {
            renderAiResult(@json($restoredDraft), false);
        });
    @endif
</script>
@endpush
