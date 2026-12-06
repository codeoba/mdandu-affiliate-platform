let baseHopLink = '';

function copyAffiliateLink(url, btn) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).then(() => {
      const orig = btn.innerText;
      btn.innerText = 'Imenakiliwa!';
      setTimeout(() => { btn.innerText = orig; }, 1800);
    });
  } else {
    prompt('Nakili HopLink hii:', url);
  }
}

function openPromoteModal(title, hoplink, swipe) {
  const modal = document.getElementById('promoteModal');
  if (!modal) return;
  baseHopLink = hoplink;
  document.getElementById('pmTitle').innerText = title;
  const tidInput = document.getElementById('pmTid');
  if (tidInput) tidInput.value = '';
  document.getElementById('pmHopLink').value = hoplink;
  document.getElementById('pmSwipe').value = swipe || ('Angalia ofa hii nzuri: ' + hoplink);
  document.getElementById('pmWaBtn').href = 'https://wa.me/?text=' + encodeURIComponent(title + ' — ' + hoplink);
  modal.classList.add('open');
}

function updateModalTid() {
  const tidEl = document.getElementById('pmTid');
  const linkEl = document.getElementById('pmHopLink');
  if (!tidEl || !linkEl || !baseHopLink) return;
  const cleanTid = tidEl.value.replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 40);
  const full = cleanTid ? (baseHopLink + '&tid=' + encodeURIComponent(cleanTid)) : baseHopLink;
  linkEl.value = full;
  document.getElementById('pmWaBtn').href = 'https://wa.me/?text=' + encodeURIComponent(document.getElementById('pmTitle').innerText + ' — ' + full);
}

function closePromoteModal() {
  const modal = document.getElementById('promoteModal');
  if (modal) modal.classList.remove('open');
}

function recalcOrderTotal(unitPrice, bumpPrice) {
  const qtyEl = document.getElementById('qtyInput');
  const bumpEl = document.getElementById('bumpCheckbox');
  const totalEl = document.getElementById('liveTotal');
  if (!qtyEl || !totalEl) return;
  const qty = Math.max(1, Number(qtyEl.value || 1));
  const bump = (bumpEl && bumpEl.checked) ? Number(bumpPrice || 0) : 0;
  totalEl.innerText = 'TZS ' + ((qty * Number(unitPrice)) + bump).toLocaleString();
}
