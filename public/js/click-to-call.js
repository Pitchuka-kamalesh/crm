/* Call -> queue -> Cancel / Hang up. Works for any number of partials/call-button on a page. */
(function () {
  const LABELS = {
    queued: 'In queue…',
    claimed: 'Your phone is ringing, please answer',
    originated: 'Calling the student / in call',
    ended: 'Call ended',
    cancelled: 'Cancelled',
    expired: 'Phone system offline, try again',
    failed: 'Call failed',
  };
  const ACTIVE = ['queued', 'claimed', 'originated'];

  async function request(method, url, body) {
    const res = await fetch(url, {
      method,
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
      },
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const expired = res.status === 401 || res.status === 419;
      throw new Error(expired ? 'Session expired, reload the page' : data.message || 'Error ' + res.status);
    }
    return data;
  }

  function setup(box) {
    const callBtn = box.querySelector('.ctc-call');
    const hangBtn = box.querySelector('.ctc-hangup');
    const label = box.querySelector('.ctc-status');
    let ref = null;
    let timer = null;

    function finish(text) {
      clearTimeout(timer);
      ref = null;
      callBtn.hidden = false;
      callBtn.disabled = false;
      hangBtn.hidden = true;
      label.textContent = text;
    }

    function show(status, error) {
      if (!ACTIVE.includes(status)) {
        finish((LABELS[status] || status) + (status === 'failed' && error ? ': ' + error : ''));
        return;
      }
      callBtn.hidden = true;
      hangBtn.hidden = false;
      hangBtn.textContent = status === 'originated' ? 'Hang up' : 'Cancel';
      label.textContent = LABELS[status];
      timer = setTimeout(poll, status === 'originated' ? 2000 : 1000);
    }

    async function poll() {
      const current = ref;
      try {
        const s = await request('GET', '/telephony/call/' + current);
        if (ref === current) show(s.status, s.error);
      } catch (e) {
        if (ref !== current) return;
        label.textContent = e.message;
        timer = setTimeout(poll, 3000);
      }
    }

    callBtn.addEventListener('click', async () => {
      callBtn.disabled = true;
      label.textContent = 'Adding to queue…';
      try {
        const c = await request('POST', '/telephony/call', {
          phone: box.dataset.phone,
          lead_id: box.dataset.leadId ? Number(box.dataset.leadId) : null,
        });
        ref = c.ref;
        hangBtn.disabled = false;
        show(c.status);
      } catch (e) {
        finish(e.message);
      }
    });

    hangBtn.addEventListener('click', async () => {
      const current = ref;
      hangBtn.disabled = true;
      try {
        const { result } = await request('POST', '/telephony/hangup/' + current);
        if (ref !== current) return;
        if (result === 'cancelled') finish(LABELS.cancelled);
        else if (result === 'not_active') finish('Call already ended');
        else finish('Hangup sent');
      } catch (e) {
        if (ref !== current) return;
        hangBtn.disabled = false;
        label.textContent = e.message;
      }
    });
  }

  document.querySelectorAll('.ctc').forEach(setup);
})();
