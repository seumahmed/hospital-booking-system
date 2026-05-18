async function postJSON(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    });
    return response.json();
}

function statusBadge(status) {
    const map = {pending:'secondary', confirmed:'primary', checked_in:'info', completed:'success', cancelled:'danger', no_show:'dark', rejected:'warning'};
    return `<span class="badge bg-${map[status] || 'secondary'} badge-status">${status.replace('_',' ')}</span>`;
}
