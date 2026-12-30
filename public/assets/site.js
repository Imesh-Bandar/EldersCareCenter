$(function () {
    $.fx.off = matchMedia('(prefers-reduced-motion: reduce)').matches;
    $('html').addClass('js');
    $('.hero > div, .panel, .page-intro > div, .contact > div')
        .css({ opacity: 0, top: 12, position: 'relative' })
        .animate({ opacity: 1, top: 0 }, 440);
    $('.card')
        .on('mouseenter focus', function () {
            $(this).stop().animate({ top: -6 }, 170);
        })
        .on('mouseleave blur', function () {
            $(this).stop().animate({ top: 0 }, 170);
        });

    const menu = $('.menu');
    const nav = $('#navigation');
    function toggleMenu(open) {
        menu.attr('aria-expanded', String(open)).text(
            open ? 'Close ×' : 'Menu ☰',
        );
        if (open)
            nav.stop(true, true).css('display', 'grid').hide().slideDown(200);
        else nav.stop(true, true).slideUp(160);
    }
    menu.on('click', () => toggleMenu(menu.attr('aria-expanded') !== 'true'));
    $(document).on('keydown', function (event) {
        if (event.key === 'Escape' && menu.attr('aria-expanded') === 'true') {
            toggleMenu(false);
            menu.trigger('focus');
        }
    });
    matchMedia('(max-width: 760px)').addEventListener('change', function () {
        nav.stop(true, true).removeAttr('style');
        menu.attr('aria-expanded', 'false').text('Menu ☰');
    });

    function filter(items, matches) {
        let count = 0;
        items.each(function () {
            const visible = matches($(this));
            if (visible) count++;
            $(this).stop(true, true).toggle(visible);
        });
        $('.no-results').prop('hidden', count !== 0);
    }

    $('#service-search,#faq-search').on('input', function () {
        const term = this.value.trim().toLowerCase();
        filter($('.offering, .questions details'), (item) =>
            item.text().toLowerCase().includes(term),
        );
    });

    const chips = $('.chips button');
    chips.on('click', function () {
        const service = this.dataset.filter;
        chips.attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        filter(
            $('.staff'),
            (item) =>
                !service ||
                item.attr('data-offers').split(',').includes(service),
        );
        $('.staff:visible').hide().fadeIn(210);
        $('[data-offer]').each(function () {
            $(this).toggle(!service || this.dataset.offer === service);
        });
    });
    const selected = new URLSearchParams(location.search).get('service');
    chips
        .filter(function () {
            return this.dataset.filter === selected;
        })
        .trigger('click');

    // Preserve native details semantics and keyboard activation while animating answers.
    $('.questions summary').on('click', function (event) {
        event.preventDefault();
        const details = this.parentElement;
        const answer = $(details).find('p').stop(true, true);
        if (details.open) {
            answer.slideUp(180, () => {
                details.open = false;
                answer.show();
            });
        } else {
            details.open = true;
            answer.hide().slideDown(220);
        }
    });
});
