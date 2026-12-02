
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    if (!sidebar) return;

    const shouldOpen = !sidebar.classList.contains("show");
    sidebar.classList.toggle("show", shouldOpen);
    document.body.classList.toggle("sidebar-open", shouldOpen);

    const backdrop = document.getElementById("sidebar-backdrop");
    if (backdrop) backdrop.classList.toggle("is-visible", shouldOpen);

    const menuButton = document.querySelector(".menu-btn");
    if (menuButton) {
        menuButton.setAttribute("aria-expanded", String(shouldOpen));
        menuButton.setAttribute("aria-label", shouldOpen ? "Close navigation" : "Open navigation");
    }
}

function closeSidebar() {
    const sidebar = document.getElementById("sidebar");
    if (!sidebar) return;

    sidebar.classList.remove("show");
    document.body.classList.remove("sidebar-open");

    const backdrop = document.getElementById("sidebar-backdrop");
    if (backdrop) backdrop.classList.remove("is-visible");

    const menuButton = document.querySelector(".menu-btn");
    if (menuButton) {
        menuButton.setAttribute("aria-expanded", "false");
        menuButton.setAttribute("aria-label", "Open navigation");
    }
}

document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") closeSidebar();
});

window.addEventListener("resize", function () {
    if (window.innerWidth > 650) closeSidebar();
});

document.addEventListener("click", function (event) {
    const link = event.target.closest("a[href]");
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target && link.target !== "_self" || link.hasAttribute("download")) return;

    const destination = new URL(link.href, window.location.href);
    if (destination.origin !== window.location.origin || destination.pathname === window.location.pathname && destination.search === window.location.search) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    event.preventDefault();
    document.body.classList.add("page-leaving");
    window.setTimeout(function () {
        window.location.assign(destination.href);
    }, 160);
});

function togglePasswordVisibility() {
    const password = document.getElementById("password");
    const toggle = document.querySelector(".password-toggle");

    if (!password || !toggle) {
        return;
    }

    const shouldShow = password.type === "password";
    password.type = shouldShow ? "text" : "password";
    toggle.classList.toggle("is-visible", shouldShow);
    toggle.setAttribute("aria-pressed", String(shouldShow));
    toggle.setAttribute("aria-label", shouldShow ? "Hide password" : "Show password");
}
