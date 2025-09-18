/**
 * Tag Categories Dropdown JavaScript
 * Handles dropdown interactions and AJAX functionality
 */
(function($) {
    'use strict';

    // Main dropdown class
    class TagCategoriesDropdown {
        constructor() {
            this.dropdowns = $('.tag-categories-dropdown');
            this.init();
        }

        init() {
            this.bindEvents();
            this.initializeAjaxHandlers();
        }

        bindEvents() {
            // Handle dropdown change events
            this.dropdowns.on('change', (e) => this.handleDropdownChange(e));
            
            // Add keyboard navigation support
            this.dropdowns.on('keydown', (e) => this.handleKeyboardNavigation(e));
        }

        handleDropdownChange(event) {
            const $dropdown = $(event.currentTarget);
            const selectedValue = $dropdown.val();
            
            if (selectedValue) {
                // Check if we should use AJAX or direct navigation
                if ($dropdown.data('ajax') === 'true') {
                    this.loadCategoryContent(selectedValue);
                } else {
                    // Direct navigation to category page
                    window.location.href = selectedValue;
                }
            }
        }

        handleKeyboardNavigation(event) {
            const $dropdown = $(event.currentTarget);
            
            // Handle keyboard events for accessibility
            switch(event.keyCode) {
                case 13: // Enter
                    this.handleDropdownChange(event);
                    break;
                case 27: // Escape
                    $dropdown.blur();
                    break;
            }
        }

        initializeAjaxHandlers() {
            // Initialize AJAX functionality if enabled
            this.dropdowns.each((index, element) => {
                const $element = $(element);
                if ($element.data('ajax') === 'true') {
                    this.setupAjaxDropdown($element);
                }
            });
        }

        setupAjaxDropdown($dropdown) {
            // Add loading state handling
            $dropdown.on('loadstart', () => this.showLoading($dropdown));
            $dropdown.on('loadend', () => this.hideLoading($dropdown));
        }

        loadCategoryContent(categoryId) {
            const $dropdown = this.dropdowns.filter(':focus');
            const targetContainer = $dropdown.data('target');
            
            if (!targetContainer) return;

            $dropdown.trigger('loadstart');

            // Make AJAX request
            $.ajax({
                url: tcd_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'load_category_content',
                    category_id: categoryId,
                    nonce: tcd_ajax.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $(targetContainer).html(response.data.content);
                        this.updateUrl(response.data.url);
                    } else {
                        this.handleError(response.data.message);
                    }
                },
                error: (xhr, status, error) => {
                    this.handleError(error);
                },
                complete: () => {
                    $dropdown.trigger('loadend');
                }
            });
        }

        showLoading($dropdown) {
            $dropdown.addClass('loading');
            $dropdown.prop('disabled', true);
        }

        hideLoading($dropdown) {
            $dropdown.removeClass('loading');
            $dropdown.prop('disabled', false);
        }

        updateUrl(url) {
            if (window.history && window.history.pushState) {
                window.history.pushState({}, '', url);
            }
        }

        handleError(message) {
            console.error('Tag Categories Dropdown Error:', message);
            // You can implement custom error handling here
        }
    }

    // Initialize when document is ready
    $(document).ready(() => {
        window.tagCategoriesDropdown = new TagCategoriesDropdown();
    });

})(jQuery);