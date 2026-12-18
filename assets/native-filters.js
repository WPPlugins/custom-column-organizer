document.addEventListener('DOMContentLoaded', function () {
    (function () { var button = document.querySelector(".tablenav.top #post-query-submit"); var native = document.querySelector('.tablenav.top select[name="m"]'); var category = document.querySelector('.tablenav.top select[name="cat"]'); if (category) {
        category.disabled = true;
        category.hidden = true;
        category.style.setProperty("display", "none", "important");
        var categoryLabel = document.querySelector('label[for="cat"]');
        if (categoryLabel)
            categoryLabel.hidden = true;
    } if (native) {
        native.disabled = true;
        native.hidden = true;
        native.style.setProperty("display", "none", "important");
        var label = document.querySelector('label[for="filter-by-date"]');
        if (label)
            label.hidden = true;
    } if (!button)
        return; var actions = button.closest(".actions"); if (!actions)
        return; var other = Array.from(actions.querySelectorAll('select,input:not([type="hidden"]):not([type="submit"]),button:not([type="submit"])')).some(function (x) { return x.name !== "profile" && x.id !== "cco-profile" && x.getAttribute("form") !== "cco-list-profile-form" && !x.disabled && getComputedStyle(x).display !== "none"; }); if (!other)
        button.style.display = "none"; })();
});
