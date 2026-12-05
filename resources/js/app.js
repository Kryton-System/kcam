// Copy each column title onto its cells so stacked tables (phones) can label every value.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-stack]').forEach((table) => {
        const titles = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());

        table.querySelectorAll('tbody tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (titles[index] && !cell.hasAttribute('data-label')) {
                    cell.setAttribute('data-label', titles[index]);
                }
            });
        });
    });

    // Homepage interactive role preview tabs
    const roleTabs = document.querySelectorAll('[data-role-tab]');
    const rolePanels = document.querySelectorAll('[data-role-panel]');

    if (roleTabs.length && rolePanels.length) {
        roleTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const target = tab.getAttribute('data-role-tab');

                roleTabs.forEach((btn) => {
                    const active = btn.getAttribute('data-role-tab') === target;
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                    btn.classList.toggle('bg-slate-900', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('text-slate-600', !active);
                    btn.classList.toggle('hover:text-slate-900', !active);
                });

                rolePanels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.getAttribute('data-role-panel') !== target);
                });
            });
        });
    }
});
