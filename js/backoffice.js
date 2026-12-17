new DataTable('#matable', {
    pageLength: 12,
    columnDefs: [
        { orderable: false, targets: 5 }
    ],
    language: {
        search: '',
        searchPlaceholder: 'Titre, lieu, n°…',
        lengthMenu: 'Afficher _MENU_ par page',
        info: '_START_ – _END_ sur _TOTAL_',
        infoEmpty: '0 résultat',
        infoFiltered: '(filtré sur _MAX_)',
        zeroRecords: 'Aucun problème correspondant',
        paginate: {
            first: '«',
            last: '»',
            next: '›',
            previous: '‹'
        }
    }
});
