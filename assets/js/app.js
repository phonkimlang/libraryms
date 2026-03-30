document.addEventListener('DOMContentLoaded', () => {
  // Sidebar toggle
  const sidebar = document.querySelector('.sidebar');
  const menuBtn = document.querySelector('.topbar-menu');
  const overlay = document.createElement('div');
  overlay.className = 'overlay';
  document.body.appendChild(overlay);
  menuBtn?.addEventListener('click', () => { sidebar.classList.toggle('open'); overlay.classList.toggle('show'); });
  overlay.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); });

  // Auto dismiss flash
  const flash = document.querySelector('.flash');
  if (flash) setTimeout(() => { flash.style.opacity='0'; flash.style.transition='opacity .4s'; setTimeout(()=>flash.remove(),400); }, 4000);

  // Confirm dialogs
  document.querySelectorAll('[data-confirm]').forEach(el => el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); }));

  // Due date auto-fill (borrow + 14 days)
  const bd = document.getElementById('borrow_date');
  const dd = document.getElementById('due_date');
  if (bd && dd) {
    const fill = () => { if (bd.value) { const d=new Date(bd.value); d.setDate(d.getDate()+14); dd.value=d.toISOString().split('T')[0]; }};
    bd.addEventListener('change', fill);
    if (!dd.value && bd.value) fill();
  }
  const bdEl = document.getElementById('borrow_date');
  if (bdEl && !bdEl.value) { bdEl.value = new Date().toISOString().split('T')[0]; bdEl.dispatchEvent(new Event('change')); }

  // Cover image preview
  const fileIn = document.getElementById('cover_image');
  const previewWrap = document.getElementById('coverPreview');
  if (fileIn && previewWrap) {
    const zone = document.querySelector('.cover-zone');
    zone?.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('over'); });
    zone?.addEventListener('dragleave', () => zone.classList.remove('over'));
    zone?.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('over'); if (e.dataTransfer.files[0]) { fileIn.files = e.dataTransfer.files; showPreview(e.dataTransfer.files[0]); }});
    fileIn.addEventListener('change', () => { if (fileIn.files[0]) showPreview(fileIn.files[0]); });
    function showPreview(file) {
      const r = new FileReader();
      r.onload = e => { previewWrap.innerHTML = `<div style="position:relative;display:inline-block"><img src="${e.target.result}" class="cover-preview"><button type="button" onclick="clearCover()" style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#dc2626;color:#fff;border:2px solid #fff;font-size:.6rem;cursor:pointer;display:flex;align-items:center;justify-content:center;">✕</button></div>`; };
      r.readAsDataURL(file);
    }
  }

  // Password strength
  const pwdIn = document.getElementById('pwd');
  const bar   = document.getElementById('pwdBar');
  const lbl   = document.getElementById('pwdLbl');
  if (pwdIn && bar) {
    pwdIn.addEventListener('input', () => {
      const v = pwdIn.value;
      let s = 0;
      if (v.length>=6) s++; if (v.length>=10) s++; if (/[A-Z]/.test(v)) s++; if (/[0-9]/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
      const cfg = [['0%','#ccc',''],['20%','#ef4444','Very weak'],['40%','#f97316','Weak'],['60%','#eab308','Fair'],['80%','#22c55e','Strong'],['100%','#16a34a','Very strong']];
      const c = cfg[s] || cfg[0];
      bar.style.width=c[0]; bar.style.background=c[1];
      if(lbl){ lbl.textContent=c[2]; lbl.style.color=c[1]; }
    });
  }

  // Confirm password match
  const pwd2 = document.getElementById('pwd2');
  const matchLbl = document.getElementById('matchLbl');
  if (pwd2 && matchLbl && pwdIn) {
    const check = () => {
      if (!pwd2.value) { matchLbl.textContent=''; return; }
      if (pwdIn.value===pwd2.value) { matchLbl.textContent='✓ Passwords match'; matchLbl.style.color='var(--green)'; }
      else { matchLbl.textContent='✗ Does not match'; matchLbl.style.color='var(--red)'; }
    };
    pwd2.addEventListener('input', check);
    pwdIn.addEventListener('input', check);
  }
});

function clearCover() {
  const fi = document.getElementById('cover_image');
  if (fi) fi.value = '';
  const pw = document.getElementById('coverPreview');
  if (pw) pw.innerHTML = '<div class="cover-placeholder"><i class="fas fa-book"></i><span>No image</span></div>';
}
