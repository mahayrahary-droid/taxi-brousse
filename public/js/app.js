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

        if (!submitButton.dataset.originalLabel) {
            submitButton.dataset.originalLabel = submitButton.textContent;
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

const orderLines = document.querySelector('[data-order-lines]');
const addOrderLineButton = document.querySelector('[data-add-order-line]');
const orderLineTemplate = document.querySelector('[data-order-line-template]');

if (orderLines && addOrderLineButton && orderLineTemplate) {
    const statusMessage = document.querySelector('[data-order-lines-status]');
    let nextIndex = Number.parseInt(orderLines.dataset.nextIndex || '0', 10);

    function updateSeatCount(row) {
        const selectedCount = row.querySelectorAll('[data-order-seat]:checked').length;
        const countLabel = row.querySelector('[data-order-seat-count]');
        if (countLabel) {
            countLabel.textContent = `${selectedCount} siège${selectedCount === 1 ? '' : 's'} sélectionné${selectedCount === 1 ? '' : 's'}.`;
        }
    }

    function updateDuplicateTrips() {
        const rows = Array.from(orderLines.querySelectorAll('[data-order-line]'));
        rows.forEach((row) => {
            const select = row.querySelector('[data-order-product]');
            if (!select) {
                return;
            }
            Array.from(select.options).forEach((option) => {
                option.disabled = option.value !== '' && rows.some((otherRow) => {
                    if (otherRow === row) {
                        return false;
                    }
                    return otherRow.querySelector('[data-order-product]')?.value === option.value;
                });
            });
        });
    }

    function configureOrderLine(row) {
        const productSelect = row.querySelector('[data-order-product]');
        if (!productSelect) {
            return;
        }

        const updateSeatGroups = () => {
            const selectedProduct = productSelect.value;
            row.querySelectorAll('[data-seat-group]').forEach((group) => {
                const isSelectedGroup = group.dataset.productId === selectedProduct;
                group.hidden = !isSelectedGroup;
                if (!isSelectedGroup) {
                    group.querySelectorAll('[data-order-seat]').forEach((seat) => {
                        seat.checked = false;
                    });
                }
            });
            updateSeatCount(row);
        };

        productSelect.addEventListener('change', () => {
            updateSeatGroups();
            updateDuplicateTrips();
        });
        row.addEventListener('change', (event) => {
            if (event.target.matches('[data-order-seat]')) {
                updateSeatCount(row);
            }
        });
        updateSeatGroups();
    }

    orderLines.querySelectorAll('[data-order-line]').forEach(configureOrderLine);
    updateDuplicateTrips();

    addOrderLineButton.addEventListener('click', () => {
        const newLine = orderLineTemplate.content.cloneNode(true);
        newLine.querySelectorAll('[id], [for], [name]').forEach((element) => {
            ['id', 'for', 'name'].forEach((attribute) => {
                const value = element.getAttribute(attribute);
                if (value) {
                    element.setAttribute(attribute, value.replace(/__index__/g, String(nextIndex)));
                }
            });
        });
        orderLines.append(newLine);
        configureOrderLine(orderLines.lastElementChild);
        updateDuplicateTrips();
        nextIndex += 1;
        orderLines.dataset.nextIndex = String(nextIndex);
        if (statusMessage) {
            statusMessage.textContent = 'Un service a été ajouté à la commande.';
        }
        orderLines.lastElementChild.querySelector('select')?.focus();
    });

    orderLines.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const removeButton = event.target.closest('[data-remove-order-line]');
        if (!removeButton || orderLines.querySelectorAll('[data-order-line]').length <= 1) {
            return;
        }

        removeButton.closest('[data-order-line]').remove();
        updateDuplicateTrips();
        if (statusMessage) {
            statusMessage.textContent = 'Le service a été retiré de la commande.';
        }
    });
}

const offlineBanner = document.querySelector('#offline-banner');
const offlineTitle = document.querySelector('[data-offline-title]');
const offlineStatus = document.querySelector('[data-offline-status]');
const offlineRetryButton = document.querySelector('[data-retry-submit]');
let pendingOfflineForm = null;

function updateNetworkState() {
    if (!offlineBanner) {
        return;
    }

    const isOnline = navigator.onLine;
    if (isOnline && pendingOfflineForm) {
        offlineBanner.hidden = false;
        if (offlineTitle) {
            offlineTitle.textContent = 'Connexion rétablie.';
        }
        if (offlineRetryButton) {
            offlineRetryButton.hidden = false;
        }
        if (offlineStatus) {
            offlineStatus.textContent = 'Cliquez sur Réessayer pour envoyer votre saisie.';
        }
        return;
    }

    offlineBanner.hidden = isOnline;
    if (offlineTitle) {
        offlineTitle.textContent = 'Vous êtes hors ligne.';
    }
    if (isOnline) {
        if (offlineRetryButton) {
            offlineRetryButton.hidden = true;
        }
        if (offlineStatus) {
            offlineStatus.textContent = 'Votre saisie reste conservée jusqu’au retour du réseau.';
        }
    } else if (offlineStatus) {
        offlineStatus.textContent = 'Votre saisie reste conservée jusqu’au retour du réseau.';
    }
}

function restoreSubmitButton(form) {
    const submitButton = form.querySelector('button[type="submit"]');
    if (!submitButton) {
        return;
    }

    submitButton.disabled = false;
    if (submitButton.dataset.originalLabel) {
        submitButton.textContent = submitButton.dataset.originalLabel;
        delete submitButton.dataset.originalLabel;
    }
    form.removeAttribute('aria-busy');
}

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }
        if (navigator.onLine) {
            pendingOfflineForm = null;
            return;
        }

        event.preventDefault();
        pendingOfflineForm = form;
        restoreSubmitButton(form);

        if (offlineBanner) {
            offlineBanner.hidden = false;
        }
        if (offlineTitle) {
            offlineTitle.textContent = 'Vous êtes hors ligne.';
        }
        if (offlineStatus) {
            offlineStatus.textContent = 'Votre saisie est conservée : rétablissez le réseau puis cliquez sur Réessayer.';
        }
        if (offlineRetryButton) {
            offlineRetryButton.hidden = false;
            offlineRetryButton.focus();
        }
    });
});

if (offlineRetryButton) {
    offlineRetryButton.addEventListener('click', () => {
        if (!navigator.onLine) {
            if (offlineStatus) {
                offlineStatus.textContent = 'Toujours hors ligne. Vérifiez votre connexion avant de réessayer.';
            }
            return;
        }

        if (pendingOfflineForm) {
            const form = pendingOfflineForm;
            if (offlineTitle) {
                offlineTitle.textContent = 'Connexion rétablie.';
            }
            if (offlineStatus) {
                offlineStatus.textContent = 'Nouvelle tentative d’envoi…';
            }
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }
    });
}

window.addEventListener('online', updateNetworkState);
window.addEventListener('offline', updateNetworkState);
updateNetworkState();
