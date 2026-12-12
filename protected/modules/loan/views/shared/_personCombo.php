<?php
/**
 * Searchable person picker, shared by the loan transaction form and the
 * person ledger report (both loan books).
 *
 * Usage: render this partial once on the page, give the Person <select> the
 * class `lt-person-select`, then call
 *     $('select.lt-person-select').each(function () { window.ltInitPersonCombo(this); });
 *
 * The <select> stays in the page (visually hidden) and keeps holding the
 * value, so anything reading or changing it keeps working. Its first option
 * is the default: an empty-value prompt ("Select Person") is shown as the
 * placeholder, while a real choice such as "All" is listed like any other.
 */
?>
<style>
.lt-cb-host{position:relative}
.lt-cb-native{position:absolute!important;left:0;bottom:0;width:1px!important;height:1px!important;padding:0!important;border:0!important;opacity:0;pointer-events:none}
.lt-cb-input{cursor:text}
.lt-cb-input::placeholder{color:#1e293b;opacity:1}
.lt-cb-input:focus::placeholder{color:#94a3b8}
.lt-cb-native.is-invalid ~ .lt-cb-input{border-color:#ef4444}
.lt-cb-list{display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:60;max-height:min(560px,60vh);overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;box-shadow:0 12px 32px rgba(15,23,42,.16);padding:4px;text-align:left}
.lt-cb-list.lt-cb-open{display:block}
.lt-cb-item{display:block;min-height:52px;padding:15px 14px;line-height:20px;border-radius:6px;font-size:15px;touch-action:manipulation;-webkit-tap-highlight-color:transparent;color:#1e293b;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lt-cb-item.lt-cb-active{background:#eef2ff;color:#4338ca}
.lt-cb-item.lt-cb-selected{font-weight:700}
.lt-cb-item:active{background:#e0e7ff;color:#4338ca}
.lt-cb-item+.lt-cb-item{margin-top:2px}
.lt-cb-item.lt-cb-add i{margin-right:8px}
.lt-cb-item.lt-cb-add{color:#4f46e5;font-weight:600;border-top:1px solid #f1f5f9;border-radius:0 0 6px 6px}
.lt-cb-empty{padding:14px;font-size:14px;color:#94a3b8}
@media print{.lt-cb-list{display:none!important}}
</style>
<script>
    window.ltInitPersonCombo = window.ltInitPersonCombo || function (sel) {
        var $sel = $(sel);
        if (!$sel.is('select') || $sel.data('ltCombo')) return;
        $sel.data('ltCombo', true);

        function label(option) { return $.trim($(option).text().replace(/\s+/g, ' ')); }

        var first = $sel.find('option').first();
        var defaultValue = first.length ? first.val() : '';
        var $input = $('<input type="text" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false">')
            .addClass($sel.attr('class')).removeClass('lt-person-select').addClass('lt-cb-input')
            .attr({placeholder: first.length ? label(first) : 'Select', 'aria-label': 'Person'});
        var $list = $('<div class="lt-cb-list" role="listbox"></div>');
        $sel.parent().addClass('lt-cb-host');
        $sel.addClass('lt-cb-native').attr('tabindex', '-1').after($list).after($input);

        var active = -1;

        function selectedText() {
            var $o = $sel.find('option:selected');
            return $o.length && $o.val() !== '' ? label($o) : '';
        }
        function sync() { $input.val(selectedText()); }
        function isOpen() { return $list.hasClass('lt-cb-open'); }
        function close() {
            $list.removeClass('lt-cb-open').empty();
            $input.attr('aria-expanded', 'false');
            active = -1;
        }
        function setActive(i) {
            var $items = $list.children('.lt-cb-item');
            if (!$items.length) { active = -1; return; }
            active = (i + $items.length) % $items.length;
            $items.removeClass('lt-cb-active');
            var el = $items.eq(active).addClass('lt-cb-active')[0];
            if (el.scrollIntoView) el.scrollIntoView({block: 'nearest'});
        }
        function render(filter) {
            var raw = $.trim(filter || ''), q = raw.toLowerCase(), current = $sel.val(), found = 0, start = 0;
            $list.empty();
            $sel.find('option').each(function () {
                if (this.value === '') return;               // empty-value prompt is the placeholder
                var text = label(this);
                if (q && text.toLowerCase().indexOf(q) === -1) return;
                if (this.value === current) start = found;
                $('<div class="lt-cb-item" role="option"></div>').text(text).attr('data-value', this.value)
                    .toggleClass('lt-cb-selected', this.value === current).appendTo($list);
                found++;
            });
            if (!found) {
                $('<div class="lt-cb-empty"></div>').text('No person found').appendTo($list);
                // Offer the quick-add shortcut when the page has one.
                if (raw && $('#lt-add-person-btn').length) {
                    $('<div class="lt-cb-item lt-cb-add" role="option"></div>').attr('data-add', raw)
                        .text(' Add "' + raw + '" as a new person').prepend('<i class="fa fa-user-plus"></i>').appendTo($list);
                }
            }
            $list.addClass('lt-cb-open');
            $input.attr('aria-expanded', 'true');
            setActive(q ? 0 : start);
        }
        function pick($item) {
            if (!$item || !$item.length) return;
            if ($item.is('[data-add]')) {
                var name = $item.attr('data-add');
                close(); sync();
                $(document).trigger('lt:quick-add-person', [name]);
                return;
            }
            $sel.val($item.attr('data-value')).trigger('change');
            sync(); close();
        }

        $input.on('focus click', function () {
            if (!isOpen()) { render(''); this.select(); }
        });
        $input.on('input', function () { render(this.value); });
        $input.on('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen()) { render(''); return; }
                setActive(active + (e.key === 'ArrowDown' ? 1 : -1));
            } else if (e.key === 'Enter') {
                if (isOpen()) { e.preventDefault(); pick($list.children('.lt-cb-item').eq(active)); }
            } else if (e.key === 'Escape') {
                if (isOpen()) { e.stopPropagation(); close(); sync(); }
            }
        });
        $input.on('blur', function () {
            // Emptying the box goes back to the default; anything else snaps back.
            if ($.trim($input.val()) === '' && $sel.val() !== defaultValue) { $sel.val(defaultValue).trigger('change'); }
            close(); sync();
        });
        // mousedown (not click) so the choice lands before the input's blur.
        $list.on('mousedown', '.lt-cb-item', function (e) { e.preventDefault(); pick($(this)); });
        $list.on('mousemove', '.lt-cb-item', function () {
            var i = $list.children('.lt-cb-item').index(this);
            if (i !== active) setActive(i);
        });

        // Keep the box in step with outside changes (quick add, form reset, label click).
        $sel.on('change', sync);
        $sel.on('focus', function () { $input.trigger('focus'); });
        $sel.closest('form').on('reset', function () { setTimeout(sync, 0); });

        sync();
    };
</script>
