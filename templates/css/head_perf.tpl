<script>
/* Run before any library: prevent any script from blocking text selection or copy */
(function(){
    var _add = EventTarget.prototype.addEventListener;
    EventTarget.prototype.addEventListener = function(type, fn, opts) {
        if ((type === 'selectstart' || type === 'contextmenu' || type === 'copy' || type === 'cut') && typeof fn === 'function') {
            var wrapped = function(e) {
                var orig = e.preventDefault;
                e.preventDefault = function(){};
                try { fn.call(this, e); } catch(x){}
                e.preventDefault = orig;
            };
            return _add.call(this, type, wrapped, opts);
        }
        return _add.call(this, type, fn, opts);
    };
    /* Also block property-based handlers (document.onselectstart = ...) */
    function noBlock(proto, prop) {
        try {
            Object.defineProperty(proto, prop, {
                get: function(){ return null; },
                set: function(){},
                configurable: true
            });
        } catch(e){}
    }
    noBlock(Document.prototype, 'onselectstart');
    noBlock(Document.prototype, 'oncontextmenu');
    noBlock(HTMLElement.prototype, 'onselectstart');
    noBlock(HTMLElement.prototype, 'oncontextmenu');
})();
</script>
<!-- Resource Hints: preconnect for external CDNs to reduce DNS/TCP latency -->
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
<link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>
<link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
<link rel="dns-prefetch" href="https://cdn.datatables.net">
<link rel="dns-prefetch" href="https://fonts.gstatic.com">
<link rel="dns-prefetch" href="https://challenges.cloudflare.com">
