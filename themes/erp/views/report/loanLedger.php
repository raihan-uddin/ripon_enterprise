<?php
$this->widget('application.components.BreadCrumb', array(
    'crumbs' => array(
        array('name' => 'Report', 'url' => array('')),
        array('name' => LoanBook::label()),
        array('name' => 'Person Ledger'),
    ),
));
?>
<style>
    .loan-filter-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #4a6278;
        margin-bottom: 4px;
        display: block;
    }

    /* Printing straight from the browser tab (mobile has no scale option):
       print only the report, full width, so the browser never shrinks it */
    @media print {
        .mainWrapperMenu, .erp-footer, .bc-nav, #loanFilterCard, .toast-container { display: none !important; }
        html, body { width: 100% !important; min-width: 0 !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
        .wrapper, .container-fluid, #loanResultCard, #loanResultCard .card-body {
            width: 100% !important; min-width: 0 !important; min-height: 0 !important;
            margin: 0 !important; padding: 0 !important; border: 0 !important; box-shadow: none !important;
        }
    }
</style>

<div class="card card-primary" id="loanFilterCard">
    <div class="card-header">
        <h3 class="card-title"><i class="fa fa-book" style="margin-right:6px;"></i><?= CHtml::encode(LoanBook::label()) ?> Person Ledger</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fa fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-sm-12 col-md-2">
                <div class="form-group">
                    <label class="loan-filter-label">From Date <span style="color:red;">*</span></label>
                    <input type="text" id="loan_date_from" class="form-control datetimepicker-input"
                           placeholder="YYYY-MM-DD" value="<?= date('Y-m-01') ?>">
                </div>
            </div>
            <div class="col-sm-12 col-md-2">
                <div class="form-group">
                    <label class="loan-filter-label">To Date <span style="color:red;">*</span></label>
                    <input type="text" id="loan_date_to" class="form-control datetimepicker-input"
                           placeholder="YYYY-MM-DD" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="col-sm-12 col-md-3">
                <div class="form-group">
                    <label class="loan-filter-label">Person <span style="color:#aaa; font-weight:400;">(optional — সকলের জন্য ফাঁকা রাখুন)</span></label>
                    <select id="loan_person_id" class="form-control lt-person-select">
                        <option value="0">— সকল ব্যক্তি (All) —</option>
                        <?php foreach ($persons as $p): ?>
                            <option value="<?= $p->id ?>"><?= htmlspecialchars($p->name) ?>
                                <?= $p->phone ? ' — ' . htmlspecialchars($p->phone) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-sm-12 col-md-2" style="display:flex; align-items:flex-end;">
                <div class="form-group" style="width:100%;">
                    <button id="loanLedgerSearchBtn" class="btn btn-success btn-block" onclick="loadLoanLedger()">
                        <i class="fa fa-search"></i> Search
                    </button>
                </div>
            </div>
            <div class="col-sm-12 col-md-2" style="display:flex; align-items:flex-end;">
                <div class="form-group" style="width:100%; display:none;" id="loanPrintBtnWrapper">
                    <?php
                    $this->widget('ext.mPrint.mPrint', array(
                        'title'      => ' ',
                        'tooltip'    => 'Print Report',
                        'text'       => '<i class="fa fa-print"></i> Print',
                        'showIcon'   => false,
                        'element'    => '.loan-ledger-print-area',
                        'exceptions' => array(),
                        'publishCss' => false,
                        'visible'    => !Yii::app()->user->isGuest,
                        'debug'      => true,
                        'id'         => 'loan-ledger-print-btn',
                        'htmlOptions'=> array('class' => 'btn btn-default btn-block'),
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card" id="loanResultCard">
    <div class="card-body">
        <div id="loanLedgerResult">
            <div class="text-center text-muted" style="padding:40px 0; font-size:13px;">
                <i class="fa fa-arrow-up fa-2x" style="display:block; margin-bottom:8px; opacity:0.3;"></i>
                তারিখ সিলেক্ট করুন এবং Search চাপুন
            </div>
        </div>
    </div>
</div>

<?php $this->renderPartial('application.modules.loan.views.shared._personCombo'); ?>

<script>
// Type-to-search person filter (shared with the loan transaction form).
$('select.lt-person-select').each(function () { window.ltInitPersonCombo(this); });

function loadLoanLedger() {
    var dateFrom = $('#loan_date_from').val();
    var dateTo   = $('#loan_date_to').val();
    var personId = $('#loan_person_id').val();

    if (!dateFrom || !dateTo) {
        toastr.error('তারিখ সিলেক্ট করুন! (Date range is required)');
        return;
    }

    var btn = $('#loanLedgerSearchBtn');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');
    $('#loanPrintBtnWrapper').hide();

    $.post('<?= Yii::app()->createUrl(LoanBook::ledgerRoute() . 'View') ?>', {
        date_from: dateFrom,
        date_to:   dateTo,
        person_id: personId
    }, function (data) {
        $('#loanLedgerResult').html(data);
        $('#loanPrintBtnWrapper').show();
    }).fail(function (xhr) {
        toastr.error('Error: ' + xhr.responseText);
    }).always(function () {
        btn.prop('disabled', false).html('<i class="fa fa-search"></i> Search');
    });
}

$(document).on('keypress', '#loan_date_from, #loan_date_to', function (e) {
    if (e.which === 13) loadLoanLedger();
});
// Enter in the person box searches too, unless it was just used to pick a name from the list.
$(document).on('keydown', '#loanFilterCard .lt-cb-input', function (e) {
    if (e.key === 'Enter' && !e.isDefaultPrevented()) loadLoanLedger();
});

$(document).ready(function () {
    var picker1 = new Lightpick({
        field: document.getElementById('loan_date_from'),
        onSelect: function (date) {
            document.getElementById('loan_date_from').value = date.format('YYYY-MM-DD');
        }
    });
    picker1.setStartDate(moment().startOf('month'));

    var picker2 = new Lightpick({
        field: document.getElementById('loan_date_to'),
        onSelect: function (date) {
            document.getElementById('loan_date_to').value = date.format('YYYY-MM-DD');
        }
    });
    picker2.setStartDate(moment());
});
</script>
