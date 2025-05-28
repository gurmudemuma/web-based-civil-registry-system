/**
 * Modal Fix Script
 *
 * This script fixes issues with Bootstrap modals not displaying properly
 * or not opening when their trigger buttons are clicked.
 */

$(document).ready(function() {
    console.log('Modal fix script loaded');

    // Initialize all modals
    $('.modal').modal({
        show: false,
        backdrop: 'static'
    });

    // Fix for modal buttons
    $('[data-toggle="modal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    // Fix for Add User button
    $('.btn[data-target="#addUserModal"]').on('click', function(e) {
        e.preventDefault();
        $('#addUserModal').modal('show');
    });

    // Fix for Edit, Reset Password, and Delete User buttons
    $('.btn[data-target^="#editUserModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    $('.btn[data-target^="#resetPasswordModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    $('.btn[data-target^="#deleteUserModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    // Fix for Add Kebele button
    $('.btn[data-target="#addKebeleModal"]').on('click', function(e) {
        e.preventDefault();
        $('#addKebeleModal').modal('show');
    });

    // Fix for Edit and Delete Kebele buttons
    $('.btn[data-target^="#editKebeleModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    $('.btn[data-target^="#deleteKebeleModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    // Fix for Add Resident button
    $('.btn[data-target="#addResidentModal"]').on('click', function(e) {
        e.preventDefault();
        $('#addResidentModal').modal('show');
    });

    // Fix for Edit and Delete Resident buttons
    $('.btn[data-target^="#editResidentModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    $('.btn[data-target^="#deleteResidentModal"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $(target).modal('show');
    });

    // Fix for town delete confirmation
    $('.btn-danger[onclick]').on('click', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');

        if (confirm('Are you sure you want to delete this town?')) {
            window.location.href = href;
        }
    });

    console.log('Modal fix script completed');
});
