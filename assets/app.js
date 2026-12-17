// Ask before important actions
document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
// Return date must be after pick-up date
const from = document.getElementById('from'), to = document.getElementById('to');
if (from && to) {
  const sync = () => {
    const d = new Date(from.value); d.setDate(d.getDate() + 1);
    if (!isNaN(d)) { to.min = d.toISOString().slice(0, 10); if (to.value < to.min) to.value = to.min; }
  };
  from.addEventListener('change', sync); sync();
}
