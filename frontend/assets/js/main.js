$(window).scroll(function() {
    if ($(this).scrollTop() > 150) {
        $('.main-navbar').addClass('shadow-lg');
    } else {
        $('.main-navbar').removeClass('shadow-lg');
    }
});