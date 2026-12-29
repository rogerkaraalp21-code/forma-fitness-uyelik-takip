(() => {
    const plan = document.querySelector('#plan-id');
    const start = document.querySelector('#start-date');
    const end = document.querySelector('#end-date');
    if (!plan || !start || !end) return;

    const setEndDate = () => {
        const duration = Number(plan.selectedOptions[0]?.dataset.duration || 0);
        if (!duration || !start.value) return;
        const date = new Date(`${start.value}T12:00:00`);
        date.setDate(date.getDate() + duration);
        end.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };

    plan.addEventListener('change', setEndDate);
    start.addEventListener('change', setEndDate);
})();
