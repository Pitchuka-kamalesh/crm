/*
 * "Call to student" in the stage modal: Call -> queue -> Cancel / Hang up.
 * Shared by the CRM page and the leads page. The server decides status and duration;
 * this script only shows them and fills them into the stage form.
 */
(function () {
    const ACTIVE = ['queued', 'claimed', 'originated'];
    const HANGUP_WAIT_MS = 10000;

    let current = null;        // the call in progress: { ref, leadKey, phone, status, callStatus, talkSeconds, startedAt, hangupAt, timer }
    let hideTimer = null;
    let tickTimer = null;
    const unsaved = {};        // leadKey -> finished call whose form was not open when the call ended

    const byId = id => document.getElementById(id);
    const studentAnswered = call => ['answered', 'completed'].includes(call.callStatus);

    function request(method, url, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: body ? JSON.stringify(body) : undefined
        }).then(async function (res) {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const expired = res.status === 401 || res.status === 419;
                const error = new Error(expired ? 'Session expired, please reload the page.' : (data.message || ('Call error (HTTP ' + res.status + ')')));
                error.status = res.status;
                throw error;
            }
            return data;
        });
    }

    // ================= Formatting =================
    function formatDuration(totalSeconds) {
        const sec = Math.max(0, Math.round(Number(totalSeconds) || 0));
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        const parts = [];
        if (m > 0) parts.push(`${m} min${m > 1 ? 's' : ''}`);
        if (s > 0 || m === 0) parts.push(`${s} sec${s === 1 ? '' : 's'}`);
        return parts.join(' ');
    }

    function toInputDatetime(d) {
        const pad = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    // ================= Floating widget =================
    function showWidget(call) {
        let el = byId('floatingCallWidget');
        if (!el) {
            el = document.createElement('div');
            el.id = 'floatingCallWidget';
            el.className = 'fcw-card';
            document.body.appendChild(el);
        }
        clearTimeout(hideTimer);
        el.style.display = 'block';
        el.innerHTML = `
            <div class="fcw-head">
                <strong id="fcwPhone" style="font-size:0.95rem;"></strong>
                <span id="fcwTimer" style="font-family:monospace;font-size:1.05rem;font-weight:800;color:#93c5fd;">00:00</span>
            </div>
            <div class="fcw-body">
                <div id="fcwStatus" style="font-size:0.88rem;line-height:1.45;color:#e2e8f0;margin-bottom:0.9rem;"></div>
                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    <button type="button" id="fcwHangupBtn" class="fcw-btn fcw-btn-end" onclick="hangupQueueCall()">Cancel</button>
                    <button type="button" class="fcw-btn fcw-btn-ghost" onclick="hideFloatingCallWidget()">Hide</button>
                </div>
            </div>
        `;
        byId('fcwPhone').textContent = 'Call: ' + call.phone;
        updateWidget(call);
    }

    function setStatusText(text) {
        const el = byId('fcwStatus');
        if (el) el.textContent = text;
    }

    function updateWidget(call) {
        const labels = {
            sending: 'Adding to queue...',
            queued: 'In queue...',
            claimed: 'Your phone is ringing, please answer it.',
            originated: studentAnswered(call) ? 'In call with the student.' : 'Calling the student...'
        };
        const hangBtn = byId('fcwHangupBtn');
        const waiting = call.hangupAt && Date.now() - call.hangupAt < HANGUP_WAIT_MS;
        if (hangBtn) {
            hangBtn.disabled = !call.ref || Boolean(waiting);
            hangBtn.textContent = call.status === 'originated' ? 'Hang up' : 'Cancel';
        }
        if (call.hangupAt) {
            setStatusText(waiting ? 'Hanging up...' : 'The call is still active. Please try again or cut it on your phone.');
        } else {
            setStatusText(labels[call.status] || call.status);
        }
    }

    // counts from the moment the student answers; every poll corrects it with the server's value
    function startTicking() {
        clearInterval(tickTimer);
        tickTimer = setInterval(function () {
            const el = byId('fcwTimer');
            if (!el || !current || current.answeredAtMs == null) return;
            const sec = Math.max(0, Math.floor((Date.now() - current.answeredAtMs) / 1000));
            el.textContent = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        }, 1000);
    }

    // ================= "Call to student" button =================
    function setCallButton(calling) {
        const btn = byId('widgetCallStudentBtn');
        if (!btn) return;
        const text = btn.querySelector('span');
        btn.disabled = calling;
        if (text) text.textContent = calling ? 'Calling...' : 'Call to student';
    }

    // ================= Stage form =================
    // Fill time and duration of a call the student answered (must be saved) or did not answer (optional).
    function fillStageForm(call) {
        const answered = studentAnswered(call);
        const timeInput = byId('stageModalCallTime');
        const durInput = byId('stageModalCallDuration');
        if (timeInput) timeInput.value = toInputDatetime(call.startedAt);
        if (durInput) durInput.value = formatDuration(answered ? call.talkSeconds : 0);

        if (!answered) {
            const chosen = document.querySelector('input[name="callDisposition"]:checked');
            const notAnswered = document.querySelector('input[name="callDisposition"][value="Not Answered"]');
            if (!chosen && notAnswered) {
                notAnswered.checked = true;
                if (typeof window.onCallDispositionChange === 'function') window.onCallDispositionChange('Not Answered');
            }
            return;
        }
        window.callCompletedForModal = true;
        const notice = byId('callMandatoryNotice');
        if (notice) {
            notice.style.display = 'block';
            // on a phone the form is far below the student details
            if (window.matchMedia('(max-width: 768px)').matches) notice.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
        ['callTimeReqStar', 'callDurReqStar'].forEach(function (id) {
            const star = byId(id);
            if (star) star.style.display = 'inline';
        });
    }

    function isStageFormOpenFor(leadKey) {
        const modal = byId('studentStageDetailModal');
        const student = window.currentModalStudentData;
        return Boolean(modal && modal.style.display !== 'none' && student && String(student.leadKey) === String(leadKey));
    }

    // ================= Call progress =================
    // dialled = the telecaller picked up, so the student's phone was called
    function finish(call, dialled, message) {
        if (current !== call) return;
        current = null;
        clearTimeout(call.timer);
        clearInterval(tickTimer);
        setCallButton(false);
        const hangBtn = byId('fcwHangupBtn');
        if (hangBtn) hangBtn.style.display = 'none';

        if (dialled && call.leadKey) {
            if (isStageFormOpenFor(call.leadKey)) {
                fillStageForm(call);
                message += ' Fill in and save the form.';
            } else {
                unsaved[call.leadKey] = call;
                message += ' Open this student to save the call details.';
            }
        }
        setStatusText(message);
        hideTimer = setTimeout(function () { if (!current) window.hideFloatingCallWidget(); }, 6000);
    }

    function apply(call, s) {
        if (current !== call) return;
        call.status = s.status;
        call.callStatus = s.call_status || null;
        if (s.talk_seconds != null) {
            call.talkSeconds = s.talk_seconds;
            call.answeredAtMs = Date.now() - s.talk_seconds * 1000;
        }

        if (ACTIVE.includes(s.status)) {
            updateWidget(call);
            call.timer = setTimeout(function () { poll(call); }, s.status === 'originated' && !call.hangupAt ? 2000 : 1000);
        } else if (s.status === 'ended') {
            const reasons = { no_answer: 'The student did not answer.', busy: 'The student is busy.', failed: 'The call could not be connected.' };
            finish(call, true, studentAnswered(call)
                ? `Call completed (${formatDuration(call.talkSeconds)}).`
                : (reasons[call.callStatus] || 'Call ended.'));
        } else if (s.status === 'cancelled') {
            finish(call, false, 'Call cancelled.');
        } else if (s.status === 'expired') {
            finish(call, false, 'Phone system is offline. Please try again.');
        } else {
            finish(call, false, 'Call failed' + (s.error ? ': ' + s.error : '.'));
        }
    }

    function poll(call) {
        request('GET', '/telephony/call/' + call.ref)
            .then(function (s) { apply(call, s); })
            .catch(function (err) {
                if (current !== call) return;
                setStatusText(err.message);
                call.timer = setTimeout(function () { poll(call); }, 3000);
            });
    }

    function track(call) {
        current = call;
        setCallButton(true);
        showWidget(call);
        startTicking();
    }

    window.initiateTelephonyCall = async function (phone, leadKey) {
        if (!phone) return;
        if (current) {                               // one call at a time: show the one in progress
            const el = byId('floatingCallWidget');
            if (el) el.style.display = 'block';
            return;
        }
        const call = {
            ref: null, leadKey: leadKey ? String(leadKey) : null, phone: String(phone), status: 'sending', callStatus: null,
            talkSeconds: 0, answeredAtMs: null, startedAt: new Date(), hangupAt: null, timer: null
        };
        track(call);
        try {
            const data = await request('POST', '/telephony/call', { phone: call.phone, lead_ref: call.leadKey });
            call.ref = data.ref;
            apply(call, data);
        } catch (err) {
            finish(call, false, err.message);
            if (err.status === 409) window.resumeActiveCall();     // started in another tab: take it over here
        }
    };

    window.initiateWidgetCall = function () {
        const student = window.currentModalStudentData;
        if (!student || !student.phone) return;
        window.initiateTelephonyCall(student.phone, student.leadKey || null);
    };

    window.hangupQueueCall = function () {
        const call = current;
        if (!call || !call.ref) return;
        const hangBtn = byId('fcwHangupBtn');
        if (hangBtn) hangBtn.disabled = true;
        request('POST', '/telephony/hangup/' + call.ref)
            .then(function (data) {
                if (current !== call) return;
                if (data.result === 'cancelled') {
                    finish(call, false, 'Call cancelled.');
                    return;
                }
                if (data.result === 'requested') call.hangupAt = Date.now();   // polling shows the end once the phone system confirms it
                updateWidget(call);
            })
            .catch(function (err) {
                if (current !== call) return;
                if (hangBtn) hangBtn.disabled = false;
                setStatusText(err.message);
            });
    };

    window.hideFloatingCallWidget = function () {
        const el = byId('floatingCallWidget');
        if (el) el.style.display = 'none';
    };

    // after a page reload: show the call that is still running, with its Hang up button
    window.resumeActiveCall = function () {
        return request('GET', '/telephony/active').then(function (data) {
            if (!data.call || current) return;
            const call = {
                ref: data.call.ref, leadKey: data.call.lead_ref, phone: data.call.phone, status: data.call.status, callStatus: null,
                talkSeconds: 0, answeredAtMs: null, hangupAt: null, timer: null,
                startedAt: data.call.started_at ? new Date(data.call.started_at) : new Date()
            };
            track(call);
            apply(call, data.call);
        }).catch(function () { /* the page works without it */ });
    };

    // called by openStudentStageModal once the form of a student is on screen
    window.onStageModalOpened = function (student) {
        if (current) setCallButton(true);
        const call = unsaved[student.leadKey];
        if (call) fillStageForm(call);
    };

    window.onStageModalSaved = function (student) {
        delete unsaved[student.leadKey];
    };
})();
