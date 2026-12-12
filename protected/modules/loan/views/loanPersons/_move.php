<?php
/**
 * Move dialog: move all of a person's history to another person, in this
 * loan book or in another one (e.g. Loan -> SR Loan).
 * Loaded into #update-dialog by LoanPersonsController::actionMove.
 *
 * @var LoanPersons $source
 * @var array       $others       rows (id, name, status) of the destination book's persons
 * @var int         $txCount
 * @var float       $balance
 * @var string|null $error
 * @var array       $books        book id => label the user may move into
 * @var string      $book         selected destination book id
 * @var bool        $cross        destination is another book
 * @var bool        $canNewThere  may create the person in the destination book
 * @var string      $selected     selected "move_to" value ('new' or a person id)
 */
$balance   = (float)$balance;
$hereLabel = LoanBook::label();
$bookLabel = $books[$book];
?>
<style>
/* let the person picker's list spill out of the dialog instead of scrolling inside it */
#update-dialog.ui-dialog-content{overflow:visible}
.lt-mv-card{border-radius:14px;overflow:visible;box-shadow:0 4px 6px rgba(0,0,0,.04),0 12px 36px rgba(0,0,0,.10)}
.lt-mv-head{background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%);padding:16px 22px;border-radius:14px 14px 0 0;color:#fff;display:flex;align-items:center;gap:10px}
.lt-mv-head .ic{width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center}
.lt-mv-head .t{font-size:16px;font-weight:800;line-height:1.3}
.lt-mv-head .s{font-size:11.5px;color:rgba(255,255,255,.7)}
.lt-mv-body{padding:18px 22px;background:#fff}
.lt-mv-books{display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap}
.lt-mv-books .k{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.lt-mv-seg{display:inline-flex;border:1.5px solid #e2e8f0;border-radius:9px;padding:3px;background:#f8fafc}
.lt-mv-seg label{margin:0;cursor:pointer}
.lt-mv-seg input{position:absolute;opacity:0;pointer-events:none}
.lt-mv-seg span{display:flex;align-items:center;min-height:44px;padding:0 20px;border-radius:6px;font-size:14px;touch-action:manipulation;font-weight:700;color:#475569}
.lt-mv-seg input:checked + span{background:#4f46e5;color:#fff;box-shadow:0 2px 6px rgba(79,70,229,.35)}
.lt-mv-seg input:focus-visible + span{outline:2px solid #a5b4fc}
.lt-mv-flow{display:flex;flex-direction:column;align-items:stretch;gap:6px;margin-bottom:16px}
.lt-mv-box{flex:1;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 12px;min-width:0}
.lt-mv-box .k{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b;margin-bottom:4px}
.lt-mv-box .v{font-size:14px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lt-mv-box .m{font-size:12px;color:#475569;margin-top:2px}
.lt-mv-arrow{display:flex;justify-content:center;color:#6366f1;font-size:18px;line-height:1}
.lt-mv-arrow i{transform:rotate(90deg)}
#loan-person-move-form .lt-cb-input{min-height:46px;font-size:15px}
#loan-person-move-form .lt-cb-list{min-width:100%}
.lt-mv-warn{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:8px;padding:9px 12px;font-size:12.5px;margin-bottom:12px}
.lt-mv-err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:8px;padding:9px 12px;font-size:12.5px;margin-bottom:12px}
.lt-mv-confirm{display:flex;gap:12px;align-items:center;min-height:48px;padding:6px 0;font-size:14px;color:#334155;margin:0;cursor:pointer;touch-action:manipulation}
.lt-mv-confirm input{width:22px;height:22px;flex:0 0 22px;margin:0;accent-color:#4f46e5}
.lt-mv-foot{background:#f8fafc;border-top:1px solid #f1f5f9;padding:12px 22px;border-radius:0 0 14px 14px;text-align:right}
.lt-mv-submit{background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;border:none;border-radius:9px;min-height:48px;padding:12px 32px;font-size:15px;touch-action:manipulation;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(99,102,241,.4)}
.lt-mv-submit:disabled{opacity:.5;cursor:not-allowed;box-shadow:none}
</style>

<?= CHtml::beginForm(Yii::app()->createUrl(LoanBook::route('loanPersons/move'), array('id' => $source->id)), 'post', array('id' => 'loan-person-move-form')) ?>
<div class="lt-mv-card">
    <div class="lt-mv-head">
        <div class="ic"><i class="fa fa-exchange"></i></div>
        <div>
            <div class="t">Move all history</div>
            <div class="s">Move every loan and payment of this person to another person</div>
        </div>
    </div>

    <div class="lt-mv-body">
        <?php if ($error): ?>
            <div class="lt-mv-err"><i class="fa fa-exclamation-circle"></i> <?= CHtml::encode($error) ?></div>
        <?php endif; ?>

        <?php if (count($books) > 1): ?>
            <div class="lt-mv-books">
                <span class="k">Move to</span>
                <div class="lt-mv-seg" role="radiogroup" aria-label="Destination book">
                    <?php foreach ($books as $id => $label): ?>
                        <label>
                            <input type="radio" name="move_book" value="<?= CHtml::encode($id) ?>" <?= $id === $book ? 'checked' : '' ?>>
                            <span><?= CHtml::encode($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <input type="hidden" name="move_book" value="<?= CHtml::encode($book) ?>">
        <?php endif; ?>

        <div class="lt-mv-flow">
            <div class="lt-mv-box">
                <div class="k">From &middot; <?= CHtml::encode($hereLabel) ?></div>
                <div class="v" title="<?= CHtml::encode($source->name) ?>"><?= CHtml::encode($source->name) ?></div>
                <div class="m"><?= $txCount ?> transaction(s) &middot; balance <b><?= number_format($balance, 2) ?></b></div>
            </div>
            <div class="lt-mv-arrow"><i class="fa fa-long-arrow-right"></i></div>
            <div class="lt-mv-box" style="overflow:visible">
                <div class="k">To &middot; <?= CHtml::encode($bookLabel) ?></div>
                <div>
                    <?php
                    $options = array('' => 'Select Person');
                    if ($canNewThere) {
                        $options['new'] = '+ Create as new person (copy of ' . $source->name . ')';
                    }
                    foreach ($others as $p) {
                        $options[$p['id']] = $p['name'] . ($p['status'] ? '' : ' (Inactive)');
                    }
                    echo CHtml::dropDownList('move_to', $selected, $options, array(
                        'class' => 'form-control lt-person-select',
                    ));
                    ?>
                </div>
            </div>
        </div>

        <?php if ($txCount === 0 && !$cross): ?>
            <div class="lt-mv-warn"><i class="fa fa-info-circle"></i> This person has no transactions, so there is nothing to move.
                <?php if (count($books) > 1): ?>To move the person to another book, choose it under <b>Move to</b>.<?php endif; ?>
            </div>
        <?php else: ?>
            <div class="lt-mv-warn">
                <i class="fa fa-exclamation-triangle"></i>
                <?php if ($cross): ?>
                    <?php if ($txCount > 0): ?>
                        All <?= $txCount ?> transaction(s) will move to <b><?= CHtml::encode($bookLabel) ?></b>,
                    <?php else: ?>
                        This person has no transactions. They will move to <b><?= CHtml::encode($bookLabel) ?></b>,
                    <?php endif; ?>
                    <span id="lt-mv-new-hint">as a new person with the same name, phone, email, address and note.</span>
                    <b><?= CHtml::encode($source->name) ?></b><?= $txCount > 0 ? ' and all of their transactions' : '' ?> will be <b>deleted</b>
                    from <?= CHtml::encode($hereLabel) ?>.
                <?php else: ?>
                    All <?= $txCount ?> transaction(s) will move to the selected person and show in their ledger.
                    <b><?= CHtml::encode($source->name) ?></b> will be left with nothing and marked <b>Inactive</b>.
                <?php endif; ?>
                This cannot be undone from the screen.
            </div>
            <label class="lt-mv-confirm">
                <input type="checkbox" name="move_confirm" value="1" id="lt-mv-confirm">
                <span>I understand. Move <?= $cross ? '' : 'all history ' ?>from <b><?= CHtml::encode($source->name) ?></b>.</span>
            </label>
        <?php endif; ?>
    </div>

    <div class="lt-mv-foot">
        <input type="submit" name="move" value="Move" class="lt-mv-submit" id="lt-mv-submit" disabled>
    </div>
</div>
<?= CHtml::endForm() ?>

<?php $this->renderPartial('application.modules.loan.views.shared._personCombo'); ?>
<script>
(function () {
    var $form = $('#loan-person-move-form');
    $form.find('select.lt-person-select').each(function () { window.ltInitPersonCombo(this); });

    // The dialog was positioned while still empty; re-centre it now that the form is in,
    // so the Move button is on screen (a tall form gets pinned to the top instead).
    var $dlg = $form.closest('.ui-dialog-content');
    if ($dlg.length && $dlg.dialog('instance')) {
        $dlg.dialog('option', 'position', {my: 'center', at: 'center', of: window, collision: 'fit'});
    }

    function refresh() {
        var to = $('#move_to').val();
        var ok = <?= ($txCount > 0 || $cross) ? 'true' : 'false' ?> && to !== '' && $('#lt-mv-confirm').is(':checked');
        $('#lt-mv-submit').prop('disabled', !ok);
        $('#lt-mv-new-hint').text(to === 'new'
            ? 'as a new person with the same name, phone, email, address and note.'
            : 'into the selected person.');
    }
    $form.on('change', '#move_to, #lt-mv-confirm', refresh);
    refresh();

    // Switching the destination book reloads the dialog with that book's persons.
    $form.on('change', 'input[name=move_book]', function () {
        $('#move_to').val('');
        updateDialog($form.attr('action'));
    });
})();
</script>
