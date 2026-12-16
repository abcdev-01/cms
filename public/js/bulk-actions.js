// Shared bulk-action handler for any page with #bulkForm, #bulkBar, .bulk-checkbox
document.addEventListener("DOMContentLoaded", function() {
    const bulkBar = document.getElementById("bulkBar");
    const form = document.getElementById("bulkForm");
    if (!bulkBar || !form) return;

    const checkboxes = document.querySelectorAll(".bulk-checkbox");
    const selectAll = document.getElementById("selectAll");
    const countEl = document.getElementById("selectedCount");

    function update() {
        const selected = document.querySelectorAll(".bulk-checkbox:checked");
        const count = selected.length;
        if (countEl) countEl.textContent = count;
        bulkBar.style.display = count > 0 ? "flex" : "none";
        if (selectAll) {
            const total = checkboxes.length;
            selectAll.checked = total > 0 && count === total;
            selectAll.indeterminate = count > 0 && count < total;
        }
    }

    if (selectAll) {
        selectAll.addEventListener("change", function() {
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            update();
        });
    }

    checkboxes.forEach(cb => cb.addEventListener("change", update));

    document.querySelectorAll("[data-bulk-action]").forEach(btn => {
        btn.addEventListener("click", function() {
            const action = btn.dataset.bulkAction;
            const ids = Array.from(document.querySelectorAll(".bulk-checkbox:checked")).map(cb => cb.value);
            if (ids.length === 0) return;

            const confirmTpl = btn.dataset.confirm;
            if (confirmTpl && !confirm(confirmTpl.replace("{count}", ids.length))) return;

            form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
            ids.forEach(id => {
                const inp = document.createElement("input");
                inp.type = "hidden";
                inp.name = "ids[]";
                inp.value = id;
                form.appendChild(inp);
            });

            const actionInput = form.querySelector('input[name="bulk_action"]');
            if (actionInput) actionInput.value = action;

            form.submit();
        });
    });

    const clearBtn = document.getElementById("bulkClearBtn");
    if (clearBtn) {
        clearBtn.addEventListener("click", function() {
            checkboxes.forEach(cb => cb.checked = false);
            if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
            update();
        });
    }
});