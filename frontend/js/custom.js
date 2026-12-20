$(document).ready(function () {
    var app = $.spapp({
        defaultView: "main",
        templateDir: "./views/"
    });

    app.route({ view: "main", load: "main.html" });
    app.route({ view: "about", load: "about.html" });
    app.route({ view: "contact", load: "contact.html" });
    app.route({ view: "services", load: "services.html" });
    app.route({ view: "register", load: "register.html" });
    app.route({ view: "login", load: "login.html" });
    app.route({ view: "forgotPassword", load: "forgotPassword.html" });
    app.route({ view: "adminDashboard", load: "adminDashboard.html" });
    app.route({ view: "analystDashboard", load: "analystDashboard.html" });
    app.route({ view: "clientDashboard", load: "clientDashboard.html" });

    app.run();

    function updateActiveNav() {
        var currentHash = window.location.hash || "#main";

        $(".navbar-nav .nav-link")
            .removeClass("active")
            .removeAttr("aria-current");

        $('.navbar-nav .nav-link[href="' + currentHash + '"]')
            .addClass("active")
            .attr("aria-current", "page");
    }

    updateActiveNav();

    $(window).on("hashchange", function () {
        updateActiveNav();
        $(document).trigger("spapp:viewChanged", [window.location.hash || "#main"]);
    });
});
