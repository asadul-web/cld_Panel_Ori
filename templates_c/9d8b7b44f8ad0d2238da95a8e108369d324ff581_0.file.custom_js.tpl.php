<?php
/* Smarty version 3.1.29, created on 2026-05-15 05:25:10
  from "/home/asalo/public_html/templates/js/page/custom_js.tpl" */

if ($_smarty_tpl->smarty->ext->_validateCompiled->decodeProperties($_smarty_tpl, array (
  'has_nocache_code' => false,
  'version' => '3.1.29',
  'unifunc' => 'content_6a068406f08e98_87987139',
  'file_dependency' => 
  array (
    '9d8b7b44f8ad0d2238da95a8e108369d324ff581' => 
    array (
      0 => '/home/asalo/public_html/templates/js/page/custom_js.tpl',
      1 => 1776846506,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6a068406f08e98_87987139 ($_smarty_tpl) {
echo '<script'; ?>
>
function normal_modalize(title, body)
	{
	    $(".normal-modalize").modal({
            backdrop: 'static',
            keyboard: false  // to prevent closing with Esc button (if you want this too)
        })
        $(".normal-modalize").modal('show');
		$(".normal-modal-title").text(title);
		$(".normal-modal-error").html('');
		$(".normal-modal-html").html(body);
	}

$(document).ready(function() {
	// Check if ClipboardJS is available
	if (typeof ClipboardJS !== 'undefined') {
		var clippy = new ClipboardJS('.btn-copy');
		clippy.on('success', function(e) {
	    $('.normal-modalize').modal('hide');
		Swal.fire({
            title: "Details copied successfuly!",
            icon: "success",
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonText: "Confirm",
            didOpen: function () {
                Swal.getConfirmButton().blur()
            },
            customClass: {
                confirmButton: 'swal2-confirm btn btn-primary swal2-styled'
            }
        }); e.clearSelection();
		}); 
	}
	var token = $("#app").data("token");
	
	if (typeof ClipboardJS !== 'undefined') {
		var kiffy = new ClipboardJS('.btn-xcopy');
	$.fn.modal.Constructor.prototype._enforceFocus = function() {};
	kiffy.on('success', function(e) {
	    $('.normal-modalize').modal('hide');
		Swal.fire({
            title: "Link copied successfuly!",
            icon: "success",
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonText: "Confirm",
            didOpen: function () {
                Swal.getConfirmButton().blur()
            },
            customClass: {
                confirmButton: 'swal2-confirm btn btn-primary swal2-styled'
            }
        }); e.clearSelection();
		}); 
	}
	var token = $("#xxapp").data("token");
	
	$(".btn-logout").click(function(e) {
		e.preventDefault(); // Prevent default link behavior
		
		Swal.fire({
          text: "Are you sure you want to logout?",
          allowOutsideClick: false,
          allowEscapeKey: false,
          imageUrl: "<?php echo $_smarty_tpl->tpl_vars['site_logo']->value;?>
",
          imageWidth: 150,
          imageHeight: 150,
          imageAlt: "Custom image",
          showCancelButton: true,
          confirmButtonText: `Confirm`,
          didOpen: function () {
            Swal.getConfirmButton().blur()
          },
          customClass: {
                confirmButton: 'swal2-confirm btn btn-primary swal2-styled',
                cancelButton: 'swal2-confirm btn btn-danger swal2-styled'
            }
        }).then((doLogout) => {
			if (doLogout.isConfirmed) {
				window.location.href = "<?php echo $_smarty_tpl->tpl_vars['base_url']->value;?>
logout";
			}
		});
		
		return false;
	})
	
})

        $(document).on('click', '.upload-field', function(){
            var file = $(this).parent().parent().find('.input-file');
            file.trigger('click');
        });

        $(document).on('change', '.input-file', function(){
            $(this).parent().find('.form-control').val($(this).val().replace(/C:\\fakepath\\/i, ''));
        });
        
        $(document).on('click', '.upload-field2', function(){
            var file2 = $(this).parent().parent().parent().find('.input-file2');
            file2.trigger('click');
        });

        $(document).on('change', '.input-file2', function(){
            $(this).parent().find('.form-control').val($(this).val().replace(/C:\\fakepath\\/i, ''));
        });
        
$(window).on('load', function() {
   $("#loading").hide();
   
   // Initialize Bangla font detection and application
   initializeBanglaFontSupport();
});

// Bangla Font Auto-Detection and Application
function initializeBanglaFontSupport() {
    // Function to detect Bangla text
    function containsBanglaText(text) {
        // Bengali Unicode range: U+0980–U+09FF
        var banglaRegex = /[\u0980-\u09FF]/;
        return banglaRegex.test(text);
    }
    
    // Function to apply Bangla font to elements
    function applyBanglaFont(element) {
        $(element).addClass('bangla-text');
        $(element).css({
            'font-family': "'Hind Siliguri', Arial, sans-serif",
            'line-height': '1.7'
        });
    }
    
    // Auto-detect and apply Bangla font to text content
    function autoDetectBanglaText() {
        // Check common text elements
        var textElements = $('p, span, div, td, th, h1, h2, h3, h4, h5, h6, label, .card-title, .card-text, .modal-title, .modal-body, .alert');
        
        textElements.each(function() {
            var text = $(this).text();
            if (containsBanglaText(text)) {
                applyBanglaFont(this);
            }
        });
        
        // Check input fields and textareas
        $('input[type="text"], textarea, .form-control').each(function() {
            var text = $(this).val();
            if (containsBanglaText(text)) {
                applyBanglaFont(this);
            }
        });
    }
    
    // Run auto-detection on page load
    autoDetectBanglaText();
    
    // Monitor for dynamic content changes
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1) { // Element node
                        var $node = $(node);
                        if (containsBanglaText($node.text())) {
                            applyBanglaFont(node);
                        }
                        // Check child elements
                        $node.find('*').each(function() {
                            if (containsBanglaText($(this).text())) {
                                applyBanglaFont(this);
                            }
                        });
                    }
                });
            }
        });
    });
    
    // Start observing
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    // Monitor input changes
    $(document).on('input keyup paste', 'input, textarea', function() {
        var text = $(this).val();
        if (containsBanglaText(text)) {
            applyBanglaFont(this);
        }
    });
}

// Global function to manually apply Bangla font
window.applyBanglaFontToElement = function(selector) {
    $(selector).addClass('bangla-text').css({
        'font-family': "'Hind Siliguri', Arial, sans-serif",
        'line-height': '1.7'
    });
};

// Global function to toggle Bangla font for an element
window.toggleBanglaFont = function(selector) {
    var $element = $(selector);
    if ($element.hasClass('bangla-text')) {
        $element.removeClass('bangla-text').css({
            'font-family': '',
            'line-height': ''
        });
    } else {
        $element.addClass('bangla-text').css({
            'font-family': "'Hind Siliguri', Arial, sans-serif",
            'line-height': '1.7'
        });
    }
};

/**
* Utility function to calculate the current theme setting.
* Look for a local storage value.
* Fall back to system setting.
* Fall back to light mode.
*/
function calculateSettingAsThemeString({ localStorageTheme, systemSettingDark }) {
  if (localStorageTheme !== null) {
    return localStorageTheme;
  }

  if (systemSettingDark.matches) {
    return "dark";
  }

  return "light";
}

/**
* Utility function to update the button text and aria-label.
*/
function updateButton({ buttonEl, isDark }) {
  const newCta = isDark ? "fa fa-sun" : "fa fa-moon";
  // use an aria-label if you are omitting text on the button
  // and using a sun/moon icon, for example
  $('#xtoggle').attr("class",newCta);
}

/**
* Utility function to update the theme setting on the html tag
*/
function updateThemeOnHtmlEl({ theme }) {
  document.querySelector("html").setAttribute("data-theme", theme);
}


/**
* On page load:
*/

/**
* 1. Grab what we need from the DOM and system settings on page load
*/
const button = document.querySelector("[data-theme-toggle]");
const localStorageTheme = localStorage.getItem("theme");
const systemSettingDark = window.matchMedia("(prefers-color-scheme: dark)");

/**
* 2. Work out the current site settings
*/
let currentThemeSetting = calculateSettingAsThemeString({ localStorageTheme, systemSettingDark });

/**
* 3. Update the theme setting and button text accoridng to current settings
*/
updateButton({ buttonEl: button, isDark: currentThemeSetting === "dark" });
updateThemeOnHtmlEl({ theme: currentThemeSetting });

/**
* 4. Add an event listener to toggle the theme
*/
button.addEventListener("click", (event) => {
  const newTheme = currentThemeSetting === "dark" ? "light" : "dark";

  localStorage.setItem("theme", newTheme);
  updateButton({ buttonEl: button, isDark: newTheme === "dark" });
  updateThemeOnHtmlEl({ theme: newTheme });

  currentThemeSetting = newTheme;
}); 


// Fetch popup notice from licence system (admin dashboard only)
async function fetchPopupNotice(){
  try {
    var userLevel = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['user_level_2']->value)===null||$tmp==='' ? '' : $tmp);?>
';
    var userId = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['user_id_2']->value)===null||$tmp==='' ? '' : $tmp);?>
';
    var isAdmin = (userId === '1' || userLevel === 'superadmin' || userLevel === 'administrator');
    if(!isAdmin){ return; }

    var currentPage = window.location.pathname;
    var isDashboard = currentPage === '/' || currentPage === '/dashboard' || currentPage.includes('dashboard');
    if(!isDashboard){ return; }

    var url = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['popup_notice_proxy']->value)===null||$tmp==='' ? '' : $tmp);?>
';
    if(!url){ return; }

    var r = await fetch(url, { method: 'GET', cache: 'no-cache' });
    if(!r.ok){ return; }
    var j = await r.json();

    if(j && j.response === 1 && j.data && j.data.active && j.data.message){
      setTimeout(function(){
        if(typeof Swal !== 'undefined'){
          Swal.fire({
            icon: 'success',
            title: '\uD83D\uDCE2 System Update Notice',
            html: '<div style="text-align:left;padding:8px 0;">' + j.data.message + '</div>',
            confirmButtonText: 'Got It',
            allowOutsideClick: true,
            customClass: { confirmButton: 'swal2-confirm btn btn-primary swal2-styled' }
          });
        }
      }, 800);
    }
  } catch(e){ /* silent */ }
}

// Fetch global notice from licence system (dashboard notice bar)
async function fetchGlobalNotice(){
  try {
    var url = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['notice_api_proxy']->value)===null||$tmp==='' ? '' : $tmp);?>
';
    if(!url){ return; }

    var r = await fetch(url, { method: 'GET', cache: 'no-cache' });
    if(!r.ok){ return; }
    var j = await r.json();

    if(j && j.response === 1 && j.data && j.data.active && j.data.message){
      var bar = document.getElementById('global-notice-bar');
      var msg = document.getElementById('global-notice-msg');
      if(bar && msg){
        msg.innerHTML = j.data.message;
        bar.style.display = 'block';
      }
    }
  } catch(e){ /* silent */ }
}

document.addEventListener('DOMContentLoaded', function(){
  var currentPage = window.location.pathname;
  var isLogin = currentPage.includes('login') || currentPage === '/login';
  var isDashboard = currentPage === '/' || currentPage === '/dashboard' || currentPage.includes('dashboard');
  if(!isLogin && isDashboard){
    fetchPopupNotice();
    fetchGlobalNotice();
  }
});

// Vollam button - show licence info (admin only)
(function(){
  var userId   = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['user_id_2']->value)===null||$tmp==='' ? '' : $tmp);?>
';
  var userLevel = '<?php echo (($tmp = @$_smarty_tpl->tpl_vars['user_level_2']->value)===null||$tmp==='' ? '' : $tmp);?>
';
  var isAdmin  = (userId === '1' || userLevel === 'superadmin' || userLevel === 'administrator');

  var btn = document.getElementById('btn-vollam-license');
  if(!btn || !isAdmin) return;

  btn.addEventListener('click', function(){
    if(typeof Swal === 'undefined') return;

    // Show loading spinner while fetching
    Swal.fire({
      title: '<i class="fas fa-rocket" style="color:#6f42c1;"></i> Vollam&#8482; Licence',
      html: '<div class="text-center py-3"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><br><small class="text-muted mt-2 d-block">Checking licence...</small></div>',
      showConfirmButton: false,
      allowOutsideClick: false
    });

    fetch('/serverside/data/validate_license_new.php', { method: 'GET', cache: 'no-cache' })
      .then(function(r){ return r.json(); })
      .then(function(j){
        var html = '';
        if(j.status === 'no_license'){
          html = '<div class="alert alert-warning text-left mb-0"><i class="fas fa-exclamation-triangle"></i> No licence activated for this domain.<br><small>Go to <a href="/developer-settings">Developer Settings</a> to activate.</small></div>';
        } else if(j.data){
          var d = j.data;
          var badgeClass = d.is_valid ? 'badge-success' : (d.is_expired ? 'badge-danger' : 'badge-warning');
          var badgeText  = d.is_valid ? 'Active' : (d.is_expired ? 'Expired' : 'Blocked');
          var daysHtml   = '';
          if(d.days_remaining > 0){
            var dClass = d.days_remaining <= 7 ? 'badge-danger' : (d.days_remaining <= 30 ? 'badge-warning' : 'badge-success');
            daysHtml = '<span class="badge ' + dClass + '">' + d.days_remaining + ' days left</span>';
          } else {
            daysHtml = '<span class="badge badge-danger">Expired</span>';
          }
          html = '<table class="table table-sm table-borderless text-left mb-0">'
               + '<tr><td class="text-muted" style="width:40%">Status</td><td><span class="badge ' + badgeClass + '">' + badgeText + '</span></td></tr>'
               + '<tr><td class="text-muted">Key</td><td><code style="font-size:12px;">' + (d.key || '-') + '</code></td></tr>'
               + '<tr><td class="text-muted">Domain</td><td>' + (d.domain || '-') + '</td></tr>'
               + '<tr><td class="text-muted">Expires</td><td>' + (d.expiry_date ? d.expiry_date.split(' ')[0] : '-') + '</td></tr>'
               + '<tr><td class="text-muted">Remaining</td><td>' + daysHtml + '</td></tr>'
               + '</table>';
        } else {
          html = '<div class="alert alert-danger mb-0"><i class="fas fa-times-circle"></i> ' + (j.message || 'Failed to load licence info') + '</div>';
        }
        // Close loading and open result popup
        Swal.fire({
          title: '<i class="fas fa-rocket" style="color:#6f42c1;"></i> Vollam&#8482; Licence',
          html: html,
          confirmButtonText: 'Close',
          allowOutsideClick: true
        });
      })
      .catch(function(){
        Swal.fire({
          title: '<i class="fas fa-rocket" style="color:#6f42c1;"></i> Vollam&#8482; Licence',
          html: '<div class="alert alert-danger mb-0"><i class="fas fa-times-circle"></i> Failed to connect to licence server</div>',
          confirmButtonText: 'Close',
          allowOutsideClick: true
        });
      });
  });
})();

// Turnstile callback function
window.onloadTurnstileCallback = function() {
  // Turnstile loaded successfully;
};
<?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onloadTurnstileCallback" defer><?php echo '</script'; ?>
>

<!-- ─── Source Code Protection ──────────────────────────────────────── -->

<!-- 1. Disable DevTools (active everywhere — bypass with ?devmode=firenet2024 in URL) -->
<?php echo '<script'; ?>
 src='https://cdn.jsdelivr.net/npm/disable-devtool'><?php echo '</script'; ?>
>
<?php echo '<script'; ?>
>
DisableDevtool({
    url: 'about:blank',
    clearLog: true,
    disableMenu: false,
    tkName: 'devmode',
    tkValue: 'firenet2024'
});
<?php echo '</script'; ?>
>

<!-- 2. Right-click, keyboard shortcuts & text-select protection -->
<?php echo '<script'; ?>
>
(function () {
    // Block right-click context menu
    document.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        return false;
    });

    // Block keyboard shortcuts for source viewing / saving / selecting
    document.addEventListener('keydown', function (e) {
        var k = e.key || e.keyCode;
        // F12
        if (k === 'F12' || k === 123) { e.preventDefault(); return false; }
        // Ctrl/Cmd combinations
        if (e.ctrlKey || e.metaKey) {
            switch ((k + '').toUpperCase()) {
                case 'U':  // View source
                case 'S':  // Save page
                case 'A':  // Select all
                case 'C':  // Copy (optional — remove if you want copy allowed)
                case 'P':  // Print
                case 'I':  // Inspector shortcut (Chrome)
                case 'J':  // JS console (Chrome)
                    e.preventDefault();
                    return false;
            }
        }
        // Ctrl+Shift+I / Ctrl+Shift+J / Ctrl+Shift+C (devtools)
        if ((e.ctrlKey || e.metaKey) && e.shiftKey) {
            switch ((k + '').toUpperCase()) {
                case 'I':
                case 'J':
                case 'C':
                    e.preventDefault();
                    return false;
            }
        }
    });

    // Block text selection on UI chrome only; allow it in content areas
    document.addEventListener('selectstart', function (e) {
        try {
            if (e.target.closest('.modal-body, .modal-html, .protocol-status-card, .stats-info-card, .section-body table, .xray-config-card, .xray-config-url, pre, code, .form-control[readonly]')) {
                return true;
            }
        } catch (err) {}
        if (!['INPUT', 'TEXTAREA'].includes(e.target.tagName)) {
            e.preventDefault();
            return false;
        }
    });

    // Block drag-and-drop of images/elements
    document.addEventListener('dragstart', function (e) {
        e.preventDefault();
        return false;
    });
})();
<?php echo '</script'; ?>
>

<!-- Language Picker + Google Translate -->
<?php echo '<script'; ?>
>

(function() {
    var LANGS = [
        {c:'en', n:'English',           fc:'gb'},
        {c:'af', n:'Afrikaans',         fc:'za'},
        {c:'sq', n:'Albanian',          fc:'al'},
        {c:'am', n:'Amharic',           fc:'et'},
        {c:'ar', n:'Arabic',            fc:'sa'},
        {c:'hy', n:'Armenian',          fc:'am'},
        {c:'bn', n:'Bengali',           fc:'bd'},
        {c:'bs', n:'Bosnian',           fc:'ba'},
        {c:'bg', n:'Bulgarian',         fc:'bg'},
        {c:'ca', n:'Catalan',           fc:'es'},
        {c:'hr', n:'Croatian',          fc:'hr'},
        {c:'cs', n:'Czech',             fc:'cz'},
        {c:'da', n:'Danish',            fc:'dk'},
        {c:'nl', n:'Dutch',             fc:'nl'},
        {c:'fi', n:'Finnish',           fc:'fi'},
        {c:'fr', n:'French',            fc:'fr'},
        {c:'de', n:'German',            fc:'de'},
        {c:'el', n:'Greek',             fc:'gr'},
        {c:'gu', n:'Gujarati',          fc:'in'},
        {c:'hi', n:'Hindi',             fc:'in'},
        {c:'hu', n:'Hungarian',         fc:'hu'},
        {c:'is', n:'Icelandic',         fc:'is'},
        {c:'id', n:'Indonesian',        fc:'id'},
        {c:'it', n:'Italian',           fc:'it'},
        {c:'ja', n:'Japanese',          fc:'jp'},
        {c:'kn', n:'Kannada',           fc:'in'},
        {c:'km', n:'Khmer',             fc:'kh'},
        {c:'ko', n:'Korean',            fc:'kr'},
        {c:'la', n:'Latin',             fc:'va'},
        {c:'lv', n:'Latvian',           fc:'lv'},
        {c:'lt', n:'Lithuanian',        fc:'lt'},
        {c:'mk', n:'Macedonian',        fc:'mk'},
        {c:'ms', n:'Malay',             fc:'my'},
        {c:'ml', n:'Malayalam',         fc:'in'},
        {c:'mr', n:'Marathi',           fc:'in'},
        {c:'my', n:'Myanmar (Burmese)', fc:'mm'},
        {c:'ne', n:'Nepali',            fc:'np'},
        {c:'no', n:'Norwegian',         fc:'no'},
        {c:'fa', n:'Persian',           fc:'ir'},
        {c:'pl', n:'Polish',            fc:'pl'},
        {c:'pt', n:'Portuguese',        fc:'pt'},
        {c:'pa', n:'Punjabi',           fc:'in'},
        {c:'ro', n:'Romanian',          fc:'ro'},
        {c:'ru', n:'Russian',           fc:'ru'},
        {c:'sr', n:'Serbian',           fc:'rs'},
        {c:'si', n:'Sinhalese',         fc:'lk'},
        {c:'sk', n:'Slovak',            fc:'sk'},
        {c:'sl', n:'Slovenian',         fc:'si'},
        {c:'es', n:'Spanish',           fc:'es'},
        {c:'sw', n:'Swahili',           fc:'ke'},
        {c:'sv', n:'Swedish',           fc:'se'},
        {c:'ta', n:'Tamil',             fc:'in'},
        {c:'te', n:'Telugu',            fc:'in'},
        {c:'th', n:'Thai',              fc:'th'},
        {c:'tr', n:'Turkish',           fc:'tr'},
        {c:'uk', n:'Ukrainian',         fc:'ua'},
        {c:'ur', n:'Urdu',              fc:'pk'},
        {c:'vi', n:'Vietnamese',        fc:'vn'},
        {c:'cy', n:'Welsh',             fc:'gb'},
        {c:'zu', n:'Zulu',              fc:'za'}
    ];

    var activeLang = localStorage.getItem('vpnPanelLang') || 'en';

    function buildPopup() {
        var popup = document.getElementById('langPickerPopup');
        if (!popup) return;
        var html = '';
        for (var i = 0; i < LANGS.length; i++) {
            var l = LANGS[i];
            var active = (l.c === activeLang) ? ' lang-active' : '';
            html += '<div class="lang-item' + active + '" data-code="' + l.c + '" onclick="selectLang(\'' + l.c + '\')">'
                  + '<img class="lang-flag-img" src="https://flagcdn.com/w40/' + l.fc + '.png" alt="' + l.fc.toUpperCase() + '" loading="lazy">'
                  + '<span>' + l.n + '</span>'
                  + '</div>';
        }
        popup.innerHTML = html;
    }

    window.toggleLangPicker = function(e) {
        if (e) e.stopPropagation();
        var popup = document.getElementById('langPickerPopup');
        if (!popup) return;
        if (popup.classList.contains('lang-open')) {
            popup.classList.remove('lang-open');
        } else {
            buildPopup();
            popup.classList.add('lang-open');
            // Scroll active item into view
            setTimeout(function() {
                var active = popup.querySelector('.lang-active');
                if (active) active.scrollIntoView({ block: 'nearest' });
            }, 50);
        }
    };

    window.selectLang = function(code) {
        var popup = document.getElementById('langPickerPopup');
        if (popup) popup.classList.remove('lang-open');
        if (code === activeLang) return;
        localStorage.setItem('vpnPanelLang', code);
        // Set Google Translate cookie then reload
        if (code === 'en') {
            document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
            document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=.' + location.hostname;
        } else {
            var val = '/en/' + code;
            document.cookie = 'googtrans=' + val + '; path=/';
            document.cookie = 'googtrans=' + val + '; path=/; domain=.' + location.hostname;
        }
        location.reload();
    };

    // Close popup when clicking outside
    document.addEventListener('click', function(e) {
        var popup = document.getElementById('langPickerPopup');
        var btn   = document.querySelector('.faz-lang');
        if (popup && popup.classList.contains('lang-open')) {
            if (!popup.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
                popup.classList.remove('lang-open');
            }
        }
    });

    // Apply saved language on page load (re-trigger if cookie not yet set)
    if (activeLang !== 'en') {
        var cookieVal = (document.cookie.match('(^|;)\\s*googtrans\\s*=\\s*([^;]+)') || []).pop() || '';
        if (!cookieVal) {
            var val = '/en/' + activeLang;
            document.cookie = 'googtrans=' + val + '; path=/';
            document.cookie = 'googtrans=' + val + '; path=/; domain=.' + location.hostname;
        }
    }
})();

// Google Translate init callback
function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        autoDisplay: false
    }, 'google_translate_element');
}

<?php echo '</script'; ?>
>
<?php echo '<script'; ?>
 src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async><?php echo '</script'; ?>
>

<!-- 3. Cloudflare Web Analytics Beacon -->

<?php echo '<script'; ?>
 defer src="https://static.cloudflareinsights.com/beacon.min.js/v8c78df7c7c0f484497ecbca7046644da1771523124516" integrity="sha512-8DS7rgIrAmghBFwoOTujcf6D9rXvH8xm8JQ1Ja01h9QX8EzXldiszufYa4IFfKdLUKTTrnSFXLDkUEOTrZQ8Qg==" data-cf-beacon='{"version":"2024.11.0","token":"9ee490396bff42258c8113e6d571f02a","r":1,"server_timing":{"name":{"cfCacheStatus":true,"cfEdge":true,"cfExtPri":true,"cfL4":true,"cfOrigin":true,"cfSpeedBrain":true},"location_startswith":null}}' crossorigin="anonymous"><?php echo '</script'; ?>
>
<?php }
}
