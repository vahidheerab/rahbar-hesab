(function($) {
    'use strict';

    // Initialize when document is ready
    $(document).ready(function() {
        var isUpdating = false;
        
        // Use MutationObserver to detect when the media modal is opened
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length) {
                    // Check if the media modal was added
                    var mediaModal = document.querySelector('.media-modal');
                    if (mediaModal && !mediaModal.hasAttribute('data-where-image-used-initialized')) {
                        mediaModal.setAttribute('data-where-image-used-initialized', 'true');
                        
                        // Wait a bit for the attachment info to be loaded
                        setTimeout(function() {
                            if (!isUpdating) {
                                isUpdating = true;
                                witiu_addWhereImageUsedSection();
                                setTimeout(function() {
                                    isUpdating = false;
                                }, 1000);
                            }
                        }, 500);
                    }
                }
            });
        });
        
        // Start observing the document body for changes
        observer.observe(document.body, { childList: true, subtree: true });
        
        // Also try to add our section when the media frame is created
        $(document).on('click', '.insert-media, .add-media', function() {
            setTimeout(function() {
                if (!isUpdating) {
                    isUpdating = true;
                    witiu_addWhereImageUsedSection();
                    setTimeout(function() {
                        isUpdating = false;
                    }, 1000);
                }
            }, 1000);
        });
        
        // Listen for the WordPress media frame events
        $(document).on('click', '.attachment', function() {
            setTimeout(function() {
                if (!isUpdating) {
                    isUpdating = true;
                    witiu_addWhereImageUsedSection();
                    setTimeout(function() {
                        isUpdating = false;
                    }, 1000);
                }
            }, 100);
        });
    });
    
    // Function to add the "Where is it used" section
    function witiu_addWhereImageUsedSection() {
        // Wait for the attachment details to be loaded
        var checkExist = setInterval(function() {
            var $attachmentInfo = $('.attachment-info');
            if ($attachmentInfo.length) {
                clearInterval(checkExist);
                
                // Check if our section is already added
                if (!$('#where-image-used-section').length) {
                    // Create our custom section
                    var $whereImageUsedSection = $('<div id="where-image-used-section" class="where-image-used-section"></div>');
                    var $sectionTitle = $('<h3>Where is it used</h3>');
                    var $sectionContent = $('<div class="where-image-used-content">Loading...</div>');
                    
                    // Append elements
                    $whereImageUsedSection.append($sectionTitle);
                    $whereImageUsedSection.append($sectionContent);
                    
                    // Add to the attachment info sidebar
                    $attachmentInfo.append($whereImageUsedSection);
                }
                
                // Get the current attachment ID if available
                var attachmentId = getCurrentAttachmentId();
                if (attachmentId) {
                    updateWhereImageUsedSection(attachmentId);
                } else {
                    $('#where-image-used-section .where-image-used-content').html(
                        'ERROR: The Image ID isn\'t in the URL. Please refresh the media library page and re-open the image to see where it\'s used.'
                    );
                }
            }
        }, 100);
    }
    
    // Function to get the current attachment ID
    function getCurrentAttachmentId() {
        // Try multiple methods to get the attachment ID
        var attachmentId = null;
        
        // Method 1: From the attachment info data attribute
        var $attachmentInfo = $('.attachment-info');
        if ($attachmentInfo.length && $attachmentInfo.data('id')) {
            attachmentId = $attachmentInfo.data('id');
            return attachmentId;
        }
        
        // Method 2: From the URL
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('item')) {
            attachmentId = urlParams.get('item');
            return attachmentId;
        }
        
        // Method 3: From the selected attachment
        var $selectedAttachment = $('.attachment.selected');
        if ($selectedAttachment.length) {
            attachmentId = $selectedAttachment.attr('data-id');
            return attachmentId;
        }
        
        // Method 4: From the media frame
        if (window.wp && window.wp.media && window.wp.media.frame && window.wp.media.frame.state().get('selection')) {
            var selection = window.wp.media.frame.state().get('selection');
            if (selection.length) {
                attachmentId = selection.first().get('id');
                return attachmentId;
            }
        }
        
        return null;
    }
    
    // Function to update the "Where is it used" section
    function updateWhereImageUsedSection(attachmentId) {
        var $sectionContent = $('#where-image-used-section .where-image-used-content');
        $sectionContent.html('Loading...');
        
        // Make an AJAX request to get image usage data
        $.ajax({
            url: WITIU_where_image_used_vars.ajaxurl,
            type: 'POST',
            data: {
                action: 'where_image_used_get_usage',
                attachment_id: attachmentId,
                nonce: WITIU_where_image_used_vars.nonce
            },
            success: function(response) {
                if (response.success) {
                    if (response.data && response.data.length > 0) {
                        var html = '<ul class="where-image-used-list">';
                        $.each(response.data, function(index, item) {
                            html += '<li>' + item.title + ' ' + item.type + '</li>';
                        });
                        html += '</ul>';
                        $sectionContent.html(html);
                    } else {
                        $sectionContent.html('This image is not used anywhere on the site.');
                    }
                } else {
                    $sectionContent.html('Error loading usage data: ' + (response.data || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                $sectionContent.html('Error loading usage data. Please try refreshing the page.');
            },
            complete: function() {
                // Add any cleanup code here if needed
            }
        });
    }
    
})(jQuery); 