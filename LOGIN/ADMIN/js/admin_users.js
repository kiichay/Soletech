
    function toggleDetails(row) {
    const next = row.nextElementSibling;
    if (next && next.classList.contains('details-row')) {
        next.style.display = (next.style.display === 'table-row') ? 'none' : 'table-row';
    }
}

