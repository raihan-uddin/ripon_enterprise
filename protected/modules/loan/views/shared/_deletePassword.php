<?php
/**
 * Password prompt for deleting from a loan grid (both loan books).
 *
 * Render once on the page, then give the grid's delete button
 *     'click' => "function(e){ e.preventDefault(); ltDeleteWithPassword(this, '<grid-id>'); }"
 * The delete is POSTed with `delete_password`; the server checks it
 * (LoanBook::requireDeletePassword) and answers 422 when it is wrong.
 */
?>
<style>
.lt-dp-overlay{display:none;position:fixed;inset:0;z-index:2000;background:rgba(15,23,42,.55);align-items:center;justify-content:center;padding:16px}
.lt-dp-overlay.lt-dp-open{display:flex}
.lt-dp-box{width:100%;max-width:360px;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.35);overflow:hidden}
.lt-dp-head{padding:16px 20px;background:#fdecea;color:#b71c1c;font-weight:800;font-size:15px;display:flex;align-items:center;gap:10px}
.lt-dp-body{padding:18px 20px}
.lt-dp-body p{margin:0 0 12px;font-size:13.5px;color:#475569}
.lt-dp-input{width:100%;border:1.5px solid #e2e8f0;border-radius:8px;padding:12px 14px;font-size:18px;letter-spacing:4px;text-align:center;outline:none}
.lt-dp-input:focus{border-color:#6366f1;box-shadow:0 0 0 3.5px rgba(99,102,241,.12)}
.lt-dp-input.is-invalid{border-color:#ef4444}
.lt-dp-err{min-height:18px;margin-top:8px;font-size:12.5px;color:#ef4444}
.lt-dp-foot{display:flex;gap:10px;justify-content:flex-end;padding:12px 20px;background:#f8fafc;border-top:1px solid #f1f5f9}
.lt-dp-btn{min-height:42px;padding:8px 18px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;border:1px solid #e2e8f0;background:#fff;color:#334155}
.lt-dp-btn.lt-dp-go{background:#dc2626;border-color:#dc2626;color:#fff}
.lt-dp-btn[disabled]{opacity:.6;cursor:default}
</style>
<div class="lt-dp-overlay" id="lt-dp" role="dialog" aria-modal="true" aria-labelledby="lt-dp-title">
    <form class="lt-dp-box" id="lt-dp-form" autocomplete="off">
        <div class="lt-dp-head" id="lt-dp-title"><i class="fa fa-lock"></i> Password required to delete</div>
        <div class="lt-dp-body">
            <p>This cannot be undone. Enter the password to delete.</p>
            <input type="password" class="lt-dp-input" id="lt-dp-input" inputmode="numeric" autocomplete="new-password" aria-label="Delete password">
            <div class="lt-dp-err" id="lt-dp-err"></div>
        </div>
        <div class="lt-dp-foot">
            <button type="button" class="lt-dp-btn" id="lt-dp-cancel">Cancel</button>
            <button type="submit" class="lt-dp-btn lt-dp-go" id="lt-dp-go"><i class="fa fa-trash"></i> Delete</button>
        </div>
    </form>
</div>
<script>
(function ($) {
    var url = null, gridId = null, busy = false;
    var $ov = $('#lt-dp'), $in = $('#lt-dp-input'), $err = $('#lt-dp-err'), $go = $('#lt-dp-go');

    function close() { $ov.removeClass('lt-dp-open'); url = gridId = null; busy = false; $go.prop('disabled', false); }

    window.ltDeleteWithPassword = function (link, grid) {
        url = $(link).attr('href'); gridId = grid;
        $in.val('').removeClass('is-invalid'); $err.text('');
        $ov.addClass('lt-dp-open');
        setTimeout(function () { $in.trigger('focus'); }, 50);
    };

    $('#lt-dp-cancel').on('click', close);
    $ov.on('mousedown', function (e) { if (e.target === this) close(); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && $ov.hasClass('lt-dp-open')) close(); });

    $('#lt-dp-form').on('submit', function (e) {
        e.preventDefault();
        if (busy || !url) return;
        var pw = $in.val();
        if (!pw) { $in.addClass('is-invalid').trigger('focus'); $err.text('Enter the password.'); return; }
        busy = true; $go.prop('disabled', true);
        $.ajax({url: url + (url.indexOf('?') === -1 ? '?' : '&') + 'ajax=' + encodeURIComponent(gridId), type: 'POST', data: {delete_password: pw}})
            .done(function () {
                var g = gridId; close();
                if (g && $('#' + g).length) $.fn.yiiGridView.update(g);
            })
            .fail(function (xhr) {
                busy = false; $go.prop('disabled', false);
                $in.addClass('is-invalid').val('').trigger('focus');
                $err.text(xhr.status === 422 ? 'Wrong password. Nothing was deleted.' : 'Delete failed (error ' + xhr.status + ').');
            });
    });
})(jQuery);
</script>
