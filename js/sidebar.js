// Sidebar tab: hides or shows the whole sidebar
const toggle = document.getElementById("sidebar-toggle");

// On small screens, start with the sidebar closed so the recipes show first
if (window.innerWidth <= 800) {
    document.body.classList.add("sidebar-closed");
}

toggle.addEventListener("click", function () {
    // Adds the class if it's missing and removes it if it's there.
    // The CSS for body.sidebar-closed does the actual hiding.
    document.body.classList.toggle("sidebar-closed");
});

// Category arrow: opens or closes the list under All Recipes
const categoryToggle = document.getElementById("category-toggle");
const categoryList = document.getElementById("category-list");

categoryToggle.addEventListener("click", function () {
    // aria-expanded is "true" when the list is open
    const isOpen = categoryToggle.getAttribute("aria-expanded") === "true";

    // Flip the state: open becomes closed, closed becomes open.
    // Updating aria-expanded also tells screen readers the new state.
    categoryToggle.setAttribute("aria-expanded", String(!isOpen));
    categoryList.hidden = isOpen;
});