/**
 * Security Protection Script
 * Lightweight version - Only essential protections for better performance
 */

(function() {
    'use strict';

    // Ensure all text selection and copy methods are allowed
    function enableSelection() {
        document.onselectstart = null;
        document.oncopy = null;
        document.oncut = null;
        document.oncontextmenu = null;
        document.onmousedown = null;
        document.ondragstart = null;
    }

    // Run immediately
    enableSelection();

    // Run again after DOM fully loaded (in case other scripts set these after)
    document.addEventListener('DOMContentLoaded', enableSelection);

    // Run one more time after all scripts load
    window.addEventListener('load', enableSelection);

})();
