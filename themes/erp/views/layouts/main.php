<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="utf-8">

    <meta name="language" content="en"/>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <!-- Google Font: Source Sans Pro -->
    <!--  <link rel="stylesheet"
            href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">-->
    <!--    <link rel="stylesheet" href="-->
    <?php //echo Yii::app()->theme->baseUrl; ?><!--/css/layout.css" type="text/css"-->
    <!--          media="screen"/>-->
    <!--    <link rel="stylesheet" href="-->
    <?php //echo Yii::app()->theme->baseUrl; ?><!--/css/style.css" type="text/css"-->
    <!--          media="screen"/>-->
    <!--    <link rel="stylesheet" href="-->
    <?php //echo Yii::app()->theme->baseUrl; ?><!--/css/custom.css" type="text/css"-->
    <!--          media="screen"/>-->
    <link rel="icon" type="image/svg+xml" href="<?php echo Yii::app()->theme->baseUrl; ?>/images/favicon.svg"/>

    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/css/ionicons.min.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/plugins/toastr/toastr.min.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/plugins/toastr/toastr.min.css">


    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/css/jquery-ui.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/css/lightpick.css">
    <link rel="stylesheet" href="<?php echo Yii::app()->theme->baseUrl; ?>/css/custom.css?v=<?php echo filemtime(Yii::app()->theme->basePath.'/css/custom.css'); ?>">
    <title><?php echo CHtml::encode($this->pageTitle); ?></title>
</head>
<body class="hold-transition layout-top-nav" style="font-size: 14px;">

<?php echo $content; ?>

<?php
$cs = Yii::app()->getClientScript();
$cs->registerCoreScript('jquery');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/js/jquery-ui.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/js/alertify.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/plugins/bootstrap/js/bootstrap.bundle.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/plugins/moment/moment.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/plugins/inputmask/jquery.inputmask.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/plugins/toastr/toastr.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/plugins/bootstrap-switch/js/bootstrap-switch.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/dist/js/adminlte.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/js/lightpick.js');
//$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/js/bootstrap-autocomplete.min.js');
$cs->registerScriptFile(Yii::app()->theme->baseUrl . '/js/as-min.js');
// Autocomplete lists are wider than narrow inputs (see custom.css); keep them on screen
// sideways instead of running off the right edge on the tablet. Set before any page
// creates an autocomplete, so it is the default for all of them.
// Several search endpoints answer "nothing matched" with a placeholder row
// ({id: '', label: 'No data found!'}). A tap on it used to put that text into the
// box as if it were a real pick, so it is made non-selectable for every autocomplete.
$cs->registerScript('ac-touch-defaults', <<<'JS'
if ($.ui && $.ui.autocomplete) {
    var acProto = $.ui.autocomplete.prototype;
    acProto.options.position.collision = 'fit none';
    var acTrigger = acProto._trigger;
    acProto._trigger = function (type, event, data) {
        var item = data && data.item;
        if ((type === 'select' || type === 'focus') && item && (item.id === '' || item.id == null)
            && /no data found/i.test(String(item.label || item.value || ''))) {
            if (type === 'select') { this.close(); }
            return false;
        }
        return acTrigger.apply(this, arguments);
    };
}
JS
    , CClientScript::POS_HEAD);
?>
</body>
</html>