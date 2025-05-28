/**
 * Dropdown Fix Script
 *
 * This script fixes issues with Bootstrap dropdowns not displaying properly
 * or being cut off by parent containers.
 */

$(document).ready(function() {
    console.log('Dropdown fix script loaded');

    // Initialize all dropdowns
    if (typeof $.fn.dropdown !== 'undefined') {
        $('.dropdown-toggle').dropdown();
    } else {
        console.error('Bootstrap dropdown plugin not loaded!');
    }

    // Fix for modal buttons
    $('[data-toggle="modal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    // Fix for hover functionality on desktop
    if (window.innerWidth >= 992) {
        $('.navbar .dropdown').hover(
            function() {
                $(this).addClass('show');
                $(this).find('.dropdown-menu').addClass('show');
            },
            function() {
                $(this).removeClass('show');
                $(this).find('.dropdown-menu').removeClass('show');
            }
        );
    }

    // Ensure dropdowns extend beyond header
    $('.navbar').css('overflow', 'visible');
    $('.navbar-collapse').css('overflow', 'visible');
    $('body').css('overflow-x', 'visible');

    // Fix dropdown positioning
    $('.dropdown').css('position', 'relative');
    $('.dropdown-menu').css({
        'position': 'absolute',
        'top': '100%',
        'z-index': '1031',
        'min-width': '250px',
        'max-height': 'none',
        'overflow': 'visible'
    });

    console.log('Dropdown fix script completed');
});
