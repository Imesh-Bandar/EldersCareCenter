$(function () {
    $('[value=withdraw]').on('click', () => confirm('Withdraw this available hour?'));
    $('#service').on('change', function () {
        location.assign('?page=book&service=' + encodeURIComponent(this.value));
    });
    $('#chosen')
        .prev()
        .find('select')
        .on('change', function () {
            $('#chosen').text(this.value ? this.selectedOptions[0].text : '');
        })
        .trigger('change');
    if (/^#visit-\d+$/.test(location.hash)) {
        $(location.hash).find('details').prop('open', true);
    }
});
