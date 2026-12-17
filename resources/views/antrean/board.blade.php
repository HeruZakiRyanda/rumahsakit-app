<section class="card border-0 shadow-sm rounded-4 mb-4"
    aria-labelledby="queue-board-title"
    data-queue-board
    data-display-mode="{{ !empty($displayMode) ? 'true' : 'false' }}"
    data-snapshot-url="{{ $snapshotUrl }}">
    <div class="card-header bg-white border-0 p-4">
        <h2 class="h5 fw-semibold mb-1" id="queue-board-title">Panggilan antrean</h2>
        <p class="small text-body-secondary mb-0" data-queue-status role="status">
            Antrean diperbarui otomatis setiap 5 detik.
        </p>
    </div>
    <div class="card-body pt-0">
        <div class="d-none mb-3" data-queue-feedback></div>
        <div class="row g-3" data-queue-cards>
            <div class="col-12 text-body-secondary">Memuat antrean...</div>
        </div>
    </div>
</section>

<script>
    (() => {
        const board = document.querySelector('[data-queue-board]');
        const cards = board.querySelector('[data-queue-cards]');
        const status = board.querySelector('[data-queue-status]');
        const feedback = board.querySelector('[data-queue-feedback]');
        const isDisplayMode = board.dataset.displayMode === 'true';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const interval = 5000;
        let timer = null;
        let lastSnapshot = null;
        let activeSubmissions = 0;

        function formatNumber(number) {
            return String(number).padStart(3, '0');
        }

        function formatUpdatedTime() {
            return new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
        }

        function isPatientNumber(queue, number) {
            return queue.patient_number !== undefined
                && queue.patient_number !== null
                && String(queue.patient_number) === String(number);
        }

        function showFeedback(type, message) {
            if (!feedback) {
                return;
            }

            feedback.className = `alert alert-${type} mb-3`;
            feedback.setAttribute('role', type === 'danger' ? 'alert' : 'status');
            feedback.textContent = message;
        }

        function clearFeedback() {
            if (!feedback) {
                return;
            }

            feedback.className = 'd-none mb-3';
            feedback.textContent = '';
        }

        function hiddenInput(name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;

            return input;
        }

        function setCardSubmittingState(form, submitting, pendingLabel) {
            const actionsContainer = form.closest('[data-queue-actions]');
            const buttons = actionsContainer
                ? Array.from(actionsContainer.querySelectorAll('button'))
                : [form.querySelector('button')];

            buttons.forEach((button) => {
                if (!button) {
                    return;
                }

                if (submitting) {
                    button.dataset.wasDisabled = button.disabled ? 'true' : 'false';
                    button.dataset.originalText = button.textContent;
                    button.disabled = true;
                } else {
                    button.disabled = button.dataset.wasDisabled === 'true';

                    if (button.dataset.originalText) {
                        button.textContent = button.dataset.originalText;
                    }
                }
            });

            const submitButton = form.querySelector('button[type="submit"]');

            if (submitting && submitButton && pendingLabel) {
                submitButton.textContent = pendingLabel;
            }
        }

        function applySnapshot(snapshot, dispatchChange = true) {
            if (!Array.isArray(snapshot.queues)) {
                return false;
            }

            const serializedSnapshot = JSON.stringify({
                queues: snapshot.queues,
                summary: snapshot.summary ?? null,
            });
            const changed = serializedSnapshot !== lastSnapshot;

            if (changed) {
                renderQueues(snapshot.queues);
                lastSnapshot = serializedSnapshot;
            }

            if (snapshot.queues.length === 1) {
                updatePatientStatus(snapshot.queues[0]);
            }

            if (dispatchChange) {
                board.dispatchEvent(new CustomEvent('queue:updated', {
                    detail: {
                        queues: snapshot.queues,
                        summary: snapshot.summary ?? null,
                        changed,
                    },
                }));
            }

            status.textContent = `Antrean diperbarui otomatis setiap 5 detik · Terakhir diperbarui ${formatUpdatedTime()}.`;

            return true;
        }

        async function submitAction(form, pendingLabel) {
            if (form.dataset.submitting === 'true') {
                return;
            }

            if (!csrfToken) {
                form.submit();

                return;
            }

            form.dataset.submitting = 'true';
            activeSubmissions += 1;
            setCardSubmittingState(form, true, pendingLabel);
            clearFeedback();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                let data = null;

                try {
                    data = await response.json();
                } catch {
                    data = null;
                }

                if (!response.ok) {
                    const validationErrors = data?.errors
                        ? Object.values(data.errors).flat()
                        : [];
                    const errorMessage = validationErrors[0]
                        ?? data?.message
                        ?? 'Permintaan antrean gagal diproses. Silakan coba lagi.';

                    showFeedback('danger', errorMessage);
                    await refresh(true);

                    return;
                }

                if (data && Array.isArray(data.queues)) {
                    applySnapshot(data);
                } else {
                    await refresh(true);
                }

                if (data?.message) {
                    showFeedback('success', data.message);
                }
            } catch (error) {
                console.error('Gagal memproses aksi antrean:', error);
                showFeedback('danger', 'Koneksi terganggu. Perubahan antrean gagal dikirim.');
            } finally {
                delete form.dataset.submitting;
                activeSubmissions = Math.max(0, activeSubmissions - 1);
                setCardSubmittingState(form, false);
                scheduleRefresh();
            }
        }

        function actionForm(url, label, pendingLabel, statusValue = null) {
            if (!csrfToken) {
                throw new Error('Token keamanan antrean tidak ditemukan.');
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            form.className = 'd-inline-flex';
            form.append(hiddenInput('_token', csrfToken));

            if (statusValue !== null) {
                form.append(hiddenInput('_method', 'PATCH'));
                form.append(hiddenInput('status', statusValue));
            }

            const button = document.createElement('button');
            button.type = 'submit';
            button.className = statusValue === null
                ? 'btn btn-sm btn-primary'
                : 'btn btn-sm btn-outline-success';
            button.textContent = label;
            form.append(button);

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitAction(form, pendingLabel);
            });

            return form;
        }

        function renderQueue(queue) {
            const column = document.createElement('div');
            column.className = 'col-12 col-xl-6';

            const card = document.createElement('article');
            card.className = 'card h-100 border rounded-4';

            const body = document.createElement('div');
            body.className = isDisplayMode ? 'card-body p-4' : 'card-body';

            const doctor = document.createElement('h3');
            doctor.className = isDisplayMode ? 'h5 fw-semibold text-body mb-3' : 'h6 text-body-secondary';
            doctor.textContent = queue.doctor_name;
            body.append(doctor);

            const currentLabel = document.createElement('div');
            currentLabel.className = 'small text-body-secondary';
            currentLabel.textContent = 'Sedang dipanggil';
            body.append(currentLabel);

            const currentNumber = document.createElement('div');
            currentNumber.className = 'd-flex flex-wrap gap-2 mb-3';

            if (queue.current_numbers.length === 0) {
                const noCurrentNumber = document.createElement('span');
                noCurrentNumber.className = isDisplayMode
                    ? 'display-3 fw-bold text-primary'
                    : 'display-5 fw-semibold text-primary';
                noCurrentNumber.textContent = '—';
                currentNumber.append(noCurrentNumber);
            } else {
                queue.current_numbers.forEach((number) => {
                    const calledNumber = document.createElement('span');
                    calledNumber.className = isDisplayMode
                        ? 'display-3 fw-bold text-primary'
                        : 'display-5 fw-semibold text-primary';
                    calledNumber.textContent = `${formatNumber(number)}${isPatientNumber(queue, number) ? ' · Antrean Anda' : ''}`;
                    currentNumber.append(calledNumber);
                });
            }

            body.append(currentNumber);

            const nextTitle = document.createElement('div');
            nextTitle.className = 'small fw-semibold mb-2';
            nextTitle.textContent = 'Berikutnya';
            body.append(nextTitle);

            const nextNumbers = document.createElement('div');
            nextNumbers.className = 'd-flex flex-wrap gap-2 mb-3';

            if (queue.next_numbers.length === 0) {
                const emptyMessage = document.createElement('span');
                emptyMessage.className = 'small text-body-secondary';
                emptyMessage.textContent = 'Belum ada nomor berikutnya.';
                nextNumbers.append(emptyMessage);
            } else {
                queue.next_numbers.forEach((number) => {
                    const numberBadge = document.createElement('span');
                    numberBadge.className = isPatientNumber(queue, number)
                        ? 'badge text-bg-primary fs-6'
                        : (isDisplayMode ? 'badge text-bg-light border fs-5 px-3 py-2' : 'badge text-bg-light fs-6');
                    numberBadge.textContent = `${formatNumber(number)}${isPatientNumber(queue, number) ? ' · Anda' : ''}`;
                    nextNumbers.append(numberBadge);
                });
            }

            body.append(nextNumbers);

            if (queue.call_next_url || queue.finish_url || queue.examination_url) {
                const actions = document.createElement('div');
                actions.className = 'd-flex flex-wrap gap-2';
                actions.setAttribute('data-queue-actions', '');

                if (queue.call_next_url) {
                    const callNextForm = actionForm(
                        queue.call_next_url,
                        'Panggil berikutnya',
                        'Memanggil...',
                    );
                    const callNextButton = callNextForm.querySelector('button');
                    callNextButton.disabled = !queue.call_next_enabled;

                    if (!queue.call_next_enabled) {
                        callNextButton.title = queue.current_numbers.length > 0
                            ? 'Selesaikan pasien yang sedang dilayani terlebih dahulu.'
                            : 'Tidak ada pasien menunggu.';
                    }

                    actions.append(callNextForm);
                }

                if (queue.finish_url) {
                    actions.append(actionForm(
                        queue.finish_url,
                        'Selesaikan pemeriksaan',
                        'Menyelesaikan...',
                        'selesai',
                    ));
                }

                if (queue.examination_url) {
                    const examLink = document.createElement('a');
                    examLink.href = queue.examination_url;
                    examLink.className = 'btn btn-sm btn-outline-primary';
                    examLink.textContent = 'Catatan pemeriksaan';
                    actions.append(examLink);
                }

                body.append(actions);
            }

            card.append(body);
            column.append(card);

            return column;
        }

        function updatePatientStatus(queue) {
            const badge = document.querySelector('[data-patient-queue-status]');

            if (!badge || typeof queue.patient_status_label !== 'string') {
                return;
            }

            const patientNumber = document.querySelector('[data-patient-queue-number]');
            if (patientNumber && queue.patient_number !== null) {
                patientNumber.textContent = formatNumber(queue.patient_number);
            }

            const statusClasses = {
                menunggu_verifikasi: 'bg-warning-subtle text-warning-emphasis',
                disetujui: 'bg-success-subtle text-success',
                ditolak: 'bg-danger-subtle text-danger',
                dilayani: 'bg-primary-subtle text-primary',
                selesai: 'bg-success-subtle text-success',
            };
            const statusLabels = {
                menunggu_verifikasi: 'Menunggu verifikasi',
                disetujui: 'Masuk antrean pemeriksaan',
                ditolak: 'Pendaftaran ditolak',
                dilayani: 'Sedang dilayani',
                selesai: 'Pemeriksaan selesai',
            };

            badge.textContent = statusLabels[queue.patient_status] ?? queue.patient_status_label;
            badge.className = `badge rounded-pill fs-6 ${statusClasses[queue.patient_status] ?? 'bg-light text-body-secondary'}`;

            if (queue.patient_status !== 'menunggu_verifikasi') {
                document.querySelector('[data-pending-verification-notice]')?.remove();
            }

            if (queue.patient_status === 'ditolak') {
                const messages = document.querySelector('[data-patient-status-messages]');
                let rejectionNotice = messages.querySelector('[data-rejection-notice]');

                if (!rejectionNotice) {
                    rejectionNotice = document.createElement('div');
                    rejectionNotice.className = 'alert alert-danger mb-0';
                    rejectionNotice.setAttribute('role', 'alert');
                    rejectionNotice.setAttribute('data-rejection-notice', '');

                    const title = document.createElement('div');
                    title.className = 'fw-semibold';
                    title.textContent = 'Alasan penolakan';
                    rejectionNotice.append(title);

                    const reason = document.createElement('div');
                    reason.setAttribute('data-rejection-reason', '');
                    rejectionNotice.append(reason);
                    messages.append(rejectionNotice);
                }

                rejectionNotice.querySelector('[data-rejection-reason]').textContent =
                    queue.rejection_reason ?? 'Tidak ada alasan yang tercatat.';
            }
        }

        function renderQueues(queues) {
            cards.replaceChildren();

            if (queues.length === 0) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'col-12 text-body-secondary';
                emptyMessage.textContent = 'Tidak ada dokter yang tersedia untuk antrean.';
                cards.append(emptyMessage);

                return;
            }

            queues.forEach((queue) => cards.append(renderQueue(queue)));
        }

        function scheduleRefresh() {
            window.clearTimeout(timer);

            if (document.visibilityState === 'visible') {
                timer = window.setTimeout(refresh, interval);
            }
        }

        async function refresh(force = false) {
            if (!force && document.visibilityState !== 'visible') {
                return;
            }

            if (!force && activeSubmissions > 0) {
                scheduleRefresh();

                return;
            }

            let snapshot;

            try {
                const response = await fetch(board.dataset.snapshotUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error(`Permintaan antrean gagal (${response.status}).`);
                }

                snapshot = await response.json();
            } catch (error) {
                status.textContent = 'Pembaruan antrean gagal. Sistem akan mencoba kembali.';
                console.error('Gagal memperbarui antrean:', error);
                scheduleRefresh();

                return;
            }

            if (!applySnapshot(snapshot)) {
                status.textContent = 'Data antrean tidak valid. Hubungi administrator.';
                console.error('Respons snapshot antrean tidak memiliki daftar queues.');
                scheduleRefresh();

                return;
            }

            scheduleRefresh();
        }

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                refresh();
            } else {
                window.clearTimeout(timer);
            }
        });

        refresh();
    })();
</script>
