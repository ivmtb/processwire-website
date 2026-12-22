// Site script, loaded as an ES module on every page (layouts/default.php)
//
// Bootstrap 6 JavaScript, one import per component. Uncomment a line when you use that
// component, comment it out when you don't. Only imported files are downloaded; what a
// component needs itself (such as Floating UI for menu) is loaded along with it.
//
// Components work through data-bs-* attributes and need no setup code. To use one from
// a script: import Dialog from "bootstrap/dialog.js";
//
// This is separate from the styles: also check the component's line in assets/scss/main.scss.
// The names "bootstrap/…" are defined in the import map in layouts/default.php.

// Used by the site navbar
import "bootstrap/drawer.js"; // mobile menu
import "bootstrap/menu.js"; // dropdowns

// Components
// import "bootstrap/alert.js"; // dismissible alerts
// import "bootstrap/button.js"; // toggle buttons only, normal buttons need no JavaScript
// import "bootstrap/carousel.js";
// import "bootstrap/collapse.js"; // the accordion uses <details> and doesn't need it
// import "bootstrap/dialog.js";
// import "bootstrap/nav-overflow.js"; // includes menu
// import "bootstrap/popover.js"; // includes tooltip
// import "bootstrap/scrollspy.js";
// import "bootstrap/tab.js";
// import "bootstrap/toast.js";
// import "bootstrap/toggler.js";
// import "bootstrap/tooltip.js";

// Forms
// import "bootstrap/chips.js"; // chip input (data-bs-chips)
// import "bootstrap/combobox.js"; // includes menu
// import "bootstrap/datepicker.js"; // largest one: also loads vanilla-calendar-pro
// import "bootstrap/otp-input.js";
// import "bootstrap/range.js";
// import "bootstrap/strength.js";

// Site scripts
