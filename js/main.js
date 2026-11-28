(function () {
  'use strict';

  /* ---- Chatbot ---- */
  const trigger  = document.getElementById('cbTrigger');
  const panel    = document.getElementById('cbPanel');
  const closeBtn = document.getElementById('cbClose');
  const form     = document.getElementById('cbForm');
  const input    = document.getElementById('cbInput');
  const msgs     = document.getElementById('cbMsgs');
  const suggest  = document.getElementById('cbSuggest');

  let history = [];
  let busy    = false;

  function openPanel()  { panel.classList.add('open'); setTimeout(() => input.focus(), 200); }
  function closePanel() { panel.classList.remove('open'); }

  trigger.addEventListener('click', () =>
    panel.classList.contains('open') ? closePanel() : openPanel()
  );
  closeBtn.addEventListener('click', closePanel);

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && panel.classList.contains('open')) closePanel();
  });

  function addMsg(role, text) {
    const d = document.createElement('div');
    d.className = 'cb-msg ' + (role === 'user' ? 'user' : 'bot');
    d.textContent = text;
    msgs.appendChild(d);
    msgs.scrollTop = msgs.scrollHeight;
    return d;
  }

  function addTyping() {
    const d = document.createElement('div');
    d.className = 'cb-msg bot typing';
    d.innerHTML = '<i></i><i></i><i></i>';
    msgs.appendChild(d);
    msgs.scrollTop = msgs.scrollHeight;
    return d;
  }

  async function send(text) {
    if (busy || !text.trim()) return;
    busy = true;
    addMsg('user', text);
    history.push({ role: 'user', content: text });
    suggest.style.display = 'none';
    const typingEl = addTyping();

    try {
      const res = await fetch('/api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ messages: history }),
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (!data.text) throw new Error('Geen tekst in antwoord');
      typingEl.remove();
      addMsg('bot', data.text);
      history.push({ role: 'assistant', content: data.text });
    } catch {
      typingEl.remove();
      addMsg('bot', 'Sorry, ik kan even niet bij mijn brein. Probeer het zo nog eens, of stuur Martin direct een bericht via WhatsApp (06 5770 0524).');
    } finally {
      busy = false;
    }
  }

  form.addEventListener('submit', e => {
    e.preventDefault();
    const v = input.value;
    input.value = '';
    send(v);
  });

  suggest.addEventListener('click', e => {
    const btn = e.target.closest('button');
    if (btn) send(btn.dataset.q);
  });

  /* ---- Contactformulier met validatie ---- */
  const contactForm   = document.getElementById('contactForm');
  const contactSubmit = document.getElementById('contactSubmit');
  const contactOk     = document.getElementById('contactOk');
  const contactErr    = document.getElementById('contactErr');

  const validatieRegels = {
    naam:    { msg: 'Vul je naam in' },
    email:   { msg: 'Vul een geldig e-mailadres in', pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/ },
    bericht: { msg: 'Vul een bericht in' },
  };

  function valideerVeld(naam) {
    const input  = contactForm.elements[naam];
    const veld   = input.closest('.field');
    const errEl  = veld.querySelector('.err');
    const regel  = validatieRegels[naam];
    if (!regel) return true;

    const waarde = input.value.trim();
    let geldig   = waarde.length > 0;
    if (geldig && regel.pattern) geldig = regel.pattern.test(waarde);

    veld.classList.toggle('invalid', !geldig);
    if (errEl) errEl.textContent = geldig ? '' : regel.msg;
    return geldig;
  }

  function valideerAlles() {
    return Object.keys(validatieRegels).map(valideerVeld).every(Boolean);
  }

  if (contactForm) {
    Object.keys(validatieRegels).forEach(naam => {
      const input = contactForm.elements[naam];
      if (input) input.addEventListener('blur', () => valideerVeld(naam));
    });

    contactForm.addEventListener('submit', async e => {
      e.preventDefault();
      if (!valideerAlles()) return;

      const naam    = contactForm.naam.value.trim();
      const email   = contactForm.email.value.trim();
      const bedrijf = contactForm.bedrijf.value.trim();
      const bericht = contactForm.bericht.value.trim();

      contactSubmit.disabled = true;
      contactSubmit.innerHTML = 'Versturen…';
      contactErr.classList.remove('show');

      try {
        const res = await fetch('/api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ naam, email, bedrijf, bericht }),
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.ok) throw new Error('Server error');
        contactOk.style.display = 'flex';
        contactSubmit.innerHTML = 'Verzonden ✓';
      } catch {
        contactSubmit.disabled = false;
        contactSubmit.innerHTML = 'Verstuur bericht →';
        contactErr.classList.add('show');
      }
    });
  }

  /* ---- Reveal animaties ---- */
  const io = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity    = '1';
        entry.target.style.transform  = 'none';
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.svc, .case, .sk, .c-line').forEach(el => {
    el.style.opacity   = '0';
    el.style.transform = 'translateY(10px)';
    el.style.transition = 'opacity .5s, transform .5s';
    io.observe(el);
  });

})();
