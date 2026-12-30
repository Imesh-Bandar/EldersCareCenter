$(function () {
    $.fx.off = matchMedia('(prefers-reduced-motion: reduce)').matches;
    $('.content').hide().fadeIn(180);
    $('#media-picker').on('change', function () {
        const src = this.selectedOptions[0]?.dataset.src;
        $('#preview').attr('src', src || null).prop('hidden', !src);
    }).trigger('change');
    $('.delete').on('submit', function () {
        if (this.dataset.type === 'pages') return confirm('Delete this page and all its content blocks? Shared images will be kept.');
        if (this.dataset.type) return confirm('Permanently delete this item?');
        return confirm('Permanently delete this record and its image?');
    });
    $('button[value=Cancelled],button[value=Declined]').on('click', function () {
        return confirm(this.textContent + '?');
    });
    $('#search,#filter').on('input change', function () {
        const term = $('#search').val().trim().toLowerCase(),
            status = $('#filter').val();
        let count = 0;
        $('tbody tr,article.visit').each(function () {
            const visible =
                (!status || this.dataset.status === status) &&
                $(this).clone().find('form').remove().end().text().toLowerCase().includes(term);
            if (visible) count++;
            $(this).toggle(visible);
        });
        $('#empty').prop('hidden', count > 0);
    });
    $('#search').trigger('input');
    $('[name=photo]').on('change', function () {
        const file = this.files[0];
        this.setCustomValidity(file && file.size > 2097152 ? 'Choose an image under 2 MB.' : '');
        if (file && this.reportValidity()) {
            const reader = new FileReader();
            reader.onload = () => $('#preview').attr('src', reader.result).prop('hidden', false);
            reader.readAsDataURL(file);
            $('[name=remove]').prop('checked', false);
        }
    });
    // The server validates qualifications again when the booking is saved.
    $('[name=service]')
        .on('change', function () {
            const service = this.value;
            let count = 0;
            $('[data-services]').each(function () {
                const match = !!service && this.dataset.services.split(',').includes(service);
                this.hidden = this.disabled = !match;
                if (!match) this.selected = false;
                else count++;
            });
            $('#availability').text(service ? count + ' matching hours' : 'Choose a service first');
        })
        .trigger('change');
});
