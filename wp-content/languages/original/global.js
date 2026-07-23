jQuery(function ($) {
    $(".meter > span").each(function () {
        $(this)
            .data("origWidth", $(this).width())
            .width(0)
            .animate({
                width: $(this).data("origWidth")
            }, 1200);
    });

    $(".wp-core-ui").remove();

});

jQuery(function ($) {
    var upperLimit = 100;
    var scrollElem = $('a#scroll-to-top');
    var scrollSpeed = 600;
    var scrollStyle = 'swing';
    scrollElem.hide();
    $(window).scroll(function () {
        var scrollTop = $(document).scrollTop();
        if (scrollTop > upperLimit) {
            $(scrollElem).stop().fadeTo(300, 1);
        } else {
            $(scrollElem).stop().fadeTo(300, 0);
        }
    });

    $(scrollElem).click(function () {
        $('html, body').animate({scrollTop: 0}, scrollSpeed, scrollStyle);
        return false;
    });

    $('.site-navigation a[href*="#"]:not([href="#"]):not([href^="#tab"])').click(function () {
        if (location.pathname.replace(/^\//, '') == this.pathname.replace(/^\//, '')
            || location.hostname == this.hostname) {

            var target = $(this.hash),
                headerHeight = $(".primary-header").height() + 5; // Get fixed header height

            target = target.length ? target : $('[name=' + this.hash.slice(1) + ']');

            if (target.length) {
                $('html,body').animate({scrollTop: target.offset().top}, scrollSpeed, scrollStyle);
                return false;
            }
        }
    });
});


jQuery.fn.outerHTML = function (t) {
    return t ? this.before(t).remove() : jQuery("<p>").append(this.eq(0).clone()).html()
}, jQuery.extend({
    stripTags: function (t) {
        return t ? t.replace(/(<([^>]+)>)/gi, "") : ""
    }
}),
    function (t) {

        t(function () {
            var e = t("#categories_navigation"),
                i = "click" == e.data("action") ? "click" : "mouseenter mouseleave",
                a = t("#categories_navigation_toggle");
            "click" == i && e.find("> ul > li:first-child").addClass("active"), a.on(i, function (a) {
                "click" == i && a.preventDefault(), t(this).toggleClass("opened"), e.toggleClass("opened")
            }), "click" == i && t(document).mouseup(function (t) {
                a.is(t.target) || e.is(t.target) || 0 !== e.has(t.target).length || !e.hasClass("opened") || (e.removeClass("opened"), a.removeClass("opened"))
            }), e.find(" > ul > li > a").on(i, function (a) {
                "click" == i && a.preventDefault();
                var n = t(this).parent(),
                    s = n.find(" > ul");
                t(" > ul > li > ul", e).css({
                    visibility: "hidden",
                    opacity: "0"
                }), s.css({
                    visibility: "visible",
                    opacity: "1"
                }), "click" == i && (t(" > ul > li", e).removeClass("active"), n.addClass("active"))
            })
        })
    }(jQuery);


(function ($) {
    'use strict';

    jQuery(document).ready(function ($) {

        // profile notif
        $(document).on('click', '.herowp-notif-row', function (event) {
            event.preventDefault();
            $(this).parent().toggleClass('active');
            $(this).next('.herowp-notif-content').slideToggle(300);
        });

        $(document).on('click', 'ul.wcdlar_download_list li a.title', function (event) {
            event.preventDefault();
            $(this).parent().toggleClass('active');
            $(this).next('.sub_items').slideToggle(300);
        });

    });
})(jQuery);


(function ($) {
    'use strict';

    jQuery(document).ready(function ($) {

        $(document).on('click', 'h5.course-section-title.cursor-pointer', function (event) {
            event.preventDefault();
            $(this).parent().toggleClass('active');
            $(this).next('.panel-group').slideToggle(300);
        });

        $(document).on('click', '.course-section-title-elementory.cursor-pointer', function (event) {
            event.preventDefault();
            $(this).parent().toggleClass('active');
            $(this).next('.panel-group').slideToggle(300);
        });

    });
})(jQuery);

var cdbTheme = cdbTheme || {};

;(function ($, window, undefined) {

    "use strict";

    $(document).ready(function () {

        // Define global vars
        cdbTheme.$body = $("body");
        cdbTheme.$window = $(window);
        //cdbTheme.$header = $('.site-header');


        // // Sticky Header
        // function setupFixedHeader() {


        //     // Initialize sticky menu
        //     var $watcherElement = cdbTheme.$header.find('.site-header-inner');

        //     var watcher = window.scrollMonitor.create($watcherElement.get(0), {top: cdbTheme.$body.hasClass('admin-bar2') ? 0 : 0}),
        //         $spacer = null,
        //         headerHeight = cdbTheme.$header.outerHeight(),
        //         minWidth = 100;

        //     $spacer = cdbTheme.$header.prev();

        //     $spacer.height(headerHeight);

        //     watcher.lock();

        //     watcher.partiallyExitViewport(function () {

        //         if (minWidth > $(window).width()) {
        //             return;
        //         }

        //         cdbTheme.$header.addClass('fixed-active');
        //         $spacer.removeClass('hidden');
        //     });

        //     watcher.fullyEnterViewport(function () {

        //         if (minWidth > $(window).width()) {
        //             return;
        //         }

        //         cdbTheme.$header.removeClass('fixed-active');
        //         $spacer.addClass('hidden');

        //     });

        // }

        // if (cdbTheme.$header.hasClass('cdb-header-fixed')) {
        //     setupFixedHeader();
        //     cdbTheme.$body.addClass('fixed-body');
        // }
    });
})(jQuery, window);

var herowpTheme;

(function ($) {
    'use strict';

    herowpTheme = (function () {

        var body = $('body');

        return {

            init: function () {
                this.herowp_preloader();
                this.header_search();
                this.dropdwon_arrow();
                this.dropdwon_arrow_mobile();
                this.dropdwon_arrow_sidebar();
                this.back_to_top();
                this.off_canvas_navigation();
                this.study_mode();
                this.modal_login_form();
                this.modal_advice_form();
                this.select_to_select2();
                this.courses_layout_switch();
                this.header_mini_cart();
                this.sticky_sidebar();
                this.portfolioFilter();
                this.FeaturesCarousel();
                this.ProductCarpusel();
                this.BlogCarousel();
                this.coursePanel();
                this.countDownTimer();
                this.megamenupostion();
                this.log_reg();
                this.box_download();
            },

            BlogCarousel: function (){
                var carousel = jQuery('.blog-posts-holder .owl-carousel');
                if (carousel.length) {

                    carousel.each(function () {
                        var owl = jQuery(this),
                            autoplay = owl.data('autoplay'),
                            pagination = owl.data('pagination') ? owl.data('pagination') : false,
                            navigation = owl.data('navigation') ? owl.data('navigation') : false,
                            loop = owl.data('loop'),
                            slide_items = owl.data('slider-items');

                        owl.owlCarousel({
                            items: slide_items,
                            responsive: {
                                979: {
                                    items: slide_items
                                },
                                768: {
                                    items: 2
                                },
                                479: {
                                    items: 1
                                },
                                0: {
                                    items: 1
                                }
                            },
                            dots: pagination,
                            nav: navigation,
                            autoplay: autoplay,
                            autoheight: true,
                            navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
                            rtl: true,
                            loop: loop,

                        });
                    });

                }
            },

            /**
             * Preloader Page
             */
            herowp_preloader: function () {
                var $preload = $('.herowp-preloader');
                var is_user = false;
                if ($('body').hasClass('logged-in')) {
                    is_user = true;
                }

                if (is_user || (top === self)) {
                    // if logined and not in a iframe.
                    if ($preload.length > 0) {
                        $preload.fadeOut(600, function () {
                            $preload.remove();
                        });
                    }
                }
            },

            /**
             * Header Search
             */
            header_search: function () {
                var searchInput = $('.site-header .search-input'),
                    searchOpener = $('.top-bar-search .search-form-opener'),
                    searchOpenerIcon = searchOpener.find('i');

                $(document).on("click", ".search-form-opener, .search-capture-click", function (ev) {
                    ev.preventDefault();

                    if (body.hasClass('search-active')) {

                        body.removeClass('search-active');


                    } else {

                        body.addClass('search-active');
                        setTimeout(function () {
                            searchInput.focus();
                        }, 700);
                    }

                });

            },

            /**
             * Main Navigation DropDown Ancestor
             */
            dropdwon_arrow: function () {
                $('.herowp-navigation > ul > li.menu-item-has-children').each(function () {
                    $(this).find('> a').append('<i class="fa fa-angle-down"></i>');
                });
            },

            /**
             * Mobile Navigation DropDown
             */

            dropdwon_arrow_mobile: function () {
                $(".off-canvas-navigation ul.sub-menu").before("<i class='sub-menu-arrow fa fa-angle-left'></a>");
                $(".off-canvas-navigation .sub-menu-arrow").click(function () {
                    if ($(this).hasClass("fa-angle-left")) {
                        $(this).next("ul.sub-menu").show(500);
                        $(this).removeClass("fa-angle-left").addClass("fa-angle-down");
                    } else {
                        $(this).next("ul.sub-menu").hide(500);
                        $(this).removeClass("fa-angle-down").addClass("fa-angle-left");
                    }
                });

            },


            dropdwon_arrow_sidebar: function () {

                $(".sidebar-widgets-wrapper .widget_nav_menu ul>li").click(function () {
                    if ($(this).hasClass("menu-item-has-children")) {
                        $(this).toggleClass("opened");
                    }
                });
            },


            /**
             * Back to top
             */
            back_to_top: function () {
                var back_to_top = $('#back-to-top');

                $(window).scroll(function () {
                    if ($(this).scrollTop() > 100) {
                        back_to_top.addClass('visible');
                    } else {
                        back_to_top.removeClass('visible');
                    }
                });

                back_to_top.on('click', function (ev) {
                    ev.preventDefault();

                    $('html,body').animate({scrollTop: '0px'}, 800);
                })
            },

            /**
             * Off Canvas Navigation
             */
            off_canvas_navigation: function () {

                $('.mobile-nav-toggle').on('click', function (ev) {
                    ev.preventDefault();

                    body.toggleClass('off-canvas-open');
                });

                $('.off-canvas-overlay').on('click', function (ev) {
                    ev.preventDefault();

                    body.removeClass('off-canvas-open');
                });

            },


            /**
             * Study Mode Btn
             */
            study_mode: function () {

                var course_content = $('.product-single-main');
                var course_side = $('.product-single-aside');
                $('.study-mode-btn').on('click', function (ev) {

                    course_content.toggleClass('full-width-course');
                    course_side.toggleClass('hide-sidebar-course');
                });

            },


            /**
             * Login Form Modal
             */
            modal_login_form: function () {

                $('.register-modal-opener').on('click', function (e) {
                    e.preventDefault();
                    body.toggleClass('modal-login-open');
                });

                $('.login-form-overlay, .login-form-modal-box .close').on('click', function (e) {
                    e.preventDefault();
                    body.removeClass('modal-login-open')
                });

            },

            /**
             * Advice Form Modal
             */
            modal_advice_form: function () {

                $('.advice-modal-opener').on('click', function (e) {
                    e.preventDefault();
                    body.toggleClass('modal-advice-open');
                });

                $('.advice-form-overlay, .advice-modal-content .close').on('click', function (e) {
                    e.preventDefault();
                    body.removeClass('modal-advice-open')
                });

            },

            /**
             * Transform Select to Select2
             */
            select_to_select2: function () {
          /*       $('select').select2({
                    width: '100%',
                }) */
            },

            /**
             * Courses Layout Swtich
             */
            courses_layout_switch: function () {
                var grid_class = 'grid-view',
                    list_class = 'list-view';

                var listSwitcher = function () {
                    var switcher_active = 'active';

                    $('.switcher-view-grid').on('click', function (ev) {
                        switchToGrid();
                        ev.preventDefault();
                    });

                    $('.switcher-view-list').on('click', function (ev) {
                        switchToList();
                        ev.preventDefault();
                    });

                    function switchToList() {
                        $('.switcher-view-list').addClass(switcher_active);
                        $('.switcher-view-grid').removeClass(switcher_active);
                        $('.products').fadeOut(300, function () {
                            $(this).removeClass(grid_class).addClass(list_class).fadeIn(300);
                        });
                    }

                    function switchToGrid() {
                        $('.switcher-view-grid').addClass(switcher_active);
                        $('.switcher-view-list').removeClass(switcher_active);
                        $('.products').fadeOut(300, function () {
                            $(this).removeClass(list_class).addClass(grid_class).fadeIn(300);
                        });
                    }

                };

                listSwitcher();

            },

            /**
             * Header Mini Cart
             */
            header_mini_cart: function () {
                var miniCartOpener = $('.mini-cart-opener');

                miniCartOpener.on('click', function (ev) {

                    ev.preventDefault();

                    $('.dropdown-cart').toggleClass('visible');

                    if ($('.dropdown-cart').hasClass('visible')) {
                        setTimeout(function () {
                            $(document).on('click', closeMiniCartClickOutSide);
                        }, 1);
                    } else {
                        $(document).off('click', closeMiniCartClickOutSide);
                    }
                });

                var closeMiniCartClickOutSide = function (ev) {
                    if (!$(ev.target).closest($('.dropdown-cart')).length) {
                        $('.dropdown-cart').removeClass('visible');
                        $(document).off('click', closeMiniCartClickOutSide);
                    }
                }

            },

            /**
             * Sticky Sidebar
             */
            sticky_sidebar: function () {

                var offsetTop = 30;
                var headerstick = 50;


                if ($("body.fixed-body").length) {
                    offsetTop += headerstick + $("#wpadminbar").outerHeight();
                }


                if ($('.sticky-sidebar').length > 0) {
                    $(".sticky-sidebar").theiaStickySidebar({
                        "containerSelector": "",
                        "additionalMarginTop": offsetTop,
                        "additionalMarginBottom": "0",
                        "updateSidebarHeight": false,
                        "minWidth": "768",
                        "sidebarBehavior": "modern"
                    });
                }

            },


            /**
             * Portfolio Filter
             */
            portfolioFilter: function () {

                $('.portfolio-controls .control').on('click', function (ev) {
                    ev.preventDefault();
                });

                if ($('.portfolio-holder').length) {
                    var mixer = mixitup('.portfolio-holder', {
                        selectors: {
                            "target": '.portfolio-entry'
                        },
                        animation: {
                            "duration": 250,
                            "nudge": true,
                            "reverseOut": false,
                            "effects": "fade stagger(100ms)"
                        }
                    });
                }
            },


            ProductCarpusel: function(){
                var carousel = jQuery('.courses-holder .owl-carousel');
                if (carousel.length) {

                    carousel.each(function () {
                        var owl = jQuery(this),
                            autoplay = owl.data('autoplay'),
                            pagination = owl.data('pagination') ? owl.data('pagination') : false,
                            navigation = owl.data('navigation') ? owl.data('navigation') : false,
                            loop = owl.data('loop'),
                            slide_items = owl.data('slider-items');

                        owl.owlCarousel({
                            items: slide_items,
                            margin: 0,
                            responsive: {
                                979: {
                                    items: slide_items
                                },
                                768: {
                                    items: 2
                                },
                                479: {
                                    items: 1
                                },
                                0: {
                                    items: 1
                                }
                            },
                            dots: pagination,
                            nav: navigation,
                            autoplay: autoplay,
                            autoheight: true,
                            navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
                            rtl: true,
                            loop: loop,
                        });
                    });

                }
            },

            FeaturesCarousel:  function () {
                var carousel = $('.features-file-wrapper .owl-carousel');
                if (carousel.length) {

                    carousel.each(function () {

                        var owl = $(this);

                        owl.owlCarousel({
                            items: 6,
                            responsive: {
                                200: {
                                    items: 1
                                },
                                400: {
                                    items: 2
                                },
                                900: {
                                    items: 6
                                }
                            },
                            dots: false,
                            nav: false,
                            rtl: true,
                            autoheight: true,
                            autoplay: false,
                            navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
                            loop: false,
                        });

                    });
                }
            },

            /**
             * Course Panel Toggle
             */
            coursePanel: function () {
                var acc = document.getElementsByClassName("course-panel-heading");
                var i;

                for (i = 0; i < acc.length; i++) {
                    acc[i].addEventListener("click", function () {
                        this.classList.toggle("active");
                        var panel = this.nextElementSibling;
                        if (panel.style.maxHeight) {
                            panel.style.maxHeight = null;
                        } else {
                            panel.style.maxHeight = panel.scrollHeight + "px";
                        }
                    });
                }
            },

            /**
             * Count Down Timer
             */
            countDownTimer: function () {
                $('.countdown-item').each(function () {
                    $(this).countdown($(this).data('date'), function (event) {
                        $(this).html(event.strftime(''
                            + '<div class="countdown-col"><span class="countdown-unit countdown-days"><span class="number">%-D </span><span class="text">' + herowp_options.countdown_days + '</span></span></div> '
                            + '<div class="countdown-col"><span class="countdown-unit countdown-hours"><span class="number">%H </span><span class="text">' + herowp_options.countdown_hours + '</span></span></div> '
                            + '<div class="countdown-col"><span class="countdown-unit countdown-min"><span class="number">%M </span><span class="text">' + herowp_options.countdown_mins + '</span></span></div> '
                            + '<div class="countdown-col"><span class="countdown-unit countdown-sec"><span class="number">%S </span><span class="text">' + herowp_options.countdown_sec + '</span></span></div>'));
                    });
                })
            },


            /**
             * Megamenu Position
             */
            megamenupostion: function () {

                //*******************************************************************
                //* Megamenu windows exist
                //*******************************************************************/

                // position mega menu correctly
                jQuery.fn.herowpposition_megamenu = function (variables) {

                    // top header headnling
                    var reference_elem = '';
                    reference_elem = jQuery(this).parent('.herowp-navigation');

                    if (jQuery(this).parent('.herowp-navigation').length) {

                        var main_nav_container = reference_elem,
                            main_nav_container_position = main_nav_container.offset(),
                            main_nav_container_width = main_nav_container.width(),
                            main_nav_container_left_edge = main_nav_container_position.left,
                            main_nav_container_right_edge = main_nav_container_left_edge + main_nav_container_width;

                        if (!jQuery('body.rtl').length) {
                            return this.each(function () {


                            });

                        } else {
                            return this.each(function () {

                                jQuery(this).children('li').each(function () {
                                    var li_item = jQuery(this),
                                        li_item_position = li_item.offset(),
                                        megamenu_wrapper = li_item.find('.herowp-megamenu-wrapper'),
                                        megamenu_wrapper_width = megamenu_wrapper.outerWidth(),
                                        megamenu_wrapper_position = 0;

                                    // check if there is a megamenu
                                    if (megamenu_wrapper.length) {
                                        megamenu_wrapper.removeAttr('style');

                                        // reset the megmenu width after resizing the menu
                                        megamenu_wrapper_width = megamenu_wrapper.outerWidth();

                                        if (li_item_position.left + megamenu_wrapper_width > main_nav_container_right_edge) {
                                            megamenu_wrapper_position = -1 * (li_item_position.left - (main_nav_container_right_edge - megamenu_wrapper_width));

                                            megamenu_wrapper.css('left', megamenu_wrapper_position);
                                        }
                                    }
                                });
                                jQuery(this).children('li').each(function () {
                                    var li_item = jQuery(this),
                                        li_item_position = li_item.offset(),
                                        li_item_right_edge = li_item_position.left + li_item.outerWidth(),
                                        megamenu_wrapper = li_item.find('.herowp-megamenu-wrapper'),
                                        megamenu_wrapper_width = megamenu_wrapper.outerWidth(),
                                        megamenu_wrapper_position = 0;

                                    // check if there is a megamenu
                                    if (megamenu_wrapper.length) {
                                        megamenu_wrapper.removeAttr('style');

                                        // set megamenu max width
                                        var reference_herowp_row;

                                        if (jQuery('.herowp-secondary-main-menu').length) {
                                            reference_herowp_row = jQuery('.herowp-header-wrapper .herowp-secondary-main-menu .herowp-row');
                                        } else {
                                            reference_herowp_row = jQuery('.herowp-header-wrapper .herowp-row');
                                        }

                                        if (megamenu_wrapper.hasClass('col-span-12') && (reference_herowp_row.width() < megamenu_wrapper.data('maxwidth'))) {
                                            megamenu_wrapper.css('width', reference_herowp_row.width());
                                        } else {
                                            megamenu_wrapper.removeAttr('style');
                                        }

                                        if (li_item_right_edge - megamenu_wrapper_width < main_nav_container_left_edge) {

                                            megamenu_wrapper_position = -1 * (megamenu_wrapper_width - (li_item_right_edge - main_nav_container_left_edge));

                                            megamenu_wrapper.css('left', megamenu_wrapper_position);
                                        }
                                    }
                                });
                            });
                        }
                    }
                };


            },

            /**
             * Login Register Froms
             */
            log_reg: function () {

                $(".login-btn").click(function () {
                    $(".stu-reg").show();
                    $(".stu-login").hide();
                });

                $(".reg-btn").click(function () {
                    $(".stu-login").show();
                    $(".stu-reg").hide();
                });

            },


            /**
             * Shwo Box Download
             */
            box_download: function () {

                $('.box_download span').on('click', function () {
                    $('.box_download .box_content').slideToggle(400);
                });

                $('a.link-not').on('click', function () {
                    $('.collapse').slideToggle(400);
                });

            },
        }
    }());

})(jQuery);

jQuery(document).ready(function ($) {

    $('.video-button a').click(function (event) {
        event.preventDefault();
        var post_id = $(this).attr('data-post-id');
        var url = $(this).attr('href');

        $('.video_popup_wrrapper').fadeIn();
        $('body').find('.video_popup_wrrapper .video_popup_inner').html('<div class="spinner"> <div class="double-bounce1"></div> <div class="double-bounce2"></div></div>');

        $.ajax({
            type: 'post',
            url: woocommerce_params['ajax_url'],
            data: {'action': 'get_video_ajax', 'post_id': post_id, 'url': url},

            success: function (response) {
                $('body').find('.video_popup_wrrapper .video_popup_inner').html('<video controls="" autoplay="" name="media"><source src="' + response + '" type="video/mp4"></video>');
                $('.video_popup_wrrapper').fadeIn();
            }


        });
    });
    $('.video_popup_overlay').click(function (event) {
        $('.video_popup_wrrapper').fadeOut();
        $('body').find('.video_popup_wrrapper .video_popup_inner video').remove();
    });
});


jQuery(document).ready(function ($) {

    $('.panel-heading-right a.preview-button').click(function (event) {
        event.preventDefault();
        var post_id = $(this).attr('data-lesson-id');
        var url = $(this).attr('href');

        $('.video_popup_wrrapper').fadeIn();
        $('body').find('.video_popup_wrrapper .video_popup_inner').html('<div class="spinner"> <div class="double-bounce1"></div> <div class="double-bounce2"></div></div>');

        $.ajax({
            type: 'post',
            url: woocommerce_params['ajax_url'],
            data: {'action': 'get_lesson_video_ajax', 'post_id': post_id, 'url': url},

            success: function (response) {
                $('body').find('.video_popup_wrrapper .video_popup_inner').html('<video controls="" autoplay="" name="media"><source src="' + response + '" type="video/mp4"></video>');
                $('.video_popup_wrrapper').fadeIn();
            }


        });
    });
    $('.video_popup_overlay').click(function (event) {
        $('.video_popup_wrrapper').fadeOut();
        $('body').find('.video_popup_wrrapper .video_popup_inner video').remove();
    });
});

jQuery(document).ready(function ($) {

    $('a.herowp-testimonial-video').click(function (event) {
        event.preventDefault();
        var post_id = $(this).attr('data-lesson-id');
        var url = $(this).attr('href');

        $('.video_popup_wrrapper').fadeIn();
        $('body').find('.video_popup_wrrapper .video_popup_inner').html('<div class="spinner"> <div class="double-bounce1"></div> <div class="double-bounce2"></div></div>');

        $.ajax({
            type: 'post',
            url: woocommerce_params['ajax_url'],
            data: {'action': 'get_lesson_video_ajax', 'post_id': post_id, 'url': url},

            success: function (response) {
                $('body').find('.video_popup_wrrapper .video_popup_inner').html('<video controls="" autoplay="" name="media"><source src="' + response + '" type="video/mp4"></video>');
                $('.video_popup_wrrapper').fadeIn();
            }


        });
    });
    $('.video_popup_overlay').click(function (event) {
        $('.video_popup_wrrapper').fadeOut();
        $('body').find('.video_popup_wrrapper .video_popup_inner video').remove();
    });
});


jQuery(document).ready(function ($) {
    herowpTheme.init();

    //divider shape require
    window.isInViewport = function (elem) {
        var bounding = elem.getBoundingClientRect();
        return (
            bounding.top >= -10 &&
            bounding.bottom <= (window.innerHeight || document.documentElement.clientHeight) + 10
        );
    };

    $('.close-notification').click(function () {
        if ($(this).data('cookie')){
            setCookie('notification-bar' , 'true' , 1)
        }
        $('.notification-bar').hide();
    });
    $('.header-menu-opener').click(function () {
        $('.header-tow-menu').toggleClass('active');
        $(this).toggleClass('active');
    });

    // AJAX Search
    $(document).mouseup(function (e) {

        var searchresuls = $(".sidebar-search");

        // if the target of the click isn't the container nor a descendant of the container
        if (!searchresuls.is(e.target) && searchresuls.has(e.target).length === 0) {
            $("#herowp-data-fetch").hide();
        }
    });


    // show meta product file sticky after scroll
    if($('.product-file-sticky-meta').length){

        $(window).scroll(function () {
            if ($(this).scrollTop() > 800) {
                $('.product-file-sticky-meta').addClass('active');
                if ($('.fixed-contact-button').length) {
                    $('.fixed-contact-button').css({"visibility": "hidden" , "opacity" : "0"});
                }
            } else {
                $('.product-file-sticky-meta').removeClass('active');
                if ($('.fixed-contact-button').length) {
                    $('.fixed-contact-button').css({"visibility": "visible" , "opacity" : "1"});
                }
            }
        });
    }



    // Download
    if ($('.herowp-filter-product-items').length) {
        $('.herowp-filter-product ul li').on("click", function () {
            $(".herowp-filter-product ul li").removeClass("select-cate");
            $(this).addClass("select-cate");
        });
    }

    //animation search
    setTimeout(function(){
        var elmOverlay = $('.shape-overlays')[0];
        var overlay = new ShapeOverlays(elmOverlay);
        $('.emperor-search-btn').on('click', function(e){
            e.preventDefault();
            if(overlay){
                if (overlay.isAnimating) {
                    return false;
                }
                overlay.toggle();
                $('.emperor-overlay-item').toggleClass('is-opened');
            }
            $('.emperor-search-input').focus();
            return false;
        });
        $('.emperor-search-close').on('click', function(e){
            e.preventDefault();
            if(overlay){
                if (overlay.isAnimating) {
                    return false;
                }
                overlay.toggle();
                $('.emperor-overlay-item').toggleClass('is-opened');
            }
            return false;
        });
        $(document).keyup(function(e) {
            if(overlay&&overlay.isOpened){
                if (e.keyCode === 27) $('.emperor-search-close').click();   // esc
            }
        });
    }, 0);

    // product icon tooltip
    Tipped.create('.product-icon-item-holder', function(element) {
        return "<img src=' " +  $(element).data('cover') + "'/>" +
            "<p class='product-icon-tooltip-title'>" + $(element).data('title') + "</p>" +
            "<div class='' style='text-align: left'>" + "<span style='font-size:25px; font-weight: 700;'>" + $(element).data('price') + "<span style='font-size: 12px; margin-right: 5px;'>تومان</span></span>" + "</div>"
            ;
    });

    // course sticky
    $(window).scroll(function(){
        if(document.documentElement.scrollTop > 500){
            $('.course-sticky').addClass('active');
        }else{
            $('.course-sticky').removeClass('active');
        };
    });
});

function setCookie(cname, cvalue, exdays) {
    var d = new Date();
    d.setTime(d.getTime() + (exdays*24*60*60*1000));
    var expires = "expires="+ d.toUTCString();
    document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
}

const ease = {
    exponentialIn: (t) => {
        return t == 0.0 ? t : Math.pow(2.0, 10.0 * (t - 1.0));
    },
    exponentialOut: (t) => {
        return t == 1.0 ? t : 1.0 - Math.pow(2.0, -10.0 * t);
    },
    exponentialInOut: (t) => {
        return t == 0.0 || t == 1.0
            ? t
            : t < 0.5
                ? +0.5 * Math.pow(2.0, (20.0 * t) - 10.0)
                : -0.5 * Math.pow(2.0, 10.0 - (t * 20.0)) + 1.0;
    },
    sineOut: (t) => {
        const HALF_PI = 1.5707963267948966;
        return Math.sin(t * HALF_PI);
    },
    circularInOut: (t) => {
        return t < 0.5
            ? 0.5 * (1.0 - Math.sqrt(1.0 - 4.0 * t * t))
            : 0.5 * (Math.sqrt((3.0 - 2.0 * t) * (2.0 * t - 1.0)) + 1.0);
    },
    cubicIn: (t) => {
        return t * t * t;
    },
    cubicOut: (t) => {
        const f = t - 1.0;
        return f * f * f + 1.0;
    },
    cubicInOut: (t) => {
        return t < 0.5
            ? 4.0 * t * t * t
            : 0.5 * Math.pow(2.0 * t - 2.0, 3.0) + 1.0;
    },
    quadraticOut: (t) => {
        return -t * (t - 2.0);
    },
    quarticOut: (t) => {
        return Math.pow(t - 1.0, 3.0) * (1.0 - t) + 1.0;
    },
};

class dividerShapes {
    constructor(elm) {
        this.elm = elm;
        this.path = elm.querySelectorAll('path');
        this.numPoints = 3;
        this.speed = 0.4;
        this.paths = [];
        this.pointsDir = [];
        this.pathsDir = [];
        this.min = 20;
        this.max = 80;
    }
    initPoints() {
        for (var i = 0; i < this.path.length; i++) {
            let points = [];
            let pointsDir = [];
            var rand = this.getRndInteger(this.min+1, this.max-1);
            const range = Math.random() * Math.PI * 2;
            for (var j = 0; j < this.numPoints; j++) {
                pointsDir[j] = this.getRndInteger(0, 1);

                const radian = (j / (this.numPoints - 1)) * Math.PI * 2;
                points[j] = ((Math.sin(radian + range) + 1) / 2)*100 ;

            }
            this.paths[i] = points;
            this.pathsDir[i] = pointsDir;
        }
        for (var j = 0; j < this.path.length; j++) {
            let str = '';
            str +=  `M 0 ${this.paths[j][0]} `;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${cp} ${this.paths[j][i]} ${cp} ${this.paths[j][i + 1]} ${p} ${this.paths[j][i + 1]} `;
            }
            str += `V 100 H 0`;
            this.path[j].setAttribute('d', str);
        }
        // if(window.innerWidth>600){
        this.loop();
        // }
    }
    loop(){
        var self = this;
        setTimeout(function () {
            if(window.isInViewport(self.elm)){
                for (var j = 0; j < self.path.length; j++) {
                    for (var i = 0; i < self.numPoints; i++) {
                        var teta = self.getRndInteger(0, 40)/100; ;
                        if(self.pathsDir[j][i]>0){
                            self.paths[j][i]+= Math.abs(Math.sin( ((self.paths[j][i]-self.min)/(self.max-self.min))*Math.PI ))*self.speed+teta;
                            if(self.paths[j][i]>=(j==0 ? self.max-10 : self.max) ){
                                self.pathsDir[j][i]=0;
                            }
                        }else{
                            self.paths[j][i]-= Math.abs(Math.sin( ((self.max-self.paths[j][i]-self.min)/(self.max-self.min))*Math.PI ))*self.speed+teta;
                            if(self.paths[j][i]<=self.min){
                                self.pathsDir[j][i]=1;
                            }
                        }
                    }
                    let str = '';
                    str +=  `M 0 ${self.paths[j][0]} `;
                    for (var i = 0; i < self.numPoints - 1; i++) {
                        const p = (i + 1) / (self.numPoints - 1) * 100;
                        const cp = p - (1 / (self.numPoints - 1) * 100) / 2;
                        str += `C ${cp} ${self.paths[j][i]} ${cp} ${self.paths[j][i + 1]} ${p} ${self.paths[j][i + 1]} `;
                    }
                    str += `V 100 H 0`;
                    self.path[j].setAttribute('d', str);
                }
            }

            self.loop();
        }, 40);
    }
    getRndInteger(min, max) {
        return Math.floor(Math.random() * (max - min) ) + min;
    }
}
class ShapeOverlays {
    constructor(elm) {
        if(!elm)return;
        this.elm = elm;
        this.path = elm.querySelectorAll('path');
        this.numPoints = 10;
        this.duration = 700;
        this.delayPointsArray = [];
        this.delayPointsMax = 300;
        this.delayPerPath = 250;
        this.timeStart = Date.now();
        this.isOpened = false;
        this.isAnimating = false;
        this.type = "emperor-overlay-6";
        // if($('body').attr('emperor-overlay')){
        if(document.getElementsByTagName('body')[0].getAttribute('data-emperor-overlay')){
            this.type = document.getElementsByTagName('body')[0].getAttribute('data-emperor-overlay');
        }
        if(this.type == "emperor-overlay-1"){
            this.numPoints = 18;
            this.duration = 500;
            this.delayPointsMax = 300;
            this.delayPerPath = 100;
        }
        if(this.type == "emperor-overlay-2"){
            this.numPoints = 4;
            this.duration = 600;
            this.delayPointsMax = 180;
            this.delayPerPath = 70;
        }
        if(this.type == "emperor-overlay-3"){
            this.numPoints = 2;
            this.duration = 500;
            this.delayPointsMax = 0;
            this.delayPerPath = 200;
        }

        if(this.type == "emperor-overlay-4"){
            this.numPoints = 4;
            this.duration = 900;
            this.delayPointsMax = 0;
            this.delayPerPath = 60;
        }
        if(this.type == "emperor-overlay-5"){
            this.numPoints = 85;
            this.duration = 400;
            this.delayPointsMax = 300;
            this.delayPerPath = 150;
        }
    }
    toggle() {
        this.isAnimating = true;

        if(this.type == "emperor-overlay-1"){
            const range = 4 * Math.random() + 6;
            for (var i = 0; i < this.numPoints; i++) {
                const radian = i / (this.numPoints - 1) * Math.PI;
                this.delayPointsArray[i] = (Math.sin(-radian) + Math.sin(-radian * range) + 2) / 4 * this.delayPointsMax;
            }

        }

        if(this.type == "emperor-overlay-2"){
            const range = Math.random() * Math.PI * 2;
            for (var i = 0; i < this.numPoints; i++) {
                const radian = (i / (this.numPoints - 1)) * Math.PI * 2;
                this.delayPointsArray[i] = (Math.sin(radian + range) + 1) / 2 * this.delayPointsMax;
            }
        }

        if(this.type == "emperor-overlay-3" || this.type == "emperor-overlay-4"){
            for (var i = 0; i < this.numPoints; i++) {
                this.delayPointsArray[i] = 0;
            }
        }

        if(this.type == "emperor-overlay-5" || this.type == "emperor-overlay-6"){
            for (var i = 0; i < this.numPoints; i++) {
                this.delayPointsArray[i] = Math.random() * this.delayPointsMax;
            }
        }


        if (this.isOpened === false) {
            this.open();
        } else {
            this.close();
        }
    }
    open() {
        this.isOpened = true;
        this.elm.classList.add('is-opened');
        this.timeStart = Date.now();
        this.renderLoop();
    }
    close() {
        this.isOpened = false;
        this.elm.classList.remove('is-opened');
        this.timeStart = Date.now();
        this.renderLoop();
    }
    updatePath(time) {
        const points = [];
        let str = '';

        if(this.type == "emperor-overlay-1" || this.type == "emperor-overlay-2"){
            for (var i = 0; i < this.numPoints + 1; i++) {
                points[i] = ease.cubicInOut(Math.min(Math.max(time - this.delayPointsArray[i], 0) / this.duration, 1)) * 100
            }

            str += (this.isOpened) ? `M 0 0 V ${points[0]} ` : `M 0 ${points[0]} `;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${cp} ${points[i]} ${cp} ${points[i + 1]} ${p} ${points[i + 1]} `;
            }
            str += (this.isOpened) ? `V 0 H 0` : `V 100 H 0`;
        }

        if(this.type == "emperor-overlay-3"){
            for (var i = 0; i < this.numPoints; i++) {
                const thisEase = this.isOpened ?
                    (i == 1) ? ease.cubicOut : ease.cubicInOut:
                    (i == 1) ? ease.cubicInOut : ease.cubicOut;
                points[i] = thisEase(Math.min(Math.max(time - this.delayPointsArray[i], 0) / this.duration, 1)) * 100
            }

            str += (this.isOpened) ? `M 0 0 V ${points[0]} ` : `M 0 ${points[0]} `;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${cp} ${points[i]} ${cp} ${points[i + 1]} ${p} ${points[i + 1]} `;
            }
            str += (this.isOpened) ? `V 0 H 0` : `V 100 H 0`;
        }

        if(this.type == "emperor-overlay-4"){
            for (var i = 0; i < this.numPoints; i++) {
                const thisEase = (i % 2 === 1) ? ease.sineOut : ease.exponentialInOut;
                points[i] = (1 - thisEase(Math.min(Math.max(time - this.delayPointsArray[i], 0) / this.duration, 1))) * 100
            }

            str += (this.isOpened) ? `M 0 0 H ${points[0]}` : `M ${points[0]} 0`;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${points[i]} ${cp} ${points[i + 1]} ${cp} ${points[i + 1]} ${p} `;
            }
            str += (this.isOpened) ? `H 100 V 0` : `H 0 V 0`;
        }

        if(this.type == "emperor-overlay-5"){
            for (var i = 0; i < this.numPoints; i++) {
                points[i] = (1 - ease.cubicInOut(Math.min(Math.max(time - this.delayPointsArray[i], 0) / this.duration, 1))) * 100
            }

            str += (this.isOpened) ? `M 0 0 H ${points[0]}` : `M ${points[0]} 0`;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${points[i]} ${cp} ${points[i + 1]} ${cp} ${points[i + 1]} ${p} `;
            }
            str += (this.isOpened) ? `H 100 V 0` : `H 0 V 0`;
        }

        if(this.type == "emperor-overlay-6"){
            for (var i = 0; i < this.numPoints; i++) {
                points[i] = (1 - ease.cubicInOut(Math.min(Math.max(time - this.delayPointsArray[i], 0) / this.duration, 1))) * 100
            }

            str += (this.isOpened) ? `M 0 0 V ${points[0]}` : `M 0 ${points[0]} `;
            for (var i = 0; i < this.numPoints - 1; i++) {
                const p = (i + 1) / (this.numPoints - 1) * 100;
                const cp = p - (1 / (this.numPoints - 1) * 100) / 2;
                str += `C ${cp} ${points[i]} ${cp} ${points[i + 1]} ${p} ${points[i + 1]} `;
            }
            str += (this.isOpened) ? `V 100 H 0` : `V 0 H 0`;
        }
        return str;


    }
    render() {
        if (this.isOpened) {
            for (var i = 0; i < this.path.length; i++) {
                this.path[i].setAttribute('d', this.updatePath(Date.now() - (this.timeStart + this.delayPerPath * i)));
            }
        } else {
            for (var i = 0; i < this.path.length; i++) {
                this.path[i].setAttribute('d', this.updatePath(Date.now() - (this.timeStart + this.delayPerPath * (this.path.length - i - 1))));
            }
        }
    }
    renderLoop() {
        this.render();
        if (Date.now() - this.timeStart < this.duration + this.delayPerPath * (this.path.length - 1) + this.delayPointsMax) {
            requestAnimationFrame(() => {
                this.renderLoop();
            });
        }
        else {
            this.isAnimating = false;
        }
    }
}