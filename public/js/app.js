const sidebar = document.querySelector('#app-sidebar');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarBackdrop = document.querySelector('[data-sidebar-close]');

function closeSidebar() {
    if (!sidebar || !sidebarToggle || !sidebarBackdrop) {
        return;
    }

    sidebar.classList.remove('is-open');
    sidebarBackdrop.classList.remove('is-open');
    sidebarToggle.setAttribute('aria-expanded', 'false');
}

if (sidebar && sidebarToggle && sidebarBackdrop) {
    sidebarToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');
        sidebarBackdrop.classList.toggle('is-open', isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    });

    sidebarBackdrop.addEventListener('click', closeSidebar);
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const submitButton = form.querySelector('button[type="submit"]');
        if (!submitButton) {
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = form.dataset.loadingLabel || 'Chargement...';
        form.setAttribute('aria-busy', 'true');
    });
});

const userTable = document.querySelector('[data-user-table]');
const userSearch = document.querySelector('[data-table-search]');
const userRoleFilter = document.querySelector('[data-table-role-filter]');

if (userTable && userSearch && userRoleFilter) {
    const userRows = Array.from(userTable.querySelectorAll('tbody tr[data-role]'));
    const emptyRow = userTable.querySelector('[data-table-empty]');

    function filterUsers() {
        const searchText = userSearch.value.trim().toLocaleLowerCase();
        const selectedRole = userRoleFilter.value;
        let visibleCount = 0;

        userRows.forEach((row) => {
            const matchesSearch = row.dataset.searchValues.includes(searchText);
            const matchesRole = selectedRole === '' || row.dataset.role === selectedRole;
            const isVisible = matchesSearch && matchesRole;

            row.hidden = !isVisible;
            if (isVisible) {
                visibleCount += 1;
            }
        });

        emptyRow.hidden = visibleCount > 0;
    }

    userSearch.addEventListener('input', filterUsers);
    userRoleFilter.addEventListener('change', filterUsers);
}
