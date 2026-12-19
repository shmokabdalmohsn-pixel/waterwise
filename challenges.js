document.addEventListener('DOMContentLoaded', () => {
  const cards = [...document.querySelectorAll('.challenge-card[data-challenge-id]')];
  if (!cards.length) return;
  const notice = document.getElementById('challengeLiveMessage');
  
  const completed = document.getElementById('completedChallenges');
  let csrf = '';
  function message(text, error = false) {
    if (!notice) { console.warn(text); return; }
    notice.textContent = text;
    notice.hidden = false;
    notice.style.color = error ? '#b45309' : '#176b71';
  }
  function render(data) {
    csrf = data.csrf || csrf;
    
    if (completed) completed.textContent = Number(data.completed) || 0;
    for (const card of cards) {
      const id = card.dataset.challengeId;
      const s = data.challenges[id] || {status:'not_started',days:0};
      const status = card.querySelector('.challenge-status');
      const btn = card.querySelector('.join-challenge');
      const bar = card.querySelector('.challenge-progress-bar');
      const count = card.querySelector('.challenge-day-count');
      const days = Math.min(7, Number(s.days) || 0);
      if (!status || !btn || !bar || !count) continue;
      count.textContent = `${days} من 7 أيام`; bar.style.width = `${days / 7 * 100}%`;
      if (s.status === 'active') {
        status.textContent = 'الحالة: قيد التنفيذ · يُحتسب التقدم بعد حساب البصمة';
        btn.textContent = 'التحدي جارٍ'; btn.disabled = true;
      } else if (s.status === 'completed') {
        status.textContent = 'الحالة: مكتمل بنجاح ✓';
        btn.textContent = 'مكتمل'; btn.disabled = true;
      } else if (s.status === 'expired') {
        status.textContent = 'الحالة: انتهت المدة قبل إكمال 7 أيام';
        btn.textContent = 'إعادة التحدي'; btn.disabled = false;
      } else {
        status.textContent = 'الحالة: لم تبدأ';
        btn.textContent = 'ابدأ التحدي'; btn.disabled = false;
      }
    }
  }
  async function load() {
    try {
      const response = await fetch('challenges_api.php', {credentials:'same-origin',cache:'no-store'});
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || 'تعذّر تحميل التحديات');
      render(data);
    } catch (err) {
      message(err.message, true);
      cards.forEach(card => { const btn = card.querySelector('.join-challenge'); if (btn) btn.disabled = true; });
    }
  }
  cards.forEach(card => card.querySelector('.join-challenge').addEventListener('click', async () => {
    const button = card.querySelector('.join-challenge');
    if (!csrf) return;
    button.disabled = true;
    try {
      const response = await fetch('challenges_api.php', {
        method:'POST', credentials:'same-origin',
        headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body:JSON.stringify({challenge_id:Number(card.dataset.challengeId)})
      });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.message || 'تعذر بدء التحدي');
      render(data);
      message('بدأ التحدي! احسبي بصمتك المائية اليوم وخلال الأيام الستة القادمة ليتحدث التقدم تلقائيًا.');
    } catch (err) {
      message(err.message, true);
      await load();
    }
  }));
  load();
});
