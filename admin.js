jQuery(document).ready(function($) {
    // Handle view email details
    $('.as-email-logger-view').on('click', function(e) {
        e.preventDefault();
        
        var emailId = $(this).data('id');
        
        $.post(ajaxurl, {
            action: 'as_email_logger_get_email_details',
            id: emailId,
            nonce: as_email_logger_ajax.nonce
        }, function(response) {
            $('#as-email-logger-modal-body').html(response);
            $('#as-email-logger-modal').show();
        });
    });
    
    // Close modal when close button is clicked
    $('.as-email-logger-close').on('click', function() {
        $('#as-email-logger-modal').hide();
    });
    
    // Close modal when clicking outside the modal content
    $(window).on('click', function(event) {
        if (event.target.id === 'as-email-logger-modal') {
            $('#as-email-logger-modal').hide();
        }
    });
});