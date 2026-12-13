// inventory.js - Add Product modal + success message auto-hide
(function () {
    // --- Modal ---
    var modal  = document.getElementById('addModal');
    var openBt = document.getElementById('openAddModal');
    if (modal && openBt) {
        function openModal() {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var first = document.getElementById('f_sku');
            if (first) setTimeout(function () { first.focus(); }, 50);
        }
        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
        openBt.addEventListener('click', openModal);
        document.getElementById('closeAddModal').addEventListener('click', closeModal);
        document.getElementById('cancelAddModal').addEventListener('click', closeModal);
        modal.addEventListener('mousedown', function (e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
        if (modal.classList.contains('is-open')) document.body.style.overflow = 'hidden';
    }

    // --- Success message: fade out after 5 seconds ---
    var flash = document.getElementById('flashMsg');
    if (flash) {
        setTimeout(function () {
            flash.classList.add('is-hiding');
            setTimeout(function () { flash.remove(); }, 500);
        }, 5000);
        // Drop ?added=1 so a refresh doesn't show the message again
        if (window.history && history.replaceState) {
            history.replaceState(null, '', window.location.pathname);
        }
    }

    // --- Inventory search: filter by SKU or product name ---
    var searchForm = document.getElementById('inventorySearch');
    var searchInput = document.getElementById('inventorySearchInput');
    var inventoryRows = document.querySelectorAll('.inventory-row');
    var searchEmpty = document.getElementById('searchEmpty');

    if (searchForm && searchInput) {
        function filterInventory() {
            var query = searchInput.value.trim().toLowerCase();
            var visibleCount = 0;

            inventoryRows.forEach(function (row) {
                var matches = query === '' || row.dataset.search.indexOf(query) !== -1;
                row.style.display = matches ? '' : 'none';
                if (matches) visibleCount++;
            });

            if (searchEmpty) {
                searchEmpty.style.display = query !== '' && visibleCount === 0 ? 'table-row' : 'none';
            }
        }

        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            filterInventory();
        });
        searchInput.addEventListener('input', filterInventory);
    }
})();
